<?php
session_start();
require_once "config/db.php";

// Must be logged in to use wishlist
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$isAdminViewingCustomer =
    isset($_SESSION['admin_logged_in']) &&
    isset($_SESSION['view_mode']) &&
    $_SESSION['view_mode'] === 'customer';

// ── Handle Remove from Wishlist ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {
    $meal_id = (int)$_POST['meal_id'];
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND meal_id = ?");
    $stmt->bind_param("ii", $user_id, $meal_id);
    $stmt->execute();
    header("Location: wishlist.php");
    exit;
}

// ── Handle Clear Wishlist ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear'])) {
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    header("Location: wishlist.php");
    exit;
}

// ── Fetch wishlist meals from DB ─────────────────────────
$stmt = $conn->prepare("
    SELECT m.meal_id, m.name, m.image, m.price, m.description
    FROM wishlist w
    JOIN meals m ON m.meal_id = w.meal_id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$wishlistMeals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Wishlist – Dorm Diner</title>
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="stylesheet" type="text/css" href="css/header-style.css" />
    <link rel="stylesheet" type="text/css" href="css/footer-style.css" />
    <link rel="stylesheet" type="text/css" href="css/wishlist.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=favorite,person,search,shopping_cart" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap"
        rel="stylesheet">
</head>

<body>
    <header>
        <div class="header">
            <a href="home.php"><img src="images/logo.png" alt="Logo" id="logo-header"></a>
            <form class="search" method="get" action="search.php">
                <span class="searchicon material-symbols-outlined">search</span>
                <input class="searchinput" type="search" name="search" placeholder="Find your next craving..." required>
                <input type="hidden" name="submitted" value="true">
            </form>
            <nav class="header-nav">
                <div class="shopping-cart">
                    <a href="basket.php"><span class="basketicon material-symbols-outlined">shopping_cart</span></a>
                </div>
                <div class="wishlist">
                    <a href="wishlist.php"><span class="material-symbols-outlined" style="color:#5a5a5a;">favorite</span></a>
                </div>
                <a href="About_us.php"><img src="images/jukeboxicon.png" alt="About" class="jukebox"></a>
                <a href="login.php" class="signin-header">Log In</a>
                <div class="profile-header">
                    <a href="user_dashboard.php"><span class="profileicon material-symbols-outlined">person</span></a>
                </div>
            </nav>
        </div>
    </header>

	<div class="wishlist-hero">
        <div class="wishlist-hero-left">
            <div class="wishlist-hero-eyebrow">Your saved items</div>
            <div class="wishlist-hero-title">
                <span class="material-symbols-outlined">favorite</span>
                Your Wishlist
            </div>
        </div>
        <div class="wishlist-hero-right">
            <div class="hero-stat">
                <span class="hero-stat-val"><?= count($wishlistMeals) ?></span>
                <span class="hero-stat-lbl">items saved</span>
            </div>
            <div class="hero-stat">
                <span class="hero-stat-val">
                    £<?= number_format(array_sum(array_column($wishlistMeals, 'price')), 2) ?>
                </span>
                <span class="hero-stat-lbl">total value</span>
            </div>
        </div>
    </div>
 
    <!-- ══ MAIN ══ -->
    <main class="wishlist-main">
 
        <?php if (empty($wishlistMeals)): ?>
            <!-- EMPTY STATE -->
            <div class="wishlist-empty">
                <span class="material-symbols-outlined empty-icon">heart_broken</span>
                <p>Your wishlist is empty.</p>
                <a href="menu.php" class="btn-browse">Browse the Menu</a>
            </div>
 
        <?php else: ?>
            <!-- GRID -->
            <div class="wishlist-grid">
                <?php foreach ($wishlistMeals as $meal): ?>
                    <div class="wishlist-card">
 
                        <!-- Image -->
                        <a href="meal.php?id=<?= $meal['meal_id'] ?>">
                            <img src="images/<?= htmlspecialchars($meal['image']) ?>"
                                 alt="<?= htmlspecialchars($meal['name']) ?>"
                                 class="wishlist-card-img">
                        </a>
 
                        <!-- Body -->
                        <div class="wishlist-card-body">
                            <h3 class="wishlist-card-name">
                                <a href="meal.php?id=<?= $meal['meal_id'] ?>">
                                    <?= htmlspecialchars($meal['name']) ?>
                                </a>
                            </h3>
                            <?php if (!empty($meal['description'])): ?>
                                <p class="wishlist-card-desc">
                                    <?= htmlspecialchars($meal['description']) ?>
                                </p>
                            <?php endif; ?>
                            <p class="wishlist-card-price">
                                £<?= number_format($meal['price'], 2) ?>
                            </p>
 
                            <!-- Action buttons -->
                            <div class="wishlist-card-actions">
                                <form method="post">
                                    <input type="hidden" name="meal_id" value="<?= $meal['meal_id'] ?>">
                                    <button type="submit" name="remove" class="btn-remove">
                                        remove
                                    </button>
                                </form>
                            </div>
                        </div>
 
                    </div>
                <?php endforeach; ?>
            </div>
 
            <!-- Clear button -->
            <form method="post" class="clear-form">
                <button type="submit" name="clear" class="btn-clear">Clear Wishlist</button>
            </form>
 
        <?php endif; ?>
 	</main>

    <!--Footer which contains links, logo and business address-->
    <footer>
        <div class="footer-group">
            <h3 class="footer-h3">Dorm Diner</h3>
            <p class="footer-p">Aston University, Birmingham</p>
            <p class="footer-p">B4 7ET</p>
        </div>
        <div class="footer-nav">
            <a href="About_us.php" class="footer-link">
                <p>About Us</p>
            </a> <!--Navigates the user to the about us page-->
            <a href="admin_login.php" class="footer-link">
                <p>Staff Login</p>
            </a> <!--Placeholder URL-->
            <a href="menu.php" class="footer-link">
                <p>Our Menu</p>
            </a>
        	<a href="chatbot.html" class="footer-link">
            	<p>Help & Support</p>
        	</a>
        </div>
        <img src="images/logo.png" alt="Logo" class="footer-logo">
    </footer>
</body>
</html>