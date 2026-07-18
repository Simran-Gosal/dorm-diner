<?php
session_start();
require_once('config/db.php'); // PDO connection

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all orders for this customer
$stmt = $pdo->prepare("
    SELECT order_id, created_at, status, total_price
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Orders - Dorm Diner</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f8f9fa; margin:0; padding:0; }
        .container { max-width:1000px; margin:40px auto; background:white; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1); }
        h1 { color:#004aad; }
        table { width:100%; border-collapse:collapse; margin-top:20px; }
        th, td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
        th { background:#004aad; color:white; }
        .status-pending { color:orange; font-weight:bold; }
        .status-completed { color:green; font-weight:bold; }
        .status-cancelled { color:red; font-weight:bold; }
        .btn { padding:6px 12px; background:#004aad; color:white; border-radius:5px; text-decoration:none; font-size:14px; }
        .btn:hover { background:#00337a; }
        a.back { display:inline-block; margin-bottom:20px; color:#004aad; text-decoration:none; }
        a.back:hover { text-decoration:underline; }
    </style>
</head>
<body>

<div class="container">

    <a href="user_dashboard.php" class="back">← Back to Dashboard</a>
    <h1>Your Orders</h1>

    <?php if ($orders): ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Date</th>
                    <th>Total (£)</th>
                    <th>Status</th>
                    <th>View Items</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?= $o['order_id'] ?></td>
                        <td><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                        <td><?= number_format($o['total_price'], 2) ?></td>
                        <td class="status-<?= strtolower($o['status']) ?>"><?= ucfirst($o['status']) ?></td>
                        <td>
                            <a href="view_order.php?order_id=<?= $o['order_id'] ?>" class="btn">View Items</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>
        <p>You have not placed any orders yet.</p>
    <?php endif; ?>

</div>

</body>
</html>
