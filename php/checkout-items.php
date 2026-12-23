<?php

function validate_checkout_items($items): array {
    if (!is_array($items) || count($items) === 0 || count($items) > 200) {
        throw new InvalidArgumentException('Cart must contain between 1 and 200 products.');
    }
    $validated = [];
    $seen = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            throw new InvalidArgumentException('Invalid cart item.');
        }
        if ((!is_int($item['id'] ?? null) && !is_string($item['id'] ?? null))
            || (!is_int($item['quantity'] ?? null) && !is_string($item['quantity'] ?? null))) {
            throw new InvalidArgumentException('Invalid product ID or quantity.');
        }
        $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($id === false || $quantity === false) {
            throw new InvalidArgumentException('Product IDs and quantities must be positive whole numbers.');
        }
        if (isset($seen[$id])) {
            throw new InvalidArgumentException('Duplicate product in cart. Refresh the cart and try again.');
        }
        $seen[$id] = true;
        $validated[] = ['id' => $id, 'quantity' => $quantity];
    }
    return $validated;
}
