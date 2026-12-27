<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        [$packs, $products] = Product::where('active', true)->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (Product $product): bool => $product->isOpenTo($request->user()))
            ->partition(fn (Product $product): bool => $product->isSmsPack());

        return view('store', ['products' => $products, 'packs' => $packs]);
    }
}
