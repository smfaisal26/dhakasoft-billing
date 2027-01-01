<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\TldPrice;
use App\Services\NewYearOffer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function form(): View
    {
        return view('admin.offer', [
            'offer' => NewYearOffer::current(),
            'products' => NewYearOffer::products(),
            'product' => NewYearOffer::product(),
            'tld' => TldPrice::where('tld', NewYearOffer::TLD)->where('active', true)->first(),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'offer_price' => 'required|numeric|decimal:0,2|min:1',
            'offer_ends_on' => 'required|date_format:Y-m-d',
            'offer_product_id' => ['required', Rule::in(NewYearOffer::products()->modelKeys())],
        ]);
        Setting::put([...$data, 'offer_active' => $request->boolean('offer_active') ? '1' : '0']);

        if (! $request->boolean('offer_active')) {
            return back()->with('ok', 'সেভ হয়েছে। অফার এখন বন্ধ আছে।');
        }

        return NewYearOffer::current()
            ? back()->with('ok', 'সেভ হয়েছে। অফার ওয়েবসাইটে চালু আছে।')
            : back()->with('err', 'সেভ হয়েছে, কিন্তু অফার দেখাচ্ছে না। শেষ তারিখ পার হয়নি কি না, .com চালু আছে কি না, আর অফারের দাম আলাদা কেনার দামের চেয়ে কম কি না দেখুন।');
    }
}
