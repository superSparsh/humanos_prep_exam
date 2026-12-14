<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Exam') · HumanOS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script type="importmap">
    {
      "imports": {
        "three": "https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js",
        "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/"
      }
    }
    </script>
    <style>
        :root {
            --exam-ink: #12263a;
            --exam-muted: #5b7085;
            --exam-line: #d5dee8;
            --exam-bg: #edf2f7;
            --exam-card: #ffffff;
            --exam-accent: #1a7f72;
            --exam-review: #b54708;
            --exam-sans: var(--font-sans, Inter, -apple-system, BlinkMacSystemFont, sans-serif);
            --exam-display: var(--font-display, Inter, -apple-system, BlinkMacSystemFont, sans-serif);
        }
        body.exam-body {
            margin: 0;
            color: var(--exam-ink);
            background:
                radial-gradient(ellipse 70% 40% at 0% 0%, rgba(26, 127, 114, 0.08), transparent 50%),
                var(--exam-bg);
            font-family: var(--exam-sans);
            font-size: 14px;
            line-height: 1.5;
            letter-spacing: -0.01em;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }
        .exam-top {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(255,255,255,0.96);
            border-bottom: 1px solid var(--exam-line);
            backdrop-filter: blur(8px);
        }
        .exam-top-inner {
            max-width: 1080px;
            margin: 0 auto;
            padding: 10px 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px 16px;
            align-items: center;
            justify-content: space-between;
        }
        @media (min-width: 640px) {
            .exam-top-inner { padding: 12px 20px; }
        }
        .exam-kicker {
            font-size: 0.6875rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--exam-muted);
        }
        .exam-title {
            font-family: var(--exam-sans);
            font-size: 0.9375rem;
            font-weight: 600;
            line-height: 1.35;
            letter-spacing: -0.015em;
            margin: 2px 0 0;
            color: var(--exam-ink);
            overflow-wrap: anywhere;
        }
        .exam-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .exam-chip {
            border: 1px solid var(--exam-line);
            background: #fff;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.3;
            color: var(--exam-ink);
        }
        .exam-chip strong {
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }
        .exam-timer {
            background: var(--exam-ink);
            color: #fff !important;
            border-radius: 8px;
            padding: 6px 12px;
            font-family: var(--exam-sans);
            font-size: 0.8125rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            font-variant-numeric: tabular-nums;
            min-width: 64px;
            text-align: center;
        }
        .exam-shell {
            max-width: 1080px;
            margin: 0 auto;
            padding: 14px;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 14px;
            align-items: start;
        }
        @media (min-width: 640px) {
            .exam-shell { padding: 18px 20px; gap: 16px; }
        }
        @media (min-width: 961px) {
            .exam-shell { grid-template-columns: minmax(0, 1fr) 248px; }
        }
        .exam-card, .exam-side {
            background: var(--exam-card);
            border: 1px solid var(--exam-line);
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(16,42,67,0.04);
        }
        .exam-card { padding: 18px 16px; }
        @media (min-width: 640px) {
            .exam-card { padding: 22px 24px; }
        }
        .exam-side {
            padding: 14px;
            position: static;
        }
        @media (min-width: 961px) {
            .exam-side {
                padding: 16px;
                position: sticky;
                top: 72px;
            }
        }
        .exam-q-label {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
            margin-bottom: 10px;
        }
        .exam-q-label span {
            font-size: 0.6875rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--exam-muted);
        }
        .exam-badge {
            background: #f1f5f9;
            color: var(--exam-muted);
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 0.6875rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            font-variant-numeric: tabular-nums;
        }
        .exam-stem {
            font-family: var(--exam-sans);
            font-size: 1.0625rem;
            font-weight: 600;
            line-height: 1.55;
            letter-spacing: -0.011em;
            color: var(--exam-ink) !important;
            margin: 0 0 16px;
            max-width: none;
        }
        .exam-hint {
            background: #f4f7fb;
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 0.75rem;
            line-height: 1.45;
            color: var(--exam-muted);
            margin-bottom: 14px;
        }
        .exam-viewer {
            position: relative;
            width: 100%;
            max-width: 100%;
            margin: 0 0 18px;
            border: 1px solid var(--exam-line);
            border-radius: 14px;
            overflow: hidden;
            background:
                radial-gradient(ellipse 60% 50% at 50% 40%, rgba(26, 127, 114, 0.1), transparent 70%),
                linear-gradient(180deg, #132433 0%, #0d1822 100%);
            min-height: 320px;
            aspect-ratio: 16 / 9;
        }
        .exam-viewer model-viewer {
            width: 100%;
            height: 100%;
            min-height: 320px;
            --progress-bar-color: var(--exam-accent);
            --progress-bar-height: 2px;
        }
        .exam-viewer #anatomy-viewer,
        .anatomy-context-host {
            width: 100%;
            height: 100%;
            min-height: 320px;
            display: block;
        }
        .exam-viewer-hint {
            position: absolute;
            left: 12px;
            bottom: 10px;
            z-index: 1;
            padding: 4px 8px;
            border-radius: 6px;
            background: rgba(15, 28, 40, 0.55);
            color: #c5d2de;
            font-size: 0.6875rem;
            font-weight: 500;
            letter-spacing: 0.01em;
            pointer-events: none;
        }
        .exam-sync.is-open ~ .exam-viewer-hint { display: none; }
        .exam-sync {
            position: absolute;
            inset: 0;
            z-index: 2;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 20px;
            text-align: center;
            background: rgba(15, 28, 40, 0.92);
            color: #e8eef4;
        }
        .exam-sync.is-open { display: flex; }
        .exam-sync h3 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: -0.015em;
        }
        .exam-sync p {
            margin: 0;
            max-width: 32ch;
            font-size: 0.8125rem;
            line-height: 1.5;
            color: #a8b7c7;
        }
        .exam-sync-meta {
            font-size: 0.75rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            color: #d5dee8;
        }
        .exam-sync-bar {
            width: min(100%, 240px);
            height: 6px;
            border-radius: 999px;
            background: rgba(255,255,255,0.12);
            overflow: hidden;
        }
        .exam-sync-bar > span {
            display: block;
            height: 100%;
            width: 0%;
            background: var(--exam-accent);
            transition: width 0.2s ease;
        }
        .exam-sync-error {
            color: #ffb4a8;
            font-size: 0.75rem;
        }
        .exam-viewer-empty {
            display: grid;
            place-items: center;
            min-height: 320px;
            padding: 20px;
            color: #a8b7c7;
            font-size: 0.8125rem;
            text-align: center;
        }
        .exam-btn-ghost {
            background: transparent;
            border-color: transparent;
            color: var(--exam-muted);
        }
        .exam-btn-ghost:hover {
            background: #f4f7fb;
            border-color: var(--exam-line);
            color: var(--exam-ink);
        }
        .exam-side-submit {
            width: 100%;
            margin-top: 16px;
        }
        .exam-options {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }
        @media (min-width: 720px) {
            .exam-options { grid-template-columns: 1fr 1fr; gap: 10px; }
        }
        .exam-choice {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 10px;
            align-items: start;
            border: 1px solid var(--exam-line);
            background: #fff;
            border-radius: 10px;
            padding: 11px 12px;
            cursor: pointer;
            color: var(--exam-ink);
            font-family: var(--exam-sans);
            transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
        }
        .exam-choice:hover { border-color: var(--exam-accent); }
        .exam-choice.is-selected {
            border-color: var(--exam-accent);
            background: #e6f5f2;
            box-shadow: 0 0 0 2px rgba(26,127,114,0.12);
        }
        .exam-choice input { position: absolute; opacity: 0; pointer-events: none; }
        .exam-choice-key {
            display: inline-grid;
            place-items: center;
            min-width: 1.5rem;
            height: 1.5rem;
            padding: 0 0.35rem;
            border-radius: 6px;
            background: #eef2f6;
            color: var(--exam-ink);
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0;
            text-transform: none;
            line-height: 1;
        }
        .exam-choice.is-selected .exam-choice-key {
            background: var(--exam-accent);
            color: #fff;
        }
        .exam-choice-text {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--exam-ink);
            line-height: 1.5;
            letter-spacing: -0.01em;
            padding-top: 1px;
        }
        .exam-choice.is-correct {
            border-color: var(--exam-accent);
            background: #e6f5f2;
        }
        .exam-choice.is-wrong {
            border-color: #f1c0ba;
            background: #fff7f6;
        }
        .exam-feedback {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid var(--exam-line);
            background: #f3f6fa;
        }
        .exam-feedback.hidden { display: none; }
        .exam-feedback.is-ok {
            border-color: rgba(26,127,114,0.35);
            background: #e6f5f2;
        }
        .exam-feedback.is-bad {
            border-color: #f1c0ba;
            background: #fff7f6;
        }
        .exam-feedback-title {
            font-size: 0.8125rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            margin-bottom: 6px;
        }
        .exam-feedback.is-ok .exam-feedback-title { color: var(--exam-accent); }
        .exam-feedback.is-bad .exam-feedback-title { color: #b42318; }
        .exam-feedback-body,
        .exam-feedback-extra,
        .exam-feedback-key {
            margin: 0;
            font-size: 0.8125rem;
            line-height: 1.5;
            color: var(--exam-ink);
        }
        .exam-feedback-extra,
        .exam-feedback-key { margin-top: 8px; }
        .exam-feedback-extra.hidden,
        .exam-feedback-key.hidden { display: none; }
        .exam-actions {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid var(--exam-line);
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: space-between;
            align-items: center;
        }
        .exam-actions-left, .exam-actions-right {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .exam-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            padding: 8px 12px;
            min-height: 2.25rem;
            font-family: var(--exam-sans);
            font-size: 0.8125rem;
            font-weight: 600;
            letter-spacing: -0.01em;
            text-decoration: none;
            border: 1px solid var(--exam-line);
            background: #fff;
            color: var(--exam-ink);
            cursor: pointer;
        }
        .exam-btn-primary {
            background: var(--exam-accent);
            border-color: var(--exam-accent);
            color: #fff;
        }
        .exam-side h2 {
            font-family: var(--exam-sans);
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.3;
            letter-spacing: -0.015em;
            margin: 0;
            color: var(--exam-ink);
        }
        .exam-side p {
            margin: 4px 0 12px;
            font-size: 0.75rem;
            line-height: 1.45;
            color: var(--exam-muted);
        }
        .exam-palette {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 6px;
        }
        .q-pill {
            width: 100%;
            aspect-ratio: 1;
            border-radius: 8px;
            border: 1px solid var(--exam-line);
            background: #fff;
            color: var(--exam-ink);
            font-family: var(--exam-sans);
            font-size: 0.75rem;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }
        .q-pill.is-current { outline: 2px solid var(--exam-accent); outline-offset: 1px; }
        .q-pill.is-answered { background: var(--exam-accent); color: #fff; border-color: var(--exam-accent); }
        .q-pill.is-review { background: var(--exam-review); color: #fff; border-color: var(--exam-review); }
        .q-pill.is-answered.is-review {
            background: linear-gradient(135deg, var(--exam-accent) 55%, var(--exam-review) 55%);
        }
        .exam-legend {
            margin-top: 14px;
            display: grid;
            gap: 6px;
            font-size: 0.75rem;
            line-height: 1.35;
            color: var(--exam-muted);
        }
        .exam-legend-row { display: flex; align-items: center; gap: 8px; }
        .exam-legend .q-pill { width: 22px; height: 22px; aspect-ratio: auto; font-size: 0.625rem; }
        .exam-modal {
            position: fixed;
            inset: 0;
            background: rgba(16,42,67,0.5);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 60;
        }
        .exam-modal.is-open { display: flex; }
        .exam-modal-card {
            width: 100%;
            max-width: 400px;
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            color: var(--exam-ink);
            font-family: var(--exam-sans);
        }
        .exam-modal-card h3 {
            font-family: var(--exam-sans);
            font-size: 1.125rem;
            font-weight: 600;
            line-height: 1.3;
            letter-spacing: -0.02em;
            margin: 0 0 6px;
        }
        .exam-modal-card p,
        .exam-modal-card li {
            font-size: 0.875rem;
            line-height: 1.55;
        }
    </style>
</head>
<body class="exam-body">
@yield('content')
@stack('scripts')
</body>
</html>
