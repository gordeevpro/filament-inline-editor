![Inline Editor for Filament 5 by Gordeev.Pro](docs/cover.jpg)

# Inline Editor for Filament

Click-to-edit frontend content right on the live page for authenticated Filament 5 editors — with optimistic locking, HTML sanitization, dot-path JSON block support, and multilingual awareness.

**Filament 5** · Laravel 12/13 · PHP 8.4+ · Apache-2.0 · [Русская инструкция](README.ru.md)

## Features

- Floating bottom-right editor bar (`<x-filament-inline-editor::bar />`) visible only to authorized users.
- Clean `@inlineEdit($record, 'page', 'title')` Blade directive supporting plain text, sanitized rich HTML (`Str::sanitizeHtml`), `spatie/laravel-translatable` attributes, and nested JSON builder paths (`blocks.*.data.title`).
- Optimistic concurrency lock (`SHA-256` hash check inside `lockForUpdate()` transaction) returning HTTP `409 Conflict` if a record was changed elsewhere.
- Unsaved-changes guard (`beforeunload`), dirty field highlighting, and zero Vite/build step required.
- Ships with English, Russian, and Simplified Chinese translations.

## Installation

```sh
composer require gordeevpro/filament-inline-editor
php artisan vendor:publish --tag=filament-inline-editor-config
```

## Setup

1. Declare editable models and allowed fields in `config/filament-inline-editor.php`:

```php
return [
    'models' => [
        'page' => [
            'model' => App\Models\Page::class,
            'fields' => [
                'title' => 'plain',
                'content' => 'rich',
                'blocks.*.data.title' => 'plain',
                'blocks.*.data.content' => 'rich',
            ],
        ],
    ],
];
```

2. Optionally register `InlineEditorPlugin` in your Filament panel provider to customize authorization:

```php
use GordeevPro\FilamentInlineEditor\InlineEditorPlugin;

return $panel
    ->plugins([
        InlineEditorPlugin::make()
            ->authorizeUsing(fn ($user, $record): bool => $user->can('update', $record)),
    ]);
```

3. Mark editable elements in your Blade templates and drop in the toolbar component:

```blade
<h1 @inlineEdit($page, 'page', 'title')>{{ $page->title }}</h1>
<div @inlineEdit($page, 'page', 'content')>{!! $page->content !!}</div>

<x-filament-inline-editor::bar :record="$page" type="page" />
```

## Verification

Sign in as an authorized editor, edit the title and reload the page. Open the page as a guest and verify that the toolbar is hidden.

## Support

If this package saves your team time, you can support ongoing maintenance of our open-source Filament 5 packages:

[![Support Gordeev.Pro on Boosty](https://img.shields.io/badge/Support%20on-Boosty-F15F2C?style=for-the-badge&logo=boosty&logoColor=white)](https://boosty.to/gordeevpro)

## License

Apache License 2.0. See [LICENSE.md](LICENSE.md) and [NOTICE](NOTICE).
