@extends('layouts.exam')

@section('title', $quiz->title)

@section('content')
<div class="exam-top">
    <div class="exam-top-inner">
        <div>
            <div class="exam-kicker">Live exam</div>
            <h1 class="exam-title">{{ $quiz->title }}</h1>
        </div>
        <div class="exam-meta">
            <div class="exam-chip">Answered <strong>{{ $answeredCount }}</strong>/{{ $total }}</div>
            <div class="exam-chip">Review <strong>{{ $reviewCount }}</strong></div>
            <div class="exam-timer" id="timer" data-expires="{{ optional($attempt->expires_at)->toIso8601String() }}">--:--</div>
        </div>
    </div>
</div>

<div class="exam-shell">
    <section class="exam-card" id="question-card" data-question-id="{{ $question->id }}">
        <div class="exam-q-label">
            <span>Question {{ $index }} of {{ $total }}</span>
            <span class="exam-badge">{{ $question->question_id }}</span>
        </div>

        <h2 class="exam-stem">{{ $question->stem }}</h2>

        @if($question->target_zid)
            <div class="exam-hint">
                3D target: <strong>{{ $question->target_zid }}</strong>
                @if($question->camera_view) · camera {{ $question->camera_view }} @endif
            </div>
        @endif

        <div class="exam-options" id="options">
            @foreach($question->optionsMap() as $letter => $text)
                <label class="exam-choice {{ optional($currentAnswer)->selected_option === $letter ? 'is-selected' : '' }}">
                    <input type="radio" name="selected_option" value="{{ $letter }}"
                           @checked(optional($currentAnswer)->selected_option === $letter)>
                    <span class="exam-choice-key">{{ $letter }}</span>
                    <span class="exam-choice-text">{{ $text }}</span>
                </label>
            @endforeach
        </div>

        <div class="exam-actions">
            <div class="exam-actions-left">
                @if($index > 1)
                    <a class="exam-btn" href="{{ route('student.exams.take', ['attempt' => $attempt, 'q' => $index - 1]) }}">← Previous</a>
                @endif
                @if($index < $total)
                    <a class="exam-btn" href="{{ route('student.exams.take', ['attempt' => $attempt, 'q' => $index + 1]) }}">Next →</a>
                @endif
            </div>
            <div class="exam-actions-right">
                <button type="button" class="exam-btn" id="mark-review">
                    {{ optional($currentAnswer)->marked_for_review ? 'Unmark review' : 'Mark for review' }}
                </button>
                <button type="button" class="exam-btn" id="clear-answer">Clear</button>
                <button type="button" class="exam-btn exam-btn-primary" id="open-submit">Submit exam</button>
            </div>
        </div>
    </section>

    <aside class="exam-side">
        <h2>Question palette</h2>
        <p>Jump to any question. Orange = marked for review.</p>

        <div class="exam-palette">
            @foreach($palette as $item)
                <a href="{{ route('student.exams.take', ['attempt' => $attempt, 'q' => $item['number']]) }}"
                   class="q-pill {{ $item['number'] === $index ? 'is-current' : '' }} {{ $item['answered'] ? 'is-answered' : '' }} {{ $item['review'] ? 'is-review' : '' }}"
                   data-pill="{{ $item['id'] }}">{{ $item['number'] }}</a>
            @endforeach
        </div>

        <div class="exam-legend">
            <div class="exam-legend-row"><span class="q-pill is-answered">1</span> Answered</div>
            <div class="exam-legend-row"><span class="q-pill is-review">2</span> Marked for review</div>
            <div class="exam-legend-row"><span class="q-pill">3</span> Not answered</div>
        </div>
    </aside>
</div>

<div class="exam-modal" id="submit-modal">
    <div class="exam-modal-card">
        <h3>Submit exam?</h3>
        <p style="color:var(--exam-muted);margin:0 0 14px;">Check unanswered and review items before submitting.</p>
        <ul style="margin:0;padding-left:18px;line-height:1.8;">
            <li>Answered: <strong>{{ $answeredCount }}</strong> / {{ $total }}</li>
            <li>Unanswered: <strong>{{ $total - $answeredCount }}</strong></li>
            <li>Marked for review: <strong>{{ $reviewCount }}</strong></li>
        </ul>
        <form method="POST" action="{{ route('student.exams.submit', $attempt) }}" style="display:flex;gap:8px;margin-top:18px;">
            @csrf
            <button class="exam-btn exam-btn-primary" style="flex:1;">Submit now</button>
            <button type="button" class="exam-btn" id="close-submit" style="flex:1;">Keep working</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const answerUrl = @json(route('student.exams.answer', $attempt));
    const card = document.getElementById('question-card');
    const questionId = Number(card.dataset.questionId);
    const timer = document.getElementById('timer');
    const expires = new Date(timer.dataset.expires);
    let marked = @json((bool) optional($currentAnswer)->marked_for_review);
    let selected = @json(optional($currentAnswer)->selected_option);

    async function save(payload) {
        const res = await fetch(answerUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ question_id: questionId, ...payload }),
        });
        return res.json();
    }

    function refreshPill(state) {
        const pill = document.querySelector(`[data-pill="${questionId}"]`);
        if (!pill) return;
        pill.classList.toggle('is-answered', !!state.answered);
        pill.classList.toggle('is-review', !!state.review);
    }

    document.querySelectorAll('#options input[type=radio]').forEach((input) => {
        input.addEventListener('change', async () => {
            selected = input.value;
            document.querySelectorAll('#options .exam-choice').forEach((el) => el.classList.remove('is-selected'));
            input.closest('.exam-choice').classList.add('is-selected');
            refreshPill(await save({ selected_option: selected, marked_for_review: marked }));
        });
    });

    document.getElementById('clear-answer').addEventListener('click', async () => {
        selected = null;
        document.querySelectorAll('#options input[type=radio]').forEach((el) => el.checked = false);
        document.querySelectorAll('#options .exam-choice').forEach((el) => el.classList.remove('is-selected'));
        refreshPill(await save({ clear_answer: true, marked_for_review: marked }));
    });

    document.getElementById('mark-review').addEventListener('click', async () => {
        marked = !marked;
        document.getElementById('mark-review').textContent = marked ? 'Unmark review' : 'Mark for review';
        const payload = selected ? { selected_option: selected, marked_for_review: marked } : { marked_for_review: marked };
        refreshPill(await save(payload));
    });

    const modal = document.getElementById('submit-modal');
    document.getElementById('open-submit').addEventListener('click', () => modal.classList.add('is-open'));
    document.getElementById('close-submit').addEventListener('click', () => modal.classList.remove('is-open'));

    function tick() {
        const diff = expires - new Date();
        if (Number.isNaN(diff)) {
            timer.textContent = '--:--';
            return;
        }
        if (diff <= 0) {
            timer.textContent = '00:00';
            document.querySelector('#submit-modal form').submit();
            return;
        }
        const m = Math.floor(diff / 60000);
        const s = Math.floor((diff % 60000) / 1000);
        timer.textContent = `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
        setTimeout(tick, 250);
    }
    tick();
})();
</script>
@endpush
