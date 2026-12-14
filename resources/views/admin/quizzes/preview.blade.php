@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'Preview · '.$quiz->title)

@section('actions')
    <a href="{{ route('admin.quizzes.edit', $quiz) }}" class="btn-secondary">Edit quiz</a>
    <a href="{{ route('admin.quizzes.index') }}" class="btn-ghost">All quizzes</a>
@endsection

@section('content')
<div class="quiz-preview-hero">
    <div class="min-w-0">
        <div class="preview-kicker">Quiz preview</div>
        <h2 class="quiz-preview-title">{{ $quiz->title }}</h2>
        <p class="quiz-preview-desc">{{ $quiz->description ?: 'No description added for this quiz.' }}</p>
    </div>

    <div class="quiz-preview-stats" aria-label="Quiz summary">
        <div class="quiz-preview-stat">
            <span class="quiz-preview-stat-label">Questions</span>
            <strong>{{ $questions->count() }}</strong>
        </div>
        {{-- Client: hide quiz duration (kept for later) --}}
        {{--
        <div class="quiz-preview-stat">
            <span class="quiz-preview-stat-label">Duration</span>
            <strong>{{ $quiz->duration_minutes }} min</strong>
        </div>
        --}}
        <div class="quiz-preview-stat">
            <span class="quiz-preview-stat-label">Pass mark</span>
            <strong>{{ $quiz->pass_mark }}%</strong>
        </div>
        <div class="quiz-preview-stat">
            <span class="quiz-preview-stat-label">Status</span>
            <strong class="{{ $quiz->is_published ? 'text-ok' : '' }}">{{ $quiz->is_published ? 'Published' : 'Draft' }}</strong>
        </div>
    </div>
</div>

@if(empty($questions) || $questions->isEmpty())
    <div class="panel p-8 text-ink-soft">No questions linked to this quiz.</div>
@else
    <div class="space-y-5">
        @foreach($questions as $i => $question)
            @php
                $zid = $question->target_zid;
                $file = collect($packManifest['files'] ?? [])->firstWhere('zid', $zid);
                $url = $file['url'] ?? ($contextPacks['pack_skeleton'] ?? null);
                $camera = strtoupper(trim((string) ($question->camera_view ?: 'ANT')));
                $metaBits = array_values(array_filter([
                    $zid ? 'Target '.$zid : null,
                    $camera,
                    $question->allow_rotate ? 'Rotate on' : 'Rotate off',
                ]));
            @endphp
            <article class="quiz-preview-card">
                <div class="preview-shell preview-shell--quiz">
                    <div class="preview-shell-media">
                        @include('partials.anatomy_viewer', [
                            'src' => $url,
                            'cameraView' => $question->camera_view ?: 'ANT',
                            'size' => 'md',
                            'showMeta' => false,
                            'showHint' => true,
                            'targetZid' => $zid,
                            'contextPacks' => $contextPacks ?? null,
                            'highlightColour' => $highlightColour ?? '#E85D04',
                            'allowRotate' => (bool) $question->allow_rotate,
                            'emptyText' => $zid ? 'Missing asset for this target.' : 'No 3D on this question',
                        ])
                        @if($metaBits)
                            <p class="preview-media-meta">{{ implode(' · ', $metaBits) }}</p>
                        @endif
                    </div>

                    <div class="preview-shell-copy">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge badge-ok">Q{{ $i + 1 }}</span>
                            <span class="preview-kicker preview-kicker--inline">{{ $question->question_id }}</span>
                        </div>

                        <h3 class="preview-stem preview-stem--sm">{{ $question->stem }}</h3>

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

                        <a href="{{ route('admin.questions.preview', $question) }}" class="preview-link">Open full question preview</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
<script type="module" src="/js/anatomy-context-viewer.js?v={{ filemtime(public_path('js/anatomy-context-viewer.js')) }}"></script>
@endpush
