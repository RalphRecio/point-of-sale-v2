<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Writes the audit trail.
 * A failure to write an entry is logged but never stops the sale or change it describes.
 */
final class Audit
{
    /** Never written to the trail, even as "changed". */
    private const SECRET = ['password', 'remember_token', 'pin_salt', 'pin_hash'];

    /** Not worth an entry on their own. */
    private const NOISE = ['updated_at', 'created_at'];

    public static function record(string $action, string $description, ?Model $subject = null, ?array $details = null, ?User $user = null): void
    {
        try {
            $request = request();
            $user ??= $request->user();
            $device = $request->attributes->get('device');

            AuditLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'action' => $action,
                'subject_type' => $subject ? strtolower(class_basename($subject)) : null,
                'subject_id' => $subject?->getKey(),
                'description' => mb_substr($description, 0, 500),
                'details' => $details ?: null,
                'ip_address' => $request->ip(),
                'device' => $device?->name ?? mb_substr((string) $request->userAgent(), 0, 100) ?: null,
            ]);
        } catch (Throwable $e) {
            Log::error('Audit entry not written: ' . $e->getMessage(), ['action' => $action]);
        }
    }

    /**
     * What an update changed, as field => [old, new]. Take $before = $model->getOriginal() before saving, call this after.
     * Secret fields appear with no values, so the trail shows that a password changed but never what it was.
     */
    public static function diff(Model $model, array $before): array
    {
        $changes = [];

        foreach (array_keys($model->getChanges()) as $field) {
            if (in_array($field, self::NOISE, true)) {
                continue;
            }
            $changes[$field] = in_array($field, self::SECRET, true)
                ? ['changed', 'changed']
                : [$before[$field] ?? null, $model->getAttribute($field)];
        }

        return $changes;
    }

    /** The fields of a new or deleted record, without secrets, for the entry's details. */
    public static function snapshot(Model $model): array
    {
        return collect($model->getAttributes())->except([...self::SECRET, ...self::NOISE])->all();
    }
}
