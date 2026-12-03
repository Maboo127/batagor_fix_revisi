<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->withCount([
                'products' => fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_available', true),
            ])
            ->orderBy('sort_order')
            ->get();

        $products = Product::query()
            ->where('is_active', true)
            ->where('is_available', true)
            ->with(['category', 'variants', 'customizations'])
            ->whereHas('category', fn ($category) => $category->where('is_active', true))
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = trim((string) $request->input('q'));

                $query->where(function ($search) use ($keyword) {
                    $search->where('name', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%");
                });
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->whereHas('category', function ($category) use ($request) {
                    $category->where('slug', $request->input('category'));
                });
            })
            ->orderByDesc('is_popular')
            ->orderBy('sort_order')
            ->get();

        return view('customer.menu', compact('categories', 'products'));
    }

    public function show(string $slug): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->where('is_available', true)
            ->with(['category', 'variants', 'customizations'])
            ->firstOrFail();

        $customizationGroups = $product->customizations
            ->where('is_available', true)
            ->groupBy('group_name');

        return view('customer.product', compact('product', 'customizationGroups'));
    }
}
