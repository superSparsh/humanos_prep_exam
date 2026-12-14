@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', '3D Assets')

@section('content')
<div class="panel mb-6 p-5 sm:p-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div class="min-w-0 flex-1">
            <h2 class="section-title">On-demand CDN hosting</h2>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-ink-soft">
                Large <code>.glb</code> files stay on your CDN. This app stores metadata only.
                Mobile calls the pack manifest, shows download size, then caches files offline per topic/region.
            </p>
            <p class="mt-3 text-sm">
                CDN base:
                @if($cdnBase)
                    <code class="rounded bg-paper px-1.5 py-0.5 text-accent">{{ $cdnBase }}</code>
                @else
                    <span class="badge badge-warn">Not set</span>
                @endif
                ·
                <a class="font-semibold text-accent underline" href="{{ route('admin.settings.edit') }}">System Settings</a>
            </p>
        </div>

        <div class="flex shrink-0 items-stretch overflow-hidden rounded-lg border border-line bg-white lg:ml-4">
            <div class="flex w-[4.75rem] flex-col items-center justify-center px-2 py-2 text-center sm:w-[5.25rem]">
                <div class="text-base font-semibold tabular-nums leading-none tracking-tight">{{ $questionZidCount }}</div>
                <div class="mt-1 text-[0.625rem] font-medium leading-none text-ink-soft">z-IDs</div>
            </div>
            <div class="w-px self-stretch bg-line"></div>
            <div class="flex w-[4.75rem] flex-col items-center justify-center px-2 py-2 text-center sm:w-[5.25rem]">
                <div class="text-base font-semibold tabular-nums leading-none tracking-tight">{{ $registeredCount }}</div>
                <div class="mt-1 text-[0.625rem] font-medium leading-none text-ink-soft">Registered</div>
            </div>
            <div class="w-px self-stretch bg-line"></div>
            <div class="flex w-[4.75rem] flex-col items-center justify-center px-2 py-2 text-center sm:w-[5.25rem]">
                <div class="text-base font-semibold tabular-nums leading-none tracking-tight {{ $missingCount > 0 ? 'text-bad' : 'text-ok' }}">{{ $missingCount }}</div>
                <div class="mt-1 text-[0.625rem] font-medium leading-none text-ink-soft">Missing</div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.assets.sync') }}" class="mt-5 flex flex-wrap items-center gap-3">
        @csrf
        <label class="flex items-center gap-2 text-sm text-ink-soft">
            <input type="checkbox" name="probe_sizes" value="1">
            Probe CDN file sizes (HEAD)
        </label>
        <button class="btn-primary" @disabled(! $cdnBase)>Sync missing from questions</button>
        @unless($cdnBase)
            <span class="text-xs text-ink-soft">Set CDN base URL first.</span>
        @endunless
    </form>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    <div class="panel p-5 sm:p-6">
        <h2 class="section-title">Register remote assets</h2>
        <p class="mt-1 text-sm text-ink-soft">
            One filename or full URL per line, e.g. <code>z0171_Humerus_right.glb</code>.
            With a CDN base set, URL becomes <code>{base}/{filename}</code>.
        </p>
        <form method="POST" action="{{ route('admin.assets.remote') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label class="label">Filenames or URLs</label>
                <textarea class="textarea min-h-36" name="filenames" placeholder="z0171_Humerus_right.glb&#10;z0172_Radius_right.glb&#10;https://cdn.example.com/anatomy/z0200_Scapula.glb" required>{{ old('filenames') }}</textarea>
            </div>
            <div>
                <label class="label">Override URL (optional, single asset)</label>
                <input class="input" type="url" name="remote_url" value="{{ old('remote_url') }}" placeholder="https://cdn.example.com/anatomy/file.glb">
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">File size bytes (optional)</label>
                    <input class="input" type="number" name="file_size" min="0" value="{{ old('file_size', 0) }}">
                </div>
                <div>
                    <label class="label">Version (optional)</label>
                    <input class="input" name="version" value="{{ old('version') }}" placeholder="Auto if empty">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-ink-soft">
                <input type="checkbox" name="probe_sizes" value="1">
                Probe CDN sizes when size is empty
            </label>
            <button class="btn-primary w-full sm:w-auto">Register on CDN</button>
        </form>
    </div>

    <div class="panel p-5 sm:p-6">
        <h2 class="section-title">Local upload (dev only)</h2>
        <p class="mt-1 text-sm text-ink-soft">
            Stores files on this server. Avoid for production packs — they are large and fill disk quickly.
        </p>
        <form method="POST" action="{{ route('admin.assets.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <input class="input" type="file" name="files[]" multiple accept=".glb,.gltf" required>
            <button class="btn-secondary w-full sm:w-auto">Upload locally</button>
        </form>
    </div>
</div>

<div class="mt-6 min-w-0">
    <form class="filter-bar">
        <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search z-ID or filename">
        <button class="btn-secondary">Search</button>
    </form>
    <div class="table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>z-ID</th>
                <th>Source</th>
                <th>Size</th>
                <th>Version</th>
                <th>URL</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($assets as $asset)
                <tr>
                    <td>
                        <div class="font-semibold">{{ $asset->zid }}</div>
                        <div class="text-xs text-ink-soft">{{ $asset->filename }}</div>
                    </td>
                    <td>
                        <span class="badge {{ $asset->sourceLabel() === 'CDN' ? 'badge-ok' : 'badge-muted' }}">
                            {{ $asset->sourceLabel() }}
                        </span>
                    </td>
                    <td>{{ $asset->humanSize() }}</td>
                    <td>{{ $asset->version }}</td>
                    <td class="max-w-[220px]">
                        <a class="block truncate text-xs text-accent underline" href="{{ $asset->publicUrl() }}" target="_blank" rel="noopener">{{ $asset->publicUrl() }}</a>
                    </td>
                    <td>
                        <div class="row-actions">
                            <a class="btn-ghost btn-sm" href="{{ route('admin.assets.preview', $asset) }}">View 3D</a>
                            <form method="POST" action="{{ route('admin.assets.destroy', $asset) }}" onsubmit="return confirm('Delete asset metadata?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger-soft btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-ink-soft">No assets registered yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $assets->links() }}</div>
</div>
@endsection
