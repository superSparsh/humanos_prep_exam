@extends('layouts.app')

@section('eyebrow', 'Result')
@section('title', $attempt->quiz?->title)

@section('actions')
    <a href="{{ route('student.exams.history') }}" class="btn-secondary">My results</a>
    <a href="{{ route('student.exams.index') }}" class="btn-ghost">Back to exams</a>
@endsection

@section('content')
<div class="panel mb-6 p-5 sm:p-6">
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div>
            <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Score</div>
            <div class="font-display text-2xl font-semibold tracking-tight tabular-nums">{{ $attempt->score_percent }}%</div>
        </div>
        <div>
            <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Correct</div>
            <div class="font-display text-2xl font-semibold tracking-tight tabular-nums">{{ $attempt->score_correct }}/{{ $attempt->score_total }}</div>
        </div>
        <div>
            {{-- Client: hide pass/fail exam framing (kept for later) --}}
            {{--
            <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Result</div>
            <div class="mt-2">
                <span class="badge {{ $attempt->passed ? 'badge-ok' : 'badge-bad' }}">{{ $attempt->passed ? 'Passed' : 'Not passed' }}</span>
            </div>
            --}}
            <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Accuracy</div>
            <div class="mt-2 font-semibold tabular-nums">{{ $attempt->score_correct }}/{{ $attempt->score_total }} correct</div>
        </div>
        <div>
            <div class="text-sm font-semibold capitalize tracking-tight text-ink-soft">Status</div>
            <div class="mt-2 font-semibold">{{ $attempt->statusLabel() }}</div>
        </div>
    </div>
    <p class="mt-4 text-sm text-ink-soft">Review each question with the 3D model, your answer, and the correct option.</p>
</div>

@if($attempt->answers->isEmpty())
    <div class="panel p-8 text-ink-soft">No answered questions on this attempt.</div>
@else
    <div class="space-y-6">
        @foreach($attempt->answers as $i => $answer)
            @php
                $q = $answer->question;
                $zid = $q?->target_zid;
                $file = $zid ? collect($packManifest['files'] ?? [])->firstWhere('zid', $zid) : null;
                $url = $file['url'] ?? ($contextPacks['urls']['pack_skeleton'] ?? null);
                $options = $q?->optionsMap() ?? [];
            @endphp
            <div class="panel overflow-hidden p-0">
                <div class="grid gap-0 lg:grid-cols-2">
                    <div class="p-4 sm:p-5">
                        @include('partials.anatomy_viewer', [
                            'src' => $url ?: (($contextPacks['urls']['pack_skeleton'] ?? null)),
                            'cameraView' => $q?->camera_view ?: 'ANT',
                            'size' => 'md',
                            'showMeta' => false,
                            'targetZid' => $zid,
                            'contextPacks' => $contextPacks['urls'] ?? null,
                            'highlightColour' => $highlightColour ?? '#E85D04',
                            'emptyText' => $zid ? '3D model unavailable for review.' : 'No 3D on this question.',
                        ])
                    </div>

                    <div class="border-t border-line p-4 sm:p-5 lg:border-l lg:border-t-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge badge-muted">Q{{ $i + 1 }}</span>
                            <span class="badge {{ $answer->is_correct ? 'badge-ok' : 'badge-bad' }}">
                                {{ $answer->is_correct ? 'Correct' : 'Incorrect' }}
                            </span>
                            @if($q?->camera_view)
                                <span class="badge badge-muted">{{ $q->camera_view }}</span>
                            @endif
                        </div>

                        <h3 class="mt-3 text-[0.9375rem] font-semibold leading-relaxed tracking-tight text-ink">
                            {{ $q?->stem ?? 'Question unavailable' }}
                        </h3>

                        @if($options)
                            <ul class="mt-4 space-y-2">
                                @foreach($options as $letter => $text)
                                    @php
                                        $isCorrect = $letter === ($q->correct_option ?? null);
                                        $isSelected = $letter === ($answer->selected_option ?: null);
                                        $rowClass = 'rounded-xl border px-3 py-2.5 text-sm';
                                        if ($isCorrect) {
                                            $rowClass .= ' border-accent bg-accent-soft text-ink';
                                        } elseif ($isSelected) {
                                            $rowClass .= ' border-[#f1c0ba] bg-[#fff7f6] text-ink';
                                        } else {
                                            $rowClass .= ' border-line bg-white text-ink-soft';
                                        }
                                    @endphp
                                    <li class="{{ $rowClass }} flex items-start justify-between gap-3">
                                        <span><span class="font-semibold">{{ $letter }}.</span> {{ $text }}</span>
                                        @if($isCorrect && $isSelected)
                                            <span class="shrink-0 rounded-full bg-accent-soft px-2 py-0.5 text-[0.6875rem] font-semibold text-accent">You · correct</span>
                                        @elseif($isCorrect)
                                            <span class="shrink-0 rounded-full bg-accent-soft px-2 py-0.5 text-[0.6875rem] font-semibold text-accent">Correct</span>
                                        @elseif($isSelected)
                                            <span class="shrink-0 rounded-full bg-[#fff7f6] px-2 py-0.5 text-[0.6875rem] font-semibold text-bad">Your answer</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if($q?->rationaleFor($answer->selected_option ?: ($q->correct_option ?? 'A')))
                            <p class="mt-4 rounded-xl bg-paper p-3 text-sm leading-relaxed text-ink">
                                {{ $q->rationaleFor($answer->selected_option ?: $q->correct_option) }}
                            </p>
                        @endif

                        @if($q?->key_point)
                            <p class="mt-3 text-sm text-ink-soft">
                                <span class="font-semibold text-ink">Key point:</span> {{ $q->key_point }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
<script type="module" src="/js/anatomy-context-viewer.js?v={{ filemtime(public_path('js/anatomy-context-viewer.js')) }}"></script>
@endpush
