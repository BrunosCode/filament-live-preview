<?php

namespace BrunosCode\FilamentLivePreview\Drafts;

use BrunosCode\FilamentLivePreview\Contracts\PreviewRenderer;
use Illuminate\Database\Eloquent\Model;

/**
 * The values of an open form, with what is needed to render them.
 */
final readonly class Draft
{
    /**
     * @param  class-string<PreviewRenderer>  $renderer
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $rawValues
     * @param  array<string, mixed>  $context
     * @param  list<string>  $invalid
     */
    public function __construct(
        public string $renderer,
        public array $values,
        public array $rawValues,
        public ?Model $record = null,
        public ?Model $owner = null,
        public array $context = [],
        public bool $valid = true,
        public array $invalid = [],
    ) {}
}
