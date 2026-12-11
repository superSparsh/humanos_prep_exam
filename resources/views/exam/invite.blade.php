<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $quiz->title }} · Exam invite</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-shell min-h-screen text-white">
<div class="mx-auto flex min-h-screen max-w-xl items-center px-4 py-10 sm:px-6 sm:py-12">
    <div class="panel w-full p-5 text-ink sm:p-8">
        <div class="inline-flex items-center gap-2 text-[0.68rem] font-semibold uppercase tracking-[0.06em] text-accent">
            <span class="h-1.5 w-1.5 rounded-sm bg-accent"></span>
            One-time exam link
        </div>
        <h1 class="mt-3 font-display text-xl leading-snug tracking-tight sm:text-2xl">{{ $quiz->title }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-ink-soft">{{ $quiz->description ?: 'Practice link. This link can be used only once.' }}</p>

        <div class="mt-5 flex flex-wrap gap-2 text-sm">
            {{-- Client: hide duration / pass mark --}}
            {{-- <span class="badge badge-muted">{{ $quiz->duration_minutes }} minutes</span> --}}
            {{-- <span class="badge badge-muted">Pass {{ $quiz->pass_mark }}%</span> --}}
            <span class="badge badge-muted">{{ $quiz->questions()->count() }} questions</span>
        </div>

        @if($errors->any())
            <div class="flash-error mt-4">{{ $errors->first() }}</div>
        @endif

        @if(! $usable)
            <div class="flash-error mt-6">This link is no longer valid (used, expired, or inactive).</div>
            <a href="{{ route('login') }}" class="btn-secondary mt-4 inline-flex">Go to login</a>
        @else
            <form method="POST" action="{{ $invite->startUrl() }}" class="mt-6 space-y-4">
                @csrf
                @guest
                    <div>
                        <label class="label">Full name</label>
                        <input class="input" name="name" value="{{ old('name') }}" required>
                    </div>
                    <div>
                        <label class="label">Email</label>
                        <input class="input" type="email" name="email" value="{{ old('email') }}" required>
                    </div>
                    <div>
                        <label class="label">Student ID (optional)</label>
                        <input class="input" name="student_code" value="{{ old('student_code') }}">
                    </div>
                @else
                    <div class="rounded-xl border border-line bg-paper p-4 text-sm">
                        Signed in as <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}).
                        Starting will consume this one-time link.
                    </div>
                @endguest
                <button class="btn-primary w-full">Start exam</button>
            </form>
        @endif
    </div>
</div>
</body>
</html>
