<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Admin only
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

include 'config/db.php';

// Get order_id from URL
if (!isset($_GET['order_id'])) {
    die("<p>No order specified. <a href='view_orders.php'>Back to Orders</a></p>");
}

$order_id = (int)$_GET['order_id'];

// ── Fetch order + customer info ──────────────────────────
$stmt = $conn->prepare("
    SELECT 
        o.order_id,
        o.total_price,
        o.total_calories,
        o.status,
        o.created_at,
        CONCAT(u.firstname, ' ', u.lastname) AS customer_name,
        u.email AS account_email
    FROM orders o
    JOIN users u ON u.user_id = o.user_id
    WHERE o.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    die("<p>Order not found. <a href='view_orders.php'>Back to Orders</a></p>");
}

// ── Fetch delivery + personal details ───────────────────
$stmt2 = $conn->prepare("
    SELECT * FROM order_details WHERE order_id = ?
");
$stmt2->bind_param("i", $order_id);
$stmt2->execute();
$details = $stmt2->get_result()->fetch_assoc();

// ── Fetch order items ────────────────────────────────────
$stmt3 = $conn->prepare("
    SELECT 
        oi.quantity,
        oi.item_price,
        oi.item_calories,
        m.name AS meal_name,
        m.image
    FROM order_items oi
    JOIN meals m ON m.meal_id = oi.meal_id
    WHERE oi.order_id = ?
");
$stmt3->bind_param("i", $order_id);
$stmt3->execute();
$items = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);

// Status badge colour
$statusColours = [
    'pending'   => '#f0ad4e',
    'completed' => '#5cb85c',
    'cancelled' => '#d9534f',
    'returned'  => '#9b59b6',
];
$statusColour = $statusColours[$order['status']] ?? '#aaa';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?= $order_id ?> — Dorm Diner Admin</title>
    <link rel="stylesheet" href="css/admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap" rel="stylesheet">
    <style>
        /* ── Page layout ── */
        body {
            font-family: "Google Sans Flex", Arial, sans-serif;
            background: #f5ece0;
            margin: 0;
            padding: 24px;
            color: #1a1209;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .page-header h1 {
            font-size: 22px;
            font-weight: 700;
            color: #1a1209;
            margin: 0;
        }
        .back-link {
            color: #004aad;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
        }
        .back-link:hover { text-decoration: underline; }

        /* Status badge */
        .status-badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 600;
            color: white;
            margin-left: 12px;
        }

        /* ── Grid layout ── */
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        /* ── Cards ── */
        .card {
            background: white;
            border: 1px solid #e0d4c0;
            border-radius: 10px;
            padding: 20px 22px;
        }
        .card-title {
            font-size: 13px;
            font-weight: 600;
            color: #6b5a45;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0d4c0;
        }
        .card-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            margin-bottom: 8px;
            align-items: baseline;
        }
        .card-row-label {
            color: #6b5a45;
            font-size: 12px;
        }
        .card-row-val {
            font-weight: 500;
            color: #1a1209;
            text-align: right;
            max-width: 60%;
        }

        /* ── Items table ── */
        .items-card {
            grid-column: 1 / -1;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th {
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            color: #6b5a45;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            padding: 8px 10px;
            border-bottom: 1px solid #e0d4c0;
        }
        td {
            padding: 10px;
            border-bottom: 0.5px solid #f0e8da;
            color: #1a1209;
        }
        tr:last-child td { border-bottom: none; }
        .meal-img {
            width: 40px;
            height: 40px;
            object-fit: contain;
            border-radius: 6px;
            background: #F5E8D8;
        }

        /* ── Total row ── */
        .totals-card {
            background: #004aad;
            border-color: #004aad;
        }
        .totals-card .card-title { color: rgba(255,255,255,0.6); border-color: rgba(255,255,255,0.15); }
        .totals-card .card-row-label { color: rgba(255,255,255,0.65); }
        .totals-card .card-row-val { color: white; }
        .totals-card .grand-total {
            font-size: 22px;
            font-weight: 700;
            color: #d88764;
        }

        /* Delivery charge */
        .free-tag { color: #4CAF50; font-weight: 500; }
        .charge-tag { color: #d88764; font-weight: 500; }

        /* No details notice */
        .no-details {
            font-size: 13px;
            color: #a89880;
            font-style: italic;
            padding: 10px 0;
        }
    </style>
</head>
<body>

    <!-- ── PAGE HEADER ── -->
    <div class="page-header">
        <div>
            <h1>
                Order #<?= $order_id ?>
                <span class="status-badge" style="background:<?= $statusColour ?>">
                    <?= ucfirst(htmlspecialchars($order['status'])) ?>
                </span>
            </h1>
            <div style="font-size:12px;color:#a89880;margin-top:4px;">
                Placed on <?= htmlspecialchars($order['created_at']) ?>
            </div>
        </div>
        <a class="back-link" href="view_orders.php">← Back to Orders</a>
    </div>

    <div class="grid">

        <!-- ── CUSTOMER INFO ── -->
        <div class="card">
            <div class="card-title">Customer</div>
            <div class="card-row">
                <span class="card-row-label">Name</span>
                <span class="card-row-val"><?= htmlspecialchars($order['customer_name']) ?></span>
            </div>
            <div class="card-row">
                <span class="card-row-label">Account email</span>
                <span class="card-row-val"><?= htmlspecialchars($order['account_email']) ?></span>
            </div>
            <?php if ($details): ?>
                <div class="card-row">
                    <span class="card-row-label">Contact email</span>
                    <span class="card-row-val"><?= htmlspecialchars($details['email']) ?></span>
                </div>
                <div class="card-row">
                    <span class="card-row-label">Phone</span>
                    <span class="card-row-val"><?= htmlspecialchars($details['phone']) ?></span>
                </div>
            <?php else: ?>
                <p class="no-details">No contact details recorded for this order.</p>
            <?php endif; ?>
        </div>

        <!-- ── DELIVERY INFO ── -->
        <div class="card">
            <div class="card-title">Delivery Details</div>
            <?php if ($details): ?>
                <div class="card-row">
                    <span class="card-row-label">Address</span>
                    <span class="card-row-val">
                        <?= htmlspecialchars($details['address']) ?>,
                        <?= htmlspecialchars($details['city']) ?>,
                        <?= htmlspecialchars($details['postcode']) ?>
                    </span>
                </div>
                <div class="card-row">
                    <span class="card-row-label">Delivery type</span>
                    <span class="card-row-val"><?= htmlspecialchars($details['delivery_type']) ?></span>
                </div>
                <div class="card-row">
                    <span class="card-row-label">Delivery charge</span>
                    <span class="card-row-val">
                        <?php if ($details['delivery_charge'] == 0): ?>
                            <span class="free-tag">Free</span>
                        <?php else: ?>
                            <span class="charge-tag">£<?= number_format($details['delivery_charge'], 2) ?></span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="card-row">
                    <span class="card-row-label">Payment method</span>
                    <span class="card-row-val"><?= htmlspecialchars($details['payment_method']) ?></span>
                </div>
            <?php else: ?>
                <p class="no-details">No delivery details recorded for this order.</p>
            <?php endif; ?>
        </div>

        <!-- ── ORDER ITEMS ── -->
        <div class="card items-card">
            <div class="card-title">Items Ordered</div>
            <?php if (!empty($items)): ?>
                <table>
                    <tr>
                        <th>Image</th>
                        <th>Meal</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Calories</th>
                        <th>Line Total</th>
                    </tr>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <img class="meal-img"
                                     src="images/<?= htmlspecialchars($item['image']) ?>"
                                     alt="<?= htmlspecialchars($item['meal_name']) ?>">
                            </td>
                            <td><?= htmlspecialchars($item['meal_name']) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>£<?= number_format($item['item_price'], 2) ?></td>
                            <td><?= $item['item_calories'] ?> kcal</td>
                            <td>£<?= number_format($item['item_price'] * $item['quantity'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <p class="no-details">No items found for this order.</p>
            <?php endif; ?>
        </div>

        <!-- ── ORDER TOTALS ── -->
        <div class="card totals-card">
            <div class="card-title">Order Summary</div>
            <div class="card-row">
                <span class="card-row-label">Items total</span>
                <span class="card-row-val">
                    £<?= number_format($order['total_price'] - ($details['delivery_charge'] ?? 0), 2) ?>
                </span>
            </div>
            <div class="card-row">
                <span class="card-row-label">Delivery</span>
                <span class="card-row-val">
                    <?php $charge = $details['delivery_charge'] ?? 0; ?>
                    <?= $charge > 0 ? '£' . number_format($charge, 2) : 'Free' ?>
                </span>
            </div>
            <div class="card-row" style="margin-top:12px;padding-top:12px;border-top:1px solid rgba(255,255,255,0.15);">
                <span class="card-row-label">Order total</span>
                <span class="card-row-val grand-total">£<?= number_format($order['total_price'], 2) ?></span>
            </div>
            <div class="card-row" style="margin-top:8px;">
                <span class="card-row-label">Total calories</span>
                <span class="card-row-val"><?= number_format($order['total_calories']) ?> kcal</span>
            </div>
        </div>

    </div>

</body>
</html>