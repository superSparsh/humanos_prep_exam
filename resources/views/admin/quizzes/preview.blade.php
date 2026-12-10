@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'Preview · '.$quiz->title)

@section('actions')
    <a href="{{ route('admin.quizzes.edit', $quiz) }}" class="btn-secondary">Edit quiz</a>
    <a href="{{ route('admin.quizzes.index') }}" class="btn-ghost">All quizzes</a>
@endsection

@section('content')
<div class="panel mb-6 p-5 sm:p-6">
    <h2 class="section-title">{{ $quiz->title }}</h2>
    <p class="mt-2 text-sm text-ink-soft">{{ $quiz->description ?: 'No description.' }}</p>
    <div class="mt-4 flex flex-wrap gap-2">
        <span class="badge badge-muted">{{ $questions->count() }} questions</span>
        <span class="badge badge-muted">{{ $quiz->duration_minutes }} min</span>
        <span class="badge badge-muted">Pass {{ $quiz->pass_mark }}%</span>
        <span class="badge {{ $quiz->is_published ? 'badge-ok' : 'badge-muted' }}">
            {{ $quiz->is_published ? 'Published' : 'Draft' }}
        </span>
        @if(($packManifest['total_size'] ?? 0) > 0)
            <span class="badge badge-muted">3D pack · {{ number_format(($packManifest['total_size'] ?? 0) / 1048576, 1) }} MB</span>
        @elseif(($packManifest['total_files'] ?? 0) > 0)
            <span class="badge badge-muted">3D pack</span>
        @endif
    </div>
</div>

@if(empty($questions) || $questions->isEmpty())
    <div class="panel p-8 text-ink-soft">No questions linked to this quiz.</div>
@else
    <div class="space-y-6">
        @foreach($questions as $i => $question)
            @php
                $zid = $question->target_zid;
                $file = collect($packManifest['files'] ?? [])->firstWhere('zid', $zid);
                $url = $file['url'] ?? null;
            @endphp
            <div class="panel overflow-hidden p-0">
                <div class="preview-split preview-split--quiz">
                    <div class="preview-split-media p-4 sm:p-5">
                        @include('partials.anatomy_viewer', [
                            'src' => $url,
                            'cameraView' => $question->camera_view ?: 'ANT',
                            'size' => 'md',
                            'targetZid' => $zid,
                            'allowRotate' => (bool) $question->allow_rotate,
                            'emptyText' => $zid ? 'Missing asset for this target.' : 'No 3D on this question',
                        ])
                    </div>
                    <div class="border-t border-line p-4 sm:p-5 lg:border-l lg:border-t-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge badge-ok">Q{{ $i + 1 }}</span>
                            <span class="text-xs font-semibold text-ink-soft">{{ $question->question_id }}</span>
                        </div>
                        <p class="mt-3 text-sm font-medium leading-relaxed text-ink">{{ $question->stem }}</p>
                        <ul class="mt-3 space-y-1.5 text-sm text-ink-soft">
                            @foreach($question->optionsMap() as $letter => $text)
                                <li class="{{ $letter === $question->correct_option ? 'font-semibold text-accent' : '' }}">
                                    {{ $letter }}. {{ $text }}
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('admin.questions.preview', $question) }}" class="mt-4 inline-flex text-sm font-semibold text-accent underline">Open question preview</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
@endpush
