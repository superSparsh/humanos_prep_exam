{{--
  Reusable model-viewer block.
  @var string|null $src
  @var string $cameraView
  @var string $size  sm|md|lg|stage
  @var string|null $emptyText
  @var string|null $targetZid
  @var bool|null $allowRotate
  @var bool $showMeta
--}}
@php
    $src = $src ?? null;
    $cameraView = $cameraView ?? 'ANT';
    $size = $size ?? 'md';
    $emptyText = $emptyText ?? 'Model not available.';
    $targetZid = $targetZid ?? null;
    $hasRotateMeta = array_key_exists('allowRotate', get_defined_vars());
    $allowRotate = $hasRotateMeta ? (bool) $allowRotate : null;
    $showMeta = $showMeta ?? ($targetZid || $hasRotateMeta);
    $showHint = $showHint ?? true;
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
    $cameraLabel = strtoupper(trim((string) $cameraView)) ?: 'ANT';
    $contextPacks = $contextPacks ?? null;
    $highlightColour = $highlightColour ?? '#E85D04';
    $useContext = is_array($contextPacks) && !empty($contextPacks['pack_skeleton']) && filled($targetZid);
@endphp
<div class="anatomy-viewer-block">
    <div class="anatomy-viewer {{ $sizeClass }}">
        @if($useContext)
            <div
                class="anatomy-context-host"
                data-anatomy-context
                data-target-zid="{{ $targetZid }}"
                data-camera-view="{{ $cameraView }}"
                data-highlight="{{ $highlightColour }}"
                data-allow-rotate="{{ ($allowRotate ?? true) ? '1' : '0' }}"
                data-src="{{ $src }}"
                data-packs='@json($contextPacks)'
                style="width:100%;height:100%;min-height:280px;"
            ></div>
            @if($showHint)
                <div class="anatomy-viewer-hint">
                    <span>Drag to rotate</span>
                    <span class="anatomy-viewer-hint-dot" aria-hidden="true"></span>
                    <span>Move to shift</span>
                    <span class="anatomy-viewer-hint-dot" aria-hidden="true"></span>
                    <span>Scroll to zoom</span>
                </div>
            @endif
        @elseif($src)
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
            @if($showHint)
                <div class="anatomy-viewer-hint">
                    <span>Drag to rotate</span>
                    <span class="anatomy-viewer-hint-dot" aria-hidden="true"></span>
                    <span>Move to shift</span>
                    <span class="anatomy-viewer-hint-dot" aria-hidden="true"></span>
                    <span>Scroll to zoom</span>
                </div>
            @endif
        @else
            <div class="anatomy-viewer-empty">
                {{ $emptyText }}
            </div>
        @endif
    </div>

    @if($showMeta)
        <div class="anatomy-viewer-meta">
            @if($targetZid)
                <div class="anatomy-viewer-meta-item">
                    <span class="anatomy-viewer-meta-label">Target</span>
                    <span class="anatomy-viewer-meta-value" title="{{ $targetZid }}">{{ $targetZid }}</span>
                </div>
            @endif
            <div class="anatomy-viewer-meta-item">
                <span class="anatomy-viewer-meta-label">Camera</span>
                <span class="anatomy-viewer-meta-value">{{ $cameraLabel }}</span>
            </div>
            @if($hasRotateMeta)
                <div class="anatomy-viewer-meta-item">
                    <span class="anatomy-viewer-meta-label">Rotate</span>
                    <span class="anatomy-viewer-meta-value {{ $allowRotate ? 'is-on' : 'is-off' }}">
                        {{ $allowRotate ? 'On' : 'Off' }}
                    </span>
                </div>
            @endif
            @if($src)
                <div class="anatomy-viewer-meta-item anatomy-viewer-meta-item--hint">
                    <span class="anatomy-viewer-meta-label">Controls</span>
                    <span class="anatomy-viewer-meta-value">Drag · Zoom</span>
                </div>
            @endif
        </div>
    @endif
</div>
