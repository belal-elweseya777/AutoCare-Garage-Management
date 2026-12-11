
# AutoCare Garage Management System

A PHP and MySQL web application built as part of my Databases course project to practice relational database design, stored routines, triggers, and three-layer backend architecture in a practical scenario.

The app manages day-to-day operations for an auto repair shop: tracking mechanics, managing spare parts and labor services, creating multi-item customer invoices, printing receipts, and logging inventory changes.

---

## Why I Built This

I wanted to move beyond writing isolated SQL queries in lab exercises and build a complete application from scratch where the database handles real business rules. Through this project, I focused on learning and implementing:

- Designing a normalized relational schema (`mechanics`, `parts_services`, `repair_orders`, `order_items`, `stock_audit_log`, `users`) with foreign key constraints.

- Writing server-side database logic in MySQL using **Stored Procedures**, a **Stored Function** for invoice totals, and **Triggers** to automatically deduct stock and log inventory usage.

- Separating PHP code into a Data Access Layer (`db.php`), Business Logic Layer (`logic.php`), and Presentation Layer (`index.php`) instead of mixing SQL directly into HTML files.

- Using **PDO Prepared Statements** and database transactions (`beginTransaction`, `commit`, `rollBack`) so multi-item invoices either complete cleanly or roll back if stock is insufficient.

---

## Features

- **Login & Roles:** Basic session authentication with two roles (`Admin` for full CRUD and inventory management, `Receptionist` for creating orders and updating repair status).

- **Dashboard:** Overview cards for total orders, revenue, average invoice value, low-stock alerts, and simple charts using Chart.js.

- **Repair Orders & Invoices:** Issue invoices with multiple parts or services, update order status (`Pending`, `In Progress`, `Completed`, `Paid`), search by customer or plate number, and view printable receipts.

- **Mechanics & Inventory:** Add, edit, and delete mechanics, spare parts, and services via stored procedures.

- **Stock Audit Log:** Displays automatic stock deductions recorded by the database trigger whenever parts are used in an order.

---

## Project Files

```text
autocare/
├── database.sql      # Schema, sample data, stored procedures, function, and triggers
├── db.php            # PDO database connection and query helpers
├── logic.php         # Input validation, transaction handling, and business rules
├── index.php         # Web interface and forms
└── README.md

```

---

## How to Run Locally (XAMPP)

1. Copy the `autocare` folder into your XAMPP `htdocs` directory (`C:\xampp\htdocs\autocare`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, go to the **SQL** tab, and execute the contents of `database.sql`.
4. Open `http://localhost/autocare/` in your browser.

### Test Logins

* **Admin:** `admin` / `admin123`
* **Staff:** `staff` / `admin123`

```

```