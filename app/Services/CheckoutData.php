<?php

namespace App\Services;

class CheckoutData
{
    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function __construct(
        public readonly string $orderType,
        public readonly ?int $tableId,
        public readonly array $items,
        public readonly string $amountReceived,
    ) {}
}
