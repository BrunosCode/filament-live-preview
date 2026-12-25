<?php

namespace BrunosCode\FilamentLivePreview\Http;

use BrunosCode\FilamentLivePreview\Drafts\DraftStore;
use BrunosCode\FilamentLivePreview\PreviewState;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

final readonly class PreviewController
{
    public function __construct(private DraftStore $drafts, private Container $container) {}

    /**
     * The window: the toolbar and the frame.
     */
    public function window(string $draft): Response
    {
        return $this->private(new Response(view('filament-live-preview::window', [
            'draft' => $draft,
            'hasDraft' => $this->drafts->get($draft) !== null,
            'frameUrl' => filament()->getCurrentOrDefaultPanel()->route('live-preview.frame', ['draft' => '__draft__']),
            'locales' => (array) config('filament-live-preview.locales', []),
            'locale' => app()->getLocale(),
        ])));
    }

    /**
     * The page inside the frame. A draft that cannot be rendered, because a
     * required value is still empty for example, is expected while writing: the
     * window keeps the last page that worked.
     */
    public function frame(Request $request, string $draft): SymfonyResponse
    {
        $found = $this->drafts->get($draft);

        if ($found === null) {
            return $this->unavailable(__('filament-live-preview::preview.expired'));
        }

        $locale = (string) $request->query('locale');

        if (array_key_exists($locale, (array) config('filament-live-preview.locales', []))) {
            app()->setLocale($locale);
        }

        try {
            $page = $this->container->make($found->renderer)->render(new PreviewState(
                values: $found->values,
                rawValues: $found->rawValues,
                record: $found->record,
                owner: $found->owner,
                context: $found->context,
                valid: $found->valid,
                locale: app()->getLocale(),
                invalid: $found->invalid,
            ));

            return $this->private(Router::toResponse($request, $page));
        } catch (Throwable $exception) {
            Log::debug('The live preview could not be rendered.', ['exception' => $exception]);

            return $this->unavailable(
                __('filament-live-preview::preview.failed'),
                config('app.debug') ? $exception::class.': '.$exception->getMessage() : null,
            );
        }
    }

    private function unavailable(string $message, ?string $detail = null): Response
    {
        return $this->private(new Response(view('filament-live-preview::unavailable', compact('message', 'detail')), 422));
    }

    /**
     * @template TResponse of SymfonyResponse
     *
     * @param  TResponse  $response
     * @return TResponse
     */
    private function private(SymfonyResponse $response): SymfonyResponse
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        return $response;
    }
}
