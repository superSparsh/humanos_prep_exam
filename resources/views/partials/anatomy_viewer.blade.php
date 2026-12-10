{{--
  Reusable model-viewer block.
  @var string|null $src
  @var string $cameraView
  @var string $size  sm|md|lg
  @var string|null $emptyText
--}}
@php
    $src = $src ?? null;
    $cameraView = $cameraView ?? 'ANT';
    $size = $size ?? 'md';
    $emptyText = $emptyText ?? 'Model not available.';
    $sizeClass = match ($size) {
        'sm' => 'anatomy-viewer--sm',
        'lg' => 'anatomy-viewer--lg',
        'stage' => 'anatomy-viewer--stage',
        default => 'anatomy-viewer--md',
    };
    $orbit = match (true) {
        str_contains(strtolower($cameraView), 'lat') || str_contains(strtolower($cameraView), 'side') => '90deg 75deg 2.4m',
        str_contains(strtolower($cameraView), 'post') || str_contains(strtolower($cameraView), 'back') => '180deg 75deg 2.4m',
        str_contains(strtolower($cameraView), 'inf') || str_contains(strtolower($cameraView), 'bottom') => '0deg 110deg 2.4m',
        str_contains(strtolower($cameraView), 'sup') || str_contains(strtolower($cameraView), 'top') => '0deg 35deg 2.4m',
        default => '25deg 70deg 2.4m',
    };
@endphp
<div class="anatomy-viewer {{ $sizeClass }}">
    @if($src)
        <model-viewer
            src="{{ $src }}"
            alt="Anatomy structure"
            camera-controls
            touch-action="pan-y"
            interaction-prompt="none"
            shadow-intensity="0.55"
            exposure="1.05"
            environment-image="neutral"
            camera-orbit="{{ $orbit }}"
        ></model-viewer>
        <div class="anatomy-viewer-hint">
            Drag to rotate · Scroll to zoom
        </div>
    @else
        <div class="anatomy-viewer-empty">
            {{ $emptyText }}
        </div>
    @endif
</div>
