@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'View · '.$asset->zid)

@section('actions')
    <a href="{{ route('admin.assets.index') }}" class="btn-secondary">Back to assets</a>
@endsection

@section('content')
@php
    $source = $asset->sourceLabel();
    $sourceBadge = $source === 'CDN' ? 'badge-ok' : ($source === 'Local' ? 'badge-muted' : 'badge-warn');
@endphp

<div class="asset-studio" id="asset-studio" data-src="{{ $assetUrl }}">
    <div class="asset-studio-stage">
        @include('partials.anatomy_viewer', [
            'src' => $assetUrl,
            'cameraView' => 'ANT',
            'size' => 'stage',
            'showMeta' => false,
            'emptyText' => 'No URL for this asset.',
        ])

        <div class="asset-studio-overlay" aria-hidden="true">
            <div class="asset-studio-chip">3D preview</div>
            <div class="asset-studio-status" id="asset-studio-status">Loading model…</div>
        </div>
    </div>

    <div class="asset-studio-bar">
        <div class="asset-studio-identity">
            <h2 class="asset-studio-title">{{ $asset->zid }}</h2>
            <p class="asset-studio-meta">{{ $asset->filename }}</p>
        </div>

        <div class="asset-studio-stats">
            <div class="asset-studio-stat">
                <span class="asset-studio-stat-label">Size</span>
                <span class="asset-studio-stat-value">{{ $asset->humanSize() }}</span>
            </div>
            <div class="asset-studio-stat">
                <span class="asset-studio-stat-label">Version</span>
                <span class="asset-studio-stat-value">{{ $asset->version }}</span>
            </div>
            <div class="asset-studio-stat">
                <span class="asset-studio-stat-label">Source</span>
                <span class="badge {{ $sourceBadge }}">{{ $source }}</span>
            </div>
        </div>

        <div class="asset-studio-controls" role="group" aria-label="Camera views">
            <button type="button" class="asset-studio-cam is-active" data-orbit="25deg 70deg 2.4m" data-label="Anterior">Ant</button>
            <button type="button" class="asset-studio-cam" data-orbit="90deg 75deg 2.4m" data-label="Lateral">Lat</button>
            <button type="button" class="asset-studio-cam" data-orbit="180deg 75deg 2.4m" data-label="Posterior">Post</button>
            <button type="button" class="asset-studio-cam" data-orbit="0deg 35deg 2.4m" data-label="Superior">Sup</button>
            <button type="button" class="asset-studio-cam" data-orbit="0deg 110deg 2.4m" data-label="Inferior">Inf</button>
        </div>

        <div class="asset-studio-actions">
            <button type="button" class="btn-secondary btn-sm" id="asset-studio-reset">Reset view</button>
            <button type="button" class="btn-ghost btn-sm" id="asset-studio-copy" data-url="{{ $assetUrl }}">Copy URL</button>
            <a class="btn-ghost btn-sm" href="{{ $assetUrl }}" target="_blank" rel="noopener">Open file</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
<script>
(() => {
    const root = document.getElementById('asset-studio');
    if (!root) return;

    const viewer = root.querySelector('model-viewer');
    const status = document.getElementById('asset-studio-status');
    const cams = [...root.querySelectorAll('.asset-studio-cam')];
    const resetBtn = document.getElementById('asset-studio-reset');
    const copyBtn = document.getElementById('asset-studio-copy');
    const defaultOrbit = '25deg 70deg 2.4m';

    function setStatus(text, tone = '') {
        if (!status) return;
        status.textContent = text;
        status.dataset.tone = tone;
    }

    function setOrbit(orbit, button = null) {
        if (!viewer) return;
        viewer.setAttribute('camera-orbit', orbit);
        viewer.cameraOrbit = orbit;
        cams.forEach((btn) => btn.classList.toggle('is-active', btn === button));
    }

    cams.forEach((btn) => {
        btn.addEventListener('click', () => setOrbit(btn.dataset.orbit, btn));
    });

    resetBtn?.addEventListener('click', () => {
        setOrbit(defaultOrbit, cams[0] || null);
        if (viewer?.resetTurntableRotation) {
            viewer.resetTurntableRotation();
        }
        setStatus('View reset', 'ok');
    });

    copyBtn?.addEventListener('click', async () => {
        const url = copyBtn.dataset.url || '';
        try {
            await navigator.clipboard.writeText(url);
            setStatus('URL copied', 'ok');
        } catch {
            setStatus('Could not copy URL', 'bad');
        }
    });

    if (!viewer) {
        setStatus('Viewer unavailable', 'bad');
        return;
    }

    viewer.addEventListener('load', () => setStatus('Ready · drag to rotate', 'ok'));
    viewer.addEventListener('error', () => setStatus('Failed to load model', 'bad'));

    if (viewer.loaded) {
        setStatus('Ready · drag to rotate', 'ok');
    }
})();
</script>
@endpush
