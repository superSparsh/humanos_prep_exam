@extends('layouts.app')

@section('eyebrow', 'Admin')
@section('title', 'System Settings')

@section('actions')
    <button type="submit" form="settings-form" class="btn-primary">Save settings</button>
@endsection

@section('content')
@php
    $groupMeta = [
        'general' => [
            'title' => 'General',
            'blurb' => 'Workspace identity and support contact.',
        ],
        'content' => [
            'title' => 'Content & assets',
            'blurb' => 'Versions, release channel, CDN hosting, and 3D highlight colour.',
        ],
        'quiz' => [
            'title' => 'Quiz defaults',
            'blurb' => 'Defaults used when creating new quizzes and mobile score breaks.',
        ],
        'mobile' => [
            'title' => 'Mobile app',
            'blurb' => 'Behaviour for the anatomy trainer client.',
        ],
    ];
@endphp

<form id="settings-form" method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5">
    @csrf
    @method('PUT')

    <div class="panel flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="text-sm font-semibold tracking-tight">Configuration</div>
            <p class="mt-0.5 text-sm text-ink-soft">Changes apply after save. CDN and version values affect mobile packs.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.assets.index') }}" class="btn-ghost btn-sm">3D Assets</a>
            <button type="submit" class="btn-primary btn-sm sm:hidden">Save settings</button>
        </div>
    </div>

    @foreach($groups as $group => $settings)
        @php
            $meta = $groupMeta[$group] ?? [
                'title' => str_replace('_', ' ', $group),
                'blurb' => null,
            ];
        @endphp
        <section class="panel overflow-hidden">
            <div class="border-b border-line px-5 py-4">
                <h2 class="section-title capitalize">{{ $meta['title'] }}</h2>
                @if(! empty($meta['blurb']))
                    <p class="mt-0.5 text-sm text-ink-soft">{{ $meta['blurb'] }}</p>
                @endif
            </div>

            <div class="divide-y divide-line">
                @foreach($settings as $setting)
                    @php
                        $fieldId = 'setting-'.$setting->key;
                        $oldValue = old('settings.'.$setting->key, $setting->value);
                        $isWide = in_array($setting->key, ['assets_cdn_base_url', 'app_name', 'support_email'], true);
                        $isColour = $setting->key === 'highlight_colour';
                        $isChannel = $setting->key === 'release_channel';
                    @endphp

                    {{-- Client: hide quiz duration (kept for later) --}}
                    @if($setting->key === 'default_duration_minutes')
                        <input type="hidden" name="settings[{{ $setting->key }}]" value="{{ $oldValue }}">
                        @continue
                    @endif
                    <div class="grid gap-3 px-5 py-4 {{ $isWide || $setting->type === 'boolean' ? '' : 'sm:grid-cols-[minmax(0,14rem)_minmax(0,1fr)] sm:items-start' }}">
                        <div class="min-w-0">
                            <label class="text-sm font-semibold tracking-tight text-ink" for="{{ $fieldId }}">{{ $setting->label }}</label>
                            @if($setting->description)
                                <p class="mt-0.5 text-xs leading-relaxed text-ink-soft">{{ $setting->description }}</p>
                            @endif
                            <div class="mt-1 font-mono text-[0.65rem] text-ink-soft/80">{{ $setting->key }}</div>
                        </div>

                        <div class="min-w-0 {{ $setting->type === 'boolean' ? 'sm:justify-self-end' : '' }}">
                            @if($setting->type === 'boolean')
                                <label class="inline-flex cursor-pointer items-center gap-3 rounded-lg border border-line bg-paper/40 px-3 py-2.5">
                                    <span class="relative inline-flex h-5 w-9 shrink-0 items-center">
                                        <input
                                            id="{{ $fieldId }}"
                                            type="checkbox"
                                            name="settings[{{ $setting->key }}]"
                                            value="1"
                                            class="peer sr-only"
                                            @checked($setting->castedValue())
                                            onchange="this.closest('label').querySelector('[data-toggle-label]').textContent = this.checked ? 'Enabled' : 'Disabled'"
                                        >
                                        <span class="absolute inset-0 rounded-full bg-line transition peer-checked:bg-accent"></span>
                                        <span class="absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow transition peer-checked:translate-x-4"></span>
                                    </span>
                                    <span data-toggle-label class="text-sm font-medium text-ink">
                                        {{ $setting->castedValue() ? 'Enabled' : 'Disabled' }}
                                    </span>
                                </label>
                            @elseif($isChannel)
                                <select id="{{ $fieldId }}" class="select max-w-xs" name="settings[{{ $setting->key }}]">
                                    <option value="development" @selected($oldValue === 'development')>Development</option>
                                    <option value="production" @selected($oldValue === 'production')>Production</option>
                                </select>
                            @elseif($isColour)
                                <div class="flex max-w-xs items-center gap-2">
                                    <input
                                        type="color"
                                        value="{{ preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $oldValue) ? $oldValue : '#E85D04' }}"
                                        class="h-10 w-12 cursor-pointer rounded-lg border border-line bg-white p-1"
                                        oninput="document.getElementById('{{ $fieldId }}').value = this.value"
                                        aria-label="Pick {{ $setting->label }}"
                                    >
                                    <input
                                        id="{{ $fieldId }}"
                                        class="input font-mono"
                                        type="text"
                                        name="settings[{{ $setting->key }}]"
                                        value="{{ $oldValue }}"
                                        placeholder="#E85D04"
                                        pattern="^#([0-9A-Fa-f]{6})$"
                                    >
                                </div>
                            @else
                                <input
                                    id="{{ $fieldId }}"
                                    class="input {{ $setting->type === 'integer' ? 'max-w-[10rem]' : ($isWide ? 'max-w-xl' : 'max-w-md') }}"
                                    type="{{ $setting->type === 'integer' ? 'number' : ($setting->key === 'support_email' ? 'email' : ($setting->key === 'assets_cdn_base_url' ? 'url' : 'text')) }}"
                                    name="settings[{{ $setting->key }}]"
                                    value="{{ $oldValue }}"
                                    @if($setting->type === 'integer') min="0" @endif
                                    @if($setting->key === 'assets_cdn_base_url') placeholder="https://cdn.example.com/anatomy" @endif
                                >
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <div class="sticky bottom-4 z-10">
        <div class="panel flex flex-wrap items-center justify-between gap-3 px-4 py-3 shadow-md">
            <p class="text-sm text-ink-soft">Review changes, then save to update the workspace.</p>
            <button type="submit" class="btn-primary">Save settings</button>
        </div>
    </div>
</form>
@endsection
