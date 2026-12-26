<?php

use BrunosCode\FilamentLivePreview\Exceptions\InvalidPreviewRenderer;
use BrunosCode\FilamentLivePreview\Schema\LivePreview;
use BrunosCode\FilamentLivePreview\Tests\Fixtures\Filament\Pages\EditPage;
use BrunosCode\FilamentLivePreview\Tests\Fixtures\Filament\SectionsRelationManager;
use BrunosCode\FilamentLivePreview\Tests\Fixtures\Models\Page;
use BrunosCode\FilamentLivePreview\Tests\TestCase;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

function preview(Testable $livewire, string $schema = 'form'): string
{
    /** @var LivePreview $component */
    $component = $livewire->instance()->getSchemaComponent("{$schema}.live-preview");

    $livewire->call('callSchemaComponentMethod', "{$schema}.live-preview", 'pushPreviewDraft')->assertHasNoErrors();

    return $component->getWindowUrl();
}

function editPage(): Testable
{
    $page = Page::query()->create(['title' => 'Saved']);

    return livewire(EditPage::class, ['record' => $page->getKey()]);
}

it('renders the values of the form without saving them', function () {
    $url = preview(editPage()->fillForm(['title' => 'Draft']));

    get($url)->assertOk();
    get("{$url}/page")->assertOk()->assertSee('<h1>Draft</h1>', false)->assertSee('record 1, owner none');

    expect(Page::query()->sole()->title)->toBe('Saved');
});

it('gives the window the theme and the colors of the panel', function () {
    get(preview(editPage()))
        ->assertOk()
        ->assertSee(filament()->getTheme()->getHtml()->toHtml(), false)
        ->assertSee('--primary-600', false);
});

it('gives the renderer the values as they would be saved', function () {
    $url = preview(editPage()->fillForm(['title' => 'Draft', 'body' => '<p>Some <strong>text</strong></p>']));

    get("{$url}/page")->assertSee('<p>Some <strong>text</strong></p>', false);
});

it('tells the renderer whether the form is valid, without showing errors on the fields', function (string $title, string $valid) {
    $livewire = editPage()->fillForm(['title' => $title]);

    get(preview($livewire).'/page')->assertOk()->assertSee($title)->assertSee("valid {$valid}");

    $livewire->assertNotDispatched('form-validation-error');
})->with([
    'valid' => ['Draft', 'yes'],
    'too long' => [str_repeat('a', 50), 'no'],
]);

it('tells the renderer which fields are not valid', function () {
    get(preview(editPage()->fillForm(['title' => str_repeat('a', 50)])).'/page')->assertSee('title invalid, body fine');
});

it('answers with a marked page when the renderer fails', function () {
    config(['app.debug' => false]);
    $url = preview(editPage()->fillForm(['title' => null]));

    get("{$url}/page")
        ->assertUnprocessable()
        ->assertSee('data-live-preview-unavailable', false)
        ->assertDontSee('TypeError');
});

it('renders a file that was just uploaded', function () {
    Storage::fake('public');
    $url = preview(editPage()->fillForm(['image' => UploadedFile::fake()->image('photo.jpg')]));

    get("{$url}/page")->assertOk()->assertSee('alt="Uploaded"', false)->assertSee('preview-file');
});

it('gives the renderer the owner and the context of a record being created', function () {
    $page = Page::query()->create(['title' => 'Owner']);
    $livewire = livewire(SectionsRelationManager::class, ['ownerRecord' => $page, 'pageClass' => EditPage::class])
        ->mountAction(TestAction::make('create')->table())
        ->fillForm(['title' => 'New section']);

    get(preview($livewire, 'mountedActionSchema0').'/page')
        ->assertSee('<h1>New section</h1>', false)
        ->assertSee("record none, owner {$page->getKey()}, type section");
});

it('shows the button on the page and not in a form that follows its window', function () {
    editPage()->assertSee('Open preview');

    $modal = livewire(SectionsRelationManager::class, [
        'ownerRecord' => Page::query()->create(['title' => 'Owner']), 'pageClass' => EditPage::class,
    ])->mountAction(TestAction::make('create')->table());

    expect($modal->instance()->getSchemaComponent('mountedActionSchema0.live-preview')->toHtml())
        ->toContain('refresh-live-preview')
        ->not->toContain('Open preview');
});

it('renders the page in the language chosen in the window', function (string $chosen, string $rendered) {
    get(preview(editPage())."/page?locale={$chosen}")->assertSee("locale {$rendered}");
})->with([
    'a configured one' => ['it', 'it'],
    'any other' => ['xx', 'en'],
]);

it('shows a draft only to the user who is writing it', function () {
    $url = preview(editPage());

    actingAs(TestCase::user('other@example.com'));
    get("{$url}/page")->assertUnprocessable()->assertDontSee('Saved');

    auth()->logout();
    get("{$url}/page")->assertRedirect();
});

it('keeps the preview out of caches and search engines', function () {
    get(preview(editPage()).'/page')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('refuses a renderer that is missing or is not one', function () {
    expect(fn () => LivePreview::make()->getRenderer())->toThrow(InvalidPreviewRenderer::class, 'has no renderer')
        ->and(fn () => LivePreview::make()->renderer(Page::class)->getRenderer())->toThrow(InvalidPreviewRenderer::class, 'must implement');
});
