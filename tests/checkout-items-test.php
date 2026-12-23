<?php
require_once __DIR__ . '/../php/checkout-items.php';

$valid = validate_checkout_items([['id' => '12', 'quantity' => '2'], ['id' => 13, 'quantity' => 1]]);
if ($valid !== [['id' => 12, 'quantity' => 2], ['id' => 13, 'quantity' => 1]]) {
    throw new RuntimeException('Valid carts must retain their product quantities.');
}

$invalid = [
    [['id' => 12, 'quantity' => 4], ['id' => '12', 'quantity' => 4]],
    [],
    null,
    ['invalid'],
    [['id' => 0, 'quantity' => 1]],
    [['id' => 12, 'quantity' => -1]],
    [['id' => 12, 'quantity' => '1.5']],
    [['id' => true, 'quantity' => 1]],
    [['id' => 12, 'quantity' => 1.5]],
    [['id' => [], 'quantity' => 1]],
    array_fill(0, 201, ['id' => 12, 'quantity' => 1])
];
foreach ($invalid as $index => $items) {
    try {
        validate_checkout_items($items);
    } catch (InvalidArgumentException $e) {
        continue;
    }
    throw new RuntimeException('Invalid cart accepted: case ' . $index);
}
echo "Passed valid cart and 11 invalid-cart regression checks.\n";
