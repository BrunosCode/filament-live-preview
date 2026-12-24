<?php

namespace BrunosCode\FilamentLivePreview\Exceptions;

use BrunosCode\FilamentLivePreview\Contracts\PreviewRenderer;
use LogicException;

final class InvalidPreviewRenderer extends LogicException
{
    public static function missing(): self
    {
        return new self('The live preview has no renderer. Set one with LivePreview::make()->renderer(...).');
    }

    public static function notARenderer(string $class): self
    {
        return new self("The live preview renderer [{$class}] must implement [".PreviewRenderer::class.'].');
    }
}
