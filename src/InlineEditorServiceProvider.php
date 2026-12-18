<?php

namespace GordeevPro\FilamentInlineEditor;

use GordeevPro\FilamentInlineEditor\Http\Controllers\InlineEditController;
use GordeevPro\FilamentInlineEditor\Support\InlineEditor;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class InlineEditorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/filament-inline-editor.php', 'filament-inline-editor');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'filament-inline-editor');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'filament-inline-editor');

        $prefix = trim((string) config('filament-inline-editor.route_prefix', 'filament-inline-editor'), '/');
        $middleware = (array) config('filament-inline-editor.middleware', ['web', 'auth', 'throttle:30,1']);

        Route::middleware($middleware)
            ->post('/' . $prefix . '/{type}/{id}', InlineEditController::class)
            ->where('type', '[a-zA-Z0-9_-]+')
            ->name('filament-inline-editor.update');

        Blade::directive('inlineEdit', function (string $expression): string {
            return '<?php echo ' . InlineEditor::class . '::attr(' . $expression . '); ?>';
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/filament-inline-editor.php' => config_path('filament-inline-editor.php'),
            ], 'filament-inline-editor-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/filament-inline-editor'),
            ], 'filament-inline-editor-views');

            $this->publishes([
                __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/filament-inline-editor'),
            ], 'filament-inline-editor-translations');

            $this->publishes([
                __DIR__ . '/../resources/dist' => public_path('vendor/filament-inline-editor'),
            ], 'filament-inline-editor-assets');
        }
    }
}
