<?php
session_start();
require_once('config/db.php'); // PDO connection

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['order_id'])) {
    header("Location: user_dashboard.php");
    exit();
}

$order_id = (int) $_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Validate that this order belongs to the logged-in user
$stmt = $pdo->prepare("
    SELECT order_id, created_at, status, total_price
    FROM orders
    WHERE order_id = ? AND user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Invalid order or access denied.");
}

// Fetch items inside this order
$stmt = $pdo->prepare("
    SELECT 
        oi.quantity, 
        oi.item_price, 
        oi.item_calories, 
        m.name AS meal_name
    FROM order_items oi
    JOIN meals m ON oi.meal_id = m.meal_id
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order #<?= $order_id ?> - Dorm Diner</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f8f9fa; margin:0; padding:0; }
        .container { max-width:900px; margin:40px auto; background:white; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1); }
        h1 { color:#004aad; }
        table { width:100%; border-collapse:collapse; margin-top:20px; }
        th, td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
        th { background:#004aad; color:white; }
        .btn { padding:8px 12px; background:#004aad; color:white; border-radius:5px; text-decoration:none; }
        .btn:hover { background:#00337a; }
        .back { display:inline-block; margin-bottom:20px; color:#004aad; text-decoration:none; }
        .back:hover { text-decoration:underline; }
        .summary { margin-top:20px; font-size:16px; }
    </style>
</head>
<body>

<div class="container">

    <a href="user_dashboard.php" class="back">← Back to Dashboard</a>

    <h1>Order #<?= $order_id ?></h1>

    <div class="summary">
        <p><strong>Date:</strong> <?= date('d M Y H:i', strtotime($order['created_at'])) ?></p>
        <p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
        <p><strong>Total Price:</strong> £<?= number_format($order['total_price'], 2) ?></p>
    </div>

    <h2>Items in this Order</h2>

    <?php if ($items): ?>
        <table>
            <thead>
                <tr>
                    <th>Meal</th>
                    <th>Quantity</th>
                    <th>Price (£)</th>
                    <th>Calories</th>
                    <th>Subtotal (£)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i): ?>
                    <tr>
                        <td><?= htmlspecialchars($i['meal_name']) ?></td>
                        <td><?= $i['quantity'] ?></td>
                        <td><?= number_format($i['item_price'], 2) ?></td>
                        <td><?= $i['item_calories'] ?></td>
                        <td><?= number_format($i['item_price'] * $i['quantity'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($order['status'] === 'completed'): ?>
            <form method="POST" action="reorder.php" style="margin-top:20px;">
                <input type="hidden" name="order_id" value="<?= $order_id ?>">
                <button type="submit" class="btn">Reorder This Meal</button>
            </form>
        <?php endif; ?>

    <?php else: ?>
        <p>No items found for this order.</p>
    <?php endif; ?>

</div>

</body>
</html>
