<?php

namespace Shaon\ShoppingCartSolution\Facades;

use Illuminate\Support\Facades\Facade;

/** @method static \Shaon\ShoppingCartSolution\ShoppingCart instance(string|null $name = null) */
class Cart extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'shaon.shopping-cart';
    }
}
