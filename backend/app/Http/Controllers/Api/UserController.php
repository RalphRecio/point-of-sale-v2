<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const FIELDS = ['id', 'name', 'email', 'role', 'created_at'];

    public function index()
    {
        return response()->json(['data' => User::orderBy('id')->get()->map(
            fn (User $user) => $user->only(self::FIELDS) + ['has_pin' => $user->pin_hash !== null]
        )]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null, ['password' => 'required|string|min:6']);
        $user = User::create($data);
        Audit::record('user.created', "Added user {$user->name} ({$user->role}).", $user, Audit::snapshot($user));

        return response()->json(['data' => $user->only(self::FIELDS), 'message' => 'User added successfully!'], 201);
    }

    public function update(Request $request, User $user)
    {
        // The password changes only when a new one is typed.
        $data = $this->validated($request, $user, ['password' => 'nullable|string|min:6']);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $before = $user->getOriginal();
        $user->update($data);

        if ($changes = Audit::diff($user, $before)) {
            Audit::record('user.updated', "Edited user {$user->name}.", $user, $changes);
        }

        return response()->json(['data' => $user->only(self::FIELDS), 'message' => 'User updated successfully!']);
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'You cannot delete your own account.'], 409);
        }

        try {
            $user->delete();
        } catch (QueryException $e) {
            return response()->json(['message' => 'Cannot delete: it has sales history.'], 409);
        }

        Audit::record('user.deleted', "Deleted user {$user->name}.", $user, Audit::snapshot($user));

        return response()->json(['message' => 'User deleted successfully!']);
    }

    private function validated(Request $request, ?User $user, array $extraRules): array
    {
        $data = $request->validate($extraRules + [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => 'required|in:user,admin',
            // Till PIN, for logging in on a tablet with no connection.
            'pin' => 'nullable|digits_between:4,6',
        ]);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        if (!empty($data['pin'])) {
            // shortcut: salted SHA-256 so the tablet can check it offline; a short PIN can be guessed by
            // anyone who copies the tablet's storage. Upgrade to a slow hash if tablets hold more than cashier access.
            $data['pin_salt'] = Str::random(16);
            $data['pin_hash'] = hash('sha256', $data['pin_salt'] . $data['pin']);
        }
        unset($data['pin']);

        return $data;
    }
}
