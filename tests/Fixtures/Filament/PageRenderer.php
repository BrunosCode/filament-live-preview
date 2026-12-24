<?php

namespace BrunosCode\FilamentLivePreview\Tests\Fixtures\Filament;

use BrunosCode\FilamentLivePreview\Contracts\PreviewRenderer;
use BrunosCode\FilamentLivePreview\PreviewState;
use Illuminate\Contracts\View\View;

class PageRenderer implements PreviewRenderer
{
    public function render(PreviewState $state): View
    {
        return view('fixtures::page', ['title' => self::title($state->get('title')), 'state' => $state]);
    }

    /** Fails on an empty title, as a typed property would. */
    private static function title(string $title): string
    {
        return $title;
    }
}
