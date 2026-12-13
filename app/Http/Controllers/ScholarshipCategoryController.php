<?php

namespace App\Http\Controllers;

use App\Models\ScholarshipCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ScholarshipCategoryController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $this->validatedPerPage($request);
        $query = ScholarshipCategory::orderBy('name')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->input('q') . '%'));

        if ($request->expectsJson()) {
            return response()->json($query->paginate($perPage));
        }

        $categories = $query->withCount('scholarships')->paginate($perPage);

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        if (!Auth::user()?->isAdmin()) {
            return $this->unauthorized(request());
        }

        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        if (!Auth::user()?->isAdmin()) {
            return $this->unauthorized($request);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:scholarship_categories,name',
            'slug' => 'nullable|string|max:120|unique:scholarship_categories,slug',
            'description' => 'nullable|string',
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);

        $category = ScholarshipCategory::create($validated);

        if ($request->expectsJson()) {
            return response()->json($category, 201);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully!');
    }

    public function show(ScholarshipCategory $category)
    {
        if (request()->expectsJson()) {
            return response()->json($category->loadCount('scholarships'));
        }

        abort(404);
    }

    public function edit(ScholarshipCategory $category)
    {
        if (!Auth::user()?->isAdmin()) {
            return $this->unauthorized(request());
        }

        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, ScholarshipCategory $category)
    {
        if (!Auth::user()?->isAdmin()) {
            return $this->unauthorized($request);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:100|unique:scholarship_categories,name,' . $category->id,
            'slug' => 'nullable|string|max:120|unique:scholarship_categories,slug,' . $category->id,
            'description' => 'nullable|string',
        ]);

        if (empty($validated['slug']) && isset($validated['name'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $category->update($validated);

        if ($request->expectsJson()) {
            return response()->json($category);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully!');
    }

    public function destroy(Request $request, ScholarshipCategory $category)
    {
        if (!Auth::user()?->isAdmin()) {
            return $this->unauthorized($request);
        }

        // Scholarships in this category keep working with category_id set to null
        // (FK nullOnDelete); they are never deleted with the category.
        $category->delete();

        if ($request->expectsJson()) {
            return response()->json(null, 204);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted successfully!');
    }

    private function unauthorized(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        abort(403);
    }
}
