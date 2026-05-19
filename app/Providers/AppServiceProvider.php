<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\Inventory\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Model::shouldBeStrict(! app()->isProduction());

        Route::model('product', Product::class);
    }
}
