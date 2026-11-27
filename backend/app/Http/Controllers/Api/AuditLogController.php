<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

/** Admin: the audit trail, newest first. Read only; nothing here can change or remove an entry. */
class AuditLogController extends Controller
{
    /** The kinds of entry the screen can filter by: the first part of the action (login, product.updated, ...). */
    private const TYPES = ['login', 'logout', 'product', 'stock', 'category', 'user', 'sale', 'device'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'type' => 'nullable|in:' . implode(',', self::TYPES),
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = AuditLog::query();

        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q->where('description', 'like', "%{$search}%")
                ->orWhere('user_name', 'like', "%{$search}%"));
        }

        if ($type = $filters['type'] ?? null) {
            // "login" covers failed logins too.
            $query->where(fn ($q) => $q->where('action', $type)->orWhere('action', 'like', "{$type}.%"));
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $page = $query->latest('id')->paginate($filters['per_page'] ?? 20);

        return response()->json([
            'data' => $page->items(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }
}
