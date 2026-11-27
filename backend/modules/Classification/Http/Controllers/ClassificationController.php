<?php

namespace Modules\Classification\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\Datatables; 
use App\Models\Classification;
use App\Support\Audit;

class ClassificationController extends Controller
{
    /**
     * Display a listing of the classifications.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = DB::table('classification')->get();
                
            return Datatables::of($query)
                ->addIndexColumn()
                ->editColumn('color', function ($p) {
                    return '<span class="rounded py-2 px-2" style="background-color: ' . $p->color . ';color: ' . $p->color . ';">' . $p->color . '</span>';
                })
                ->addColumn('action', function ($p) {
                    return '<button data-id="' . $p->id . '" class="bg-red-500 text-white text-sm px-2 py-1 rounded delete-product">
                                Remove
                            </button>
                            <button data-category=\'' . json_encode($p) . '\' class="bg-blue-500 text-white text-sm px-2 py-1 rounded edit-category">
                                Edit
                            </button>';
                })
                ->rawColumns(['action','color'])
                ->make(true);
        }
        
        
        return view('classification::index');
    }

    /**
     * Show the form for creating a new classification.
     */
    public function create()
    {
        return view('classifications.create');
    }

    /**
     * Store a newly created classification in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'description' => 'nullable|string',
            'color' => 'nullable|string|max:7',
        ]);

        $category = Classification::create($request->all());
        Audit::record('category.created', "Added category {$category->description}.", $category, Audit::snapshot($category));

        return response()->json(['success' => true, 'message' => 'Category added successfully!']);
    }

    /**
     * Display the specified classification.
     */
    public function show(Classification $classification)
    {
        return view('classifications.show', compact('classification'));
    }

    /**
     * Show the form for editing the specified classification.
     */
    public function edit(Classification $classification)
    {
        return view('classifications.edit', compact('classification'));
    }

    /**
     * Update the specified classification in storage.
     */
    public function update(Request $request, $id)
    {
        $classification = Classification::find($id);
        
        if (!$classification) {
            return response()->json(['success' => false, 'message' => 'Category not found!'], 404);
        }

        $before = $classification->getOriginal();
        $classification->update($request->all());
        if ($changes = Audit::diff($classification, $before)) {
            Audit::record('category.updated', "Edited category {$classification->description}.", $classification, $changes);
        }
        return response()->json(['success' => true, 'message' => 'Category updated successfully!']);
    }

    /**
     * Remove the specified classification from storage.
     */
    public function destroy($id)
    {
        $user = Classification::find($id);
        
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Category not found!'], 404);
        }

        $user->delete();
        Audit::record('category.deleted', "Deleted category {$user->description}.", $user, Audit::snapshot($user));
        return response()->json(['success' => true, 'message' => 'Category deleted successfully!']);
    }
}