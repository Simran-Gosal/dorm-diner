<?php
session_start();
include __DIR__ . '/config/db.php';

// Make sure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// If form submitted → process order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $postcode = trim($_POST['postcode']);
    $delivery = $_POST['delivery'];
    $payment = $_POST['payment'];

    //fetch logged in user details from db
    $stmt = $pdo->prepare("SELECT email FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user || $user['email'] !== $email) {
        die("<h1>Error:</h1><p>The email you entered does not match your registered email.</p><p><a href='checkout.php'>Go back</a></p>");
    }

    $errors = [];

    //CHECK: UK phone number 
    $phoneClean = preg_replace('/[\s\-\(\)\.]+/', '', $phone);
    if (!preg_match('/^(\+44|0044|0)[1-9]\d{8,9}$/', $phoneClean)) {
        $errors[] = "Please enter a valid UK phone number (e.g. 07700 900000).";
    }

    //CHECK: Street address must contain a house number 
    if (!preg_match('/\d/', $address)) {
        $errors[] = "Your street address must include a house or flat number (e.g. 15 Aston Street).";
    }

    // CHECK: City must be letters only
    if (!preg_match('/^[a-zA-Z\s\-]+$/', trim($city))) {
        $errors[] = "Please enter a valid city name (letters only, no numbers).";
    }

    // CHECK: UK postcode format 
    $postcodeClean = strtoupper(preg_replace('/\s+/', '', trim($postcode)));
    if (!preg_match('/^[A-Z]{1,2}\d[A-Z\d]?\d[A-Z]{2}$/', $postcodeClean)) {
        $errors[] = "Please enter a valid UK postcode (e.g. B4 7ET).";
    }

    // If any errors, die with messages 
    if (!empty($errors)) {
        $errorList = implode('</p><p>', array_map('htmlspecialchars', $errors));
        die("<h1>Validation Error</h1><p>{$errorList}</p><p><a href='checkout.php'>Go back</a></p>");
    }

    $total_price = 0;
    $total_calories = 0;

    // Calculate totals
    foreach ($_SESSION['basket'] as $item) {
        $stmt = $pdo->prepare("SELECT price, calories, stock FROM meals WHERE meal_id = ?");
        $stmt->execute([$item['meal_id']]);
        $meal = $stmt->fetch();

        if ($meal) {
            $subtotal = $meal['price'] * $item['quantity'];
            $subcal = $meal['calories'] * $item['quantity'];

            $total_price += $subtotal;
            $total_calories += $subcal;
        }
    }

    // include delivery charge in total_price before inserting
    $deliveryCharge = str_contains($delivery, '1.99') ? 1.99 : 0.00;
    $total_price += $deliveryCharge;

    // Prevent checkout if basket is empty or total is 0
    if ($total_price <= 0 || empty($_SESSION['basket'])) {
        die("<h1>Error:</h1><p>Your basket is empty. You cannot place an order with total £0.</p><p><a href='basket.php'>Return to Basket</a></p>");
    }

    // Insert into orders
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_price, total_calories, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $total_price, $total_calories, 'pending']);
    $order_id = $pdo->lastInsertId();

    // Insert order items + update stock
    foreach ($_SESSION['basket'] as $item) {
        $stmt = $pdo->prepare("SELECT price, calories, stock FROM meals WHERE meal_id = ?");
        $stmt->execute([$item['meal_id']]);
        $meal = $stmt->fetch();

        if ($meal) {
            // Save order item
            $stmt2 = $pdo->prepare("INSERT INTO order_items (order_id, meal_id, quantity, item_price, item_calories) VALUES (?, ?, ?, ?, ?)");
            $stmt2->execute([
                $order_id,
                $item['meal_id'],
                $item['quantity'],
                $meal['price'],
                $meal['calories']
            ]);

            // Update stock
            $newStock = $meal['stock'] - $item['quantity'];
            $stmt3 = $pdo->prepare("UPDATE meals SET stock = ? WHERE meal_id = ?");
            $stmt3->execute([$newStock, $item['meal_id']]);
        }
    }

    // Insert order details (delivery + personal info) 
    $deliveryCharge = str_contains($delivery, '1.99') ? 1.99 : 0.00;

    $stmt4 = $pdo->prepare("
        INSERT INTO order_details 
        (order_id, fullname, email, phone, address, city, postcode, delivery_type, delivery_charge, payment_method)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt4->execute([
        $order_id,
        $fullname,
        $email,
        $phone,
        $address,
        $city,
        $postcode,
        $delivery,
        $deliveryCharge,
        $payment
    ]);

    // Clear basket
    $_SESSION['basket'] = [];

    // Store order ID for confirmation page BEFORE destroying session
    $last_order_id = $order_id;

    // Log the user out
    session_unset();
    session_destroy();

    // Start new session just to pass order ID to confirmation page
    session_start();
    $_SESSION['last_order_id'] = $last_order_id;

    header("Location: order_success.php");
    exit;

}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Checkout - DormDiner</title>
    <link rel="stylesheet" type="text/css" href="css/checkout.css" />
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap"
        rel="stylesheet">
</head>

<body>
    <div class="container">

        <!-- LEFT PANEL -->
        <div class="left">
            <h1>Checkout</h1>
            <p>Review your order and enter your details to complete your purchase.</p>
            <ul>
                <li>Fast Delivery</li>
                <li>Secure Payments</li>
                <li>Fresh, Hot Food</li>
            </ul>
            <a href="basket.php">← Back to Basket</a>
        </div>

        <!-- RIGHT PANEL -->
        <div class="right">
            <h2>Customer Details</h2>
            <form method="POST" action="checkout.php">
                <label>Full Name </label>
                <input type="text" name="fullname" required>

                <label>Email Address </label>
                <input type="email" name="email" required>

                <label>Phone Number </label>
                <input type="text" name="phone" required>

                <label>Delivery Address </label>
                <input type="text" name="address" placeholder="Street Address" required>
                <input type="text" name="city" placeholder="City" required>
                <input type="text" name="postcode" placeholder="Postcode" required>

                <h2>Delivery Method</h2>
                <select name="delivery" required>
                    <option value="">Choose a delivery option</option>
                    <option>Standard Delivery (1-2 Working Days) – FREE</option>
                    <option>Express Delivery (30 - 45 mins) – £1.99</option>
                </select>

                <h2>Payment Method</h2>
                <select name="payment" required>
                    <option value="">Choose a payment method</option>
                    <option>Credit/Debit Card</option>
                    <option>Apple Pay</option>
                </select>

                <h2>Your Order Summary</h2>
                <div class="order-summary">
                        <?php
                        $total = 0;
                        foreach ($_SESSION['basket'] as $item) {
                            $stmt = $pdo->prepare("SELECT name, price FROM meals WHERE meal_id = ?");
                            $stmt->execute([$item['meal_id']]);
                            $meal = $stmt->fetch();

                            if ($meal) {
                                $line_total = $meal['price'] * $item['quantity'];
                                $total += $line_total;
                                echo "<div class='summary-item'>
                                <span>" . htmlspecialchars($meal['name']) . " (x" . $item['quantity'] . ")</span>
                                <span>£" . number_format($line_total, 2) . "</span>
                              </div>";
                            }
                        }
                        echo "<div class='total'>Total: £" . number_format($total, 2) . "</div>";
                        ?>
                </div>
                <br><br>
                <button type="submit">Place Order</button>
            </form>
        </div>

    </div>
    <script>
        const baseTotal = <?= number_format($total, 2) ?>;

        document.querySelector('select[name="delivery"]').addEventListener('change', function () {
            const isExpress = this.value.includes('1.99');
            const newTotal = parseFloat(baseTotal) + (isExpress ? 1.99 : 0);

            document.querySelector('.total').innerHTML =
                'Total: £' + newTotal.toFixed(2) +
                (isExpress ? ' <small style="font-weight:400;color:#6b5a45;font-size:12px;">(inc. £1.99 express delivery)</small>' : '');
        });
    </script>
</body>

</html>