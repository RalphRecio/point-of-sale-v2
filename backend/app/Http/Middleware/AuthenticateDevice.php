<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lets a registered tablet in by its own key, so it can sync even when nobody is logged in with a password. */
class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $device = Device::where('uuid', (string) $request->header('X-Device-Uuid'))->first();

        if (!$device || !$device->is_active || !hash_equals($device->key_hash, hash('sha256', (string) $request->header('X-Device-Key')))) {
            abort(401, 'This tablet is not registered. An admin must log in on it once.');
        }

        $device->forceFill(['last_seen_at' => now()])->save();
        $request->attributes->set('device', $device);

        return $next($request);
    }
}
