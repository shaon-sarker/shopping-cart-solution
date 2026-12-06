# Shaon Shopping Cart Solution

A lightweight session-based shopping cart package for Laravel 11, 12 and 13.

- Composer package: `shaon/shopping-cart-solution`
- PHP: `^8.2`
- License: MIT
- Storage: Laravel session (no database migration required)

> **Compatibility note:** Composer constraints declare Laravel/Illuminate 11, 12 and 13. Run the test matrix in your CI and verify against your target Laravel/PHP versions before publishing a stable release.

## Installation

After publishing this repository to GitHub and submitting it to Packagist:

```bash
composer require shaon/shopping-cart-solution
```

Laravel package auto-discovery registers the service provider. No manual provider entry is normally required.

## Basic usage

```php
use Shaon\ShoppingCartSolution\Facades\Cart;

// Add an item: product ID, product name, unit price, quantity, attributes
$item = Cart::add(101, 'T-Shirt', 550, 2, [
    'size' => 'L',
    'color' => 'Black',
]);

// Read cart items and totals
$items = Cart::getContent();
$count = Cart::count();          // Sum of quantities
$uniqueItems = Cart::countItems();
$subtotal = Cart::subtotal();
$tax = Cart::tax();
$discount = Cart::discount();
$total = Cart::total();

// Update or remove an item using its rowId
Cart::update($item->rowId, 3);
Cart::remove($item->rowId);

// Empty the cart
Cart::clear();
```

## Multiple cart instances

```php
Cart::instance('wishlist')->add(201, 'Watch', 1200, 1);
$wishlist = Cart::instance('wishlist')->getContent();

Cart::instance('main')->add(101, 'T-Shirt', 550, 1);
```

Each instance is stored under a separate Laravel session key.

## Add multiple products

```php
Cart::add([
    ['id' => 101, 'name' => 'T-Shirt', 'price' => 550, 'qty' => 2],
    ['id' => 102, 'name' => 'Cap', 'price' => 250, 'qty' => 1],
]);
```

## Tax and discount

Rates are percentages and can be applied to all rows or one row:

```php
Cart::setTax(5);                 // 5% tax on every item
Cart::setDiscount(10);           // 10% discount on every item
Cart::setTax(5, $item->rowId);   // Only one row
```

The total is calculated as `subtotal + tax - discount`.

## Useful methods

| Method | Description |
|---|---|
| `add($id, $name, $price, $qty = 1, $attributes = [])` | Add an item |
| `update($rowId, $qty)` | Change quantity |
| `get($rowId)` | Get one item |
| `getContent()` / `content()` | Get all items as a Laravel Collection |
| `remove($rowId)` | Remove one item |
| `clear()` / `destroy()` | Empty current cart instance |
| `count()` | Total quantity |
| `countItems()` | Number of distinct rows |
| `subtotal()` | Items subtotal |
| `tax()` | Tax amount |
| `discount()` | Discount amount |
| `total()` | Final total |
| `isEmpty()` | Check whether cart is empty |
| `search($callback)` | Filter cart items |
| `associate($rowId, $model)` | Associate a model with a row |
| `merge($instanceName)` | Merge another cart instance into current instance |

## Publish configuration

```bash
php artisan vendor:publish --tag=shopping-cart-config
```

Configuration file: `config/shopping-cart.php`.

## Use in controllers / AJAX endpoints

```php
public function addToCart(Request $request)
{
    $validated = $request->validate([
        'product_id' => ['required', 'integer'],
        'name' => ['required', 'string', 'max:255'],
        'price' => ['required', 'numeric', 'min:0'],
        'quantity' => ['required', 'integer', 'min:1'],
    ]);

    $item = Cart::add(
        $validated['product_id'],
        $validated['name'],
        $validated['price'],
        $validated['quantity']
    );

    return response()->json([
        'success' => true,
        'count' => Cart::count(),
        'subtotal' => Cart::subtotal(),
        'total' => Cart::total(),
        'item' => $item,
    ]);
}
```

Always calculate the authoritative product price on the server from your database. Do not trust a price submitted by the browser.

## GitHub and Packagist publishing

1. Create a **public** GitHub repository named `shopping-cart-solution` under your own GitHub account or organization, for example `https://github.com/YOUR-USERNAME/shopping-cart-solution`. The Composer package name remains `shaon/shopping-cart-solution` as configured in `composer.json`.
2. Upload all files from this repository's root. Keep `composer.json` at the repository root.
3. Commit and push the code to the `main` branch.
4. Create a version tag and GitHub Release, for example:

   ```bash
   git tag v1.0.0
   git push origin v1.0.0
   ```

5. Sign in to [Packagist](https://packagist.org/), choose **Submit**, and submit the GitHub repository URL.
6. Configure the Packagist GitHub hook (Packagist shows the webhook URL/token in the package settings) so new Git tags/releases are detected automatically.
7. Confirm the package page shows `shaon/shopping-cart-solution`, then install it in a clean Laravel test project with `composer require shaon/shopping-cart-solution`.

Before submitting, confirm that the Packagist vendor/package name `shaon/shopping-cart-solution` is available and that you are authorized to publish under the `shaon` vendor namespace. If Packagist does not allow that namespace for your account, you may need to reserve/verify the vendor name or choose a vendor name you control. Do not publish under someone else's namespace without permission.

## Development / validation

```bash
composer validate --strict
composer dump-autoload
```

Run your Laravel 11, 12 and 13 integration tests before marking a release stable. The package currently provides session cart functionality; it does not automatically persist carts to a database or merge guest carts into authenticated-user carts. Those can be added as separate features in a future release.

## License

MIT. See [LICENSE](LICENSE).
