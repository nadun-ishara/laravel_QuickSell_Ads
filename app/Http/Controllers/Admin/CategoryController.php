<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCategoryRequest;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with('parent')->withCount(['advertisements', 'children'])->latest()->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.categories.form', compact('categories'));
    }

    public function store(SaveCategoryRequest $request)
    {
        Category::create($request->validated());

        return redirect()->route('categories.index')->with('success', 'Category Created Successfully.');
    }

    public function edit(Category $category)
    {
        // An item can't be moved under itself or one of its own children
        $categories = Category::whereNotIn('id', [$category->id, ...$category->descendantIds()])->orderBy('name')->get();

        return view('admin.categories.form', compact('category', 'categories'));
    }

    public function update(SaveCategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return redirect()->route('categories.index')->with('success', 'Category Updated Successfully.');
    }

    public function destroy(Category $category)
    {
        if ($category->advertisements()->exists() || $category->children()->exists()) {
            return back()->with('error', "\"{$category->name}\" can't be deleted because it still has ads or sub-categories.");
        }

        $category->delete();

        return back()->with('success', 'Category Deleted Successfully.');
    }
}
