<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('filament-live-preview::preview.title') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; height: 100vh; display: flex; flex-direction: column; background: #e5e7eb; color: #111827; font: 14px/1.4 system-ui, sans-serif; }
        header { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 20px; padding: 8px 16px; background: #fff; border-bottom: 1px solid #d1d5db; }
        #status { flex: 1; min-width: 12em; margin: 0; color: #4b5563; }
        #status[data-problem] { color: #92400e; font-weight: 600; }
        label { display: flex; align-items: center; gap: 8px; }
        select { font: inherit; min-height: 36px; padding: 4px 8px; background: #fff; color: inherit; border: 1px solid #6b7280; border-radius: 6px; }
        main { position: relative; flex: 1; min-height: 0; margin: 0 auto; width: 100%; max-width: 100%; background: #fff; }
        main[data-width=tablet] { width: 768px; }
        main[data-width=phone] { width: 390px; }
        iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
        iframe[data-loading] { visibility: hidden; }
    </style>
</head>
<body>
    <header>
        <p id="status" role="status">{{ $hasDraft ? __('filament-live-preview::preview.unsaved') : __('filament-live-preview::preview.waiting') }}</p>
        @if (count($locales) > 1)
            <label>{{ __('filament-live-preview::preview.language') }}
                <select id="locale">
                    @foreach ($locales as $code => $label)
                        <option value="{{ $code }}" @selected($code === $locale)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label>{{ __('filament-live-preview::preview.width') }}
            <select id="width">
                @foreach (__('filament-live-preview::preview.widths') as $width => $label)
                    <option value="{{ $width }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </header>
    <main id="stage" data-width="full"></main>

    <script>
        {
            const frameUrl = @js($frameUrl);
            const texts = @js(\Illuminate\Support\Arr::only(__('filament-live-preview::preview'), ['title', 'unsaved', 'closed']));
            const stage = document.getElementById('stage');
            const status = document.getElementById('status');
            const locale = document.getElementById('locale');
            const width = document.getElementById('width');
            const channel = new BroadcastChannel('filament-live-preview');
            let draft = @js($draft);
            let shown = null;
            let loading = null;

            const say = (text, problem = false) => {
                status.textContent = text;
                status.toggleAttribute('data-problem', problem);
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

                        say([root?.querySelector('[data-message]')?.textContent, detail].filter(Boolean).join(' '), true);
                        frame.remove();
                        loading = null;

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
                    say(texts.unsaved);
                });
                frame.src = `${frameUrl.replace('__draft__', draft)}?${query}`;
                stage.append(frame);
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
                    say(texts.closed);
                }
            };

            locale?.addEventListener('change', show);
            width.addEventListener('change', () => stage.dataset.width = width.value);
            addEventListener('pagehide', () => channel.postMessage({ type: 'bye' }));
            channel.postMessage({ type: 'ready', to: draft });

            if (@js($hasDraft)) {
                show();
            }
        }
    </script>
</body>
</html>
