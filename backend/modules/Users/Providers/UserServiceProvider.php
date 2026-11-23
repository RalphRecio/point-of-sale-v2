<?php

namespace Modules\Users\Providers;

use Illuminate\Support\ServiceProvider;

class UserServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config.php', 'order');
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'user');
    }
}
