![Редактор текста прямо на сайте для Filament 5 от Gordeev.Pro](docs/cover.jpg)

# Inline Editor для Filament 5

Быстрое редактирование текстов прямо на живой странице сайта для авторизованных редакторов Filament 5 — с защитой от конфликтов, санитайзингом HTML, поддержкой JSON-блоков и мультиязычности.

**Filament 5** · Laravel 12/13 · PHP 8.4+ · Apache-2.0 · [English documentation](README.md)

## Возможности

- Плавающая панель редактора (`<x-filament-inline-editor::bar />`), видимая только авторизованным редакторам.
- Директива `@inlineEdit($record, 'page', 'title')` для обычного текста, безопасного HTML (`Str::sanitizeHtml`), переводимых полей (`spatie/laravel-translatable`) и вложенных JSON-блоков (`blocks.*.data.title`).
- Оптимистичная блокировка (проверка `SHA-256` внутри транзакции `lockForUpdate()`) с ответом `409 Conflict` при параллельной правке в админке.
- Подсветка изменённых полей, защита от случайного ухода без сохранения и работа без дополнительной сборки Vite.
- Переводы интерфейса: русский, английский и китайский (`zh_CN`).

## Установка

```sh
composer require gordeevpro/filament-inline-editor
php artisan vendor:publish --tag=filament-inline-editor-config
```

## Подключение

1. Укажите модели и разрешённые поля в `config/filament-inline-editor.php`:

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

2. Добавьте директиву на редактируемые теги и компонент панели в Blade-шаблон:

```blade
<h1 @inlineEdit($page, 'page', 'title')>{{ $page->title }}</h1>
<div @inlineEdit($page, 'page', 'content')>{!! $page->content !!}</div>

<x-filament-inline-editor::bar :record="$page" type="page" />
```

## Проверка

Войдите под учётной записью редактора, измените заголовок и обновите страницу. Откройте страницу как гость и убедитесь, что панель скрыта.

## Поддержка проекта

[![Поддержать Gordeev.Pro на Boosty](https://img.shields.io/badge/%D0%9F%D0%BE%D0%B4%D0%B4%D0%B5%D1%80%D0%B6%D0%B0%D1%82%D1%8C%20%D0%BD%D0%B0-Boosty-F15F2C?style=for-the-badge&logo=boosty&logoColor=white)](https://boosty.to/gordeevpro)

## Лицензия

Apache License 2.0. Подробности в [LICENSE.md](LICENSE.md) и [NOTICE](NOTICE).
