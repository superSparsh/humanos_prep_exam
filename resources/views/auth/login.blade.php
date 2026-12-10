<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · HumanOS Exam Prep Lab</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-shell min-h-screen text-white">
<div class="mx-auto grid min-h-screen w-full max-w-6xl items-center gap-8 px-4 py-10 sm:px-6 sm:py-12 lg:grid-cols-2 lg:gap-10">
    <div class="space-y-5 sm:space-y-7">
        <div class="inline-flex items-center gap-2 rounded-lg border border-white/15 bg-white/8 px-3 py-1.5 text-[0.68rem] font-semibold uppercase tracking-[0.06em]">
            <span class="h-1.5 w-1.5 rounded-sm bg-teal-300"></span>
            Anatomy Exam Platform
        </div>
        <div>
            <div class="text-sm font-semibold uppercase tracking-[0.06em] text-teal-200/80">HumanOS</div>
            <h1 class="mt-2 font-display text-[clamp(1.85rem,5vw,2.5rem)] leading-[1.1] tracking-tight">Exam Prep Lab</h1>
        </div>
        <p class="max-w-md text-sm leading-relaxed text-white/75 sm:text-[0.9375rem]">
            Timed quizzes, question bank control, analytics, and APIs for the mobile anatomy trainer - one Laravel workspace for admins, professors, and students.
        </p>
        <div class="flex flex-wrap gap-2 text-sm">
            <span class="rounded-lg border border-white/15 bg-white/8 px-3 py-2">Admin control</span>
            <span class="rounded-lg border border-white/15 bg-white/8 px-3 py-2">Professor tools</span>
            <span class="rounded-lg border border-white/15 bg-white/8 px-3 py-2">Student exams</span>
        </div>
    </div>

    <div class="panel w-full p-5 text-ink sm:p-8">
        <h2 class="font-display text-xl tracking-tight">Sign in</h2>
        <p class="mt-1 text-sm text-ink-soft">Use your college-issued account.</p>

        @if($errors->any())
            <div class="flash-error mt-4">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" class="input" type="email" name="email" value="{{ old('email', 'admin@humanos.test') }}" required autofocus autocomplete="username">
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input id="password" class="input" type="password" name="password" value="password" required autocomplete="current-password">
            </div>
            <label class="flex items-center gap-2 text-sm text-ink-soft">
                <input type="checkbox" name="remember" class="rounded border-line">
                Remember me
            </label>
            <button class="btn-primary w-full">Enter workspace</button>
        </form>

        <div class="mt-6 rounded-xl border border-line bg-paper px-4 py-3 text-xs leading-relaxed text-ink-soft">
            Demo: admin@humanos.test / professor@humanos.test / student@humanos.test<br>
            Password: <strong class="text-ink">password</strong>
        </div>
    </div>
</div>
</body>
</html>
