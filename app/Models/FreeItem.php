<?php

namespace App\Models;

use Database\Factories\FreeItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * A free service or a file to download, on the Free page of the public website.
 */
class FreeItem extends Model
{
    /** @use HasFactory<FreeItemFactory> */
    use HasFactory;

    public const SERVICE = 'service';

    public const DOWNLOAD = 'download';

    /** The folder on the "local" disk. It is not public: files go out through a route, always as a download. */
    public const FOLDER = 'free';

    public const EXTENSIONS = ['pdf', 'zip', 'rar', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'webp', 'psd', 'ai', 'eps', 'mp3', 'mp4'];

    protected $fillable = ['type', 'title', 'description', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'file_size' => 'integer'];
    }

    /** For example "PDF, 1.2 MB". */
    public function fileLabel(): string
    {
        return Str::upper(pathinfo((string) $this->file_name, PATHINFO_EXTENSION)).', '.Number::fileSize((int) $this->file_size, maxPrecision: 1);
    }
}
