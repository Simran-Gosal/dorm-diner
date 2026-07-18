<?php
session_start();
include __DIR__ . '/config/db.php';

// Must have a completed order in session
if (!isset($_SESSION['last_order_id'])) {
    header("Location: home.php");
    exit;
}

$order_id = (int)$_SESSION['last_order_id'];

// ── Fetch order ──────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT o.*, 
           CONCAT(u.firstname, ' ', u.lastname) AS customer_name,
           u.email AS account_email
    FROM orders o
    JOIN users u ON u.user_id = o.user_id
    WHERE o.order_id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: home.php");
    exit;
}

// ── Fetch delivery details ───────────────────────────────
$stmt2 = $pdo->prepare("SELECT * FROM order_details WHERE order_id = ?");
$stmt2->execute([$order_id]);
$details = $stmt2->fetch();

// ── Fetch order items ────────────────────────────────────
$stmt3 = $pdo->prepare("
    SELECT oi.quantity, oi.item_price, oi.item_calories, m.name AS meal_name, m.image
    FROM order_items oi
    JOIN meals m ON m.meal_id = oi.meal_id
    WHERE oi.order_id = ?
");
$stmt3->execute([$order_id]);
$items = $stmt3->fetchAll(PDO::FETCH_ASSOC);

// ── ETA based on delivery type ───────────────────────────
$isExpress     = isset($details['delivery_charge']) && $details['delivery_charge'] > 0;
$etaLabel      = $isExpress ? '15–20 min' : '25–40 min';
$deliveryLabel = $isExpress ? 'Express' : 'Standard';

// Formatted order reference
$orderRef = 'DD-' . date('Y') . '-' . str_pad($order_id, 5, '0', STR_PAD_LEFT);

// Delivery charge
$deliveryCharge = $details['delivery_charge'] ?? 0;
$mealTotal      = $order['total_price'] - $deliveryCharge;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed — Dorm Diner</title>
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap" rel="stylesheet">
    <style>
        :root {
            --orange: #d88764;
            --blue:   #004aad;
            --cream:  #fff9ea;
            --dark:   #1a1209;
            --muted:  #6b5a45;
            --border: #e0d4c0;
            --green:  #4CAF50;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "Google Sans Flex", sans-serif;
            background: var(--cream);
            color: var(--dark);
            font-size: 13px;
        }

        /* ── HERO ── */
        .hero {
            background: var(--blue);
            padding: 40px 24px 36px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .hero::before, .hero::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
        }
        .hero::before { width: 300px; height: 300px; top: -100px; left: -80px; }
        .hero::after  { width: 200px; height: 200px; bottom: -60px; right: -40px; }
        .tick-circle {
            width: 64px; height: 64px;
            border-radius: 50%;
            background: var(--green);
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
            font-size: 28px; color: white;
        }
        .hero h1 {
            font-size: 28px; font-weight: 700; color: white; margin-bottom: 8px;
        }
        .hero p {
            font-size: 14px; color: rgba(255,255,255,0.65); margin-bottom: 20px;
        }
        .order-ref-pill {
            display: inline-block;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.25);
            border-radius: 99px;
            padding: 8px 20px;
            font-size: 13px; font-weight: 500; color: white;
            cursor: pointer;
        }

        /* ── MAIN LAYOUT ── */
        .main {
            max-width: 860px;
            margin: 24px auto;
            padding: 0 16px 48px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        /* ── CARDS ── */
        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px 20px;
        }
        .card-title {
            font-size: 12px; font-weight: 600;
            color: var(--muted);
            text-transform: uppercase; letter-spacing: 0.08em;
            margin-bottom: 14px; padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 8px;
        }
        .card-title span { font-size: 16px; }

        /* ── ORDER ITEMS ── */
        .items-card { grid-column: 1 / -1; }
        .item-row {
            display: flex; align-items: center; gap: 12px;
            padding: 8px 0;
            border-bottom: 0.5px solid var(--border);
        }
        .item-row:last-of-type { border-bottom: none; }
        .item-img {
            width: 40px; height: 40px;
            object-fit: contain; border-radius: 7px;
            background: #F5E8D8; flex-shrink: 0;
        }
        .item-name { flex: 1; font-weight: 500; }
        .item-qty  { font-size: 11px; color: var(--muted); }
        .item-price { font-weight: 500; color: var(--orange); }
        .items-total {
            display: flex; justify-content: space-between;
            padding-top: 12px; margin-top: 4px;
            font-weight: 600; font-size: 14px;
            color: var(--dark);
        }
        .items-total span:last-child { color: var(--orange); font-size: 16px; }

        /* ── DELIVERY CARD ── */
        .detail-row {
            display: flex; justify-content: space-between;
            margin-bottom: 8px; font-size: 13px;
        }
        .detail-label { color: var(--muted); }
        .detail-val   { font-weight: 500; text-align: right; max-width: 55%; }
        .free-tag  { color: #2e7d32; font-weight: 500; }
        .eta-tag   { color: var(--orange); font-weight: 500; }

        /* ── TRACKING ── */
        .tracking-steps {
            display: flex; flex-direction: column; gap: 0;
        }
        .step {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 8px 0; position: relative;
        }
        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            left: 13px; top: 34px;
            width: 2px; height: calc(100% - 8px);
            background: var(--border);
        }
        .step-dot {
            width: 28px; height: 28px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 600;
            flex-shrink: 0; position: relative; z-index: 1;
        }
        .step-dot.done    { background: var(--green); color: white; }
        .step-dot.active  { background: var(--orange); color: white; }
        .step-dot.pending { background: #f0e8da; color: var(--muted); }
        .step-info {}
        .step-title  { font-size: 13px; font-weight: 500; color: var(--dark); }
        .step-sub    { font-size: 11px; color: var(--muted); margin-top: 1px; }

        /* ── EMAIL NOTE ── */
        .email-note {
            background: rgba(0,74,173,0.06);
            border: 1px solid rgba(0,74,173,0.15);
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 12px; color: var(--blue);
            line-height: 1.6;
        }

        /* ── ACTION BUTTONS ── */
        .actions-card {
            grid-column: 1 / -1;
            background: transparent; border: none; padding: 0;
            display: flex; gap: 10px; flex-wrap: wrap;
        }
        .btn {
            flex: 1; min-width: 160px;
            padding: 13px 16px;
            border-radius: 10px;
            font-size: 13px; font-weight: 500;
            cursor: pointer;
            font-family: "Google Sans Flex", sans-serif;
            text-align: center; text-decoration: none;
            display: flex; align-items: center; justify-content: center; gap: 7px;
            border: 1px solid var(--border);
            background: white; color: var(--dark);
            transition: border-color 0.15s;
        }
        .btn:hover { border-color: var(--orange); }
        .btn-home {
            background: var(--blue); color: white; border-color: var(--blue);
        }
        .btn-home:hover { background: #003399; border-color: #003399; color: white; }
        .btn-print {
            background: var(--orange); color: white; border-color: var(--orange);
        }
        .btn-print:hover { background: #b86a42; border-color: #b86a42; color: white; }

        /* ── PRINT RECEIPT ── */
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .hero { background: var(--blue) !important; -webkit-print-color-adjust: exact; }
            .main { display: block; }
            .card { margin-bottom: 16px; break-inside: avoid; }
        }
    </style>
</head>
<body>

    <!-- ── HERO ── -->
    <div class="hero no-print">
        <div class="tick-circle">✓</div>
        <h1>Order confirmed!</h1>
        <p>Your food is being prepared. We'll deliver to you in <?= $etaLabel ?>.</p>
        <div class="order-ref-pill" onclick="copyRef()" title="Click to copy">
            Order #<?= $orderRef ?>
        </div>
    </div>

    <!-- ── RECEIPT HEADER (print only) ── -->
    <div style="display:none;" class="print-header">
        <h1 style="color:#004aad;font-size:22px;margin-bottom:4px;">Dorm Diner — Receipt</h1>
        <p style="color:#6b5a45;font-size:12px;">Order #<?= $orderRef ?> · <?= htmlspecialchars($order['created_at']) ?></p>
    </div>

    <main class="main">

        <!-- ── ORDER ITEMS ── -->
        <div class="card items-card">
            <div class="card-title"><span>🧾</span> Your order</div>
            <?php foreach ($items as $item): ?>
                <div class="item-row">
                    <img class="item-img"
                         src="images/<?= htmlspecialchars($item['image']) ?>"
                         alt="<?= htmlspecialchars($item['meal_name']) ?>">
                    <div class="item-name">
                        <?= htmlspecialchars($item['meal_name']) ?>
                        <div class="item-qty">x <?= $item['quantity'] ?></div>
                    </div>
                    <div class="item-price">
                        £<?= number_format($item['item_price'] * $item['quantity'], 2) ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($deliveryCharge > 0): ?>
                <div class="item-row">
                    <div class="item-img" style="background:transparent;"></div>
                    <div class="item-name" style="color:var(--muted);">Express delivery</div>
                    <div class="item-price" style="color:var(--muted);">
                        £<?= number_format($deliveryCharge, 2) ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="items-total">
                <span>Total paid</span>
                <span>£<?= number_format($order['total_price'], 2) ?></span>
            </div>
        </div>

        <!-- ── DELIVERY DETAILS ── -->
        <div class="card">
            <div class="card-title"><span>📍</span> Delivery details</div>
            <?php if ($details): ?>
                <div class="detail-row">
                    <span class="detail-label">Name</span>
                    <span class="detail-val"><?= htmlspecialchars($details['fullname']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Address</span>
                    <span class="detail-val">
                        <?= htmlspecialchars($details['address']) ?>,
                        <?= htmlspecialchars($details['city']) ?>
                        <?= htmlspecialchars($details['postcode']) ?>
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Delivery</span>
                    <span class="detail-val">
                        <?php if ($deliveryCharge == 0): ?>
                            <span class="free-tag">Free</span> · Standard
                        <?php else: ?>
                            £<?= number_format($deliveryCharge, 2) ?> · Express
                        <?php endif; ?>
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Payment</span>
                    <span class="detail-val"><?= htmlspecialchars($details['payment_method']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Estimated time</span>
                    <span class="detail-val eta-tag"><?= $etaLabel ?></span>
                </div>
            <?php else: ?>
                <p style="color:var(--muted);font-style:italic;font-size:12px;">No delivery details found.</p>
            <?php endif; ?>
        </div>

        <!-- ── LIVE TRACKING ── -->
        <div class="card no-print">
            <div class="card-title"><span>🛵</span> Live order tracking
                <span style="margin-left:auto;font-size:11px;color:var(--orange);font-weight:500;">
                    ETA: <?= $etaLabel ?>
                </span>
            </div>
            <div class="tracking-steps">
                <div class="step">
                    <div class="step-dot done">✓</div>
                    <div class="step-info">
                        <div class="step-title">Order received</div>
                        <div class="step-sub"><?= date('g:ia', strtotime($order['created_at'])) ?></div>
                    </div>
                </div>
                <div class="step">
                    <div class="step-dot active">2</div>
                    <div class="step-info">
                        <div class="step-title">Being prepared</div>
                        <div class="step-sub">In progress…</div>
                    </div>
                </div>
                <div class="step">
                    <div class="step-dot pending">3</div>
                    <div class="step-info">
                        <div class="step-title">Out for delivery</div>
                        <div class="step-sub">Estimated <?= date('g:ia', strtotime($order['created_at']) + ($isExpress ? 15*60 : 30*60)) ?></div>
                    </div>
                </div>
                <div class="step">
                    <div class="step-dot pending">4</div>
                    <div class="step-info">
                        <div class="step-title">Delivered</div>
                        <div class="step-sub">Estimated <?= date('g:ia', strtotime($order['created_at']) + ($isExpress ? 20*60 : 40*60)) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── EMAIL NOTE ── -->
        <?php if ($details): ?>
        <div class="card no-print" style="grid-column: 1 / -1;">
            <div class="email-note">
                📧 A confirmation has been sent to
                <strong><?= htmlspecialchars($details['email']) ?></strong>
                with your order details and receipt.
            </div>
        </div>
        <?php endif; ?>

        <!-- ── ACTION BUTTONS ── -->
        <div class="actions-card no-print">
            <button class="btn btn-print" onclick="window.print()">
                🖨️ Download / Print Receipt
            </button>
            <button class="btn" onclick="copyRef()">
                📋 Copy order reference
            </button>
            <a class="btn btn-home" href="home.php">
                ← Back to home
            </a>
        </div>

    </main>

    <script>
    function copyRef() {
        navigator.clipboard.writeText('<?= $orderRef ?>').then(() => {
            alert('Order reference <?= $orderRef ?> copied!');
        });
    }
    </script>

</body>
</html>
<?php
// Clear the last_order_id from session after displaying
unset($_SESSION['last_order_id']);
?>