<?php

namespace BrunosCode\FilamentLivePreview\Schema;

use BrunosCode\FilamentLivePreview\Contracts\PreviewRenderer;
use BrunosCode\FilamentLivePreview\Drafts\Draft;
use BrunosCode\FilamentLivePreview\Drafts\DraftStore;
use BrunosCode\FilamentLivePreview\Exceptions\InvalidPreviewRenderer;
use Closure;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;

/**
 * A button that opens the preview window, and keeps it up to date with the
 * form it is placed in. The other fields need no change.
 */
class LivePreview extends Component
{
    protected string $view = 'filament-live-preview::component';

    /** @var class-string|Closure|null */
    protected string|Closure|null $renderer = null;

    /** @var array<string, mixed>|Closure */
    protected array|Closure $context = [];

    protected bool|Closure $hasButton = true;

    final public function __construct() {}

    public static function make(): static
    {
        $static = app(static::class);
        $static->configure();

        return $static;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->key('live-preview');
        $this->columnSpanFull();
    }

    /**
     * @param  class-string|Closure  $renderer  A class that implements PreviewRenderer.
     */
    public function renderer(string|Closure $renderer): static
    {
        $this->renderer = $renderer;

        return $this;
    }

    /**
     * Values that the renderer needs and the form does not have, such as the
     * type of the record being created. They are cached: no models or closures.
     *
     * @param  array<string, mixed>|Closure  $context
     */
    public function context(array|Closure $context): static
    {
        $this->context = $context;

        return $this;
    }

    /**
     * For a form inside a page that has its own button, such as the modal of a
     * relation manager: the window that is already open shows this form while
     * it is in use, then goes back to the page.
     */
    public function withoutButton(bool|Closure $condition = true): static
    {
        $this->hasButton = $condition instanceof Closure
            ? fn (LivePreview $component): bool => ! $component->evaluate($condition)
            : ! $condition;

        return $this;
    }

    public function hasButton(): bool
    {
        return (bool) $this->evaluate($this->hasButton);
    }

    /**
     * @return class-string<PreviewRenderer>
     */
    public function getRenderer(): string
    {
        $renderer = $this->evaluate($this->renderer) ?? throw InvalidPreviewRenderer::missing();

        return is_a($renderer, PreviewRenderer::class, true) ? $renderer : throw InvalidPreviewRenderer::notARenderer($renderer);
    }

    /**
     * Called by the browser, while the preview window is open, when the form changes.
     */
    #[Exposed]
    #[Renderless]
    public function pushPreviewDraft(): void
    {
        $form = $this->getRootContainer();
        $livewire = $this->getLivewire();
        $rawValues = $form->getRawState();
        $rawValues = $rawValues instanceof Arrayable ? $rawValues->toArray() : $rawValues;

        $invalid = $this->invalidPaths($form, $rawValues);

        app(DraftStore::class)->put($this->getDraftId(), new Draft(
            renderer: $this->getRenderer(),
            values: $this->dehydrate($form, $rawValues),
            rawValues: $rawValues,
            record: $form->getRecord(),
            owner: $livewire instanceof RelationManager ? $livewire->getOwnerRecord() : null,
            context: $this->evaluate($this->context),
            valid: $invalid === [],
            invalid: $invalid,
        ));
    }

    /**
     * The values as they would be saved (the HTML of a rich editor, for
     * example), without the validation and the hooks that run on a real save.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function dehydrate(Schema $form, array $values): array
    {
        $path = $form->getStatePath();
        $state = $this->nest($form, $values);

        $form->dehydrateState($state);
        $form->mutateDehydratedState($state);

        return (blank($path) ? $state : data_get($state, $path)) ?? [];
    }

    /**
     * The fields that do not pass the rules that run on a real save. It does not
     * go through the validation of Livewire, which would show the errors on
     * the fields while they are still being filled in.
     *
     * @param  array<string, mixed>  $values
     * @return list<string> Relative to the form.
     */
    protected function invalidPaths(Schema $form, array $values): array
    {
        $state = $this->nest($form, $values);
        $form->mutateStateForValidation($state);

        $prefix = blank($form->getStatePath()) ? '' : $form->getStatePath().'.';

        return array_map(
            fn (string $path): string => Str::after($path, $prefix),
            Validator::make($state, $form->getValidationRules())->errors()->keys(),
        );
    }

    /**
     * Puts the values at the state path of the form, where its fields look for them.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function nest(Schema $form, array $values): array
    {
        $path = $form->getStatePath();

        if (blank($path)) {
            return $values;
        }

        $state = [];
        data_set($state, $path, $values);

        return $state;
    }

    /**
     * The same as long as the form is open.
     */
    public function getDraftId(): string
    {
        return hash('xxh128', $this->getLivewire()->getId().'|'.$this->getKey());
    }

    public function getFormStatePath(): ?string
    {
        return $this->getRootContainer()->getStatePath();
    }

    public function getWindowUrl(): string
    {
        return filament()->getCurrentOrDefaultPanel()->route('live-preview.window', ['draft' => $this->getDraftId()]);
    }
}
