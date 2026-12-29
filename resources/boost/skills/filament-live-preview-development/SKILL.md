---
name: filament-live-preview-development
description: "Add and maintain live previews of Filament forms with brunoscode/filament-live-preview. Use when adding a preview button to a form, when writing or changing a PreviewRenderer, when working with LivePreview, PreviewState or FilamentLivePreviewPlugin, when a preview is empty, outdated or missing data, or when testing a preview."
---

# Filament Live Preview

A window beside the panel shows a page of the site with the values of the open form, not saved. The package depends only on Filament; the app gives the page, through a renderer.

## Setup

1. Add `FilamentLivePreviewPlugin::make()` to the panel. Its pages run with the middleware of the panel: add what the site pages need besides, e.g. `->middleware([HandleInertiaRequests::class])`.
2. Write a class that implements `BrunosCode\FilamentLivePreview\Contracts\PreviewRenderer`.
3. Put `LivePreview::make()->renderer(PostPreview::class)` in the form. The other fields need no change, not even `live()`.

In a form inside the same page (relation manager, action modal) use `->withoutButton()` and put the component last: the open window follows that form while its modal is open. After a change without a form, such as sorting, dispatch `refresh-live-preview` from the Livewire component.

## Renderer

```php
use BrunosCode\FilamentLivePreview\Contracts\PreviewRenderer;
use BrunosCode\FilamentLivePreview\PreviewState;

class PostPreview implements PreviewRenderer
{
    public function render(PreviewState $state): mixed
    {
        $post = ($state->record ?? new Post)->fill($state->values);

        return view('posts.show', [
            'post' => $post,
            'cover' => $state->uploadUrl('cover') ?? $post->coverUrl(),
        ]);
    }
}
```

- **Never write to the database**: it runs at every change. Set relations with `setRelation()`, do not call `save()`, `sync()` or `associate()->save()`.
- Return anything a route can return. Reuse the view, or the props, of the real page instead of a copy of them.
- `values`: as they would be saved, valid or not. `mutateFormDataBeforeSave()` and the like are not applied: repeat it here when the page needs it.
- `rawValues`: also the fields saved apart from the record, such as relations and media library uploads.
- `valid`, `invalid`, `isInvalid('items.2')`: what would not pass a real save. Decide whether to leave it out or render it anyway.
- `uploads('path')`, `uploadUrl('path')`: files not saved yet.
- `record` is read from the database without the changes of the form, and is `null` while creating. `owner` is the parent record in a relation manager.
- `context`: from `LivePreview::make()->context([...])`. It is cached: plain values only, no models or closures.
- `locale`: already set on the app.
- An exception keeps the last page that worked in the window, with a message: throw one with a clear text when nothing can be shown. It is logged at `debug` level.

## Config

`filament-live-preview.locales` (`'en' => 'English'`; the switch shows with two or more), `debounce`, `cache.store`, `cache.ttl`. Drafts need a cache that lasts between requests, shared between servers: not `array`.

## When the preview is wrong

- **Empty, without a message**: a header forbids the page in a frame (`X-Frame-Options: DENY`, `frame-ancestors 'none'`). Allow the same origin on `live-preview/*`.
- **"The page cannot be shown"**: open the address of the window plus `/page` in a tab, or read the `debug` log.
- **A shared prop is missing**: add its middleware to the plugin.
- **It shows another form**: there is one window per browser, and it follows the form that changed last.

## Testing

Test the renderer with a `PreviewState` made by hand:

```php
$state = new PreviewState(
    values: ['title' => 'Draft'], rawValues: ['title' => 'Draft'],
    record: $post, owner: null, context: [], valid: true, locale: 'en',
);

expect((new PostPreview)->render($state)->render())->toContain('Draft')
    ->and($post->refresh()->title)->not->toBe('Draft');
```
