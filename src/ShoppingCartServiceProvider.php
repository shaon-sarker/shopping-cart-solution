<?php

namespace Shaon\ShoppingCartSolution;

use Illuminate\Support\ServiceProvider;
use Shaon\ShoppingCartSolution\Facades\Cart as CartFacade;

class ShoppingCartServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/shopping-cart.php', 'shopping-cart');

        $this->app->singleton('shaon.shopping-cart', function ($app) {
            return new ShoppingCartManager($app);
        });

        $this->app->alias('shaon.shopping-cart', ShoppingCartManager::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/shopping-cart.php' => config_path('shopping-cart.php'),
            ], 'shopping-cart-config');
        }

        // Optional short facade alias. The namespaced facade is always available.
        if (! class_exists('Cart', false)) {
            class_alias(CartFacade::class, 'Cart');
        }
    }
}
