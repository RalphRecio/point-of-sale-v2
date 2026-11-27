<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Classification;
use App\Models\Product;
use App\Support\Audit;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(['data' => Classification::orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $category = Classification::create($this->validated($request));
        Audit::record('category.created', "Added category {$category->description}.", $category, Audit::snapshot($category));

        return response()->json(['data' => $category, 'message' => 'Category added successfully!'], 201);
    }

    public function update(Request $request, Classification $category)
    {
        $before = $category->getOriginal();
        $category->update($this->validated($request));

        if ($changes = Audit::diff($category, $before)) {
            Audit::record('category.updated', "Edited category {$category->description}.", $category, $changes);
        }

        return response()->json(['data' => $category, 'message' => 'Category updated successfully!']);
    }

    public function destroy(Classification $category)
    {
        // Products in this category are kept; their category becomes empty.
        // Done here because the live database has no foreign key that would do it.
        Product::where('classification_id', $category->id)->update(['classification_id' => null]);
        $category->delete();
        Audit::record('category.deleted', "Deleted category {$category->description}.", $category, Audit::snapshot($category));

        return response()->json(['message' => 'Category deleted successfully!']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'description' => 'required|string|max:255',
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
    }
}
