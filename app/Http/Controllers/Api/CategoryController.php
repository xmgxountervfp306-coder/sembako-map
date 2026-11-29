<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(['data' => Category::withCount('commodities')->orderBy('name')->get()]);
    }

    public function show(Category $category)
    {
        return response()->json(['data' => $category->load('commodities:id,category_id,name,unit,reference_price')]);
    }

    public function store(CategoryRequest $request)
    {
        $category = Category::create($request->validated());
        return response()->json(['message' => 'Kategori dibuat.', 'data' => $category], 201);
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());
        return response()->json(['message' => 'Kategori diperbarui.', 'data' => $category]);
    }

    public function destroy(Category $category)
    {
        if ($category->commodities()->exists()) {
            return response()->json(['message' => 'Kategori masih memiliki komoditas dan tidak dapat dihapus.'], 409);
        }
        $category->delete();
        return response()->noContent();
    }
}
