<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-live-preview-unavailable>
<head><meta charset="utf-8"><title>{{ __('filament-live-preview::preview.title') }}</title></head>
<body style="font: 16px/1.5 system-ui, sans-serif; padding: 2rem">
    <p data-message>{{ $message }}</p>
    @if ($detail)<pre data-detail style="white-space: pre-wrap">{{ $detail }}</pre>@endif
</body>
</html>
