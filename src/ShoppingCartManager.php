<?php

namespace Shaon\ShoppingCartSolution;

use Illuminate\Contracts\Foundation\Application;

class ShoppingCartManager
{
    public function __construct(private Application $app) {}

    public function instance(?string $name = null): ShoppingCart
    {
        $name ??= config('shopping-cart.default_instance', 'main');
        return new ShoppingCart($this->app, $name);
    }

    public function __call(string $method, array $arguments): mixed
    {
        return $this->instance()->{$method}(...$arguments);
    }
}
