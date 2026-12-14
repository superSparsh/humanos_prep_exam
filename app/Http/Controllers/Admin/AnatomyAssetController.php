<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnatomyAsset;
use App\Services\AnatomyAssetService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AnatomyAssetController extends Controller
{
    public function __construct(private AnatomyAssetService $assets) {}

    public function index(Request $request)
    {
        $assets = AnatomyAsset::query()
            ->when($request->q, function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('zid', 'like', $term)
                        ->orWhere('filename', 'like', $term);
                });
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $cdnBase = Settings::get('assets_cdn_base_url', '');
        $questionZids = $this->assets->collectQuestionZids();
        $questionZidCount = $questionZids->count();
        $registeredCount = AnatomyAsset::query()->count();
        $coveredCount = AnatomyAsset::query()->whereIn('zid', $questionZids)->count();
        $missingCount = max(0, $questionZidCount - $coveredCount);

        return view('admin.assets.index', compact(
            'assets',
            'cdnBase',
            'questionZidCount',
            'registeredCount',
            'missingCount',
        ));
    }

    public function storeRemote(Request $request)
    {
        $data = $request->validate([
            'filenames' => ['required', 'string'],
            'remote_url' => ['nullable', 'url', 'max:2048'],
            'file_size' => ['nullable', 'integer', 'min:0'],
            'version' => ['nullable', 'string', 'max:64'],
            'probe_sizes' => ['nullable', 'boolean'],
        ]);

        $result = $this->assets->registerRemoteLines(
            rawLines: $data['filenames'],
            actor: $request->user(),
            overrideUrl: $data['remote_url'] ?? null,
            fileSize: isset($data['file_size']) ? (int) $data['file_size'] : null,
            version: $data['version'] ?? null,
            probeSizes: (bool) ($data['probe_sizes'] ?? false),
        );

        $message = "Registered {$result['created']} new asset(s)";
        if ($result['updated'] > 0) {
            $message .= ", updated {$result['updated']}";
        }
        $message .= '. Files stay on your CDN - this app only stores metadata.';

        return back()->with('success', $message);
    }

    public function syncFromQuestions(Request $request)
    {
        $data = $request->validate([
            'probe_sizes' => ['nullable', 'boolean'],
        ]);

        $result = $this->assets->syncMissingFromQuestions(
            actor: $request->user(),
            probeSizes: (bool) ($data['probe_sizes'] ?? false),
        );

        return back()->with(
            'success',
            "Synced {$result['created']} missing z-ID(s) from questions ({$result['skipped']} already registered)."
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'files' => ['required', 'array'],
            'files.*' => ['file', 'max:102400'],
        ]);

        $count = 0;

        foreach ($request->file('files') as $file) {
            $original = $file->getClientOriginalName();
            $zid = Str::beforeLast($original, '.');
            $path = $file->storeAs('anatomy', $original, 'local');

            AnatomyAsset::query()->updateOrCreate(
                ['zid' => $zid],
                [
                    'filename' => $original,
                    'path' => $path,
                    'remote_url' => null,
                    'file_size' => $file->getSize(),
                    'version' => (string) now()->format('YmdHis'),
                    'mime' => $file->getMimeType() ?: 'model/gltf-binary',
                    'uploaded_by' => $request->user()->id,
                ]
            );
            $count++;
        }

        return back()->with('success', "Uploaded {$count} local asset(s). Prefer CDN registration for large production packs.");
    }

    public function preview(AnatomyAsset $asset)
    {
        $contextManifest = $this->assets->contextPackManifest();

        return view('admin.assets.preview', [
            'asset' => $asset,
            'assetUrl' => $asset->publicUrl(),
            'contextPacks' => $contextManifest['urls'] ?? null,
            'highlightColour' => (string) \App\Support\Settings::get('highlight_colour', '#E85D04'),
        ]);
    }

    public function destroy(AnatomyAsset $asset)
    {
        if ($asset->isLocal()) {
            Storage::disk('local')->delete($asset->path);
        }

        $asset->delete();

        return back()->with('success', 'Asset deleted.');
    }
}
