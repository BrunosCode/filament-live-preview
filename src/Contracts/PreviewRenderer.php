<?php

namespace BrunosCode\FilamentLivePreview\Contracts;

use BrunosCode\FilamentLivePreview\PreviewState;

/**
 * Turns the values of a form into the page shown in the preview window.
 */
interface PreviewRenderer
{
    /**
     * Anything a route can return: a view, an Inertia response, a string.
     * Must not write to the database: it runs at every change.
     */
    public function render(PreviewState $state): mixed;
}
