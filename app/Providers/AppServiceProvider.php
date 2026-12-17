<?php

namespace App\Providers;

use App\Modules\Core\Support\Access;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Access::register();
    }
}
