<?php

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A blog post on the public website. Without "published_at" it is a draft, and with a later time it waits until then.
 */
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    /** The folder in public/images that holds the uploaded pictures. */
    public const UPLOADS = 'blog/';

    protected $fillable = ['title', 'slug', 'description', 'picture', 'body', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** @param  Builder<Post>  $query */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && ! $this->published_at->isFuture();
    }

    /** The body as HTML. HTML typed into the body is shown as text, and the page's only h1 is the title. */
    public function html(): string
    {
        $html = Str::markdown($this->body, ['html_input' => 'escape', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => "<br>\n"]]);

        return preg_replace('#<(/?)h1>#', '<$1h2>', $html);
    }

    /** The file name of an uploaded picture, or null for one of the website's own photos. */
    public function upload(): ?string
    {
        return Str::startsWith($this->picture, self::UPLOADS) ? Str::after($this->picture, self::UPLOADS) : null;
    }
}
