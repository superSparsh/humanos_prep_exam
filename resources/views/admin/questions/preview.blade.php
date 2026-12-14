@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'Preview · '.$question->question_id)

@section('actions')
    <a href="{{ route('admin.questions.edit', $question) }}" class="btn-secondary">Edit</a>
    <a href="{{ route('admin.questions.index') }}" class="btn-ghost">All questions</a>
@endsection

@section('content')
@php
    $camera = strtoupper(trim((string) ($question->camera_view ?: 'ANT')));
    $metaBits = array_values(array_filter([
        $question->target_zid ? 'Target '.$question->target_zid : null,
        $camera,
        $question->allow_rotate ? 'Rotate on' : 'Rotate off',
    ]));
@endphp

<div class="preview-shell">
    <div class="preview-shell-media">
        @include('partials.anatomy_viewer', [
            'src' => $modelUrl ?: ($contextPacks['pack_skeleton'] ?? null),
            'cameraView' => $question->camera_view ?: 'ANT',
            'size' => 'lg',
            'showMeta' => false,
            'showHint' => true,
            'targetZid' => $question->target_zid,
            'contextPacks' => $contextPacks ?? null,
            'highlightColour' => $highlightColour ?? '#E85D04',
            'allowRotate' => (bool) $question->allow_rotate,
            'emptyText' => $question->target_zid
                ? 'Asset not registered for '.$question->target_zid
                : 'No target structure on this question.',
        ])
        @if($metaBits)
            <p class="preview-media-meta">{{ implode(' · ', $metaBits) }}</p>
        @endif
    </div>

    <div class="preview-shell-copy">
        <div class="preview-kicker">{{ $question->question_id }} · v{{ $question->version }}</div>
        <h2 class="preview-stem">{{ $question->stem }}</h2>

        <div class="preview-options">
            @foreach($question->optionsMap() as $letter => $text)
                <div class="preview-option {{ $letter === $question->correct_option ? 'is-correct' : '' }}">
                    <span class="preview-option-letter">{{ $letter }}</span>
                    <span class="preview-option-text">{{ $text }}</span>
                    @if($letter === $question->correct_option)
                        <span class="preview-option-tag">Correct</span>
                    @endif
                </div>
            @endforeach
        </div>

        @if($question->key_point)
            <div class="preview-note">
                <div class="preview-note-label">Key point</div>
                <p>{{ $question->key_point }}</p>
            </div>
        @endif

        @php
            $rationales = collect(['A','B','C','D'])
                ->mapWithKeys(fn ($letter) => [$letter => $question->rationaleFor($letter)])
                ->filter();
        @endphp
        @if($rationales->isNotEmpty())
            <div class="preview-note">
                <div class="preview-note-label">Rationales</div>
                <ul class="preview-rationale-list">
                    @foreach($rationales as $letter => $text)
                        <li><strong>{{ $letter }}.</strong> {{ $text }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
<script type="module" src="/js/anatomy-context-viewer.js?v={{ filemtime(public_path('js/anatomy-context-viewer.js')) }}"></script>
@endpush
