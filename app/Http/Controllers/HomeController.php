<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** @var array<string, array{title: string, type: string}> address => the packages listed on that page */
    public const PAGES = [
        'hosting' => ['title' => 'Hosting প্যাকেজ', 'type' => Product::HOSTING],
        'bulk-sms' => ['title' => 'Bulk SMS প্যাকেজ', 'type' => Product::SMS],
    ];

    public function index(Request $request): View
    {
        $products = $this->products($request->user());
        $sections = collect(self::PAGES)
            ->map(fn (array $page, string $section): array => ['title' => $page['title'], 'url' => route('packages', $section), 'products' => $products->where('type', $page['type'])])
            ->push(['title' => 'অন্যান্য সার্ভিস', 'url' => null, 'products' => $products->whereNotIn('type', array_column(self::PAGES, 'type'))]);

        return view('store', ['sections' => $sections->filter(fn (array $section): bool => $section['products']->isNotEmpty())]);
    }

    /** One kind of package on a page of its own, with an address that can be shared. */
    public function packages(Request $request, string $section): View
    {
        $page = self::PAGES[$section];

        return view('packages', ['title' => $page['title'], 'products' => $this->products($request->user())->where('type', $page['type'])]);
    }

    /** @return Collection<int, Product> */
    private function products(?User $user): Collection
    {
        return Product::where('active', true)->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (Product $product): bool => $product->isOpenTo($user));
    }
}
