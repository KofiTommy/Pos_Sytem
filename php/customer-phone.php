<?php

function receipt_phone(string $value): string {
    $value = trim($value);
    if (!preg_match('/^\+?[0-9 ()-]+$/D', $value)) return '';
    $digits = preg_replace('/\D/', '', $value);
    if (strpos($digits, '00') === 0) $digits = substr($digits, 2);
    if (strlen($digits) === 10 && $digits[0] === '0') $digits = '233' . substr($digits, 1);
    return preg_match('/^[1-9][0-9]{7,14}$/D', $digits) ? $digits : '';
}
