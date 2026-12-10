@extends('layouts.app')

@section('eyebrow', 'Exams')
@section('title', 'Prepare · '.$quiz->title)

@section('content')
<div class="mx-auto max-w-2xl">
    <div class="panel overflow-hidden p-0">
        <div class="border-b border-line px-5 py-5 sm:px-6"
             style="background: radial-gradient(ellipse 70% 80% at 10% 0%, rgba(26,127,114,0.12), transparent 55%), #fff;">
            <div class="text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">Before you begin</div>
            <h1 class="mt-2 section-title">{{ $quiz->title }}</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-soft">
                All 3D anatomy models for this exam will download and cache on this device first.
                The timer starts only after you begin.
            </p>
            <div class="mt-4 flex flex-wrap gap-2 text-sm">
                <span class="badge badge-muted">{{ $quiz->questions_count ?? $quiz->questions()->count() }} questions</span>
                <span class="badge badge-muted">{{ $quiz->duration_minutes }} min</span>
                <span class="badge badge-muted">Pass {{ $quiz->pass_mark }}%</span>
                <span class="badge badge-muted" id="pack-size-badge">
                    {{ $packManifest['total_files'] }} models
                    @if(($packManifest['total_size'] ?? 0) > 0)
                        · {{ number_format($packManifest['total_size'] / 1048576, 1) }} MB
                    @endif
                </span>
            </div>
        </div>

        <div class="px-5 py-6 sm:px-6" id="prepare-root"
             data-pack='@json($packManifest)'
             data-start-url="{{ route('student.exams.start', $quiz) }}">
            <div class="rounded-xl border border-line bg-paper p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">3D pack sync</h2>
                        <p class="mt-1 text-sm text-ink-soft" id="sync-meta">Checking cache…</p>
                    </div>
                    <span class="badge badge-muted" id="sync-pct">0%</span>
                </div>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-white">
                    <div id="sync-bar" class="h-full rounded-full bg-accent transition-all duration-200" style="width:0%"></div>
                </div>
                <p class="mt-3 hidden text-sm text-bad" id="sync-error"></p>
                @if(!empty($packManifest['missing_zids']))
                    <p class="mt-3 text-sm text-bad">
                        Missing assets on server:
                        {{ implode(', ', $packManifest['missing_zids']) }}
                    </p>
                @endif
            </div>

            <form method="POST" action="{{ route('student.exams.start', $quiz) }}" class="mt-5" id="start-form">
                @csrf
                <button type="submit" class="btn-primary w-full" id="start-btn" disabled>
                    Waiting for 3D sync…
                </button>
            </form>
            <a href="{{ route('student.exams.index') }}" class="mt-3 inline-flex w-full justify-center text-sm font-semibold text-ink-soft underline">Cancel</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const root = document.getElementById('prepare-root');
    if (!root) return;

    const pack = JSON.parse(root.dataset.pack || '{}');
    const meta = document.getElementById('sync-meta');
    const bar = document.getElementById('sync-bar');
    const pctEl = document.getElementById('sync-pct');
    const errEl = document.getElementById('sync-error');
    const startBtn = document.getElementById('start-btn');
    const cacheName = 'humanos-anatomy-assets';
    const packKey = `humanos.pack.${pack.pack_version || 'none'}`;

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

    function setProgress(done, total, label) {
        const pct = total ? Math.round((done / total) * 100) : 100;
        bar.style.width = `${pct}%`;
        pctEl.textContent = `${pct}%`;
        meta.textContent = label;
    }

    function enableStart() {
        startBtn.disabled = false;
        startBtn.textContent = 'Begin exam';
        localStorage.setItem(packKey, '1');
    }

    async function cacheHasPack(cache) {
        const files = pack.files || [];
        if (!files.length) return true;
        for (const file of files) {
            if (!(await cache.match(cacheRequestFor(file)))) return false;
        }
        return true;
    }

    async function syncPack() {
        const files = pack.files || [];
        if (!files.length) {
            setProgress(1, 1, 'No 3D models linked — you can begin.');
            enableStart();
            return;
        }

        if (!('caches' in window)) {
            setProgress(1, 1, 'Browser cache unavailable — models will load during the exam.');
            enableStart();
            return;
        }

        const cache = await caches.open(cacheName);
        if (await cacheHasPack(cache)) {
            setProgress(files.length, files.length, `Ready · ${files.length} models cached`);
            enableStart();
            return;
        }

        let done = 0;
        setProgress(0, files.length, `Downloading 0/${files.length} · ${humanSize(pack.total_size)}`);

        for (const file of files) {
            const cached = await cache.match(cacheRequestFor(file));
            if (!cached) {
                const res = await fetch(file.url, { credentials: 'same-origin' });
                if (!res.ok) {
                    throw new Error(`Failed to download ${file.filename || file.zid} (${res.status})`);
                }
                await cache.put(cacheRequestFor(file), res.clone());
            }
            done += 1;
            setProgress(done, files.length, `Downloading ${done}/${files.length} · ${humanSize(pack.total_size)}`);
        }

        setProgress(files.length, files.length, `Ready · ${files.length} models cached`);
        enableStart();
    }

    syncPack().catch((err) => {
        errEl.hidden = false;
        errEl.classList.remove('hidden');
        errEl.textContent = err.message || 'Sync failed. Check your connection and retry.';
        startBtn.disabled = false;
        startBtn.textContent = 'Retry sync / begin anyway';
        startBtn.onclick = (e) => {
            if (startBtn.textContent.includes('Retry')) {
                e.preventDefault();
                errEl.classList.add('hidden');
                startBtn.disabled = true;
                startBtn.textContent = 'Waiting for 3D sync…';
                startBtn.onclick = null;
                syncPack().catch((error) => {
                    errEl.classList.remove('hidden');
                    errEl.textContent = error.message || 'Sync failed';
                    startBtn.disabled = false;
                    startBtn.textContent = 'Begin exam anyway';
                });
            }
        };
    });
})();
</script>
@endpush
