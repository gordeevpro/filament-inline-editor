<?php

namespace GordeevPro\FilamentInlineEditor;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use GordeevPro\FilamentInlineEditor\Support\InlineEditor;

class InlineEditorPlugin implements Plugin
{
    protected ?Closure $authorizeUsing = null;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        return filament(app(static::class)->getId());
    }

    public function getId(): string
    {
        return 'gordeevpro-filament-inline-editor';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void
    {
        if ($this->authorizeUsing !== null) {
            InlineEditor::authorizeUsing($this->authorizeUsing);
        }
    }

    public function authorizeUsing(?Closure $callback): static
    {
        $this->authorizeUsing = $callback;

        return $this;
    }
}
