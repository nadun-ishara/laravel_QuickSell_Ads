<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\Category;
use Illuminate\Http\Request;

class AdController extends Controller
{
    /** All ads in every status. */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:pending,active,rejected',
            'category' => 'nullable|integer',
        ]);

        $ads = Advertisement::with(['category', 'location', 'images', 'user'])
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->latest()->latest('id')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('admin.ads.index', compact('ads', 'categories'));
    }
}
