<?php

namespace Modules\Classification\Providers;

use Illuminate\Support\ServiceProvider;

class ClassificationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config.php', 'order');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'classification');
    }
}
