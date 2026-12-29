# Filament Live Preview

> A live preview window for any Filament form, rendered by your own pages.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/brunoscode/filament-live-preview.svg?style=flat-square)](https://packagist.org/packages/brunoscode/filament-live-preview)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/BrunosCode/filament-live-preview/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/BrunosCode/filament-live-preview/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/BrunosCode/filament-live-preview/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/BrunosCode/filament-live-preview/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![PHPStan](https://img.shields.io/github/actions/workflow/status/BrunosCode/filament-live-preview/phpstan.yml?branch=main&label=phpstan&style=flat-square)](https://github.com/BrunosCode/filament-live-preview/actions?query=workflow%3APHPStan+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/brunoscode/filament-live-preview.svg?style=flat-square)](https://packagist.org/packages/brunoscode/filament-live-preview)
[![License](https://img.shields.io/packagist/l/brunoscode/filament-live-preview.svg?style=flat-square)](LICENSE.md)

> [!WARNING]
> Early development (`0.x`). The API may change before `1.0`.

Editors who cannot see the page while they write have to save to check it, and on a published page visitors see every attempt. This package opens a window beside the panel that shows your own page and follows the form while you write. Nothing is saved.

It depends only on Filament. The page can be Blade, Livewire or Inertia, and needs no JavaScript of its own.

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Setup](#setup)
- [What the Renderer Receives](#what-the-renderer-receives)
- [The Window](#the-window)
- [Behaviour](#behaviour)
- [Configuration](#configuration)
- [Troubleshooting](#troubleshooting)
- [Laravel Boost](#laravel-boost)
- [Testing](#testing)
- [Changelog](#changelog)
- [Credits](#credits)
- [Contributing](#contributing)
- [License](#license)

## Requirements

| Filament | Laravel | PHP |
|----------|---------|-----|
| 5.x | 12.x, 13.x | 8.3, 8.4, 8.5 |

## Installation

```bash
composer require brunoscode/filament-live-preview
```

There are no migrations and no assets to publish. Optionally publish the config file and the translations (English and Italian are included):

```bash
php artisan vendor:publish --tag="filament-live-preview-config"
php artisan vendor:publish --tag="filament-live-preview-translations"
```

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

### One Button for the Whole Page

When the page has its own button, the forms of its relation managers can follow the same window without showing another one. Put the component last in those forms, since it takes no visible space:

```php
LivePreview::make()->renderer(PostPreview::class)->withoutButton()
```

The window shows that form while its modal is open, then goes back to the page. For what is saved without a form, such as sorting or deleting, dispatch `refresh-live-preview` from the Livewire component:

```php
$table->afterReordering(fn (RelationManager $livewire) => $livewire->dispatch('refresh-live-preview'))
```

## What the Renderer Receives

| `PreviewState` | |
|---|---|
| `values`, `get('path')` | The values as they would be saved, **valid or not** |
| `valid` | Whether the form would pass the validation of a real save |
| `invalid`, `isInvalid('path')` | The fields that would not pass it: `isInvalid('items.2')` is also true for the fields inside that item |
| `rawValues` | The values as the fields hold them, including fields that are not saved with the record |
| `uploads('path')`, `uploadUrl('path')` | Files just uploaded and not saved yet |
| `record` | The saved record; `null` while creating |
| `owner` | The parent record, in a relation manager |
| `context` | What you give with `LivePreview::make()->context([...])`, such as the type of a new record. It is kept in the cache: give plain values, no models or closures |
| `locale` | The language chosen in the window, already set on the app |

The preview is updated also while the form has errors, which are not shown on the fields. The renderer decides what to do: render the values anyway, or check `valid` and leave them out of the page.

The renderer runs at every change, so it must not write to the database.

`values` come from the fields only: what the page does on save, such as `mutateFormDataBeforeSave()` or `mutateFormDataBeforeCreate()`, is not applied. When the page needs it, do the same in the renderer. Relations and files that Filament saves apart from the record are in `rawValues`.

`record` is read again from the database at every update, so it has none of the changes in the form until you fill it.

## The Window

It looks like the panel it was opened from: same theme, colors, font and dark mode. The bar on top has:

- a line of text that says whether the page follows the form, could not be rendered, or the form was closed;
- the language switch, with two or more `locales` in the config;
- the width: full, tablet (768 × 1024) or phone (390 × 844). On screens narrower than 768px the choice is hidden.

There is one window per browser. With forms open in several tabs, it shows the one that changed last.

## Behaviour

- The preview updates half a second after the last change, only while the window is open.
- If the renderer fails, because a required value is still empty for example, the window keeps the last page that worked and says so. The error is logged at `debug` level, and shown when `app.debug` is on.
- The window follows the form in use: when a modal with a preview opens, it shows that one, and goes back to the page when the modal is closed.
- Links and form submissions are disabled in the preview. A button that sends a request with its own JavaScript is not.
- A draft is kept in the cache, readable only by the user who is writing it, for two hours after the last change.

## Configuration

| Key | Default | |
|---|---|---|
| `locales` | `[]` | The languages of the switch, as `'en' => 'English'` |
| `debounce` | `500` | Milliseconds to wait after the last change |
| `cache.store` | `null` | The cache store of the drafts; `null` is the default one |
| `cache.ttl` | `120` | Minutes a draft is kept after the last change |

The `array` store does not work, since it is emptied at the end of each request. With more than one server, use a store that they share, such as Redis or the database. Files not saved yet need a shared disk for the temporary uploads of Livewire too.

## Troubleshooting

- **The window does not open**: the browser blocked the popup. Allow popups for the site of the panel.
- **The page cannot be shown**: add `/page` to the address of the window and open it in a tab of the same browser, to see the error by itself.
- **The window stays empty, but the page shows in a tab that way**: a header forbids it in a frame: `X-Frame-Options: DENY` or a `Content-Security-Policy` with `frame-ancestors 'none'`, often added by the web server or a security middleware. Allow the same origin (`SAMEORIGIN`, `frame-ancestors 'self'`) for the routes `live-preview/*` of the panel.
- **A shared Inertia prop or something else that the site has is missing**: the page runs with the middleware of the panel. Add the missing ones with `middleware()`.

## Laravel Boost

The package ships a [Laravel Boost](https://github.com/laravel/boost) skill, `filament-live-preview-development`. Run `php artisan boost:install` in your app and select this package to add it.

## Testing

```bash
composer test
composer analyse
```

## Changelog

Please see [CHANGELOG.md](CHANGELOG.md) for what has changed recently.

## Credits

- [BrunosCode](https://github.com/BrunosCode)
- [All Contributors](https://github.com/BrunosCode/filament-live-preview/graphs/contributors)

## Contributing

Contributions are welcome! Please submit a pull request or open an issue to discuss what you would like to change.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
