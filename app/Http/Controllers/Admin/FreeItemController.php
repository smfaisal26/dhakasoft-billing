<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FreeItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FreeItemController extends Controller
{
    public function index(): View
    {
        return view('admin.free-items', ['items' => FreeItem::latest('id')->get()->groupBy('type')]);
    }

    public function form(Request $request, ?FreeItem $item = null): View
    {
        $type = $request->query('type') === FreeItem::DOWNLOAD ? FreeItem::DOWNLOAD : FreeItem::SERVICE;

        return view('admin.free-item-form', ['item' => $item ?? new FreeItem(['type' => $type, 'active' => true]), 'maxMb' => self::maxMb()]);
    }

    public function save(Request $request, ?FreeItem $item = null): RedirectResponse
    {
        $item ??= new FreeItem;
        $request->validate([
            'type' => [$item->exists ? 'exclude' : 'required', Rule::in([FreeItem::SERVICE, FreeItem::DOWNLOAD])],
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
        ]);
        $item->fill([...$request->only('title', 'description'), 'active' => $request->boolean('active')]);
        $item->type ??= $request->input('type');

        $oldFile = null;
        if ($item->type === FreeItem::DOWNLOAD) {
            $request->validate(
                ['file' => [$item->file ? 'nullable' : 'required', 'file', 'extensions:'.implode(',', FreeItem::EXTENSIONS), 'max:'.self::maxMb() * 1024]],
                ['file.required' => 'একটা ফাইল দিন।', 'file.*' => 'ফাইলটা নেওয়া যায়নি। PDF, ZIP, Word, Excel, PowerPoint, ছবি, অডিও বা ভিডিও দিন, সর্বোচ্চ '.self::maxMb().' MB।'],
            );
            if ($file = $request->file('file')) {
                $oldFile = $item->file;
                $item->file = $file->storeAs(FreeItem::FOLDER, Str::random(40).'.'.Str::lower($file->getClientOriginalExtension()), 'local');
                abort_unless($item->file, 500, 'The file could not be saved.');
                $item->file_name = Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 150, '').'.'.Str::lower($file->getClientOriginalExtension());
                $item->file_size = $file->getSize();
            }
        }
        $item->save();
        if ($oldFile) {
            Storage::disk('local')->delete($oldFile);
        }

        return redirect()->route('admin.free')->with('ok', "\"{$item->title}\" সেভ হয়েছে। ".($item->active ? 'এখন ওয়েবসাইটের Free পেজে দেখা যাবে।' : 'ওয়েবসাইটে লুকানো আছে।'));
    }

    public function delete(FreeItem $item): RedirectResponse
    {
        $item->delete();
        if ($item->file) {
            Storage::disk('local')->delete($item->file);
        }

        return redirect()->route('admin.free')->with('ok', "\"{$item->title}\" মুছে ফেলা হয়েছে।");
    }

    /** The largest upload in MB: what the server's PHP allows, up to 50. */
    private static function maxMb(): int
    {
        return max(1, (int) min(50, UploadedFile::getMaxFilesize() / 1024 / 1024));
    }
}
