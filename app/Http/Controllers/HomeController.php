<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::where('active', true)->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (Product $product): bool => $product->isOpenTo($request->user()));

        return view('store', ['sections' => collect([
            'Hosting প্যাকেজ' => $products->where('type', Product::HOSTING),
            'Bulk SMS প্যাকেজ' => $products->where('type', Product::SMS),
            'অন্যান্য সার্ভিস' => $products->whereNotIn('type', [Product::HOSTING, Product::SMS]),
        ])->filter->isNotEmpty()]);
    }
}
