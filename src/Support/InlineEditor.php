<?php

namespace GordeevPro\FilamentInlineEditor\Support;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InlineEditor
{
    private static ?Closure $authorizeCallback = null;

    public static function authorizeUsing(?Closure $callback): void
    {
        self::$authorizeCallback = $callback;
    }

    public static function definition(string $type): ?array
    {
        $models = (array) config('filament-inline-editor.models', []);
        $definition = $models[$type] ?? null;

        if (! is_array($definition) || ! is_string($definition['model'] ?? null)) {
            return null;
        }

        return $definition;
    }

    public static function allowed(?Authenticatable $user, Model $record): bool
    {
        if ($user === null) {
            return false;
        }

        if (self::$authorizeCallback !== null) {
            return (bool) (self::$authorizeCallback)($user, $record);
        }

        return Gate::forUser($user)->allows('update', $record);
    }

    public static function isEditing(?Authenticatable $user, Model $record): bool
    {
        $param = (string) config('filament-inline-editor.query_param', 'edit');

        return request()->boolean($param) && self::allowed($user, $record);
    }

    public static function fieldKind(string $type, string $path): ?string
    {
        $definition = self::definition($type);
        $fields = is_array($definition['fields'] ?? null) ? $definition['fields'] : [];

        if (isset($fields[$path]) && in_array($fields[$path], ['plain', 'rich'], true)) {
            return $fields[$path];
        }

        foreach ($fields as $pattern => $kind) {
            if (! in_array($kind, ['plain', 'rich'], true) || ! str_contains((string) $pattern, '*')) {
                continue;
            }

            $regex = '/^' . str_replace('\*', '[a-zA-Z0-9_-]+', preg_quote((string) $pattern, '/')) . '$/D';

            if (preg_match($regex, $path) === 1) {
                return $kind;
            }
        }

        return null;
    }

    public static function hash(Model $record, string $type): string
    {
        $definition = self::definition($type);
        $fields = is_array($definition['fields'] ?? null) ? array_keys($definition['fields']) : [];
        $columns = array_values(array_unique(array_map(
            static fn (string $path): string => Str::before($path, '.'),
            $fields,
        )));

        $raw = $columns === []
            ? $record->getRawOriginal()
            : Arr::only($record->getRawOriginal(), $columns);

        return hash('sha256', serialize($raw));
    }

    public static function attr(Model $record, string $type, string $path): HtmlString
    {
        if (! self::isEditing(auth()->user(), $record)) {
            return new HtmlString('');
        }

        $kind = self::fieldKind($type, $path);

        return new HtmlString($kind !== null ? ' data-edit="' . e($path) . '" data-edit-kind="' . $kind . '"' : '');
    }

    public static function applyChanges(Model $record, string $type, string $locale, array $changes): void
    {
        $maxPlain = (int) config('filament-inline-editor.max_plain_length', 2000);
        $maxRich = (int) config('filament-inline-editor.max_rich_length', 200000);
        $bufferedJson = [];

        foreach ($changes as ['path' => $path, 'value' => $value]) {
            $kind = self::fieldKind($type, (string) $path);

            if ($kind === null) {
                throw ValidationException::withMessages([
                    'changes' => __('filament-inline-editor::inline-editor.invalid_field', [], $locale),
                ]);
            }

            $clean = $kind === 'rich' ? trim(Str::sanitizeHtml((string) $value)) : Str::squish((string) $value);

            $isEmpty = $kind === 'rich'
                ? trim(strip_tags($clean, '<img><video><iframe>')) === ''
                : $clean === '';

            $tooLong = $kind === 'rich'
                ? mb_strlen($clean) > $maxRich
                : mb_strlen($clean) > $maxPlain;

            if ($isEmpty || $tooLong) {
                throw ValidationException::withMessages([
                    'changes' => __('filament-inline-editor::inline-editor.invalid_value', [], $locale),
                ]);
            }

            if (str_contains($path, '.')) {
                $column = Str::before($path, '.');
                $nested = Str::after($path, '.');

                if (! array_key_exists($column, $bufferedJson)) {
                    $current = self::readColumn($record, $column, $locale);
                    $bufferedJson[$column] = is_array($current) ? $current : [];
                }

                Arr::set($bufferedJson[$column], $nested, $clean);
            } else {
                self::writeColumn($record, $path, $locale, $clean);
            }
        }

        foreach ($bufferedJson as $column => $payload) {
            self::writeColumn($record, $column, $locale, $payload);
        }
    }

    private static function readColumn(Model $record, string $column, string $locale): mixed
    {
        if (method_exists($record, 'isTranslatableAttribute') && $record->isTranslatableAttribute($column)) {
            return $record->getTranslation($column, $locale);
        }

        return $record->getAttribute($column);
    }

    private static function writeColumn(Model $record, string $column, string $locale, mixed $value): void
    {
        if (method_exists($record, 'isTranslatableAttribute') && $record->isTranslatableAttribute($column)) {
            $record->setTranslation($column, $locale, $value);

            return;
        }

        $record->setAttribute($column, $value);
    }
}
