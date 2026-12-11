DROP DATABASE IF EXISTS autocare_db;
CREATE DATABASE autocare_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE autocare_db;

CREATE TABLE mechanics (
    mechanic_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    specialty VARCHAR(80) NOT NULL,
    hourly_rate DECIMAL(10, 2) NOT NULL
);

CREATE TABLE parts_services (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    item_type ENUM('Part', 'Service') NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    stock_qty INT NOT NULL DEFAULT 0
);

CREATE TABLE repair_orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    car_plate VARCHAR(20) NOT NULL,
    mechanic_id INT NOT NULL,
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10, 2) DEFAULT 0.00,
    FOREIGN KEY (mechanic_id) REFERENCES mechanics(mechanic_id) ON DELETE RESTRICT
);

CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES repair_orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES parts_services(item_id) ON DELETE RESTRICT
);

CREATE TABLE audit_temp (
    id INT PRIMARY KEY,
    note VARCHAR(50)
);
ALTER TABLE audit_temp ADD created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
DROP TABLE audit_temp;

INSERT INTO mechanics (first_name, last_name, specialty, hourly_rate) VALUES
('Adam', 'Kowalski', 'Engine & Transmission', 120.00),
('Piotr', 'Nowak', 'Electrical & Diagnostics', 110.00),
('Marek', 'Zielinski', 'Brakes & Suspension', 95.00);

INSERT INTO parts_services (item_name, item_type, unit_price, stock_qty) VALUES
('Synthetic Engine Oil 5W-30', 'Part', 140.00, 30),
('Oil Filter Bosch', 'Part', 45.00, 40),
('Front Brake Pads Set', 'Part', 220.00, 15),
('Full Computer Diagnostics', 'Service', 150.00, 999),
('Oil & Filter Change Labor', 'Service', 80.00, 999);

DELIMITER //
CREATE FUNCTION fn_calculate_order_total(p_order_id INT)
RETURNS DECIMAL(10, 2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(10, 2);
    SELECT IFNULL(SUM(quantity * unit_price), 0.00)
    INTO v_total
    FROM order_items
    WHERE order_id = p_order_id;
    RETURN v_total;
END //

CREATE PROCEDURE sp_add_mechanic(
    IN p_first_name VARCHAR(50),
    IN p_last_name VARCHAR(50),
    IN p_specialty VARCHAR(80),
    IN p_hourly_rate DECIMAL(10, 2)
)
BEGIN
    INSERT INTO mechanics (first_name, last_name, specialty, hourly_rate)
    VALUES (p_first_name, p_last_name, p_specialty, p_hourly_rate);
END //

CREATE PROCEDURE sp_update_mechanic(
    IN p_mechanic_id INT,
    IN p_first_name VARCHAR(50),
    IN p_last_name VARCHAR(50),
    IN p_specialty VARCHAR(80),
    IN p_hourly_rate DECIMAL(10, 2)
)
BEGIN
    UPDATE mechanics
    SET first_name = p_first_name,
        last_name = p_last_name,
        specialty = p_specialty,
        hourly_rate = p_hourly_rate
    WHERE mechanic_id = p_mechanic_id;
END //

CREATE PROCEDURE sp_delete_mechanic(IN p_mechanic_id INT)
BEGIN
    DELETE FROM mechanics WHERE mechanic_id = p_mechanic_id;
END //

CREATE PROCEDURE sp_add_part_service(
    IN p_item_name VARCHAR(100),
    IN p_item_type VARCHAR(20),
    IN p_unit_price DECIMAL(10, 2),
    IN p_stock_qty INT
)
BEGIN
    INSERT INTO parts_services (item_name, item_type, unit_price, stock_qty)
    VALUES (p_item_name, p_item_type, p_unit_price, p_stock_qty);
END //

CREATE PROCEDURE sp_update_part_service(
    IN p_item_id INT,
    IN p_item_name VARCHAR(100),
    IN p_item_type VARCHAR(20),
    IN p_unit_price DECIMAL(10, 2),
    IN p_stock_qty INT
)
BEGIN
    UPDATE parts_services
    SET item_name = p_item_name,
        item_type = p_item_type,
        unit_price = p_unit_price,
        stock_qty = p_stock_qty
    WHERE item_id = p_item_id;
END //

CREATE PROCEDURE sp_delete_part_service(IN p_item_id INT)
BEGIN
    DELETE FROM parts_services WHERE item_id = p_item_id;
END //

CREATE TRIGGER trg_after_order_item_insert
AFTER INSERT ON order_items
FOR EACH ROW
BEGIN
    UPDATE parts_services
    SET stock_qty = stock_qty - NEW.quantity
    WHERE item_id = NEW.item_id AND item_type = 'Part';

    UPDATE repair_orders
    SET total_amount = fn_calculate_order_total(NEW.order_id)
    WHERE order_id = NEW.order_id;
END //
DELIMITER ;

INSERT INTO repair_orders (customer_name, car_plate, mechanic_id) VALUES ('Jan Kowalczyk', 'TKI 4582A', 1);
INSERT INTO order_items (order_id, item_id, quantity, unit_price) VALUES
(1, 1, 1, 140.00),
(1, 2, 1, 45.00),
(1, 5, 1, 80.00);




USE autocare_db;

-- 1. Add workflow status to repair orders
ALTER TABLE repair_orders
ADD COLUMN status ENUM('Pending', 'In Progress', 'Completed', 'Paid') NOT NULL DEFAULT 'Pending';

UPDATE repair_orders SET status = 'Paid' WHERE order_id = 1;

-- 2. Create Stock Audit Log table (ERP-style inventory tracking)
CREATE TABLE stock_audit_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    change_qty INT NOT NULL,
    reason VARCHAR(100) NOT NULL,
    logged_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES parts_services(item_id) ON DELETE CASCADE
);

-- 3. Create Users table for Role-Based Authentication
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('Admin', 'Receptionist') NOT NULL DEFAULT 'Receptionist'
);

-- Default accounts (password for both: admin123)
INSERT INTO users (username, password_hash, full_name, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Workshop Manager', 'Admin'),
('staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Front Desk Staff', 'Receptionist');

-- 4. Stored Procedure to update repair order status
DELIMITER //
CREATE PROCEDURE sp_update_order_status(
    IN p_order_id INT,
    IN p_status VARCHAR(20)
)
BEGIN
    UPDATE repair_orders
    SET status = p_status
    WHERE order_id = p_order_id;
END //

-- 5. Trigger to automatically log every stock movement
CREATE TRIGGER trg_log_stock_usage
AFTER INSERT ON order_items
FOR EACH ROW
BEGIN
    DECLARE v_type VARCHAR(20);
    SELECT item_type INTO v_type FROM parts_services WHERE item_id = NEW.item_id;
    IF v_type = 'Part' THEN
        INSERT INTO stock_audit_log (item_id, change_qty, reason)
        VALUES (NEW.item_id, -NEW.quantity, CONCAT('Used in Repair Order #', NEW.order_id));
    END IF;
END //
DELIMITER ;