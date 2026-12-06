
<?php

namespace Shaon\ShoppingCartSolution;

use Illuminate\Support\ServiceProvider;

class ShoppingCartServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/shopping-cart.php',
            'shopping-cart'
        );

        $this->app->singleton(
            'shaon.shopping-cart',
            function ($app) {
                return new ShoppingCartManager($app);
            }
        );

        $this->app->alias(
            'shaon.shopping-cart',
            ShoppingCartManager::class
        );
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/shopping-cart.php'
                    => config_path('shopping-cart.php'),
            ], 'shopping-cart-config');
        }
    }
}
