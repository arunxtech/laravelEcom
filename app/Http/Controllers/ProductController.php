<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');
        $products = Product::with('categories')
            ->when($q, fn($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        return response()->json($products);
    }

    public function show(string $slug)
    {
        $product = Product::with('categories')->where('slug', $slug)->firstOrFail();
        return response()->json($product);
    }
}

