<?php

namespace App\Models;

use App\Support\Settings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

#[Fillable([
    'zid', 'filename', 'path', 'remote_url', 'file_size', 'version', 'mime', 'uploaded_by',
])]
class AnatomyAsset extends Model
{
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isRemote(): bool
    {
        return filled($this->remote_url)
            || (blank($this->path) && filled(Settings::get('assets_cdn_base_url')));
    }

    public function isLocal(): bool
    {
        return filled($this->path) && blank($this->remote_url);
    }

    /**
     * Prefer explicit remote URL, then local signed download, then CDN base + filename.
     */
    public function publicUrl(?\DateTimeInterface $expiresAt = null): string
    {
        if (filled($this->remote_url)) {
            return $this->remote_url;
        }

        if ($this->isLocal()) {
            return URL::temporarySignedRoute(
                'api.assets.download',
                $expiresAt ?? now()->addHours(6),
                ['asset' => $this->id]
            );
        }

        $base = rtrim((string) Settings::get('assets_cdn_base_url', ''), '/');

        if ($base !== '' && filled($this->filename)) {
            return $base.'/'.ltrim($this->filename, '/');
        }

        return URL::temporarySignedRoute(
            'api.assets.download',
            $expiresAt ?? now()->addHours(6),
            ['asset' => $this->id]
        );
    }

    public function sourceLabel(): string
    {
        if (filled($this->remote_url) || (blank($this->path) && filled(Settings::get('assets_cdn_base_url')))) {
            return 'CDN';
        }

        return $this->isLocal() ? 'Local' : 'Unset';
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 1).' '.$units[$i];
    }
}
