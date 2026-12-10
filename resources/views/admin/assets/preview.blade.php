@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'View · '.$asset->zid)

@section('actions')
    <a href="{{ route('admin.assets.index') }}" class="btn-secondary">Back to assets</a>
@endsection

@section('content')
<div class="panel mb-4 p-5 sm:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="section-title">{{ $asset->zid }}</h2>
            <p class="mt-1 text-sm text-ink-soft">{{ $asset->filename }} · {{ $asset->humanSize() }} · {{ $asset->sourceLabel() }} · v{{ $asset->version }}</p>
        </div>
        <span class="badge {{ $asset->sourceLabel() === 'CDN' ? 'badge-ok' : 'badge-muted' }}">{{ $asset->sourceLabel() }}</span>
    </div>
</div>

@include('partials.anatomy_viewer', [
    'src' => $assetUrl,
    'cameraView' => 'ANT',
    'heightClass' => 'min-h-[480px] aspect-video',
    'emptyText' => 'No URL for this asset.',
])

<p class="mt-3 break-all text-xs text-ink-soft">{{ $assetUrl }}</p>
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
@endpush
