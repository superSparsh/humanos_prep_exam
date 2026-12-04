@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', $question->exists ? 'Edit question' : 'Add question')

@section('content')
<form method="POST" action="{{ $question->exists ? route('admin.questions.update', $question) : route('admin.questions.store') }}" class="space-y-6">
    @csrf
    @if($question->exists) @method('PUT') @endif

    <div class="panel grid gap-4 p-6 md:grid-cols-2">
        <div>
            <label class="label">Question ID</label>
            <input class="input" name="question_id" value="{{ old('question_id', $question->question_id) }}" required>
        </div>
        <div>
            <label class="label">Review status</label>
            <select class="select" name="review_status">
                @foreach(['Pending', 'Approved', 'Approved with edits', 'Rejected'] as $status)
                    <option value="{{ $status }}" @selected(old('review_status', $question->review_status ?: 'Pending') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Topic ID</label>
            <input class="input" name="topic_id" value="{{ old('topic_id', $question->topic_id) }}">
        </div>
        <div>
            <label class="label">Topic name</label>
            <input class="input" name="an_topic" value="{{ old('an_topic', $question->an_topic) }}">
        </div>
        <div>
            <label class="label">Region ID</label>
            <input class="input" name="region_id" value="{{ old('region_id', $question->region_id) }}">
        </div>
        <div>
            <label class="label">Region display</label>
            <input class="input" name="region_display" value="{{ old('region_display', $question->region_display) }}">
        </div>
        <div class="md:col-span-2">
            <label class="label">Stem</label>
            <textarea class="textarea" name="stem" rows="4" required>{{ old('stem', $question->stem) }}</textarea>
        </div>
        @foreach(['a','b','c','d'] as $letter)
            <div>
                <label class="label">Option {{ strtoupper($letter) }}</label>
                <input class="input" name="option_{{ $letter }}" value="{{ old('option_'.$letter, $question->{'option_'.$letter}) }}" required>
            </div>
        @endforeach
        <div>
            <label class="label">Correct option</label>
            <select class="select" name="correct_option" required>
                @foreach(['A','B','C','D'] as $opt)
                    <option value="{{ $opt }}" @selected(old('correct_option', $question->correct_option)===$opt)>{{ $opt }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Camera view</label>
            @php($cameraView = old('camera_view', $question->camera_view))
            <select class="select" name="camera_view">
                <option value="">Select view</option>
                @foreach(['ANT' => 'Anterior (ANT)', 'POST' => 'Posterior (POST)', 'LAT' => 'Lateral (LAT)', 'MED' => 'Medial (MED)', 'SUP' => 'Superior (SUP)', 'INF' => 'Inferior (INF)'] as $value => $label)
                    <option value="{{ $value }}" @selected($cameraView === $value)>{{ $label }}</option>
                @endforeach
                @if($cameraView && ! in_array($cameraView, ['ANT', 'POST', 'LAT', 'MED', 'SUP', 'INF'], true))
                    <option value="{{ $cameraView }}" selected>{{ $cameraView }} (custom)</option>
                @endif
            </select>
        </div>
        <div>
            <label class="label">Target z-ID</label>
            <input class="input" name="target_zid" value="{{ old('target_zid', $question->target_zid) }}">
        </div>
        <div>
            <label class="label">Model orientation</label>
            <select class="select" name="model_orientation">
                @foreach(['ANATOMICAL' => 'Anatomical', 'RANDOM' => 'Random'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('model_orientation', $question->model_orientation ?: 'ANATOMICAL') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="label">Visible z-IDs</label>
            <textarea class="textarea" name="visible_zids" rows="2">{{ old('visible_zids', $question->visible_zids) }}</textarea>
        </div>
        @foreach(['a','b','c','d'] as $letter)
            <div>
                <label class="label">Rationale {{ strtoupper($letter) }}</label>
                <textarea class="textarea" name="rationale_{{ $letter }}" rows="3">{{ old('rationale_'.$letter, $question->{'rationale_'.$letter}) }}</textarea>
            </div>
        @endforeach
        <div class="md:col-span-2">
            <label class="label">Key point</label>
            <textarea class="textarea" name="key_point" rows="2">{{ old('key_point', $question->key_point) }}</textarea>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="shuffle_options" value="1" @checked(old('shuffle_options', $question->shuffle_options))> Shuffle options</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_rotate" value="1" @checked(old('allow_rotate', $question->allow_rotate))> Allow rotate</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="hide_all_other_structures" value="1" @checked(old('hide_all_other_structures', $question->hide_all_other_structures ?? true))> Hide other structures (VR)</label>
    </div>

    <div class="flex flex-wrap gap-3">
        <button class="btn-primary">Save question</button>
        <a href="{{ route('admin.questions.index') }}" class="btn-secondary">Cancel</a>
    </div>
</form>
@endsection
