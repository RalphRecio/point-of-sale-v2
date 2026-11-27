<?php

namespace Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\Datatables;
use App\Models\User;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request): mixed
    {

        if ($request->ajax()) {
            $query = DB::table('users')->get();
                
            return Datatables::of($query)
                ->addIndexColumn()
                ->addColumn('action', function ($p) {
                    return '<button data-id="' . $p->id . '" class="bg-red-500 text-white text-sm px-2 py-1 rounded delete-user">
                                Remove
                            </button>
                            <button data-product=\'' . json_encode($p) . '\' class="bg-blue-500 text-white text-sm px-2 py-1 rounded edit-user">
                                Edit
                            </button>';
                })
                ->rawColumns(['action', 'barcode'])
                ->make(true);
        }
        
        
        return view('user::index');
    }

    public function store(Request $request)
    {
        $user = new User();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->role = $request->role;
        $user->password = hash::make($request->password) ;
        $user->save();
        Audit::record('user.created', "Added user {$user->name} ({$user->role}).", $user, Audit::snapshot($user));

        return response()->json(['success' => true, 'message' => 'User added successfully!']);
    }

    public function destroy($id)
    {
        $user = User::find($id);
        
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Product not found!'], 404);
        }

        try {
            $user->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(["success" => false, "message" => "Cannot delete: it has sales history."], 409);
        }
        Audit::record('user.deleted', "Deleted user {$user->name}.", $user, Audit::snapshot($user));
        return response()->json(['success' => true, 'message' => 'Product deleted successfully!']);
    }

    public function update(Request $request, $id)
    {
        $user = User::find($id);
        
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found!'], 404);
        }

        $data = $request->all();

        // Check if password is provided
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        } else {
            unset($data['password']);
        }

        $before = $user->getOriginal();
        $user->update($data);
        if ($changes = Audit::diff($user, $before)) {
            Audit::record('user.updated', "Edited user {$user->name}.", $user, $changes);
        }
        return response()->json(['success' => true, 'message' => 'User updated successfully!']);
    }
}
