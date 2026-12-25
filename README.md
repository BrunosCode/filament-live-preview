# Filament Live Preview

A preview window for any Filament form. It opens beside the panel, shows your own page, and follows the form while you write. Nothing is saved.

It depends only on Filament. The page can be Blade, Livewire or Inertia, and needs no JavaScript of its own.

## Setup

Add the plugin to the panel. `middleware()` is for what the site pages need and the panel does not have:

```php
use BrunosCode\FilamentLivePreview\FilamentLivePreviewPlugin;

$panel->plugin(
    FilamentLivePreviewPlugin::make()->middleware([HandleInertiaRequests::class]),
);
```

Write a renderer, which turns the values of the form into a page:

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

Add the button to the form. The other fields need no change, not even `live()`:

```php
use BrunosCode\FilamentLivePreview\Schema\LivePreview;

LivePreview::make()->renderer(PostPreview::class)
```

It works in resource pages, relation managers and action modals.

### One button for the whole page

When the page has its own button, the forms of its relation managers can follow the same window without showing another one. Put the component last in those forms, since it takes no visible space:

```php
LivePreview::make()->renderer(PostPreview::class)->withoutButton()
```

The window shows that form while its modal is open, then goes back to the page. For what is saved without a form, such as sorting or deleting, dispatch `refresh-live-preview` from the Livewire component:

```php
$table->afterReordering(fn (RelationManager $livewire) => $livewire->dispatch('refresh-live-preview'))
```

## What the renderer receives

| `PreviewState` | |
|---|---|
| `values`, `get('path')` | The values as they would be saved, **valid or not** |
| `valid` | Whether the form would pass the validation of a real save |
| `invalid`, `isInvalid('path')` | The fields that would not pass it: `isInvalid('items.2')` is also true for the fields inside that item |
| `rawValues` | The values as the fields hold them, including fields that are not saved with the record |
| `uploads('path')`, `uploadUrl('path')` | Files just uploaded and not saved yet |
| `record` | The saved record; `null` while creating |
| `owner` | The parent record, in a relation manager |
| `context` | What you give with `LivePreview::make()->context([...])`, such as the type of a new record |
| `locale` | The language chosen in the window, already set on the app |

The preview is updated also while the form has errors, which are not shown on the fields. The renderer decides what to do: render the values anyway, or check `valid` and leave them out of the page.

The renderer runs at every change, so it must not write to the database.

## Behaviour

- The preview updates half a second after the last change, only while the window is open.
- If the renderer fails, because a required value is still empty for example, the window keeps the last page that worked and says so. The error is logged at `debug` level, and shown when `app.debug` is on.
- The window follows the form in use: when a modal with a preview opens, it shows that one, and goes back to the page when the modal is closed.
- Links and form submissions are disabled in the preview. A button that sends a request with its own JavaScript is not.
- A draft is kept in the cache, readable only by the user who is writing it, for two hours after the last change.

## Configuration

```bash
php artisan vendor:publish --tag=filament-live-preview-config
```

`locales` (locale => label) adds the language switch, `debounce` sets the delay, `cache.store` and `cache.ttl` say where and how long drafts are kept.

## Testing

```bash
composer test
composer analyse
```
