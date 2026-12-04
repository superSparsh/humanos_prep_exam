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
            <div class="exam-chip">Q <strong>{{ $index }}</strong>/{{ $total }}</div>
            <div class="exam-chip">Answered <strong>{{ $answeredCount }}</strong></div>
            <div class="exam-chip">Review <strong>{{ $reviewCount }}</strong></div>
            <div class="exam-timer" id="timer" data-expires="{{ optional($attempt->expires_at)->toIso8601String() }}">--:--</div>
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
                <div class="exam-sync is-open" id="pack-sync" aria-live="polite">
                    <h3>3D pack sync</h3>
                    <p>Download the anatomy models for this quiz once, then they stay cached on this device.</p>
                    <div class="exam-sync-meta" id="pack-sync-meta">Checking pack…</div>
                    <div class="exam-sync-bar" aria-hidden="true"><span id="pack-sync-bar"></span></div>
                    <button type="button" class="exam-btn exam-btn-primary" id="pack-sync-btn" hidden>Download pack</button>
                    <div class="exam-sync-error" id="pack-sync-error" hidden></div>
                </div>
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
                <div class="exam-viewer-empty" id="anatomy-missing" hidden>
                    Model not available for this question yet.
                </div>
                <div class="exam-viewer-hint">Drag to rotate · Scroll to zoom</div>
            </div>
        @endif

        <div class="exam-q-label">
            <span>Question {{ $index }} of {{ $total }}</span>
        </div>

        <h2 class="exam-stem">{{ $question->stem }}</h2>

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
                    <a class="exam-btn exam-btn-primary" href="{{ route('student.exams.take', ['attempt' => $attempt, 'q' => $index + 1]) }}">Next →</a>
                @else
                    <button type="button" class="exam-btn exam-btn-primary" id="open-submit-inline">Submit exam</button>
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

        <button type="button" class="exam-btn exam-btn-primary exam-side-submit" id="open-submit">Submit exam</button>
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
<script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>
<script>
(() => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const answerUrl = @json(route('student.exams.answer', $attempt));
    const packManifest = @json($packManifest);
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
    const openSubmit = () => modal.classList.add('is-open');
    document.getElementById('open-submit').addEventListener('click', openSubmit);
    document.getElementById('open-submit-inline')?.addEventListener('click', openSubmit);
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

    const viewerRoot = document.getElementById('exam-3d');
    if (!viewerRoot || !packManifest) return;

    const syncEl = document.getElementById('pack-sync');
    const syncMeta = document.getElementById('pack-sync-meta');
    const syncBar = document.getElementById('pack-sync-bar');
    const syncBtn = document.getElementById('pack-sync-btn');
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
        syncMeta.textContent = total
            ? `Downloading ${done}/${total} · ${humanSize(packManifest.total_size)}`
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
        syncBtn.hidden = true;
        syncBtn.disabled = true;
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

    async function showTargetModel() {
        syncMeta.textContent = 'Loading model…';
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
            viewer.setAttribute('src', file.url);
            viewer.setAttribute('camera-orbit', cameraOrbitFor(cameraView));
            return;
        }

        const cache = await caches.open(cacheName);
        const ready = await cacheHasPack(cache);

        if (ready) {
            localStorage.setItem(packKey, '1');
            syncEl.classList.remove('is-open');
            await showTargetModel();
            return;
        }

        localStorage.removeItem(packKey);
        syncMeta.textContent = `${files.length} files · ${humanSize(packManifest.total_size)}`;
        syncBtn.hidden = false;
        syncBtn.onclick = async () => {
            try {
                await downloadPack();
            } catch (err) {
                syncError.hidden = false;
                syncError.textContent = err.message || 'Sync failed';
                syncBtn.hidden = false;
                syncBtn.disabled = false;
            }
        };
    }

    bootPack();
})();
</script>
@endpush
