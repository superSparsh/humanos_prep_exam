{{--
  Reusable model-viewer block.
  @var string|null $src
  @var string $cameraView
  @var string $heightClass  e.g. h-72 / min-h-[320px]
  @var string|null $emptyText
--}}
@php
    $src = $src ?? null;
    $cameraView = $cameraView ?? 'ANT';
    $heightClass = $heightClass ?? 'min-h-[320px]';
    $emptyText = $emptyText ?? 'Model not available.';
    $orbit = match (true) {
        str_contains(strtolower($cameraView), 'lat') || str_contains(strtolower($cameraView), 'side') => '90deg 75deg 2.4m',
        str_contains(strtolower($cameraView), 'post') || str_contains(strtolower($cameraView), 'back') => '180deg 75deg 2.4m',
        str_contains(strtolower($cameraView), 'inf') || str_contains(strtolower($cameraView), 'bottom') => '0deg 110deg 2.4m',
        str_contains(strtolower($cameraView), 'sup') || str_contains(strtolower($cameraView), 'top') => '0deg 35deg 2.4m',
        default => '25deg 70deg 2.4m',
    };
@endphp
<div class="relative overflow-hidden rounded-xl border border-line {{ $heightClass }}"
     style="background: radial-gradient(ellipse 60% 50% at 50% 40%, rgba(26,127,114,0.1), transparent 70%), linear-gradient(180deg,#132433 0%,#0d1822 100%);">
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
            style="width:100%;height:100%;min-height:inherit;display:block;"
        ></model-viewer>
        <div class="pointer-events-none absolute bottom-2.5 left-3 rounded-md bg-[rgba(15,28,40,0.55)] px-2 py-1 text-[0.6875rem] font-medium text-[#c5d2de]">
            Drag to rotate · Scroll to zoom
        </div>
    @else
        <div class="flex h-full min-h-[inherit] items-center justify-center px-4 text-center text-sm text-[#c5d2de]">
            {{ $emptyText }}
        </div>
    @endif
</div>
