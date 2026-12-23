CREATE TABLE IF NOT EXISTS customers (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id INT NOT NULL,
 identity_key VARCHAR(200) NOT NULL,
 name VARCHAR(200) NOT NULL,
 email VARCHAR(160) NOT NULL DEFAULT '',
 phone VARCHAR(40) NOT NULL DEFAULT '',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_customer_identity (business_id, identity_key),
 INDEX idx_customer_name (business_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sale_returns (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 business_id INT NOT NULL,
 order_id INT NOT NULL,
 reason VARCHAR(1000) NOT NULL,
 refund_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
 status VARCHAR(20) NOT NULL DEFAULT 'requested',
 refund_reference VARCHAR(160) NOT NULL DEFAULT '',
 created_by INT NOT NULL,
 completed_by INT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 completed_at DATETIME NULL,
 INDEX idx_returns_business_status (business_id,status,id),
 INDEX idx_returns_order (business_id,order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sale_return_items (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 return_id INT NOT NULL,
 order_item_id INT NOT NULL,
 quantity INT NOT NULL,
 restock TINYINT(1) NOT NULL DEFAULT 0,
 UNIQUE KEY uq_return_item (return_id,order_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE orders ADD COLUMN customer_id INT NULL;
ALTER TABLE orders ADD COLUMN refunded_amount DECIMAL(10,2) NOT NULL DEFAULT 0;
