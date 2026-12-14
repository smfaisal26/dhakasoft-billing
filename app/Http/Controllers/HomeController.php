<?php

namespace App\Http\Controllers;

use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        return view('store', ['products' => Product::where('active', true)->orderBy('sort')->orderBy('id')->get()]);
    }
}
