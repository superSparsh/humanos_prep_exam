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
    // Student prepare UI: sync needs zid/url/version/size only — no filenames in the page.
    $studentPack = [
        'pack_version' => $packManifest['pack_version'] ?? null,
        'total_files' => $totalFiles,
        'total_size' => $totalBytes,
        'files' => collect($files)->map(fn (array $file) => [
            'zid' => $file['zid'] ?? null,
            'size' => $file['size'] ?? 0,
            'version' => $file['version'] ?? null,
            'url' => $file['url'] ?? null,
        ])->values()->all(),
    ];
@endphp

<div class="prepare-page">
    <div class="prepare-shell"
         id="prepare-root"
         data-mode="{{ $mode }}"
         data-pack='@json($studentPack)'
         data-start-url="{{ $startAction }}">

        <div class="prepare-simple">
            <div class="prepare-simple-copy">
                <p class="prepare-kicker">Timed test</p>
                <h1 class="prepare-title">{{ $quiz->title }}</h1>
                @if(filled($quiz->description))
                    <p class="prepare-lede">{{ $quiz->description }}</p>
                @endif
                <div class="prepare-badges">
                    <span class="badge badge-muted">{{ $questionsCount }} questions</span>
                    <span class="badge badge-muted">{{ $quiz->duration_minutes }} min</span>
                    <span class="badge badge-muted">Pass {{ $quiz->pass_mark }}%</span>
                </div>
            </div>

            <div class="prepare-simple-sync" aria-live="polite">
                <div class="prepare-ring" id="sync-ring" style="--pct: 0;">
                    <div class="prepare-ring-inner">
                        <span class="prepare-ring-pct" id="sync-pct">0%</span>
                        <span class="prepare-ring-sub" id="sync-state">Checking</span>
                    </div>
                </div>
                <div class="prepare-simple-progress">
                    <div class="prepare-progress-track" aria-hidden="true">
                        <div class="prepare-progress-bar" id="sync-bar" style="width:0%"></div>
                    </div>
                    <p class="prepare-ring-meta" id="sync-meta">Preparing…</p>
                    <p class="prepare-sync-hint" id="sync-hint" hidden></p>
                    <p class="prepare-error hidden" id="sync-error"></p>
                    <p class="prepare-note" id="clear-note" hidden></p>
                    @if(!empty($packManifest['missing_zids']))
                        <p class="prepare-error">Some required 3D models are unavailable. Contact your instructor.</p>
                    @endif
                </div>
            </div>

            <div class="prepare-simple-actions">
                {{-- Keep hidden step markers for existing JS --}}
                <span id="step-sync" class="hidden"></span>
                <span id="step-ready" class="hidden"></span>
                <span id="step-begin" class="hidden"></span>
                <span id="pack-summary" class="hidden"></span>
                <button type="button" class="btn-ghost btn-sm" id="clear-cache-btn">Clear cache</button>

                @if($mode === 'ready')
                    <a href="{{ $startAction }}"
                       class="btn-primary prepare-cta is-disabled"
                       id="start-btn"
                       aria-disabled="true">
                        Preparing…
                    </a>
                @else
                    <form method="POST" action="{{ $startAction }}" id="start-form" class="prepare-start-form">
                        @csrf
                        <button type="submit" class="btn-primary prepare-cta" id="start-btn" disabled>
                            Preparing…
                        </button>
                    </form>
                @endif

                <a href="{{ route('student.exams.index') }}" class="prepare-cancel">Back to exams</a>
            </div>
        </div>
    </div>
</div>

<style>
    .prepare-page {
        margin: -0.25rem auto 0;
        max-width: 560px;
    }
    .prepare-shell {
        overflow: hidden;
        border: 1px solid var(--color-line);
        border-radius: 1rem;
        background: #fff;
        box-shadow: 0 10px 30px rgba(15, 33, 51, 0.06);
    }
    .prepare-simple {
        display: grid;
        gap: 1.25rem;
        padding: 1.35rem 1.35rem 1.4rem;
    }
    .prepare-kicker {
        margin: 0;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--color-accent);
    }
    .prepare-title {
        margin: 0.45rem 0 0;
        font-size: 1.25rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--color-ink);
        line-height: 1.3;
    }
    .prepare-lede {
        margin: 0.55rem 0 0;
        font-size: 0.875rem;
        line-height: 1.5;
        color: var(--color-ink-soft);
    }
    .prepare-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-top: 0.9rem;
    }
    .prepare-simple-sync {
        display: grid;
        gap: 0.9rem;
        justify-items: center;
        padding: 1rem;
        border: 1px solid var(--color-line);
        border-radius: 0.9rem;
        background: #f7fafc;
    }
    .prepare-ring {
        --pct: 0;
        width: 96px;
        height: 96px;
        border-radius: 999px;
        background: conic-gradient(var(--color-accent) calc(var(--pct) * 1%), #dfe7ee 0);
        display: grid;
        place-items: center;
    }
    .prepare-ring-inner {
        width: 74px;
        height: 74px;
        border-radius: 999px;
        background: #fff;
        display: grid;
        place-content: center;
        gap: 0.1rem;
    }
    .prepare-ring-pct {
        font-size: 1.15rem;
        font-weight: 750;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.03em;
        color: var(--color-ink);
        line-height: 1;
    }
    .prepare-ring-sub {
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: var(--color-ink-soft);
    }
    .prepare-simple-progress {
        width: 100%;
        text-align: center;
    }
    .prepare-progress-track {
        width: 100%;
        height: 0.4rem;
        border-radius: 999px;
        background: #e4ebf2;
        overflow: hidden;
    }
    .prepare-progress-bar {
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #14665c, #1a7f72);
        transition: width 0.2s ease;
    }
    .prepare-ring-meta {
        margin: 0.65rem 0 0;
        font-size: 0.8125rem;
        font-weight: 650;
        color: var(--color-ink);
    }
    .prepare-sync-hint,
    .prepare-note {
        margin: 0.4rem 0 0;
        font-size: 0.75rem;
        color: var(--color-ink-soft);
    }
    .prepare-error {
        margin: 0.5rem 0 0;
        font-size: 0.8rem;
        color: var(--color-bad);
    }
    .prepare-simple-actions {
        display: grid;
        gap: 0.65rem;
        justify-items: stretch;
    }
    .prepare-start-form {
        margin: 0;
    }
    .prepare-cta {
        width: 100%;
        min-height: 46px;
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
    #clear-cache-btn {
        justify-self: center;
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
    const hintEl = document.getElementById('sync-hint');

    function humanSize(bytes) {
        const n = Number(bytes) || 0;
        if (n < 1024) {
            return '';
        }
        const units = ['KB', 'MB', 'GB'];
        let value = n / 1024;
        let i = 0;
        while (value >= 1024 && i < units.length - 1) {
            value /= 1024;
            i += 1;
        }
        return `${value.toFixed(1)} ${units[i]}`;
    }

    function sizeSuffix() {
        const size = humanSize(pack.total_size);
        return size ? ` · ${size}` : '';
    }

    function cacheRequestFor(file) {
        return new Request(`https://anatomy.local/pack/${encodeURIComponent(file.zid)}?v=${encodeURIComponent(file.version)}`);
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

        setProgress(0, Math.max(files.length, 1), 'Clearing cache…', 'Cleared');
        if (hintEl) {
            hintEl.hidden = true;
        }
        setSteps({ syncing: true });
        lockStart('Preparing…');
        noteEl.hidden = true;

        await syncPack();
    }

    async function syncPack() {
        setSteps({ syncing: true });
        errEl.classList.add('hidden');

        if (!files.length) {
            setProgress(1, 1, 'Ready', 'Ready');
            unlockStart(mode === 'ready' ? 'Continue to exam' : 'Begin exam');
            return;
        }

        if (!('caches' in window)) {
            setProgress(1, 1, 'Ready', 'Ready');
            unlockStart(mode === 'ready' ? 'Continue to exam' : 'Begin exam');
            return;
        }

        const cache = await caches.open(cacheName);
        let done = 0;

        for (const file of files) {
            if (await cacheHasFile(cache, file)) {
                done += 1;
            }
        }

        if (done === files.length) {
            setProgress(files.length, files.length, 'Ready', 'Ready');
            setSteps({ ready: true });
            unlockStart(mode === 'ready' ? 'Continue to exam' : 'Begin exam');
            return;
        }

        const pctLabel = (finished) => {
            const pct = Math.round((finished / files.length) * 100);
            return `Preparing ${pct}%${sizeSuffix()}`;
        };

        setProgress(done, files.length, pctLabel(done), 'Syncing');

        for (const file of files) {
            if (await cacheHasFile(cache, file)) continue;

            try {
                const res = await fetch(file.url, { credentials: 'same-origin' });
                if (!res.ok) {
                    throw new Error(`Failed to download a required model (${res.status})`);
                }
                await cache.put(cacheRequestFor(file), res.clone());
                done += 1;
                setProgress(done, files.length, pctLabel(done), 'Syncing');
            } catch (error) {
                throw error;
            }
        }

        setProgress(files.length, files.length, 'Ready', 'Ready');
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
