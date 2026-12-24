<?php

namespace BrunosCode\FilamentLivePreview;

use BrunosCode\FilamentLivePreview\Http\PreviewController;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Support\Facades\Route;

/**
 * Adds the routes of the preview window to a panel, behind its login.
 */
class FilamentLivePreviewPlugin implements Plugin
{
    /** @var list<string> */
    protected array $middleware = [];

    final public function __construct() {}

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'filament-live-preview';
    }

    /**
     * Middleware that the site pages need and the panel does not have, such as
     * HandleInertiaRequests. It runs only for the page inside the frame.
     *
     * @param  list<string>  $middleware
     */
    public function middleware(array $middleware): static
    {
        $this->middleware = $middleware;

        return $this;
    }

    public function register(Panel $panel): void
    {
        $panel->authenticatedRoutes(function (): void {
            Route::get('live-preview/{draft}', [PreviewController::class, 'window'])->name('live-preview.window');
            Route::get('live-preview/{draft}/page', [PreviewController::class, 'frame'])
                ->middleware($this->middleware)
                ->name('live-preview.frame');
        });
    }

    public function boot(Panel $panel): void {}
}
