{{--
  Shared exam prepare / ready shell.
  @var \App\Models\Quiz $quiz
  @var array $packManifest
  @var string $mode  prepare|ready
  @var \App\Models\QuizAttempt|null $attempt
--}}
@php
    $mode = $mode ?? 'prepare';
    $files = $packManifest['files'] ?? [];
    $totalFiles = (int) ($packManifest['total_files'] ?? count($files));
    $totalBytes = (int) ($packManifest['total_size'] ?? 0);
    $questionsCount = $quiz->questions_count ?? $quiz->questions()->count();
    $startAction = $mode === 'ready'
        ? route('student.exams.take', ['attempt' => $attempt, 'q' => 1])
        : route('student.exams.start', $quiz);
@endphp

<div class="prepare-page">
    <div class="prepare-shell"
         id="prepare-root"
         data-mode="{{ $mode }}"
         data-pack='@json($packManifest)'
         data-start-url="{{ $startAction }}">

        <header class="prepare-hero">
            <div class="prepare-hero-copy">
                <p class="prepare-kicker">Exam prep</p>
                <h1 class="prepare-title">{{ $quiz->title }}</h1>
                <p class="prepare-lede">
                    Models sync to this browser first. The timer starts only when you begin the exam.
                </p>
                <div class="prepare-stats">
                    <div class="prepare-stat">
                        <span class="prepare-stat-value">{{ $questionsCount }}</span>
                        <span class="prepare-stat-label">Questions</span>
                    </div>
                    <div class="prepare-stat">
                        <span class="prepare-stat-value">{{ $quiz->duration_minutes }}</span>
                        <span class="prepare-stat-label">Minutes</span>
                    </div>
                    <div class="prepare-stat">
                        <span class="prepare-stat-value">{{ $quiz->pass_mark }}%</span>
                        <span class="prepare-stat-label">Pass mark</span>
                    </div>
                    <div class="prepare-stat">
                        <span class="prepare-stat-value">{{ $totalFiles }}</span>
                        <span class="prepare-stat-label">3D models</span>
                    </div>
                </div>
            </div>

            <div class="prepare-ring-card" aria-live="polite">
                <div class="prepare-ring" id="sync-ring" style="--pct: 0;">
                    <div class="prepare-ring-inner">
                        <span class="prepare-ring-pct" id="sync-pct">0%</span>
                        <span class="prepare-ring-sub" id="sync-state">Checking</span>
                    </div>
                </div>
                <p class="prepare-ring-meta" id="sync-meta">Checking cache…</p>
            </div>
        </header>

        <section class="prepare-body">
            <div class="prepare-panel">
                <div class="prepare-panel-head">
                    <div>
                        <h2 class="prepare-panel-title">3D model pack</h2>
                        <p class="prepare-panel-sub" id="pack-summary">
                            @if($totalFiles === 0)
                                No models linked to this exam.
                            @elseif($totalBytes > 0)
                                {{ $totalFiles }} file{{ $totalFiles === 1 ? '' : 's' }} · {{ number_format($totalBytes / 1048576, 1) }} MB total
                            @else
                                {{ $totalFiles }} file{{ $totalFiles === 1 ? '' : 's' }}
                            @endif
                        </p>
                    </div>
                    <button type="button" class="prepare-clear-btn" id="clear-cache-btn" title="Remove cached 3D models from this browser">
                        Clear cached 3D
                    </button>
                </div>

                <div class="prepare-progress-track" aria-hidden="true">
                    <div class="prepare-progress-bar" id="sync-bar" style="width:0%"></div>
                </div>

                <ul class="prepare-file-list" id="file-list">
                    @forelse($files as $file)
                        <li class="prepare-file" data-zid="{{ $file['zid'] }}">
                            <span class="prepare-file-icon" aria-hidden="true"></span>
                            <div class="prepare-file-copy">
                                <div class="prepare-file-name">{{ $file['zid'] }}</div>
                                <div class="prepare-file-meta">
                                    {{ $file['filename'] ?? '' }}
                                    @if(!empty($file['size']))
                                        · {{ number_format($file['size'] / 1048576, 2) }} MB
                                    @endif
                                </div>
                            </div>
                            <span class="prepare-file-status">Pending</span>
                        </li>
                    @empty
                        <li class="prepare-file is-empty">
                            <div class="prepare-file-copy">
                                <div class="prepare-file-name">Nothing to sync</div>
                                <div class="prepare-file-meta">You can begin the exam without a pack download.</div>
                            </div>
                        </li>
                    @endforelse
                </ul>

                <p class="prepare-error hidden" id="sync-error"></p>
                <p class="prepare-note" id="clear-note" hidden></p>

                @if(!empty($packManifest['missing_zids']))
                    <p class="prepare-error">
                        Missing on server: {{ implode(', ', $packManifest['missing_zids']) }}
                    </p>
                @endif
            </div>

            <div class="prepare-aside">
                <ol class="prepare-steps">
                    <li class="prepare-step is-active" id="step-sync">
                        <span class="prepare-step-num">1</span>
                        <div>
                            <strong>Sync models</strong>
                            <p>Download once — reused on later questions.</p>
                        </div>
                    </li>
                    <li class="prepare-step" id="step-ready">
                        <span class="prepare-step-num">2</span>
                        <div>
                            <strong>Confirm ready</strong>
                            <p>Progress hits 100% and Begin unlocks.</p>
                        </div>
                    </li>
                    <li class="prepare-step" id="step-begin">
                        <span class="prepare-step-num">3</span>
                        <div>
                            <strong>Begin exam</strong>
                            <p>Timer starts on the first question screen.</p>
                        </div>
                    </li>
                </ol>

                @if($mode === 'ready')
                    <a href="{{ $startAction }}"
                       class="btn-primary prepare-cta is-disabled"
                       id="start-btn"
                       aria-disabled="true">
                        Waiting for 3D sync…
                    </a>
                @else
                    <form method="POST" action="{{ $startAction }}" id="start-form">
                        @csrf
                        <button type="submit" class="btn-primary prepare-cta" id="start-btn" disabled>
                            Waiting for 3D sync…
                        </button>
                    </form>
                @endif

                <a href="{{ route('student.exams.index') }}" class="prepare-cancel">Back to exams</a>
            </div>
        </section>
    </div>
</div>

<style>
    .prepare-page {
        margin: -0.25rem auto 0;
        max-width: 920px;
    }
    .prepare-shell {
        overflow: hidden;
        border: 1px solid var(--color-line);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 10px 30px rgba(15, 33, 51, 0.06);
    }
    .prepare-hero {
        display: grid;
        gap: 1.5rem;
        padding: 1.35rem 1.25rem 1.4rem;
        background:
            radial-gradient(ellipse 55% 70% at 85% 20%, rgba(26, 127, 114, 0.22), transparent 60%),
            linear-gradient(145deg, #132433 0%, #0d1822 55%, #102433 100%);
        color: #e8eef4;
    }
    @media (min-width: 720px) {
        .prepare-hero {
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            padding: 1.6rem 1.75rem;
        }
    }
    .prepare-kicker {
        margin: 0;
        font-size: 0.6875rem;
        font-weight: 650;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #8ec9c0;
    }
    .prepare-title {
        margin: 0.45rem 0 0;
        font-size: clamp(1.25rem, 2.4vw, 1.65rem);
        font-weight: 700;
        letter-spacing: -0.025em;
        line-height: 1.2;
        color: #fff;
    }
    .prepare-lede {
        margin: 0.65rem 0 0;
        max-width: 38ch;
        font-size: 0.875rem;
        line-height: 1.55;
        color: #a8b7c7;
    }
    .prepare-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 0.55rem;
        margin-top: 1.1rem;
    }
    .prepare-stat {
        min-width: 4.5rem;
        padding: 0.55rem 0.7rem;
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 12px;
        background: rgba(15, 28, 40, 0.45);
    }
    .prepare-stat-value {
        display: block;
        font-size: 1rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.02em;
        color: #fff;
    }
    .prepare-stat-label {
        display: block;
        margin-top: 0.15rem;
        font-size: 0.6875rem;
        color: #8aa0b5;
    }
    .prepare-ring-card {
        justify-self: start;
        text-align: center;
    }
    @media (min-width: 720px) {
        .prepare-ring-card { justify-self: end; }
    }
    .prepare-ring {
        --pct: 0;
        width: 118px;
        height: 118px;
        margin: 0 auto;
        border-radius: 999px;
        background:
            conic-gradient(#1a7f72 calc(var(--pct) * 1%), rgba(255,255,255,0.12) 0);
        display: grid;
        place-items: center;
        box-shadow: inset 0 0 0 1px rgba(255,255,255,0.06);
    }
    .prepare-ring-inner {
        width: 92px;
        height: 92px;
        border-radius: 999px;
        background: #0d1822;
        display: grid;
        place-content: center;
        gap: 0.1rem;
    }
    .prepare-ring-pct {
        font-size: 1.35rem;
        font-weight: 750;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.03em;
        color: #fff;
        line-height: 1;
    }
    .prepare-ring-sub {
        font-size: 0.65rem;
        font-weight: 650;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #8aa0b5;
    }
    .prepare-ring-meta {
        margin: 0.7rem 0 0;
        max-width: 16rem;
        font-size: 0.75rem;
        line-height: 1.4;
        color: #c5d2de;
    }
    .prepare-body {
        display: grid;
        gap: 1rem;
        padding: 1.1rem 1.1rem 1.25rem;
    }
    @media (min-width: 860px) {
        .prepare-body {
            grid-template-columns: minmax(0, 1.35fr) minmax(240px, 0.85fr);
            gap: 1.15rem;
            padding: 1.25rem 1.5rem 1.5rem;
        }
    }
    .prepare-panel,
    .prepare-aside {
        border: 1px solid var(--color-line);
        border-radius: 14px;
        background: #f7fafc;
    }
    .prepare-panel { padding: 1rem; }
    .prepare-aside {
        padding: 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.9rem;
    }
    .prepare-panel-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }
    .prepare-panel-title {
        margin: 0;
        font-size: 0.9375rem;
        font-weight: 700;
        letter-spacing: -0.015em;
        color: var(--color-ink);
    }
    .prepare-panel-sub {
        margin: 0.2rem 0 0;
        font-size: 0.775rem;
        color: var(--color-ink-soft);
    }
    .prepare-clear-btn {
        flex-shrink: 0;
        border: 1px solid var(--color-line);
        border-radius: 999px;
        background: #fff;
        color: var(--color-ink-soft);
        font-size: 0.72rem;
        font-weight: 650;
        padding: 0.4rem 0.75rem;
        cursor: pointer;
    }
    .prepare-clear-btn:hover {
        border-color: #f1c0ba;
        color: var(--color-bad);
        background: #fff7f6;
    }
    .prepare-progress-track {
        height: 7px;
        border-radius: 999px;
        background: #e4ebf2;
        overflow: hidden;
        margin-bottom: 0.85rem;
    }
    .prepare-progress-bar {
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #14665c, #1a7f72);
        transition: width 0.2s ease;
    }
    .prepare-file-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        gap: 0.45rem;
        max-height: 280px;
        overflow: auto;
    }
    .prepare-file {
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 0.7rem;
        align-items: center;
        padding: 0.65rem 0.75rem;
        border: 1px solid var(--color-line);
        border-radius: 12px;
        background: #fff;
    }
    .prepare-file.is-empty {
        grid-template-columns: 1fr;
    }
    .prepare-file.is-done {
        border-color: #cfe8e3;
        background: #f3fbf9;
    }
    .prepare-file.is-active {
        border-color: #9fd4cb;
        box-shadow: 0 0 0 2px rgba(26, 127, 114, 0.12);
    }
    .prepare-file.is-error {
        border-color: #f1c0ba;
        background: #fff7f6;
    }
    .prepare-file-icon {
        width: 0.65rem;
        height: 0.65rem;
        border-radius: 999px;
        background: #d5dee8;
    }
    .prepare-file.is-done .prepare-file-icon { background: #1a7f72; }
    .prepare-file.is-active .prepare-file-icon {
        background: #1a7f72;
        box-shadow: 0 0 0 4px rgba(26, 127, 114, 0.18);
    }
    .prepare-file.is-error .prepare-file-icon { background: #b42318; }
    .prepare-file-name {
        font-size: 0.8125rem;
        font-weight: 650;
        color: var(--color-ink);
        word-break: break-word;
    }
    .prepare-file-meta {
        margin-top: 0.1rem;
        font-size: 0.7rem;
        color: var(--color-ink-soft);
        word-break: break-word;
    }
    .prepare-file-status {
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        color: var(--color-ink-soft);
    }
    .prepare-file.is-done .prepare-file-status { color: var(--color-ok); }
    .prepare-file.is-active .prepare-file-status { color: var(--color-accent); }
    .prepare-file.is-error .prepare-file-status { color: var(--color-bad); }
    .prepare-error {
        margin: 0.75rem 0 0;
        font-size: 0.8rem;
        color: var(--color-bad);
    }
    .prepare-note {
        margin: 0.65rem 0 0;
        font-size: 0.78rem;
        color: var(--color-ink-soft);
    }
    .prepare-steps {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        gap: 0.7rem;
    }
    .prepare-step {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 0.7rem;
        align-items: start;
        opacity: 0.55;
    }
    .prepare-step.is-active,
    .prepare-step.is-done { opacity: 1; }
    .prepare-step-num {
        width: 1.55rem;
        height: 1.55rem;
        border-radius: 999px;
        display: grid;
        place-items: center;
        background: #e4ebf2;
        color: var(--color-ink-soft);
        font-size: 0.72rem;
        font-weight: 750;
    }
    .prepare-step.is-active .prepare-step-num,
    .prepare-step.is-done .prepare-step-num {
        background: var(--color-accent);
        color: #fff;
    }
    .prepare-step strong {
        display: block;
        font-size: 0.8125rem;
        color: var(--color-ink);
    }
    .prepare-step p {
        margin: 0.15rem 0 0;
        font-size: 0.75rem;
        line-height: 1.4;
        color: var(--color-ink-soft);
    }
    .prepare-cta {
        width: 100%;
        min-height: 48px;
        justify-content: center;
    }
    .prepare-cta.is-disabled,
    .prepare-cta:disabled {
        opacity: 0.55;
        pointer-events: none;
    }
    .prepare-cancel {
        text-align: center;
        font-size: 0.8125rem;
        font-weight: 650;
        color: var(--color-ink-soft);
        text-decoration: underline;
    }
</style>

<script>
(() => {
    const root = document.getElementById('prepare-root');
    if (!root) return;

    const mode = root.dataset.mode || 'prepare';
    const pack = JSON.parse(root.dataset.pack || '{}');
    const files = pack.files || [];
    const meta = document.getElementById('sync-meta');
    const bar = document.getElementById('sync-bar');
    const pctEl = document.getElementById('sync-pct');
    const stateEl = document.getElementById('sync-state');
    const ring = document.getElementById('sync-ring');
    const errEl = document.getElementById('sync-error');
    const noteEl = document.getElementById('clear-note');
    const startBtn = document.getElementById('start-btn');
    const clearBtn = document.getElementById('clear-cache-btn');
    const stepSync = document.getElementById('step-sync');
    const stepReady = document.getElementById('step-ready');
    const stepBegin = document.getElementById('step-begin');
    const cacheName = 'humanos-anatomy-assets';
    const packKey = `humanos.pack.${pack.pack_version || 'none'}`;
    const fileNodes = new Map(
        [...document.querySelectorAll('.prepare-file[data-zid]')].map((el) => [el.dataset.zid, el])
    );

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

    function setFileState(zid, state, label) {
        const el = fileNodes.get(zid);
        if (!el) return;
        el.classList.remove('is-done', 'is-active', 'is-error');
        if (state) el.classList.add(state);
        const status = el.querySelector('.prepare-file-status');
        if (status) status.textContent = label;
    }

    function setProgress(done, total, label, stateLabel = 'Syncing') {
        const pct = total ? Math.round((done / total) * 100) : 100;
        bar.style.width = `${pct}%`;
        pctEl.textContent = `${pct}%`;
        ring.style.setProperty('--pct', String(pct));
        stateEl.textContent = stateLabel;
        meta.textContent = label;
    }

    function setSteps({ syncing = false, ready = false, begin = false } = {}) {
        stepSync.classList.toggle('is-active', syncing && !ready);
        stepSync.classList.toggle('is-done', ready || begin);
        stepReady.classList.toggle('is-active', ready && !begin);
        stepReady.classList.toggle('is-done', begin);
        stepBegin.classList.toggle('is-active', begin);
    }

    function unlockStart(label) {
        if (mode === 'ready') {
            startBtn.classList.remove('is-disabled');
            startBtn.removeAttribute('aria-disabled');
            startBtn.textContent = label;
        } else {
            startBtn.disabled = false;
            startBtn.textContent = label;
        }
        localStorage.setItem(packKey, '1');
        setSteps({ ready: true, begin: true });
    }

    function lockStart(label) {
        if (mode === 'ready') {
            startBtn.classList.add('is-disabled');
            startBtn.setAttribute('aria-disabled', 'true');
            startBtn.textContent = label;
        } else {
            startBtn.disabled = true;
            startBtn.textContent = label;
        }
    }

    async function cacheHasFile(cache, file) {
        return !!(await cache.match(cacheRequestFor(file)));
    }

    async function clearCachedModels() {
        noteEl.hidden = true;
        errEl.classList.add('hidden');
        errEl.textContent = '';

        if ('caches' in window) {
            await caches.delete(cacheName);
        }

        Object.keys(localStorage)
            .filter((k) => k.startsWith('humanos.pack.'))
            .forEach((k) => localStorage.removeItem(k));

        files.forEach((file) => setFileState(file.zid, null, 'Pending'));
        setProgress(0, Math.max(files.length, 1), 'Cache cleared. Syncing again…', 'Cleared');
        setSteps({ syncing: true });
        lockStart('Waiting for 3D sync…');
        noteEl.hidden = false;
        noteEl.textContent = 'Cached 3D models removed from this browser. Re-syncing now…';

        await syncPack();
    }

    async function syncPack() {
        setSteps({ syncing: true });
        errEl.classList.add('hidden');

        if (!files.length) {
            setProgress(1, 1, 'No 3D models linked — you can begin.', 'Ready');
            unlockStart(mode === 'ready' ? 'Continue to exam' : 'Begin exam');
            return;
        }

        if (!('caches' in window)) {
            files.forEach((file) => setFileState(file.zid, 'is-done', 'Online'));
            setProgress(1, 1, 'Browser cache unavailable — models will load during the exam.', 'Ready');
            unlockStart(mode === 'ready' ? 'Continue to exam' : 'Begin exam');
            return;
        }

        const cache = await caches.open(cacheName);
        let done = 0;

        for (const file of files) {
            if (await cacheHasFile(cache, file)) {
                setFileState(file.zid, 'is-done', 'Cached');
                done += 1;
            } else {
                setFileState(file.zid, null, 'Pending');
            }
        }

        if (done === files.length) {
            setProgress(files.length, files.length, `Ready · ${files.length} models already on this device`, 'Ready');
            setSteps({ ready: true });
            unlockStart(mode === 'ready' ? 'Continue to exam' : 'Begin exam');
            return;
        }

        setProgress(done, files.length, `Downloading ${done}/${files.length} · ${humanSize(pack.total_size)}`, 'Syncing');

        for (const file of files) {
            if (await cacheHasFile(cache, file)) continue;

            setFileState(file.zid, 'is-active', 'Downloading');
            try {
                const res = await fetch(file.url, { credentials: 'same-origin' });
                if (!res.ok) {
                    throw new Error(`Failed to download ${file.filename || file.zid} (${res.status})`);
                }
                await cache.put(cacheRequestFor(file), res.clone());
                setFileState(file.zid, 'is-done', 'Cached');
                done += 1;
                setProgress(done, files.length, `Downloading ${done}/${files.length} · ${humanSize(pack.total_size)}`, 'Syncing');
            } catch (error) {
                setFileState(file.zid, 'is-error', 'Failed');
                throw error;
            }
        }

        setProgress(files.length, files.length, `Ready · ${files.length} models cached`, 'Ready');
        unlockStart(mode === 'ready' ? 'Continue to exam' : 'Begin exam');
    }

    clearBtn?.addEventListener('click', () => {
        clearBtn.disabled = true;
        clearCachedModels()
            .catch((err) => {
                errEl.classList.remove('hidden');
                errEl.textContent = err.message || 'Could not clear cache.';
            })
            .finally(() => {
                clearBtn.disabled = false;
            });
    });

    syncPack().catch((err) => {
        errEl.classList.remove('hidden');
        errEl.textContent = err.message || 'Sync failed. Check your connection and retry.';
        if (mode === 'ready') {
            startBtn.classList.remove('is-disabled');
            startBtn.removeAttribute('aria-disabled');
            startBtn.textContent = 'Continue anyway';
        } else {
            startBtn.disabled = false;
            startBtn.textContent = 'Begin exam anyway';
        }
        setSteps({ ready: true, begin: true });
    });
})();
</script>
