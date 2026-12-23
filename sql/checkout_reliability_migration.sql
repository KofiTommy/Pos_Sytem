CREATE TABLE IF NOT EXISTS checkout_requests (
    business_id INT NOT NULL,
    request_key VARCHAR(100) NOT NULL,
    request_hash CHAR(64) NOT NULL,
    response_json LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (business_id, request_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
