<?php

namespace Shaon\ShoppingCartSolution;

use ArrayAccess;
use JsonSerializable;

class CartItem implements ArrayAccess, JsonSerializable
{
    public function __construct(
        public string $rowId,
        public string $id,
        public string $name,
        public float $price,
        public int $qty,
        public array $attributes = [],
        public mixed $associatedModel = null,
        public float $taxRate = 0.0,
        public float $discountRate = 0.0,
    ) {}

    public function getPriceSum(): float { return $this->price * $this->qty; }
    public function getTax(): float { return $this->getPriceSum() * ($this->taxRate / 100); }
    public function getDiscount(): float { return $this->getPriceSum() * ($this->discountRate / 100); }
    public function getTotal(): float { return $this->getPriceSum() + $this->getTax() - $this->getDiscount(); }

    public function toArray(): array
    {
        return [
            'rowId' => $this->rowId, 'id' => $this->id, 'name' => $this->name,
            'price' => $this->price, 'qty' => $this->qty, 'attributes' => $this->attributes,
            'associatedModel' => $this->associatedModel, 'taxRate' => $this->taxRate,
            'discountRate' => $this->discountRate,
        ];
    }

    public function jsonSerialize(): array { return $this->toArray(); }
    public function offsetExists(mixed $offset): bool { return property_exists($this, (string) $offset); }
    public function offsetGet(mixed $offset): mixed { return $this->{$offset} ?? null; }
    public function offsetSet(mixed $offset, mixed $value): void { if (is_string($offset) && property_exists($this, $offset)) $this->{$offset} = $value; }
    public function offsetUnset(mixed $offset): void { if (is_string($offset) && property_exists($this, $offset)) unset($this->{$offset}); }
}
