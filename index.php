<?php
session_start();
require_once 'logic.php';

$app = new AutoCareLogic();
$message = '';
$error = '';

// Handle Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    try {
        $user = $app->authenticate($_POST['username'], $_POST['password']);
        $_SESSION['user'] = $user;
        header("Location: index.php");
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Show Login Page if not authenticated
if (!isset($_SESSION['user'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AutoCare ERP</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, sans-serif; }
        body { margin: 0; background: linear-gradient(135deg, #0f172a, #1e293b); height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { background: #fff; padding: 36px; border-radius: 12px; width: 100%; max-width: 400px; box-shadow: 0 10px 25px rgba(0,0,0,0.3); }
        h2 { margin: 0 0 6px; color: #0f172a; text-align: center; }
        p.sub { margin: 0 0 22px; color: #64748b; text-align: center; font-size: 13px; }
        input { width: 100%; padding: 11px 14px; margin-bottom: 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; }
        button { width: 100%; padding: 11px; background: #2563eb; color: #fff; border: none; border-radius: 6px; font-size: 15px; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .error { background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 6px; margin-bottom: 14px; font-size: 13px; text-align: center; }
        .demo-box { margin-top: 18px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px; border-radius: 6px; font-size: 12px; color: #475569; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>AutoCare Garage ERP</h2>
        <p class="sub">Workshop & Inventory Management System</p>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="action" value="login">
            <input type="text" name="username" placeholder="Username" required autofocus>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Sign In</button>
        </form>
        <div class="demo-box">
            <strong>Demo Accounts:</strong><br>
            Manager: <code>admin</code> / <code>admin123</code><br>
            Receptionist: <code>staff</code> / <code>admin123</code>
        </div>
    </div>
</body>
</html>
<?php
exit;
endif;

// Authenticated User Context
$currentUser = $_SESSION['user'];
$isAdmin = ($currentUser['role'] === 'Admin');
$page = $_GET['page'] ?? 'dashboard';

// Handle Application Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_mechanic') {
            if (!$isAdmin) throw new Exception("Access Denied: Only Admins can add mechanics.");
            $app->addMechanic($_POST['first_name'], $_POST['last_name'], $_POST['specialty'], $_POST['hourly_rate']);
            $message = "Mechanic added successfully.";
            $page = 'mechanics';
        } elseif ($action === 'update_mechanic') {
            if (!$isAdmin) throw new Exception("Access Denied: Only Admins can update mechanics.");
            $app->updateMechanic((int)$_POST['mechanic_id'], $_POST['first_name'], $_POST['last_name'], $_POST['specialty'], $_POST['hourly_rate']);
            $message = "Mechanic updated successfully.";
            $page = 'mechanics';
        } elseif ($action === 'delete_mechanic') {
            if (!$isAdmin) throw new Exception("Access Denied: Only Admins can delete mechanics.");
            $app->deleteMechanic((int)$_POST['mechanic_id']);
            $message = "Mechanic deleted successfully.";
            $page = 'mechanics';
        } elseif ($action === 'add_item') {
            if (!$isAdmin) throw new Exception("Access Denied: Only Admins can modify inventory.");
            $app->addPartService($_POST['item_name'], $_POST['item_type'], $_POST['unit_price'], $_POST['stock_qty']);
            $message = "Part/Service added successfully.";
            $page = 'inventory';
        } elseif ($action === 'update_item') {
            if (!$isAdmin) throw new Exception("Access Denied: Only Admins can modify inventory.");
            $app->updatePartService((int)$_POST['item_id'], $_POST['item_name'], $_POST['item_type'], $_POST['unit_price'], $_POST['stock_qty']);
            $message = "Part/Service updated successfully.";
            $page = 'inventory';
        } elseif ($action === 'delete_item') {
            if (!$isAdmin) throw new Exception("Access Denied: Only Admins can delete items.");
            $app->deletePartService((int)$_POST['item_id']);
            $message = "Part/Service deleted successfully.";
            $page = 'inventory';
        } elseif ($action === 'create_order') {
            $items = [];
            if (isset($_POST['item_ids']) && isset($_POST['quantities'])) {
                for ($i = 0; $i < count($_POST['item_ids']); $i++) {
                    if (!empty($_POST['item_ids'][$i]) && (int)$_POST['quantities'][$i] > 0) {
                        $items[] = [
                            'item_id' => (int)$_POST['item_ids'][$i],
                            'quantity' => (int)$_POST['quantities'][$i]
                        ];
                    }
                }
            }
            $newOrderId = $app->createRepairOrder($_POST['customer_name'], $_POST['car_plate'], (int)$_POST['mechanic_id'], $items);
            $message = "Repair Invoice #" . $newOrderId . " issued successfully!";
            $page = 'orders';
        } elseif ($action === 'update_status') {
            $app->updateOrderStatus((int)$_POST['order_id'], $_POST['status']);
            $message = "Order #" . (int)$_POST['order_id'] . " status updated to " . htmlspecialchars($_POST['status']) . ".";
            $page = 'orders';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$mechanics = $app->getMechanics();
$partsServices = $app->getPartsServices();
$orders = $app->getAllOrders();
$lowStockItems = $app->getLowStockItems(10);
$report = $app->getSalesReport();
$auditLogs = ($page === 'audit') ? $app->getStockAuditLog() : [];
$receiptOrder = ($page === 'receipt' && isset($_GET['id'])) ? $app->getOrderDetails((int)$_GET['id']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoCare Garage ERP</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, sans-serif; }
        body { margin: 0; background: #f1f5f9; color: #1e293b; }
        header { background: #0f172a; color: #fff; padding: 14px 28px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        header h1 { margin: 0; font-size: 19px; display: flex; align-items: center; gap: 8px; }
        .badge-role { background: #2563eb; font-size: 11px; padding: 3px 8px; border-radius: 12px; }
        nav a { color: #cbd5e1; text-decoration: none; margin-left: 8px; padding: 7px 12px; border-radius: 6px; font-size: 14px; font-weight: 500; }
        nav a.active, nav a:hover { background: #2563eb; color: #fff; }
        nav a.logout { background: #dc2626; color: #fff; }
        .container { max-width: 1180px; margin: 24px auto; padding: 0 20px; }
        .card { background: #fff; padding: 22px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 22px; }
        h2 { margin-top: 0; color: #0f172a; font-size: 17px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; font-weight: 500; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .alert-warn { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-bottom: 14px; }
        input, select { width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; }
        button, .btn { background: #2563eb; color: #fff; border: none; padding: 9px 16px; border-radius: 6px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; }
        button:hover, .btn:hover { background: #1d4ed8; }
        .btn-danger { background: #dc2626; }
        .btn-secondary { background: #475569; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 11px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 14px; }
        th { background: #f8fafc; font-weight: 600; color: #334155; }
        .item-row { display: grid; grid-template-columns: 3fr 1fr auto; gap: 10px; margin-bottom: 10px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 22px; }
        .stat-box { background: #fff; border-left: 4px solid #2563eb; padding: 18px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
        .stat-box h3 { margin: 0; font-size: 24px; color: #0f172a; }
        .stat-box p { margin: 5px 0 0; color: #64748b; font-size: 13px; }
        .charts-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; margin-bottom: 22px; }
        .status-pill { padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .status-In\ Progress { background: #dbeafe; color: #1e40af; }
        .status-Completed { background: #e0e7ff; color: #3730a3; }
        .status-Paid { background: #dcfce7; color: #166534; }
        .search-input { max-width: 260px; padding: 6px 12px; font-size: 13px; }
        .receipt-box { max-width: 650px; margin: 0 auto; border: 1px solid #cbd5e1; padding: 28px; background: #fff; border-radius: 8px; }
        @media print { header, .no-print { display: none; } body { background: #fff; } .receipt-box { border: none; box-shadow: none; } }
    </style>
</head>
<body>

<header>
    <h1>AutoCare Garage ERP <span class="badge-role"><?= htmlspecialchars($currentUser['role']) ?></span></h1>
    <nav>
        <a href="?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="?page=orders" class="<?= $page === 'orders' ? 'active' : '' ?>">Repair Orders</a>
        <a href="?page=mechanics" class="<?= $page === 'mechanics' ? 'active' : '' ?>">Mechanics</a>
        <a href="?page=inventory" class="<?= $page === 'inventory' ? 'active' : '' ?>">Inventory</a>
        <a href="?page=audit" class="<?= $page === 'audit' ? 'active' : '' ?>">Stock Audit Log</a>
        <a href="?action=logout" class="logout">Logout (<?= htmlspecialchars($currentUser['username']) ?>)</a>
    </nav>
</header>

<div class="container">
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- PAGE 0: EXECUTIVE DASHBOARD -->
    <?php if ($page === 'dashboard'): ?>
        <?php if (!empty($lowStockItems)): ?>
            <div class="alert alert-warn">
                <strong>Low Stock Alert:</strong>
                <?php foreach ($lowStockItems as $ls): ?>
                    <?= htmlspecialchars($ls['item_name']) ?> (Only <?= $ls['stock_qty'] ?> left) &bull;
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-box">
                <h3><?= $report['summary']['total_orders'] ?></h3>
                <p>Total Repair Orders</p>
            </div>
            <div class="stat-box" style="border-left-color: #16a34a;">
                <h3><?= number_format($report['summary']['total_revenue'], 2) ?> PLN</h3>
                <p>Total Workshop Revenue</p>
            </div>
            <div class="stat-box" style="border-left-color: #eab308;">
                <h3><?= number_format($report['summary']['avg_order_value'], 2) ?> PLN</h3>
                <p>Average Invoice Value</p>
            </div>
            <div class="stat-box" style="border-left-color: #8b5cf6;">
                <h3><?= count($mechanics) ?></h3>
                <p>Active Mechanics</p>
            </div>
        </div>

        <div class="charts-grid">
            <div class="card">
                <h2>Revenue by Mechanic (PLN)</h2>
                <canvas id="mechanicChart"></canvas>
            </div>
            <div class="card">
                <h2>Top Used Parts & Services (Units)</h2>
                <canvas id="itemsChart"></canvas>
            </div>
        </div>

        <script>
            const mechLabels = <?= json_encode(array_column($report['by_mechanic'], 'mechanic_name')) ?>;
            const mechData = <?= json_encode(array_map('floatval', array_column($report['by_mechanic'], 'revenue_generated'))) ?>;
            new Chart(document.getElementById('mechanicChart'), {
                type: 'bar',
                data: {
                    labels: mechLabels,
                    datasets: [{ label: 'Revenue (PLN)', data: mechData, backgroundColor: '#2563eb', borderRadius: 6 }]
                }
            });

            const itemLabels = <?= json_encode(array_column($report['top_items'], 'item_name')) ?>;
            const itemData = <?= json_encode(array_map('intval', array_column($report['top_items'], 'total_sold'))) ?>;
            new Chart(document.getElementById('itemsChart'), {
                type: 'doughnut',
                data: {
                    labels: itemLabels,
                    datasets: [{ data: itemData, backgroundColor: ['#2563eb', '#16a34a', '#eab308', '#dc2626', '#8b5cf6'] }]
                }
            });
        </script>

    <!-- PAGE 1: REPAIR ORDERS & INVOICES -->
    <?php elseif ($page === 'orders'): ?>
        <div class="card">
            <h2>Issue New Repair Order / Invoice</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create_order">
                <div class="form-grid">
                    <input type="text" name="customer_name" placeholder="Customer Full Name" required>
                    <input type="text" name="car_plate" placeholder="Car Plate (e.g. TKI 1234A)" required>
                    <select name="mechanic_id" required>
                        <option value="">-- Assign Mechanic --</option>
                        <?php foreach ($mechanics as $m): ?>
                            <option value="<?= $m['mechanic_id'] ?>">
                                <?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name'] . ' (' . $m['specialty'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="items-container">
                    <div class="item-row">
                        <select name="item_ids[]" required>
                            <option value="">-- Select Part or Service --</option>
                            <?php foreach ($partsServices as $ps): ?>
                                <option value="<?= $ps['item_id'] ?>">
                                    <?= htmlspecialchars($ps['item_name']) ?> [<?= $ps['item_type'] ?>] - <?= number_format($ps['unit_price'], 2) ?> PLN
                                    <?= $ps['item_type'] === 'Part' ? ' (Stock: ' . $ps['stock_qty'] . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="quantities[]" min="1" value="1" placeholder="Qty" required>
                        <button type="button" class="btn-danger btn-sm" onclick="removeRow(this)">X</button>
                    </div>
                </div>

                <button type="button" class="btn-secondary" onclick="addItemRow()">+ Add Another Item</button>
                <button type="submit">Issue Invoice</button>
            </form>
        </div>

        <div class="card">
            <h2>
                <span>Workshop Repair Orders</span>
                <input type="text" id="orderSearch" class="search-input" placeholder="Search customer or plate..." onkeyup="filterTable('orderSearch', 'ordersTable')">
            </h2>
            <table id="ordersTable">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Customer</th>
                        <th>Car Plate</th>
                        <th>Mechanic</th>
                        <th>Status</th>
                        <th>Total (PLN)</th>
                        <th>Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>#<?= $o['order_id'] ?></td>
                            <td><?= htmlspecialchars($o['customer_name']) ?></td>
                            <td><strong><?= htmlspecialchars($o['car_plate']) ?></strong></td>
                            <td><?= htmlspecialchars($o['mechanic_name']) ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                    <select name="status" onchange="this.form.submit()" style="width:auto; padding:4px 8px; font-size:12px;">
                                        <?php foreach (['Pending', 'In Progress', 'Completed', 'Paid'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                            <td><strong><?= number_format($o['calculated_total'], 2) ?></strong></td>
                            <td><a href="?page=receipt&id=<?= $o['order_id'] ?>" class="btn btn-sm">Receipt</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- PAGE 2: RECEIPT VIEW -->
    <?php elseif ($page === 'receipt' && $receiptOrder): ?>
        <div class="receipt-box">
            <h2 style="text-align:center; display:block;">AUTOCARE SERVICE CENTER - RECEIPT</h2>
            <p><strong>Receipt #:</strong> <?= $receiptOrder['order_id'] ?> | <strong>Status:</strong> <?= htmlspecialchars($receiptOrder['status']) ?></p>
            <p><strong>Date:</strong> <?= $receiptOrder['order_date'] ?></p>
            <p><strong>Customer:</strong> <?= htmlspecialchars($receiptOrder['customer_name']) ?> | <strong>Plate:</strong> <?= htmlspecialchars($receiptOrder['car_plate']) ?></p>
            <p><strong>Assigned Mechanic:</strong> <?= htmlspecialchars($receiptOrder['mechanic_name']) ?> (<?= htmlspecialchars($receiptOrder['specialty']) ?>)</p>
            <table>
                <thead>
                    <tr>
                        <th>Item / Service</th>
                        <th>Type</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($receiptOrder['items'] as $it): ?>
                        <tr>
                            <td><?= htmlspecialchars($it['item_name']) ?></td>
                            <td><?= $it['item_type'] ?></td>
                            <td><?= $it['quantity'] ?></td>
                            <td><?= number_format($it['unit_price'], 2) ?> PLN</td>
                            <td><?= number_format($it['subtotal'], 2) ?> PLN</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <h3 style="text-align:right; margin-top:18px;">Total Amount: <?= number_format($receiptOrder['total_amount'], 2) ?> PLN</h3>
            <div class="no-print" style="margin-top:20px;">
                <button onclick="window.print()">Print Receipt</button>
                <a href="?page=orders" class="btn btn-secondary">Back to Orders</a>
            </div>
        </div>

    <!-- PAGE 3: MECHANICS MANAGEMENT -->
    <?php elseif ($page === 'mechanics'): ?>
        <?php if ($isAdmin): ?>
        <div class="card">
            <h2>Add New Mechanic</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_mechanic">
                <div class="form-grid">
                    <input type="text" name="first_name" placeholder="First Name" required>
                    <input type="text" name="last_name" placeholder="Last Name" required>
                    <input type="text" name="specialty" placeholder="Specialty (e.g. Engine, Brakes)" required>
                    <input type="number" step="0.01" name="hourly_rate" placeholder="Hourly Rate (PLN)" required>
                </div>
                <button type="submit">Add Mechanic</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="card">
            <h2>Mechanics Directory</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Specialty</th>
                        <th>Rate (PLN/hr)</th>
                        <?php if ($isAdmin): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mechanics as $m): ?>
                        <tr>
                            <?php if ($isAdmin): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_mechanic">
                                    <input type="hidden" name="mechanic_id" value="<?= $m['mechanic_id'] ?>">
                                    <td><?= $m['mechanic_id'] ?></td>
                                    <td><input type="text" name="first_name" value="<?= htmlspecialchars($m['first_name']) ?>" required></td>
                                    <td><input type="text" name="last_name" value="<?= htmlspecialchars($m['last_name']) ?>" required></td>
                                    <td><input type="text" name="specialty" value="<?= htmlspecialchars($m['specialty']) ?>" required></td>
                                    <td><input type="number" step="0.01" name="hourly_rate" value="<?= $m['hourly_rate'] ?>" required></td>
                                    <td style="white-space:nowrap;">
                                        <button type="submit" class="btn-sm">Save</button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this mechanic?');">
                                    <input type="hidden" name="action" value="delete_mechanic">
                                    <input type="hidden" name="mechanic_id" value="<?= $m['mechanic_id'] ?>">
                                    <button type="submit" class="btn-danger btn-sm">Delete</button>
                                </form>
                                    </td>
                            <?php else: ?>
                                <td><?= $m['mechanic_id'] ?></td>
                                <td><?= htmlspecialchars($m['first_name']) ?></td>
                                <td><?= htmlspecialchars($m['last_name']) ?></td>
                                <td><?= htmlspecialchars($m['specialty']) ?></td>
                                <td><?= number_format($m['hourly_rate'], 2) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- PAGE 4: INVENTORY MANAGEMENT -->
    <?php elseif ($page === 'inventory'): ?>
        <?php if ($isAdmin): ?>
        <div class="card">
            <h2>Add New Part or Service</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_item">
                <div class="form-grid">
                    <input type="text" name="item_name" placeholder="Part or Service Name" required>
                    <select name="item_type" required>
                        <option value="Part">Part (Physical Stock)</option>
                        <option value="Service">Service (Labor)</option>
                    </select>
                    <input type="number" step="0.01" name="unit_price" placeholder="Unit Price (PLN)" required>
                    <input type="number" name="stock_qty" placeholder="Stock Quantity" value="10" required>
                </div>
                <button type="submit">Add Part / Service</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="card">
            <h2>
                <span>Parts & Services Catalog</span>
                <input type="text" id="invSearch" class="search-input" placeholder="Search parts or services..." onkeyup="filterTable('invSearch', 'invTable')">
            </h2>
            <table id="invTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Price (PLN)</th>
                        <th>Stock Qty</th>
                        <?php if ($isAdmin): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($partsServices as $ps): ?>
                        <tr>
                            <?php if ($isAdmin): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_item">
                                    <input type="hidden" name="item_id" value="<?= $ps['item_id'] ?>">
                                    <td><?= $ps['item_id'] ?></td>
                                    <td><input type="text" name="item_name" value="<?= htmlspecialchars($ps['item_name']) ?>" required></td>
                                    <td>
                                        <select name="item_type">
                                            <option value="Part" <?= $ps['item_type'] === 'Part' ? 'selected' : '' ?>>Part</option>
                                            <option value="Service" <?= $ps['item_type'] === 'Service' ? 'selected' : '' ?>>Service</option>
                                        </select>
                                    </td>
                                    <td><input type="number" step="0.01" name="unit_price" value="<?= $ps['unit_price'] ?>" required></td>
                                    <td><input type="number" name="stock_qty" value="<?= $ps['stock_qty'] ?>" required></td>
                                    <td style="white-space:nowrap;">
                                        <button type="submit" class="btn-sm">Save</button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this item?');">
                                    <input type="hidden" name="action" value="delete_item">
                                    <input type="hidden" name="item_id" value="<?= $ps['item_id'] ?>">
                                    <button type="submit" class="btn-danger btn-sm">Delete</button>
                                </form>
                                    </td>
                            <?php else: ?>
                                <td><?= $ps['item_id'] ?></td>
                                <td><?= htmlspecialchars($ps['item_name']) ?></td>
                                <td><?= $ps['item_type'] ?></td>
                                <td><?= number_format($ps['unit_price'], 2) ?></td>
                                <td><?= $ps['item_type'] === 'Part' ? $ps['stock_qty'] : 'Unlimited' ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <!-- PAGE 5: STOCK AUDIT LOG -->
    <?php elseif ($page === 'audit'): ?>
        <div class="card">
            <h2>Automated Stock Movement Audit Log (Trigger History)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Log ID</th>
                        <th>Part Name</th>
                        <th>Quantity Change</th>
                        <th>Reason</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($auditLogs)): ?>
                        <tr><td colspan="5">No stock movements logged yet. Issue a new repair order with spare parts to see the trigger in action.</td></tr>
                    <?php else: ?>
                        <?php foreach ($auditLogs as $log): ?>
                            <tr>
                                <td>#<?= $log['log_id'] ?></td>
                                <td><?= htmlspecialchars($log['item_name']) ?></td>
                                <td style="color:#dc2626; font-weight:600;"><?= $log['change_qty'] ?></td>
                                <td><?= htmlspecialchars($log['reason']) ?></td>
                                <td><?= $log['logged_at'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
function addItemRow() {
    const container = document.getElementById('items-container');
    const firstRow = container.querySelector('.item-row');
    const newRow = firstRow.cloneNode(true);
    newRow.querySelector('select').selectedIndex = 0;
    newRow.querySelector('input').value = 1;
    container.appendChild(newRow);
}
function removeRow(btn) {
    const container = document.getElementById('items-container');
    if (container.querySelectorAll('.item-row').length > 1) {
        btn.parentElement.remove();
    }
}
function filterTable(inputId, tableId) {
    const filter = document.getElementById(inputId).value.toLowerCase();
    const rows = document.getElementById(tableId).getElementsByTagName('tr');
    for (let i = 1; i < rows.length; i++) {
        const text = rows[i].textContent.toLowerCase();
        rows[i].style.display = text.includes(filter) ? '' : 'none';
    }
}
</script>

</body>
</html>