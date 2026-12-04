<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

#[Fillable([
    'quiz_id', 'created_by', 'token', 'label', 'expires_at',
    'used_at', 'used_by', 'quiz_attempt_id', 'is_active',
])]
class ExamInvite extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function makeToken(): string
    {
        return Str::lower(Str::random(40));
    }

    public function isUsable(): bool
    {
        if (! $this->is_active || $this->used_at !== null) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return $this->quiz?->isAvailable() ?? false;
    }

    /**
     * URL-safe encrypted payload for public exam links.
     */
    public function encryptedToken(): string
    {
        return self::encryptForUrl($this->token);
    }

    public function publicUrl(): string
    {
        return route('exam.invite.show', $this->encryptedToken());
    }

    public function startUrl(): string
    {
        return route('exam.invite.start', $this->encryptedToken());
    }

    /**
     * Resolve an invite from an encrypted (or legacy plain) URL token.
     */
    public static function findByUrlTokenOrFail(string $payload): self
    {
        try {
            $token = self::decryptFromUrl($payload);
        } catch (DecryptException) {
            $token = $payload;
        }

        return self::query()->where('token', $token)->firstOrFail();
    }

    public static function encryptForUrl(string $value): string
    {
        return rtrim(strtr(Crypt::encryptString($value), '+/', '-_'), '=');
    }

    public static function decryptFromUrl(string $payload): string
    {
        $base64 = strtr($payload, '-_', '+/');
        $padding = strlen($base64) % 4;

        if ($padding > 0) {
            $base64 .= str_repeat('=', 4 - $padding);
        }

        return Crypt::decryptString($base64);
    }
}
