<?php

namespace App\Http\Controllers;

use App\Models\FreeItem;
use App\Services\FreeContent;
use App\Services\WebsiteSeo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The Free menu of the public website. The tools run in the visitor's browser: nothing typed there reaches the server. */
class FreeController extends Controller
{
    public function index(): View
    {
        $items = FreeItem::where('active', true)->latest('id')->get()->groupBy('type');

        return view('free', [
            'front' => true,
            'seo' => WebsiteSeo::forFree(),
            'tools' => FreeContent::TOOLS,
            'services' => $items->get(FreeItem::SERVICE, []),
            'downloads' => $items->get(FreeItem::DOWNLOAD, []),
        ]);
    }

    public function download(FreeItem $item): StreamedResponse
    {
        abort_unless($item->active && $item->file && Storage::disk('local')->exists($item->file), 404);

        return Storage::disk('local')->download($item->file, $item->file_name);
    }

    public function show(string $tool): View
    {
        return view('free-tool', [
            'front' => true,
            'seo' => WebsiteSeo::forFreeTool($tool),
            'slug' => $tool,
            'tool' => FreeContent::TOOLS[$tool],
            'others' => array_diff_key(FreeContent::TOOLS, [$tool => true]),
        ]);
    }
}
