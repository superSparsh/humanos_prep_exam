@extends('layouts.exam')

@section('title', $quiz->title)

@section('content')
@php($isPractice = $isPractice ?? true)
<div class="exam-top">
    <div class="exam-top-inner">
        <div>
            {{-- <div class="exam-kicker">Live exam</div> --}}
            <div class="exam-kicker">Practice</div>
            <h1 class="exam-title">{{ $quiz->title }}</h1>
        </div>
        <div class="exam-meta">
            <div class="exam-chip">Q <strong>{{ $index }}</strong>/{{ $total }}</div>
            <div class="exam-chip">Answered <strong>{{ $answeredCount }}</strong></div>
            <div class="exam-chip">Review <strong>{{ $reviewCount }}</strong></div>
            {{-- Client: hide exam timer (kept for later) --}}
            {{-- <div class="exam-timer" id="timer" data-expires="{{ optional($attempt->expires_at)->toIso8601String() }}">--:--</div> --}}
            <div class="exam-timer" id="timer" data-expires="" hidden aria-hidden="true">--:--</div>
        </div>
    </div>
</div>

<div class="exam-shell">
    <section class="exam-card" id="question-card" data-question-id="{{ $question->id }}">
        @if($question->target_zid)
            <div
                class="exam-viewer"
                id="exam-3d"
                data-target-zid="{{ $question->target_zid }}"
                data-camera-view="{{ $question->camera_view }}"
                data-highlight="{{ $highlightColour }}"
            >
                <div class="exam-sync" id="pack-sync" aria-live="polite" hidden>
                    <h3>Loading 3D…</h3>
                    <p>Fetching any remaining anatomy models for this question.</p>
                    <div class="exam-sync-meta" id="pack-sync-meta">Checking pack…</div>
                    <div class="exam-sync-bar" aria-hidden="true"><span id="pack-sync-bar"></span></div>
                    <div class="exam-sync-error" id="pack-sync-error" hidden></div>
                </div>
                {{-- Previous single-structure viewer kept for fallback packs --}}
                {{--
                <model-viewer
                    id="anatomy-viewer"
                    alt="Anatomy structure"
                    camera-controls
                    touch-action="pan-y"
                    interaction-prompt="none"
                    shadow-intensity="0.55"
                    exposure="1.05"
                    style="display:none;"
                ></model-viewer>
                --}}
                <div id="anatomy-viewer" class="anatomy-context-host" style="display:none;"></div>
                <div class="exam-viewer-empty" id="anatomy-missing" hidden>
                    Model not available for this question yet.
                </div>
                <div class="exam-viewer-hint">Drag to rotate · Move to shift · Scroll to zoom</div>
            </div>
        @endif

        <div class="exam-q-label">
            <span>Question {{ $index }} of {{ $total }}</span>
        </div>

        <h2 class="exam-stem">{{ $question->stem }}</h2>

        <div class="exam-options" id="options">
            @foreach($question->optionsMap() as $letter => $text)
                <label class="exam-choice {{ optional($currentAnswer)->selected_option === $letter ? 'is-selected' : '' }}" data-letter="{{ $letter }}">
                    <input type="radio" name="selected_option" value="{{ $letter }}"
                           @checked(optional($currentAnswer)->selected_option === $letter)>
                    <span class="exam-choice-key">{{ $letter }}</span>
                    <span class="exam-choice-text">{{ $text }}</span>
                </label>
            @endforeach
        </div>

        <div class="exam-feedback {{ empty($feedback) ? 'hidden' : '' }}" id="answer-feedback" aria-live="polite">
            <div class="exam-feedback-title" id="feedback-title">
                @if(!empty($feedback))
                    {{ $feedback['is_correct'] ? 'Correct' : 'Incorrect' }}
                @endif
            </div>
            <p class="exam-feedback-body" id="feedback-rationale">
                {{ $feedback['rationale'] ?? '' }}
            </p>
            <p class="exam-feedback-extra {{ empty($feedback['correct_rationale']) ? 'hidden' : '' }}" id="feedback-correct-rationale">
                @if(!empty($feedback['correct_rationale']))
                    Correct answer ({{ $feedback['correct_option'] }}): {{ $feedback['correct_rationale'] }}
                @endif
            </p>
            <p class="exam-feedback-key {{ empty($feedback['key_point']) ? 'hidden' : '' }}" id="feedback-key-point">
                @if(!empty($feedback['key_point']))
                    <strong>Key point:</strong> {{ $feedback['key_point'] }}
                @endif
            </p>
        </div>

        <div class="exam-actions">
            <div class="exam-actions-left">
                @if($index > 1)
                    <a class="exam-btn" href="{{ route('student.exams.take', ['attempt' => $attempt, 'q' => $index - 1]) }}">← Previous</a>
                @endif
                @if($index < $total)
                    <a class="exam-btn exam-btn-primary" href="{{ route('student.exams.take', ['attempt' => $attempt, 'q' => $index + 1]) }}">Next →</a>
                @else
                    {{-- <button type="button" class="exam-btn exam-btn-primary" id="open-submit-inline">Submit exam</button> --}}
                    <button type="button" class="exam-btn exam-btn-primary" id="open-submit-inline">Finish practice</button>
                @endif
            </div>
            <div class="exam-actions-right">
                <button type="button" class="exam-btn" id="mark-review">
                    {{ optional($currentAnswer)->marked_for_review ? 'Unmark review' : 'Mark for review' }}
                </button>
                <button type="button" class="exam-btn exam-btn-ghost" id="clear-answer">Clear</button>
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

        {{-- <button type="button" class="exam-btn exam-btn-primary exam-side-submit" id="open-submit">Submit exam</button> --}}
        <button type="button" class="exam-btn exam-btn-primary exam-side-submit" id="open-submit">Finish practice</button>
    </aside>
</div>

<div class="exam-modal" id="submit-modal">
    <div class="exam-modal-card">
        {{-- <h3>Submit exam?</h3> --}}
        <h3>Finish practice?</h3>
        <p style="color:var(--exam-muted);margin:0 0 14px;">Review unanswered items, then finish to see your summary.</p>
        <ul style="margin:0;padding-left:18px;line-height:1.8;">
            <li>Answered: <strong>{{ $answeredCount }}</strong> / {{ $total }}</li>
            <li>Unanswered: <strong>{{ $total - $answeredCount }}</strong></li>
            <li>Marked for review: <strong>{{ $reviewCount }}</strong></li>
        </ul>
        <form method="POST" action="{{ route('student.exams.submit', $attempt) }}" style="display:flex;gap:8px;margin-top:18px;">
            @csrf
            <button class="exam-btn exam-btn-primary" style="flex:1;">Finish now</button>
            <button type="button" class="exam-btn" id="close-submit" style="flex:1;">Keep practising</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
{{-- <script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script> --}}
<script type="module">
import { mountAnatomyContext, packsToBlobUrls } from '/js/anatomy-context-viewer.js?v={{ filemtime(public_path('js/anatomy-context-viewer.js')) }}';
window.mountAnatomyContext = mountAnatomyContext;
window.packsToBlobUrls = packsToBlobUrls;
window.dispatchEvent(new Event('anatomy-context-ready'));
</script>
<script>
(() => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const answerUrl = @json(route('student.exams.answer', $attempt));
    const packManifest = @json($packManifest);
    const card = document.getElementById('question-card');
    const questionId = Number(card.dataset.questionId);
    const timer = document.getElementById('timer');
    let marked = @json((bool) optional($currentAnswer)->marked_for_review);
    let selected = @json(optional($currentAnswer)->selected_option);
    const initialFeedback = @json($feedback ?? null);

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

    function paintOptionStates(feedback) {
        document.querySelectorAll('#options .exam-choice').forEach((el) => {
            el.classList.remove('is-correct', 'is-wrong');
            const letter = el.dataset.letter;
            if (!feedback || !feedback.selected_option) return;
            if (letter === feedback.correct_option) el.classList.add('is-correct');
            if (letter === feedback.selected_option && !feedback.is_correct) el.classList.add('is-wrong');
        });
    }

    function showFeedback(feedback) {
        const box = document.getElementById('answer-feedback');
        const title = document.getElementById('feedback-title');
        const rationale = document.getElementById('feedback-rationale');
        const correctRationale = document.getElementById('feedback-correct-rationale');
        const keyPoint = document.getElementById('feedback-key-point');
        if (!box) return;

        if (!feedback || !feedback.selected_option) {
            box.classList.add('hidden');
            paintOptionStates(null);
            return;
        }

        box.classList.remove('hidden');
        box.classList.toggle('is-ok', !!feedback.is_correct);
        box.classList.toggle('is-bad', !feedback.is_correct);
        title.textContent = feedback.is_correct ? 'Correct' : 'Incorrect';
        rationale.textContent = feedback.rationale || '';

        if (feedback.correct_rationale) {
            correctRationale.classList.remove('hidden');
            correctRationale.textContent = `Correct answer (${feedback.correct_option}): ${feedback.correct_rationale}`;
        } else {
            correctRationale.classList.add('hidden');
            correctRationale.textContent = '';
        }

        if (feedback.key_point) {
            keyPoint.classList.remove('hidden');
            keyPoint.innerHTML = `<strong>Key point:</strong> ${feedback.key_point}`;
        } else {
            keyPoint.classList.add('hidden');
            keyPoint.textContent = '';
        }

        paintOptionStates(feedback);
    }

    document.querySelectorAll('#options input[type=radio]').forEach((input) => {
        input.addEventListener('change', async () => {
            selected = input.value;
            document.querySelectorAll('#options .exam-choice').forEach((el) => el.classList.remove('is-selected'));
            input.closest('.exam-choice').classList.add('is-selected');
            const state = await save({ selected_option: selected, marked_for_review: marked });
            refreshPill(state);
            showFeedback(state);
        });
    });

    document.getElementById('clear-answer').addEventListener('click', async () => {
        selected = null;
        document.querySelectorAll('#options input[type=radio]').forEach((el) => el.checked = false);
        document.querySelectorAll('#options .exam-choice').forEach((el) => el.classList.remove('is-selected'));
        const state = await save({ clear_answer: true, marked_for_review: marked });
        refreshPill(state);
        showFeedback(null);
    });

    document.getElementById('mark-review').addEventListener('click', async () => {
        marked = !marked;
        document.getElementById('mark-review').textContent = marked ? 'Unmark review' : 'Mark for review';
        const payload = selected ? { selected_option: selected, marked_for_review: marked } : { marked_for_review: marked };
        refreshPill(await save(payload));
    });

    const modal = document.getElementById('submit-modal');
    const openSubmit = () => modal.classList.add('is-open');
    document.getElementById('open-submit').addEventListener('click', openSubmit);
    document.getElementById('open-submit-inline')?.addEventListener('click', openSubmit);
    document.getElementById('close-submit').addEventListener('click', () => modal.classList.remove('is-open'));

    // Client: exam countdown disabled (kept for later)
    // function tick() { ... auto-submit on expiry ... }
    // tick();
    if (timer) {
        timer.textContent = '';
    }

    if (initialFeedback) {
        showFeedback(initialFeedback);
    }

    const viewerRoot = document.getElementById('exam-3d');
    if (!viewerRoot || !packManifest) return;

    const syncEl = document.getElementById('pack-sync');
    const syncMeta = document.getElementById('pack-sync-meta');
    const syncBar = document.getElementById('pack-sync-bar');
    const syncError = document.getElementById('pack-sync-error');
    const viewer = document.getElementById('anatomy-viewer');
    const missingEl = document.getElementById('anatomy-missing');
    const targetZid = viewerRoot.dataset.targetZid;
    const cameraView = viewerRoot.dataset.cameraView || '';
    const packKey = `humanos.pack.${packManifest.pack_version}`;
    const cacheName = 'humanos-anatomy-assets';

    function humanSize(bytes) {
        const units = ['B', 'KB', 'MB', 'GB'];
        let n = Number(bytes) || 0;
        let i = 0;
        while (n >= 1024 && i < units.length - 1) {
            n /= 1024;
            i += 1;
        }
        return `${n.toFixed(i === 0 ? 0 : 1)} ${units[i]}`;
    }

    function cacheRequestFor(file) {
        return new Request(`https://anatomy.local/pack/${encodeURIComponent(file.zid)}?v=${encodeURIComponent(file.version)}`);
    }

    function setProgress(done, total) {
        const pct = total ? Math.round((done / total) * 100) : 0;
        syncBar.style.width = `${pct}%`;
        const bytes = Number(packManifest.total_size) || 0;
        const size = bytes >= 1024 ? ` · ${humanSize(bytes)}` : '';
        syncMeta.textContent = total
            ? `Preparing ${pct}%${size}`
            : 'Preparing…';
    }

    function cameraOrbitFor(view) {
        const key = String(view || '').toLowerCase();
        if (key.includes('lateral') || key.includes('side') || key === 'lat') return '90deg 75deg 2.4m';
        if (key.includes('posterior') || key.includes('back') || key === 'post') return '180deg 75deg 2.4m';
        if (key.includes('inferior') || key.includes('bottom') || key === 'inf') return '0deg 110deg 2.4m';
        if (key.includes('superior') || key.includes('top') || key === 'sup') return '0deg 35deg 2.4m';
        return '25deg 70deg 2.4m';
    }

    async function cacheHasPack(cache) {
        const files = packManifest.files || [];
        if (!files.length) return false;
        for (const file of files) {
            if (! (await cache.match(cacheRequestFor(file)))) {
                return false;
            }
        }
        return true;
    }

    async function downloadPack() {
        syncError.hidden = true;
        syncEl.hidden = false;
        syncEl.classList.add('is-open');
        const cache = await caches.open(cacheName);
        const files = packManifest.files || [];
        let done = 0;
        setProgress(0, files.length);

        for (const file of files) {
            const cached = await cache.match(cacheRequestFor(file));
            if (cached) {
                done += 1;
                setProgress(done, files.length);
                continue;
            }

            const res = await fetch(file.url, { credentials: 'same-origin' });
            if (!res.ok) {
                throw new Error(`Failed to download ${file.filename} (${res.status})`);
            }
            await cache.put(cacheRequestFor(file), res.clone());
            done += 1;
            setProgress(done, files.length);
        }

        localStorage.setItem(packKey, '1');
        syncEl.classList.remove('is-open');
        syncEl.hidden = true;
        await showTargetModel();
    }

    async function blobUrlForZid(zid) {
        const file = (packManifest.files || []).find((f) => f.zid === zid);
        if (!file) return null;
        const cache = await caches.open(cacheName);
        let res = await cache.match(cacheRequestFor(file));
        if (!res) {
            res = await fetch(file.url, { credentials: 'same-origin' });
            if (!res.ok) return null;
            await cache.put(cacheRequestFor(file), res.clone());
        }
        const blob = await res.blob();
        return URL.createObjectURL(blob);
    }

    async function waitForContextViewer() {
        if (window.mountAnatomyContext && window.packsToBlobUrls) return;
        await new Promise((resolve) => {
            window.addEventListener('anatomy-context-ready', resolve, { once: true });
        });
    }

    async function showTargetModel() {
        syncMeta.textContent = 'Loading model…';
        const files = packManifest.files || [];
        const hasContext = files.some((f) => f.zid === 'pack_skeleton');

        if (hasContext) {
            await waitForContextViewer();
            const packs = await window.packsToBlobUrls(files);
            if (!packs.pack_skeleton) {
                viewer.style.display = 'none';
                missingEl.hidden = false;
                return;
            }
            missingEl.hidden = true;
            viewer.style.display = 'block';
            await window.mountAnatomyContext(viewer, {
                packs,
                targetZid,
                highlight: viewerRoot.dataset.highlight || '#E85D04',
                cameraView,
                allowRotate: true,
            });
            return;
        }

        const url = await blobUrlForZid(targetZid);
        if (!url) {
            viewer.style.display = 'none';
            missingEl.hidden = false;
            return;
        }
        missingEl.hidden = true;
        viewer.style.display = 'block';
        viewer.setAttribute('src', url);
        viewer.setAttribute('camera-orbit', cameraOrbitFor(cameraView));
        viewer.setAttribute('environment-image', 'neutral');
    }

    async function bootPack() {
        const files = packManifest.files || [];
        if (!files.length) {
            syncEl.classList.remove('is-open');
            missingEl.hidden = false;
            return;
        }

        if (!('caches' in window)) {
            syncEl.classList.remove('is-open');
            const file = files.find((f) => f.zid === targetZid);
            if (!file) {
                missingEl.hidden = false;
                return;
            }
            viewer.style.display = 'block';
            if ((packManifest.files || []).some((f) => f.zid === 'pack_skeleton')) {
                await showTargetModel();
                return;
            }
            viewer.setAttribute('src', file.url);
            viewer.setAttribute('camera-orbit', cameraOrbitFor(cameraView));
            return;
        }

        const cache = await caches.open(cacheName);
        const ready = await cacheHasPack(cache);

        if (ready) {
            localStorage.setItem(packKey, '1');
            syncEl.classList.remove('is-open');
            syncEl.hidden = true;
            await showTargetModel();
            return;
        }

        // Auto-sync leftover files (prepare page usually already finished this).
        try {
            await downloadPack();
        } catch (err) {
            syncEl.hidden = false;
            syncEl.classList.add('is-open');
            syncError.hidden = false;
            syncError.textContent = err.message || 'Sync failed';
        }
    }

    bootPack();
})();
</script>
@endpush
