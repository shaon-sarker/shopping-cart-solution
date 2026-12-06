<?php

namespace Shaon\ShoppingCartSolution;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use RuntimeException;

class ShoppingCart
{
    private string $sessionKey;

    public function __construct(private Application $app, private string $instance)
    {
        $base = (string) config('shopping-cart.session_key', 'shaon_shopping_cart');
        $this->sessionKey = $base.'.'.$instance;
    }

    private function session(): mixed
    {
        if (! $this->app->bound('session.store')) {
            throw new RuntimeException('A Laravel session store is required to use the shopping cart.');
        }
        return $this->app->make('session.store');
    }

    private function rows(): array { return $this->session()->get($this->sessionKey, []); }
    private function save(array $rows): void { $this->session()->put($this->sessionKey, $rows); }

    private function makeRowId(string $id, array $attributes): string
    {
        return md5($id.'|'.json_encode($attributes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function add(mixed $id, ?string $name = null, mixed $price = null, mixed $qty = 1, array $attributes = []): CartItem|Collection
    {
        if (is_array($id)) {
            $added = new Collection();
            foreach ($id as $item) {
                if (! is_array($item)) throw new InvalidArgumentException('Each cart item must be an array.');
                $added->push($this->add($item['id'] ?? null, $item['name'] ?? null, $item['price'] ?? null, $item['qty'] ?? 1, $item['attributes'] ?? []));
            }
            return $added;
        }

        if ($id === null || $name === null || ! is_numeric($price) || ! is_numeric($qty)) {
            throw new InvalidArgumentException('Cart add requires id, name, numeric price and numeric quantity.');
        }
        $id = (string) $id;
        $price = (float) $price;
        $qty = (int) $qty;
        if ($price < 0 || $qty < 1) throw new InvalidArgumentException('Price cannot be negative and quantity must be at least 1.');

        $rowId = $this->makeRowId($id, $attributes);
        $rows = $this->rows();
        if (isset($rows[$rowId])) {
            $rows[$rowId]['qty'] += $qty;
        } else {
            $rows[$rowId] = (new CartItem($rowId, $id, $name, $price, $qty, $attributes))->toArray();
        }
        $this->save($rows);
        return $this->itemFromArray($rows[$rowId]);
    }

    
public function update(string $rowId, mixed $qty): CartItem
{
    $rows = $this->rows();

    if (!isset($rows[$rowId])) {
        throw new InvalidArgumentException(
            "Cart item [{$rowId}] was not found."
        );
    }

    $data = [];

    if (is_array($qty)) {
        $data = $qty;
    } else {
        $data['qty'] = $qty;
    }

    // Validate quantity
    if (array_key_exists('qty', $data)) {
        if (
            !is_numeric($data['qty']) ||
            !is_finite((float) $data['qty']) ||
            (float) $data['qty'] < 1 ||
            floor((float) $data['qty']) !== (float) $data['qty']
        ) {
            throw new InvalidArgumentException(
                'Quantity must be a positive integer.'
            );
        }

        $rows[$rowId]['qty'] = (int) $data['qty'];
    }

    // Validate price
    if (array_key_exists('price', $data)) {
        if (
            !is_numeric($data['price']) ||
            !is_finite((float) $data['price']) ||
            (float) $data['price'] < 0
        ) {
            throw new InvalidArgumentException(
                'Price must be a valid non-negative number.'
            );
        }

        $rows[$rowId]['price'] = (float) $data['price'];
    }

    // Validate name
    if (array_key_exists('name', $data)) {
        if (!is_string($data['name']) || trim($data['name']) === '') {
            throw new InvalidArgumentException(
                'Product name must be a non-empty string.'
            );
        }

        $rows[$rowId]['name'] = $data['name'];
    }

    // Validate attributes
    if (array_key_exists('attributes', $data)) {
        if (!is_array($data['attributes'])) {
            throw new InvalidArgumentException(
                'Attributes must be an array.'
            );
        }

        $rows[$rowId]['attributes'] = $data['attributes'];
    }

    // Validate tax and discount rates
    foreach (['taxRate', 'discountRate'] as $key) {
        if (array_key_exists($key, $data)) {
            if (
                !is_numeric($data[$key]) ||
                !is_finite((float) $data[$key]) ||
                (float) $data[$key] < 0 ||
                (float) $data[$key] > 100
            ) {
                throw new InvalidArgumentException(
                    "{$key} must be between 0 and 100."
                );
            }

            $rows[$rowId][$key] = (float) $data[$key];
        }
    }

    $this->save($rows);

    return $this->itemFromArray($rows[$rowId]);
}


    public function remove(string $rowId): void { $rows = $this->rows(); unset($rows[$rowId]); $this->save($rows); }
    public function get(string $rowId): ?CartItem { $row = $this->rows()[$rowId] ?? null; return $row ? $this->itemFromArray($row) : null; }
    public function content(): Collection { return $this->getContent(); }
    public function getContent(): Collection { return collect($this->rows())->map(fn ($row) => $this->itemFromArray($row)); }
    public function count(): int { return (int) $this->getContent()->sum('qty'); }
    public function countItems(): int { return $this->getContent()->count(); }
    public function subtotal(): float { return (float) $this->getContent()->sum(fn (CartItem $item) => $item->getPriceSum()); }
    public function tax(): float { return (float) $this->getContent()->sum(fn (CartItem $item) => $item->getTax()); }
    public function discount(): float { return (float) $this->getContent()->sum(fn (CartItem $item) => $item->getDiscount()); }
    public function total(): float { return $this->subtotal() + $this->tax() - $this->discount(); }
    public function destroy(): void { $this->session()->forget($this->sessionKey); }
    public function clear(): void { $this->destroy(); }
    public function isEmpty(): bool { return $this->getContent()->isEmpty(); }
    public function instanceName(): string { return $this->instance; }

    public function setTax(float $percent, ?string $rowId = null): void { $this->setRate('taxRate', $percent, $rowId); }
    public function setDiscount(float $percent, ?string $rowId = null): void { $this->setRate('discountRate', $percent, $rowId); }
    private function setRate(string $key, float $percent, ?string $rowId): void
    {
        if ($percent < 0 || $percent > 100) throw new InvalidArgumentException('Rate must be between 0 and 100.');
        $rows = $this->rows();
        if ($rowId !== null) { if (! isset($rows[$rowId])) throw new InvalidArgumentException('Cart item not found.'); $rows[$rowId][$key] = $percent; }
        else foreach ($rows as &$row) $row[$key] = $percent;
        $this->save($rows);
    }

    public function search(callable $callback): Collection { return $this->getContent()->filter($callback); }

    public function associate(string $rowId, mixed $model): CartItem
    {
        $rows = $this->rows();
        if (! isset($rows[$rowId])) throw new InvalidArgumentException('Cart item not found.');
        $rows[$rowId]['associatedModel'] = $model;
        $this->save($rows);
        return $this->itemFromArray($rows[$rowId]);
    }

    public function merge(string $instanceName, bool $keepCurrent = true): void
    {
        $source = (new self($this->app, $instanceName))->getContent();
        foreach ($source as $item) {
            $existing = $this->get($item->rowId);
            if ($existing && $keepCurrent) $this->update($item->rowId, $existing->qty + $item->qty);
            elseif (! $existing) $this->add($item->id, $item->name, $item->price, $item->qty, $item->attributes);
        }
    }

    private function itemFromArray(array $row): CartItem
    {
        return new CartItem($row['rowId'], (string) $row['id'], $row['name'], (float) $row['price'], (int) $row['qty'], $row['attributes'] ?? [], $row['associatedModel'] ?? null, (float) ($row['taxRate'] ?? 0), (float) ($row['discountRate'] ?? 0));
    }
}
