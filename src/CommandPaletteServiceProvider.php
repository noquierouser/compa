<?php

namespace Noquierouser\Compa;

use Illuminate\Support\ServiceProvider;

class CommandPaletteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'compa');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'compa');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/compa'),
            ], 'compa-views');

            $this->publishes([
                __DIR__.'/../resources/lang' => $this->app->langPath('vendor/compa'),
            ], 'compa-translations');
        }
    }
}
