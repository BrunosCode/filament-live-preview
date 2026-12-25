<!DOCTYPE html>
<html lang="{{ $state->locale }}">
<head><meta charset="utf-8"><title>{{ $title }}</title></head>
<body style="margin: 0; font-family: serif">
    <h1>{{ $title }}</h1>
    <p>locale {{ $state->locale }}, record {{ $state->record?->getKey() ?? 'none' }}, owner {{ $state->owner?->getKey() ?? 'none' }}, type {{ $state->context['type'] ?? 'none' }}, valid {{ $state->valid ? 'yes' : 'no' }}, title {{ $state->isInvalid('title') ? 'invalid' : 'fine' }}, body {{ $state->isInvalid('body') ? 'invalid' : 'fine' }}</p>
    <div>{!! $state->get('body') !!}</div>
    @if ($url = $state->uploadUrl('image'))<img src="{{ $url }}" alt="Uploaded" width="300">@endif
    <a id="leave" href="/elsewhere">Link</a>
    <form action="/elsewhere" method="get"><button id="send">Send</button></form>
    <div style="height: 1500px; background: linear-gradient(#fde68a, #93c5fd)"></div>
    <p>End of the page</p>
</body>
</html>
