@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'Preview · '.$question->question_id)

@section('actions')
    <a href="{{ route('admin.questions.edit', $question) }}" class="btn-secondary">Edit</a>
    <a href="{{ route('admin.questions.index') }}" class="btn-ghost">All questions</a>
@endsection

@section('content')
<div class="preview-split">
    <div class="preview-split-media">
        @include('partials.anatomy_viewer', [
            'src' => $modelUrl,
            'cameraView' => $question->camera_view ?: 'ANT',
            'size' => 'lg',
            'targetZid' => $question->target_zid,
            'allowRotate' => (bool) $question->allow_rotate,
            'emptyText' => $question->target_zid
                ? 'Asset not registered for '.$question->target_zid
                : 'No target structure on this question.',
        ])
    </div>

    <div class="panel p-5 sm:p-6">
        <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">{{ $question->question_id }} · v{{ $question->version }}</div>
        <h2 class="mt-2 section-title leading-snug">{{ $question->stem }}</h2>
        <div class="mt-5 space-y-2">
            @foreach($question->optionsMap() as $letter => $text)
                <div class="rounded-xl border px-3 py-2.5 text-sm {{ $letter === $question->correct_option ? 'border-accent bg-accent-soft' : 'border-line bg-white' }}">
                    <span class="font-semibold">{{ $letter }}.</span> {{ $text }}
                    @if($letter === $question->correct_option)
                        <span class="ml-2 text-xs font-semibold text-accent">Correct</span>
                    @endif
                </div>
            @endforeach
        </div>
        @if($question->key_point)
            <p class="mt-4 text-sm text-ink-soft"><strong class="text-ink">Key point:</strong> {{ $question->key_point }}</p>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
@endpush
