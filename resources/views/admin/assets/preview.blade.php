@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'View · '.$asset->zid)

@section('actions')
    <a href="{{ $assetUrl }}" class="btn-ghost" target="_blank" rel="noopener">Open file</a>
    <a href="{{ route('admin.assets.index') }}" class="btn-secondary">Back to assets</a>
@endsection

@section('content')
@php
    $source = $asset->sourceLabel();
    $sourceBadge = $source === 'CDN' ? 'badge-ok' : ($source === 'Local' ? 'badge-muted' : 'badge-warn');
@endphp

<div class="asset-preview">
    <div class="asset-preview-head">
        <div class="min-w-0">
            <h2 class="asset-preview-title">{{ $asset->zid }}</h2>
            <p class="asset-preview-sub">
                {{ $asset->filename }}
                <span aria-hidden="true">·</span>
                {{ $asset->humanSize() }}
                <span aria-hidden="true">·</span>
                v{{ $asset->version }}
            </p>
        </div>
        <span class="badge {{ $sourceBadge }}">{{ $source }}</span>
    </div>

    @include('partials.anatomy_viewer', [
        'src' => $assetUrl,
        'cameraView' => 'ANT',
        'size' => 'lg',
        'showMeta' => false,
        'showHint' => true,
        'targetZid' => $asset->zid,
        'contextPacks' => $contextPacks ?? null,
        'highlightColour' => $highlightColour ?? '#E85D04',
        'emptyText' => 'No URL for this asset.',
    ])
</div>
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
<script type="module" src="/js/anatomy-context-viewer.js?v={{ filemtime(public_path('js/anatomy-context-viewer.js')) }}"></script>
@endpush
