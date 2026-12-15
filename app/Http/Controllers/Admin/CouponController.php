<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons', ['coupons' => Coupon::latest()->get()]);
    }

    public function form(?Coupon $coupon = null): View
    {
        return view('admin.coupon-form', ['coupon' => $coupon ?? new Coupon(['type' => 'percent', 'applies_to' => 'all', 'active' => true])]);
    }

    public function save(Request $request, ?Coupon $coupon = null): RedirectResponse
    {
        $coupon ??= new Coupon;
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons')->ignore($coupon->id)],
            'type' => 'required|in:percent,fixed',
            'value' => ['required', 'numeric', 'min:0.01', $request->input('type') === 'percent' ? 'max:100' : 'max:10000000'],
            'applies_to' => 'required|in:all,hosting,domain',
            'max_uses' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
        ], ['code.regex' => 'কোডে শুধু ইংরেজি অক্ষর, সংখ্যা, - আর _ চলবে।']);
        $data['max_uses'] ??= null;
        $data['expires_at'] ??= null;
        $data['recurring'] = $request->boolean('recurring');
        $data['active'] = $request->boolean('active');
        $coupon->fill($data)->save();

        return redirect()->route('admin.coupons')->with('ok', "কুপন {$coupon->code} সেভ হয়েছে।");
    }

    public function delete(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('admin.coupons')->with('ok', 'কুপন মুছে ফেলা হয়েছে।');
    }
}
