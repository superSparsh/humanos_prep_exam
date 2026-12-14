<?php

namespace App\Services;

use App\Models\AnatomyAsset;
use App\Models\Question;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AnatomyAssetService
{
    /**
     * @return array{created: int, updated: int, assets: list<AnatomyAsset>}
     */
    public function registerRemoteLines(
        string $rawLines,
        User $actor,
        ?string $overrideUrl = null,
        ?int $fileSize = null,
        ?string $version = null,
        bool $probeSizes = false,
    ): array {
        $cdnBase = rtrim((string) Settings::get('assets_cdn_base_url', ''), '/');
        $lines = preg_split('/\r\n|\r|\n/', $rawLines) ?: [];
        $created = 0;
        $updated = 0;
        $assets = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $filename = basename((string) (parse_url($line, PHP_URL_PATH) ?: $line));
            if (! Str::endsWith(Str::lower($filename), ['.glb', '.gltf'])) {
                throw ValidationException::withMessages([
                    'filenames' => "Invalid asset name: {$filename}. Use .glb / .gltf filenames.",
                ]);
            }

            $zid = Str::beforeLast($filename, '.');
            $explicitUrl = $overrideUrl;

            if (! $explicitUrl && Str::startsWith($line, ['http://', 'https://'])) {
                $explicitUrl = $line;
            }

            if (! $explicitUrl && $cdnBase === '') {
                throw ValidationException::withMessages([
                    'filenames' => 'Set Assets CDN base URL in System Settings, or paste a full remote URL.',
                ]);
            }

            $resolvedUrl = $explicitUrl ?: ($cdnBase.'/'.ltrim($filename, '/'));
            $size = $fileSize ?? 0;

            if ($probeSizes && $size <= 0) {
                $size = $this->probeRemoteFileSize($resolvedUrl) ?? 0;
            }

            $existing = AnatomyAsset::query()->where('zid', $zid)->first();

            $asset = AnatomyAsset::query()->updateOrCreate(
                ['zid' => $zid],
                [
                    'filename' => $filename,
                    'path' => '',
                    'remote_url' => $explicitUrl,
                    'file_size' => $size > 0 ? $size : ($existing?->file_size ?? 0),
                    'version' => filled($version) ? $version : now()->format('YmdHis'),
                    'mime' => Str::endsWith(Str::lower($filename), '.gltf') ? 'model/gltf+json' : 'model/gltf-binary',
                    'uploaded_by' => $actor->id,
                ]
            );

            if ($existing) {
                $updated++;
            } else {
                $created++;
            }

            $assets[] = $asset;
        }

        if ($created + $updated === 0) {
            throw ValidationException::withMessages([
                'filenames' => 'Add at least one filename or URL.',
            ]);
        }

        return compact('created', 'updated', 'assets');
    }

    /**
     * Register any question z-IDs that are missing from anatomy_assets, using the CDN base URL.
     *
     * @return array{created: int, skipped: int, missing_without_cdn: int}
     */
    public function syncMissingFromQuestions(User $actor, bool $probeSizes = false): array
    {
        $cdnBase = rtrim((string) Settings::get('assets_cdn_base_url', ''), '/');

        if ($cdnBase === '') {
            throw ValidationException::withMessages([
                'sync' => 'Set Assets CDN base URL in System Settings before syncing from questions.',
            ]);
        }

        $zids = $this->collectQuestionZids();
        $existing = AnatomyAsset::query()->whereIn('zid', $zids)->pluck('zid')->all();
        $missing = $zids->diff($existing)->values();

        $created = 0;

        foreach ($missing as $zid) {
            $filename = $zid.'.glb';
            $url = $cdnBase.'/'.$filename;
            $size = $probeSizes ? ($this->probeRemoteFileSize($url) ?? 0) : 0;

            AnatomyAsset::query()->create([
                'zid' => $zid,
                'filename' => $filename,
                'path' => '',
                'remote_url' => null,
                'file_size' => $size,
                'version' => now()->format('YmdHis'),
                'mime' => 'model/gltf-binary',
                'uploaded_by' => $actor->id,
            ]);
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => count($existing),
            'missing_without_cdn' => 0,
        ];
    }

    /**
     * @param  Collection<int, string>  $zids
     * @return array{
     *     cdn_base_url: string,
     *     pack_version: string,
     *     total_files: int,
     *     total_size: int|float,
     *     missing_zids: list<string>,
     *     files: list<array<string, mixed>>
     * }
     */
    /**
     * Full-body context packs used by the web viewer (skeleton + overlays).
     *
     * @return array<string, string>
     */
    public function contextPackFiles(): array
    {
        return [
            'pack_skeleton' => 'anatomy/pack_skeleton.glb',
            'pack_muscles' => 'anatomy/pack_muscles.glb',
            'pack_nerves' => 'anatomy/pack_nerves.glb',
        ];
    }

    public function ensureContextPacks(): void
    {
        $publicMode = $this->contextPacksUsePublicUrls();

        foreach ($this->contextPackFiles() as $zid => $path) {
            $filename = basename($path);
            $publicFile = $this->findPublicPackFile($filename);
            $privateExists = Storage::disk('local')->exists($path);

            if (! $publicMode && ! $publicFile && ! $privateExists) {
                continue;
            }

            if ($publicMode || $publicFile) {
                $size = $publicFile
                    ? (int) filesize($publicFile)
                    : ($privateExists ? (int) Storage::disk('local')->size($path) : 0);
                $remoteUrl = $this->publicAnatomyUrl($filename);
                $storedPath = $publicFile ? 'anatomy/'.$filename : ($privateExists ? $path : '');
                $version = 'context-1k-'.substr(sha1($filename.'|'.$size.'|public'), 0, 10);
                $existing = AnatomyAsset::query()->where('zid', $zid)->first();

                if ($existing
                    && $existing->remote_url === $remoteUrl
                    && (int) $existing->file_size === $size
                    && $existing->filename === $filename
                ) {
                    continue;
                }

                AnatomyAsset::query()->updateOrCreate(
                    ['zid' => $zid],
                    [
                        'filename' => $filename,
                        'path' => $storedPath,
                        'remote_url' => $remoteUrl,
                        'file_size' => $size,
                        'version' => $version,
                        'mime' => 'model/gltf-binary',
                    ]
                );

                continue;
            }

            $size = (int) Storage::disk('local')->size($path);
            $existing = AnatomyAsset::query()->where('zid', $zid)->first();
            $version = 'context-1k-'.substr(sha1($path.'|'.$size), 0, 10);

            if ($existing
                && $existing->path === $path
                && (int) $existing->file_size === $size
                && blank($existing->remote_url)
            ) {
                continue;
            }

            AnatomyAsset::query()->updateOrCreate(
                ['zid' => $zid],
                [
                    'filename' => $filename,
                    'path' => $path,
                    'remote_url' => null,
                    'file_size' => $size,
                    'version' => $version,
                    'mime' => 'model/gltf-binary',
                ]
            );
        }
    }

    private function contextPacksUsePublicUrls(): bool
    {
        if ($this->findPublicPackFile('pack_skeleton.glb')) {
            return true;
        }

        return AnatomyAsset::query()
            ->whereNotIn('zid', array_keys($this->contextPackFiles()))
            ->get()
            ->contains(fn (AnatomyAsset $asset) => $this->isSameSitePublicAnatomyUrl($asset->publicUrl()));
    }

    private function isSameSitePublicAnatomyUrl(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (! str_starts_with($path, '/anatomy/')) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $requestHost = request()?->getHost();

        return ! $host || ! $requestHost || strcasecmp((string) $host, (string) $requestHost) === 0;
    }

    private function findPublicPackFile(string $filename): ?string
    {
        $candidates = [
            public_path('anatomy/'.$filename),
            base_path('anatomy/'.$filename),
            storage_path('app/public/anatomy/'.$filename),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && filesize($candidate) > 0) {
                return $candidate;
            }
        }

        return null;
    }

    private function publicAnatomyUrl(string $filename): string
    {
        return '/anatomy/'.$filename;
    }

    public function contextPackManifest(?\DateTimeInterface $expiresAt = null): ?array
    {
        $this->ensureContextPacks();
        $assets = AnatomyAsset::query()
            ->whereIn('zid', array_keys($this->contextPackFiles()))
            ->get()
            ->keyBy('zid');

        if (! $assets->has('pack_skeleton')) {
            return null;
        }

        $expiresAt ??= now()->addHours(6);
        $files = collect(array_keys($this->contextPackFiles()))
            ->map(fn (string $zid) => $assets->get($zid))
            ->filter()
            ->map(function (AnatomyAsset $asset) use ($expiresAt) {
                return [
                    'zid' => $asset->zid,
                    'filename' => $asset->filename,
                    'size' => $asset->file_size,
                    'version' => $asset->version,
                    'source' => $asset->sourceLabel(),
                    'url' => $asset->publicUrl($expiresAt),
                ];
            })
            ->values();

        return [
            'files' => $files->all(),
            'urls' => $files->mapWithKeys(fn (array $file) => [$file['zid'] => $file['url']])->all(),
        ];
    }

    public function buildPackManifest(Collection $zids, ?\DateTimeInterface $expiresAt = null): array
    {
        $context = $this->contextPackManifest($expiresAt);
        if ($context !== null) {
            $files = collect($context['files']);
            $packVersion = sha1(
                $files->map(fn (array $file) => $file['zid'].':'.$file['version'].':'.$file['size'])->implode('|')
            );

            return [
                'cdn_base_url' => (string) Settings::get('assets_cdn_base_url', ''),
                'pack_version' => $packVersion,
                'total_files' => $files->count(),
                'total_size' => $files->sum('size'),
                'missing_zids' => [],
                'files' => $files->all(),
                'context' => true,
            ];
        }

        $assets = AnatomyAsset::query()->whereIn('zid', $zids)->get();
        $missing = $zids->diff($assets->pluck('zid'))->values();
        $expiresAt ??= now()->addHours(6);

        $files = $assets->map(function (AnatomyAsset $asset) use ($expiresAt) {
            return [
                'zid' => $asset->zid,
                'filename' => $asset->filename,
                'size' => $asset->file_size,
                'version' => $asset->version,
                'source' => $asset->sourceLabel(),
                'url' => $asset->publicUrl($expiresAt),
            ];
        })->values();

        $packVersion = sha1(
            $files->map(fn (array $file) => $file['zid'].':'.$file['version'].':'.$file['size'])->implode('|')
        );

        return [
            'cdn_base_url' => (string) Settings::get('assets_cdn_base_url', ''),
            'pack_version' => $packVersion,
            'total_files' => $files->count(),
            'total_size' => $files->sum('size'),
            'missing_zids' => $missing->all(),
            'files' => $files->all(),
        ];
    }

    /**
     * @return Collection<int, string>
     */
    public function collectQuestionZids(): Collection
    {
        return Question::query()
            ->get(['target_zid', 'visible_zids', 'related_zids'])
            ->flatMap(function (Question $question) {
                $related = $question->related_zids
                    ? preg_split('/[;,]/', $question->related_zids) ?: []
                    : [];

                return array_merge(
                    $question->visibleZidList(),
                    array_values(array_filter(array_map('trim', $related)))
                );
            })
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }

    public function probeRemoteFileSize(string $url): ?int
    {
        try {
            $response = Http::connectTimeout(3)
                ->timeout(8)
                ->withHeaders(['Accept' => '*/*'])
                ->head($url);

            if (! $response->successful()) {
                return null;
            }

            $length = $response->header('Content-Length');

            return is_numeric($length) ? (int) $length : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
