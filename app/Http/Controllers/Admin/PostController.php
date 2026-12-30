<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\HomeController;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        return view('admin.posts', ['posts' => Post::orderByRaw('published_at is null desc')->latest('published_at')->latest('id')->paginate(30)]);
    }

    public function form(?Post $post = null): View
    {
        return view('admin.post-form', ['post' => $post ?? new Post(['picture' => array_key_first(self::photos())]), 'photos' => self::photos()]);
    }

    public function save(Request $request, ?Post $post = null): RedirectResponse
    {
        $post ??= new Post;
        $request->merge(['slug' => Str::limit(Str::slug($request->string('slug')->trim()->value() ?: $request->string('title')->value()), 150, '')]);
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'slug' => ['required', Rule::unique('posts')->ignore($post->id)],
            'description' => 'required|string|max:300',
            'body' => 'required|string|max:100000',
            'photo' => ['nullable', Rule::in(array_keys(self::photos()))],
            'upload' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
        ], [
            'slug.required' => 'লিংকের জন্য ইংরেজি অক্ষরে কিছু লিখুন।',
            'slug.unique' => 'এই লিংকে আরেকটা পোস্ট আছে। অন্য লিংক দিন।',
            'upload.*' => 'ছবিটা নেওয়া যায়নি। JPG, PNG বা WEBP ছবি দিন, সর্বোচ্চ ৪ MB।',
        ]);

        $oldUpload = $post->upload();
        $post->fill($request->only('title', 'slug', 'description', 'body'));
        $post->published_at = $data['status'] === 'draft' ? null : ($data['published_at'] ?? $post->published_at ?? now());
        if ($request->hasFile('upload')) {
            $post->picture = Post::UPLOADS.$request->file('upload')->store('', 'blog');
        } else {
            $post->picture = $data['photo'] ?? $post->picture ?? array_key_first(self::photos());
        }
        $post->save();
        if ($oldUpload && $oldUpload !== $post->upload()) {
            Storage::disk('blog')->delete($oldUpload);
        }

        return redirect()->route('admin.posts')->with('ok', match (true) {
            $post->isPublished() => "\"{$post->title}\" ওয়েবসাইটে প্রকাশ হয়েছে।",
            $post->published_at !== null => "\"{$post->title}\" {$post->published_at->format('d M Y, h:i A')}-এ নিজে থেকে প্রকাশ হবে।",
            default => "\"{$post->title}\" খসড়া হিসেবে সেভ হয়েছে।",
        });
    }

    public function delete(Post $post): RedirectResponse
    {
        $post->delete();
        if ($post->upload()) {
            Storage::disk('blog')->delete($post->upload());
        }

        return redirect()->route('admin.posts')->with('ok', 'পোস্ট মুছে ফেলা হয়েছে।');
    }

    /** @return array<string, string> the website's own photos, path in public/images => name */
    private static function photos(): array
    {
        return collect(HomeController::SERVICES)->mapWithKeys(fn (array $service, string $slug): array => ["services/{$slug}.jpg" => $service['title']])->all();
    }
}
