@php
    $panel = filament()->getCurrentOrDefaultPanel();
    $icons = [
        'full' => 'heroicon-m-computer-desktop',
        'tablet' => 'heroicon-m-device-tablet',
        'phone' => 'heroicon-m-device-phone-mobile',
    ];
@endphp
<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    dir="{{ __('filament-panels::layout.direction') ?? 'ltr' }}"
    @class(['fi', 'dark' => $panel->hasDarkMode() && $panel->isDarkModeForced()])
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('filament-live-preview::preview.title') }}</title>
    @if ($favicon = $panel->getFavicon())
        <link rel="icon" href="{{ $favicon }}">
    @endif

    {{-- The window looks like the panel it was opened from: same theme, colors and font. --}}
    @filamentStyles
    {{ $panel->getTheme()->getHtml() }}
    {{ $panel->getFontHtml() }}
    <style>
        :root { --font-family: '{!! $panel->getFontFamily() !!}'; }
        .lp-window { display: flex; flex-direction: column; height: 100vh; height: 100dvh; min-height: 0; margin: 0; overflow: hidden; }
        .lp-bar { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; padding: .625rem 1rem; font-size: .875rem; line-height: 1.25rem; background: #fff; border-bottom: 1px solid var(--gray-200); }
        .lp-status { display: flex; flex: 1; align-items: center; gap: .625rem; min-width: 12rem; color: var(--gray-600); }
        .lp-dot { flex: none; width: .5rem; height: .5rem; border-radius: 50%; background: var(--gray-400); }
        .lp-status[data-state=live] .lp-dot { background: var(--success-500); }
        .lp-status[data-state=problem] { color: var(--warning-700); font-weight: 500; }
        .lp-status[data-state=problem] .lp-dot { background: var(--warning-500); }
        .lp-status[data-loading] .lp-dot { animation: lp-pulse 1s ease-in-out infinite; }
        @keyframes lp-pulse { 50% { opacity: .25; } }
        .lp-widths { display: flex; gap: .125rem; margin: 0; padding: .1875rem; border: 0; border-radius: .5rem; background: var(--gray-100); }
        .lp-widths label { position: relative; display: flex; align-items: center; gap: .375rem; padding: .3125rem .75rem; border-radius: .375rem; color: var(--gray-600); font-weight: 500; cursor: pointer; }
        .lp-widths label:hover { color: var(--gray-950); }
        .lp-widths input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
        .lp-widths label:has(:checked) { background: #fff; color: var(--primary-600); box-shadow: 0 1px 2px rgb(0 0 0 / .12); }
        .lp-widths label:has(:focus-visible) { outline: 2px solid var(--primary-600); outline-offset: 1px; }
        .lp-area { display: flex; flex: 1; align-items: center; justify-content: center; min-height: 0; background: var(--gray-100); }
        .lp-stage { position: relative; width: 100%; height: 100%; overflow: hidden; background: #fff; }
        .lp-stage iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
        .lp-stage iframe[data-loading] { visibility: hidden; }
        .dark .lp-bar { background: var(--gray-900); border-color: var(--gray-800); }
        .dark .lp-status { color: var(--gray-400); }
        .dark .lp-status[data-state=problem] { color: var(--warning-400); }
        .dark .lp-widths { background: var(--gray-800); }
        .dark .lp-widths label { color: var(--gray-400); }
        .dark .lp-widths label:hover { color: #fff; }
        .dark .lp-widths label:has(:checked) { background: var(--gray-700); color: #fff; }
        .dark .lp-area { background: var(--gray-950); }
        /* On a phone the window is already as narrow as a phone. */
        @media (max-width: 767px) {
            .lp-widths { display: none; }
        }
        @media (min-width: 768px) {
            .lp-area:has(.lp-stage:not([data-width=full])) { padding: 1.25rem; }
            .lp-stage:not([data-width=full]) { border-radius: .75rem; box-shadow: 0 0 0 1px rgb(0 0 0 / .1), 0 10px 30px rgb(0 0 0 / .15); }
            .lp-stage[data-width=tablet] { max-width: 768px; max-height: 1024px; }
            .lp-stage[data-width=phone] { max-width: 390px; max-height: 844px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .lp-status[data-loading] .lp-dot { animation: none; }
        }
    </style>
    @if ($panel->hasDarkMode() && ! $panel->isDarkModeForced())
        <script>
            {
                const theme = localStorage.getItem('filament:theme:mode') ?? @js($panel->getDefaultThemeMode()->value);

                if (theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            }
        </script>
    @endif
</head>
<body class="fi-body lp-window">
    <header class="lp-bar">
        <div id="status" class="lp-status" data-state="waiting">
            <span class="lp-dot" aria-hidden="true"></span>
            <span id="status-text" role="status">{{ $hasDraft ? __('filament-live-preview::preview.unsaved') : __('filament-live-preview::preview.waiting') }}</span>
        </div>
        @if (count($locales) > 1)
            <x-filament::input.wrapper>
                <x-filament::input.select id="locale" :aria-label="__('filament-live-preview::preview.language')">
                    @foreach ($locales as $code => $label)
                        <option value="{{ $code }}" @selected($code === $locale)>{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        @endif
        <fieldset id="width" class="lp-widths" aria-label="{{ __('filament-live-preview::preview.width') }}">
            @foreach (__('filament-live-preview::preview.widths') as $width => $label)
                <label>
                    <input type="radio" name="width" autocomplete="off" value="{{ $width }}" @checked($loop->first)>
                    <x-filament::icon :icon="$icons[$width] ?? $icons['full']" />
                    {{ $label }}
                </label>
            @endforeach
        </fieldset>
    </header>
    <main class="lp-area">
        <div id="stage" class="lp-stage" data-width="full"></div>
    </main>

    <script>
        {
            const frameUrl = @js($frameUrl);
            const texts = @js(\Illuminate\Support\Arr::only(__('filament-live-preview::preview'), ['title', 'unsaved', 'closed']));
            const stage = document.getElementById('stage');
            const status = document.getElementById('status');
            const statusText = document.getElementById('status-text');
            const locale = document.getElementById('locale');
            const width = document.getElementById('width');
            const channel = new BroadcastChannel('filament-live-preview');
            let draft = @js($draft);
            let shown = null;
            let loading = null;

            const say = (text, state) => {
                statusText.textContent = text;
                status.dataset.state = state;
                status.toggleAttribute('data-loading', loading !== null);
            };

            // The preview shows a page, it does not use it: following a link
            // would leave the draft, and sending a form would really send it.
            const disarm = (page) => {
                page.addEventListener('click', (event) => {
                    const link = event.target.closest?.('a[href]');

                    if (link && ! link.getAttribute('href').startsWith('#')) {
                        event.preventDefault();
                        event.stopImmediatePropagation();
                    }
                }, true);
                page.addEventListener('submit', (event) => {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }, true);
            };

            // Loads the page in a hidden frame and swaps it in when ready, so
            // that the page on screen neither flashes nor loses its scroll.
            const show = () => {
                loading?.remove();

                const frame = document.createElement('iframe');
                const query = new URLSearchParams(locale ? { locale: locale.value } : {});

                loading = frame;
                frame.title = texts.title;
                frame.dataset.loading = '';
                frame.addEventListener('load', () => {
                    if (frame !== loading) {
                        return;
                    }

                    const root = frame.contentDocument?.documentElement;

                    if (! root || root.hasAttribute('data-live-preview-unavailable')) {
                        const detail = root?.querySelector('[data-detail]')?.textContent;

                        frame.remove();
                        loading = null;
                        say([root?.querySelector('[data-message]')?.textContent, detail].filter(Boolean).join(' '), 'problem');

                        return;
                    }

                    disarm(frame.contentWindow);

                    if (shown) {
                        frame.contentWindow.scrollTo({ top: shown.contentWindow.scrollY, behavior: 'instant' });
                    }

                    delete frame.dataset.loading;
                    shown?.remove();
                    shown = frame;
                    loading = null;
                    say(texts.unsaved, 'live');
                });
                frame.src = `${frameUrl.replace('__draft__', draft)}?${query}`;
                stage.append(frame);
                status.toggleAttribute('data-loading', true);
            };

            channel.onmessage = ({ data }) => {
                if (data.type === 'ping') {
                    channel.postMessage({ type: 'ready', to: data.from });
                }

                if (data.type === 'show') {
                    draft = data.draft;
                    show();
                }

                if (data.type === 'closed' && data.draft === draft) {
                    say(texts.closed, 'waiting');
                }
            };

            locale?.addEventListener('change', show);
            width.addEventListener('change', ({ target }) => stage.dataset.width = target.value);
            addEventListener('pagehide', () => channel.postMessage({ type: 'bye' }));
            channel.postMessage({ type: 'ready', to: draft });

            if (@js($hasDraft)) {
                show();
            }
        }
    </script>
</body>
</html>
