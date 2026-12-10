@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', '3D Assets')

@section('content')
<div class="asset-library">
    <div class="asset-library-hero">
        <div class="min-w-0 flex-1">
            <h2 class="section-title">3D model library</h2>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-ink-soft">
                Register models once, then preview and reuse them across questions and quizzes.
                Prefer CDN for large production packs.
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

        <div class="asset-library-counts" aria-label="Library coverage">
            <div class="asset-library-count">
                <strong>{{ $questionZidCount }}</strong>
                <span>In questions</span>
            </div>
            <div class="asset-library-count">
                <strong>{{ $registeredCount }}</strong>
                <span>Registered</span>
            </div>
            <div class="asset-library-count {{ $missingCount > 0 ? 'is-warn' : 'is-ok' }}">
                <strong>{{ $missingCount }}</strong>
                <span>Missing</span>
            </div>
        </div>
    </div>

    <div class="asset-library-toolbar">
        <form class="filter-bar asset-library-search" method="GET">
            <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search z-ID or filename">
            <button class="btn-secondary">Search</button>
        </form>

        <form method="POST" action="{{ route('admin.assets.sync') }}" class="asset-library-sync">
            @csrf
            <label class="flex items-center gap-2 text-sm text-ink-soft">
                <input type="checkbox" name="probe_sizes" value="1">
                Probe sizes
            </label>
            <button class="btn-primary" @disabled(! $cdnBase)>Sync missing</button>
        </form>
    </div>

    <div class="asset-library-grid">
        @forelse($assets as $asset)
            @php
                $source = $asset->sourceLabel();
                $sourceClass = $source === 'CDN' ? 'badge-ok' : ($source === 'Local' ? 'badge-muted' : 'badge-warn');
            @endphp
            <article class="asset-card">
                <div class="asset-card-top">
                    <div class="min-w-0">
                        <h3 class="asset-card-title">{{ $asset->zid }}</h3>
                        <p class="asset-card-file">{{ $asset->filename }}</p>
                    </div>
                    <span class="badge {{ $sourceClass }}">{{ $source }}</span>
                </div>

                <div class="asset-card-meta">
                    <div>
                        <span class="asset-card-label">Size</span>
                        <strong>{{ $asset->humanSize() }}</strong>
                    </div>
                    <div>
                        <span class="asset-card-label">Version</span>
                        <strong>{{ $asset->version }}</strong>
                    </div>
                </div>

                <div class="asset-card-actions">
                    <a class="btn-primary btn-sm" href="{{ route('admin.assets.preview', $asset) }}">View 3D</a>
                    <a class="btn-ghost btn-sm" href="{{ $asset->publicUrl() }}" target="_blank" rel="noopener">Open file</a>
                    <form method="POST" action="{{ route('admin.assets.destroy', $asset) }}" onsubmit="return confirm('Delete asset metadata?')">
                        @csrf @method('DELETE')
                        <button class="btn-danger-soft btn-sm">Delete</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="asset-library-empty panel p-8 text-ink-soft">
                No assets registered yet. Add CDN filenames below or upload a local file for development.
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $assets->links() }}</div>

    <div class="asset-library-forms mt-8 grid gap-6 lg:grid-cols-2">
        <div class="panel p-5 sm:p-6">
            <h2 class="section-title">Register remote assets</h2>
            <p class="mt-1 text-sm text-ink-soft">
                One filename or full URL per line. With a CDN base set, URL becomes <code>{base}/{filename}</code>.
            </p>
            <form method="POST" action="{{ route('admin.assets.remote') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label class="label">Filenames or URLs</label>
                    <textarea class="textarea min-h-36" name="filenames" placeholder="z0171_Humerus_right.glb&#10;z0172_Radius_right.glb" required>{{ old('filenames') }}</textarea>
                </div>
                <div>
                    <label class="label">Override URL (optional)</label>
                    <input class="input" type="url" name="remote_url" value="{{ old('remote_url') }}" placeholder="https://cdn.example.com/anatomy/file.glb">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">File size bytes</label>
                        <input class="input" type="number" name="file_size" min="0" value="{{ old('file_size', 0) }}">
                    </div>
                    <div>
                        <label class="label">Version</label>
                        <input class="input" name="version" value="{{ old('version') }}" placeholder="Auto if empty">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-ink-soft">
                    <input type="checkbox" name="probe_sizes" value="1">
                    Probe CDN sizes when size is empty
                </label>
                <button class="btn-primary">Register on CDN</button>
            </form>
        </div>

        <div class="panel p-5 sm:p-6">
            <h2 class="section-title">Local upload</h2>
            <p class="mt-1 text-sm text-ink-soft">
                Dev only. Stores files on this server — avoid for production packs.
            </p>
            <form method="POST" action="{{ route('admin.assets.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <input class="input" type="file" name="files[]" multiple accept=".glb,.gltf" required>
                <button class="btn-secondary">Upload locally</button>
            </form>
        </div>
    </div>
</div>
@endsection
