@props([
    'record',
    'type',
    'panelUrl' => null,
    'locale' => null,
])

@php
    $allowed = \GordeevPro\FilamentInlineEditor\Support\InlineEditor::allowed(auth()->user(), $record);
    $editing = \GordeevPro\FilamentInlineEditor\Support\InlineEditor::isEditing(auth()->user(), $record);
    $activeLocale = $locale ?: app()->getLocale();
    $queryParam = (string) config('filament-inline-editor.query_param', 'edit');
@endphp

@if ($allowed)
    <div
        class="fie-bar"
        role="region"
        aria-label="{{ __('filament-inline-editor::inline-editor.start') }}"
        @if ($editing)
            data-inline-editor
            data-url="{{ route('filament-inline-editor.update', ['type' => $type, 'id' => $record->getKey()]) }}"
            data-locale="{{ $activeLocale }}"
            data-hash="{{ \GordeevPro\FilamentInlineEditor\Support\InlineEditor::hash($record, $type) }}"
            data-token="{{ csrf_token() }}"
            data-empty="{{ __('filament-inline-editor::inline-editor.empty') }}"
            data-failed="{{ __('filament-inline-editor::inline-editor.failed') }}"
            data-discard="{{ __('filament-inline-editor::inline-editor.discard') }}"
        @endif
    >
        @if ($editing)
            <p class="fie-bar__status" role="status" data-edit-status>{{ __('filament-inline-editor::inline-editor.hint') }}</p>
            <button class="fie-bar__btn fie-bar__btn--primary" type="button" data-edit-save disabled>{{ __('filament-inline-editor::inline-editor.save') }}</button>
            <a class="fie-bar__link" href="{{ request()->fullUrlWithoutQuery([$queryParam]) }}" data-edit-exit>{{ __('filament-inline-editor::inline-editor.exit') }}</a>
            @if ($panelUrl)
                <a class="fie-bar__link" href="{{ $panelUrl }}">{{ __('filament-inline-editor::inline-editor.panel') }}</a>
            @endif
        @else
            <a class="fie-bar__btn fie-bar__btn--primary" href="{{ request()->fullUrlWithQuery([$queryParam => 1]) }}" data-edit-start>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 19.5h4l10-10a2.83 2.83 0 0 0-4-4l-10 10v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                <span>{{ __('filament-inline-editor::inline-editor.start') }}</span>
            </a>
        @endif
    </div>

    <style>{!! file_get_contents(__DIR__ . '/../dist/inline-editor.css') !!}</style>
    @if ($editing)
        <script>{!! file_get_contents(__DIR__ . '/../dist/inline-editor.js') !!}</script>
    @endif
@endif
