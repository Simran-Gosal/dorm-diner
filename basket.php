<?php
session_start();
include __DIR__ . '/config/db.php';
include __DIR__ . '/config/calorie_helper.php';

$message = '';
$message_type = '';

$cart = $_SESSION['basket']; // their basket

$total_calories = calculate_cart_calories($conn, $cart);

// Display any messages from add_to_basket
if (isset($_SESSION['basket_message'])) {
    $message = $_SESSION['basket_message'];
    $message_type = $_SESSION['basket_message_type'] ?? 'info';
    unset($_SESSION['basket_message']);
    unset($_SESSION['basket_message_type']);
}

// Handle quantity update
if (isset($_POST['update_index'], $_POST['new_quantity'])) {
    $index = (int)$_POST['update_index'];
    $new_quantity = (int)$_POST['new_quantity'];

    if (isset($_SESSION['basket'][$index]) && $new_quantity > 0) {
        $meal_id = $_SESSION['basket'][$index]['meal_id'];
        
        // Check current stock
        $stmt = $pdo->prepare("SELECT name, stock FROM meals WHERE meal_id = ?");
        $stmt->execute([$meal_id]);
        $meal = $stmt->fetch();
        
        if ($meal) {
            $available_stock = (int)$meal['stock'];
            
            if ($new_quantity > $available_stock) {
                $message = "Only {$available_stock} of '{$meal['name']}' available. Quantity set to {$available_stock}.";
                $message_type = 'warning';
                $_SESSION['basket'][$index]['quantity'] = $available_stock;
            } else {
                $_SESSION['basket'][$index]['quantity'] = $new_quantity;
                $message = "Quantity updated successfully!";
                $message_type = 'success';
            }
        }
    }
    
    header("Location: basket.php");
    exit;
}

// Handle item removal
if (isset($_POST['remove_index'])) {
    $index = (int)$_POST['remove_index'];
    if (isset($_SESSION['basket'][$index])) {
        unset($_SESSION['basket'][$index]);
        $_SESSION['basket'] = array_values($_SESSION['basket']); // reindex
        $message = "Item removed from basket.";
        $message_type = 'success';
    }
    header("Location: basket.php");
    exit;
}

// Validate all basket items against current stock
$stock_warnings = [];
if (!empty($_SESSION['basket'])) {
    foreach ($_SESSION['basket'] as $index => &$item) {
        $stmt = $pdo->prepare("SELECT name, stock FROM meals WHERE meal_id = ?");
        $stmt->execute([$item['meal_id']]);
        $meal = $stmt->fetch();
        
        if ($meal) {
            $available_stock = (int)$meal['stock'];
            
            if ($available_stock <= 0) {
                $stock_warnings[] = "'{$meal['name']}' is now out of stock and has been removed from your basket.";
                unset($_SESSION['basket'][$index]);
            } elseif ($item['quantity'] > $available_stock) {
                $stock_warnings[] = "'{$meal['name']}' quantity reduced to {$available_stock} (current stock).";
                $item['quantity'] = $available_stock;
            }
        }
    }
    unset($item);
    $_SESSION['basket'] = array_values($_SESSION['basket']); // reindex
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Basket – Dorm Diner</title>
	<link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=favorite,person,search,shopping_cart" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap"
        rel="stylesheet">

    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="stylesheet" type="text/css" href="css/header-style.css" />
    <link rel="stylesheet" type="text/css" href="css/basket.css" />
</head>
<body>
	<!--The header of the website which contains links to different parts of the website-->
    <header>
        <div class="header">
            <a href="home.php"> <img src="images/logo.png" alt="Logo" id="logo-header"> </a>
            <!--Navigates the user to the home page-->
            <form class="search" method="get" action="search.php">
				<span class="searchicon material-symbols-outlined">search</span>
    			<input class="searchinput" type="search" name="search" placeholder="Find your next craving..." required>
    			<input type="hidden" name="submitted" value="true">
			</form>
            <nav class="header-nav">
                <div class="shopping-cart">
                    <a href="basket.php"> <span class="basketicon material-symbols-outlined">shopping_cart</span> </a>
                    <!--Placeholder URL-->
                </div>
				<div class="wishlist">
    				<a href="wishlist.php">
        				<span class="material-symbols-outlined" style="color:#5a5a5a;">favorite</span>
   					 </a>
				</div>
                <a href="About_us.php"> <img src="images/jukeboxicon.png" alt="About" class="jukebox"> </a>
                <!--Navigates the user to the about us page-->
                <a href="login.php" class="signin-header"> Log In </a>
                <!--Placeholder URL and will add functionality to change the button to log out when signed in-->
                <div class="profile-header">
                    <a href="user_dashboard.php"> <span class="profileicon material-symbols-outlined">person</span> </a>
                    <!--Placeholder URL-->
                </div>
            </nav>
        </div>
    </header>

	<div class ="basket-hero">
		<h1>Your Basket</h1>
		<p>Review your items before checkout</p>
	</div>

	<!--MESSAGES-->    
    <?php if ($message): ?>
        <div class="message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($stock_warnings)): ?>
        <div class="message warning">
            <?php foreach ($stock_warnings as $warning): ?>
                <?= htmlspecialchars($warning) ?><br>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <div class="calories-bar">
            Total Calories: <?php echo $total_calories; ?> kcal
    </div>
    
    <!--Main Layout-->
    <div class="basket-main">
        <?php
        $total = 0;
        if (!empty($_SESSION['basket'])) {
            foreach ($_SESSION['basket'] as $index => $item) {
                $stmt = $pdo->prepare("SELECT name, price, stock, image FROM meals WHERE meal_id = ?");
                $stmt->execute([$item['meal_id']]);
                $meal = $stmt->fetch();

                if ($meal) {
                    $subtotal = $meal['price'] * $item['quantity'];
                    $total += $subtotal;
                    $stock = (int)$meal['stock'];

                    echo "<div class='basket-row'>
                    		<img class='basket-row-img'
             src='images/" . htmlspecialchars($meal['image']) . "'
             alt='" . htmlspecialchars($meal['name']) . "'>
                            <div>
                                <span>" . htmlspecialchars($meal['name']) . "</span><br>
                                <span class='stock-info'>{$stock} in stock</span>
                            </div>
                            <span>£" . number_format($meal['price'], 2) . " each</span>
                            <span>Subtotal: £" . number_format($subtotal, 2) . "</span>
                            <form method='POST' action='basket.php'>
                                <input type='hidden' name='update_index' value='" . $index . "'>
                                <input type='number' name='new_quantity' value='" . $item['quantity'] . "' 
                                       min='1' max='{$stock}'
                                       onchange='this.form.submit()'>
                            </form>
                            <form method='POST' action='basket.php' 
                                  onsubmit=\"return confirm('Are you sure you want to remove this item?');\">
                                <input type='hidden' name='remove_index' value='" . $index . "'>
                                <button type='submit' class='btn-remove'>Remove</button>
                            </form>
                          </div>";
                }
            }
        } else {
            echo "<p>Your basket is empty.</p>";
        }
        ?>
    </div>

    <div class="basket-totals">
        <div class="basket-total-label">Total: £<?php echo number_format($total, 2); ?>
        </div>
    <div class="basket-totals-right">
        <a class="btn-continue" href="menu.php">Continue Shopping</a>
        <?php if (!empty($_SESSION['basket'])): ?>
            <button class="btn-checkout" onclick="window.location.href='checkout.php'">Proceed to Checkout</button>
        <?php else: ?>
            <button class="btn-checkout" disabled>Proceed to Checkout</button>
        <?php endif; ?>
    </div>
</div>
        
</body>
</html>