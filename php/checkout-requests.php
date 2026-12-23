<?php

function ensure_checkout_requests_schema(mysqli $conn): void {
    $conn->query("CREATE TABLE IF NOT EXISTS checkout_requests (
        business_id INT NOT NULL,
        request_key VARCHAR(100) NOT NULL,
        request_hash CHAR(64) NOT NULL,
        response_json LONGTEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (business_id, request_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Called inside the order transaction; concurrent retries wait on the same row.
function claim_checkout_request(mysqli $conn, int $businessId, string $key, string $scope, array $payload): ?array {
    if (!preg_match('/^[a-zA-Z0-9_-]{16,80}$/D', $key)) {
        throw new InvalidArgumentException('Refresh the checkout page before placing your order.');
    }
    unset($payload['request_id'], $payload['_csrf']);
    ksort($payload);
    $requestHash = hash('sha256', $scope . ':' . json_encode($payload, JSON_THROW_ON_ERROR));
    $requestKey = $scope . ':' . $key;
    $stmt = $conn->prepare('INSERT INTO checkout_requests (business_id, request_key, request_hash) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE request_key = VALUES(request_key)');
    $stmt->bind_param('iss', $businessId, $requestKey, $requestHash);
    $stmt->execute();
    $stmt->close();
    $stmt = $conn->prepare('SELECT request_hash, response_json FROM checkout_requests WHERE business_id = ? AND request_key = ? FOR UPDATE');
    $stmt->bind_param('is', $businessId, $requestKey);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$request || $request['request_hash'] !== $requestHash) throw new InvalidArgumentException('Checkout request was changed. Start a new sale.');
    return $request['response_json'] === null ? null : json_decode($request['response_json'], true, 512, JSON_THROW_ON_ERROR);
}

function complete_checkout_request(mysqli $conn, int $businessId, string $key, string $scope, array $response): void {
    $json = json_encode($response, JSON_THROW_ON_ERROR);
    $requestKey = $scope . ':' . $key;
    $stmt = $conn->prepare('UPDATE checkout_requests SET response_json = ? WHERE business_id = ? AND request_key = ?');
    $stmt->bind_param('sis', $json, $businessId, $requestKey);
    $stmt->execute();
    $stmt->close();
}
