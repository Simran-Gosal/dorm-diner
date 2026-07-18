<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user details
$stmt = $pdo->prepare("
    SELECT firstname, lastname, email, DOB, sms_notifications, email_notifications
    FROM users WHERE user_id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$success_message = '';
$error_message   = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstname           = trim($_POST['firstname']);
    $lastname            = trim($_POST['lastname']);
    $email               = trim($_POST['email']);
    $dob                 = $_POST['DOB'];
    $sms_notifications   = isset($_POST['sms_notifications']) ? 1 : 0;
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;

    $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    $check->execute([$email, $user_id]);
    if ($check->fetch()) {
        $error_message = "That email address is already in use.";
    } else {
        $upd = $pdo->prepare("
            UPDATE users
            SET firstname=?, lastname=?, email=?, DOB=?, sms_notifications=?, email_notifications=?
            WHERE user_id=?
        ");
        $upd->execute([$firstname, $lastname, $email, $dob, $sms_notifications, $email_notifications, $user_id]);
        $success_message = "Your details have been updated successfully.";
        // Refresh
        $stmt = $pdo->prepare("SELECT firstname, lastname, email, DOB, sms_notifications, email_notifications FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $ph = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
    $ph->execute([$user_id]);
    $hash_row = $ph->fetch(PDO::FETCH_ASSOC);

    if (!password_verify($current, $hash_row['password'])) {
        $error_message = "Current password is incorrect.";
    } elseif (strlen($new) < 8) {
        $error_message = "New password must be at least 8 characters.";
    } elseif ($new !== $confirm) {
        $error_message = "New passwords do not match.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $upd  = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $upd->execute([$hash, $user_id]);
        $success_message = "Password changed successfully.";
    }
}

// Fetch order history
$orders_stmt = $pdo->prepare("
    SELECT o.order_id, o.created_at, o.status, o.total_price, o.total_calories,
           GROUP_CONCAT(m.name ORDER BY m.name SEPARATOR ', ') AS items
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN meals m ON oi.meal_id = m.meal_id
    WHERE o.user_id = ?
    GROUP BY o.order_id
    ORDER BY o.created_at DESC
");
$orders_stmt->execute([$user_id]);
$orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);

$show_edit     = isset($_GET['edit']) && $_GET['edit'] === 'profile';
$show_password = isset($_GET['edit']) && $_GET['edit'] === 'password';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account – Dorm Diner</title>
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="stylesheet" type="text/css" href="css/header-style.css" />
    <link rel="stylesheet" type="text/css" href="css/footer-style.css" />
    <link rel="stylesheet" type="text/css" href="css/user.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=favorite,person,search,shopping_cart" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap" rel="stylesheet">
</head>
<body>

<!-- SITE HEADER -->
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
            <a href="user_logout.php" class="signin-header">Log Out</a>
            <div class="profile-header">
                <a href="user_dashboard.php"><span class="profileicon material-symbols-outlined">person</span></a>
            </div>
        </nav>
    </div>
</header>

<div class="ud-container">

    <?php if ($success_message): ?>
        <div class="ud-alert ud-alert-success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="ud-alert ud-alert-error"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <!-- ── PROFILE SECTION ── -->
    <h1 class="ud-section-title">Your Profile</h1>

    <?php if (!$show_edit && !$show_password): ?>
        <!-- READ-ONLY PROFILE TABLE -->
        <table class="ud-table">
            <tr><th>First Name</th><td><?= htmlspecialchars($user['firstname']) ?></td></tr>
            <tr><th>Last Name</th><td><?= htmlspecialchars($user['lastname']) ?></td></tr>
            <tr><th>Email</th><td><?= htmlspecialchars($user['email']) ?></td></tr>
            <tr><th>Date of Birth</th><td><?= htmlspecialchars($user['DOB']) ?></td></tr>
            <tr><th>SMS Notifications</th><td><?= $user['sms_notifications'] ? 'Enabled' : 'Disabled' ?></td></tr>
            <tr><th>Email Notifications</th><td><?= $user['email_notifications'] ? 'Enabled' : 'Disabled' ?></td></tr>
        </table>
        <div class="ud-btn-row">
            <a href="?edit=profile" class="ud-btn ud-btn-primary">Edit Profile</a>
            <a href="?edit=password" class="ud-btn ud-btn-secondary">Change Password</a>
            <a href="delete_account.php" class="ud-btn ud-btn-danger">Delete Account</a>
        </div>

    <?php elseif ($show_edit): ?>
        <!-- EDIT PROFILE FORM -->
        <form method="POST" action="user_dashboard.php">
            <table class="ud-table ud-table-form">
                <tr>
                    <th><label for="firstname">First Name</label></th>
                    <td><input type="text" id="firstname" name="firstname" value="<?= htmlspecialchars($user['firstname']) ?>" required></td>
                </tr>
                <tr>
                    <th><label for="lastname">Last Name</label></th>
                    <td><input type="text" id="lastname" name="lastname" value="<?= htmlspecialchars($user['lastname']) ?>" required></td>
                </tr>
                <tr>
                    <th><label for="email">Email</label></th>
                    <td><input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required></td>
                </tr>
                <tr>
                    <th><label for="DOB">Date of Birth</label></th>
                    <td><input type="date" id="DOB" name="DOB" value="<?= htmlspecialchars($user['DOB']) ?>"></td>
                </tr>
                <tr>
                    <th>SMS Notifications</th>
                    <td>
                        <label class="ud-checkbox">
                            <input type="checkbox" name="sms_notifications" <?= $user['sms_notifications'] ? 'checked' : '' ?>>
                            Enable
                        </label>
                    </td>
                </tr>
                <tr>
                    <th>Email Notifications</th>
                    <td>
                        <label class="ud-checkbox">
                            <input type="checkbox" name="email_notifications" <?= $user['email_notifications'] ? 'checked' : '' ?>>
                            Enable
                        </label>
                    </td>
                </tr>
            </table>
            <div class="ud-btn-row">
                <button type="submit" name="update_profile" class="ud-btn ud-btn-primary">Save Changes</button>
                <a href="user_dashboard.php" class="ud-btn ud-btn-secondary">Cancel</a>
            </div>
        </form>

    <?php elseif ($show_password): ?>
        <!-- CHANGE PASSWORD FORM -->
        <form method="POST" action="user_dashboard.php">
            <table class="ud-table ud-table-form">
                <tr>
                    <th><label for="current_password">Current Password</label></th>
                    <td><input type="password" id="current_password" name="current_password" required></td>
                </tr>
                <tr>
                    <th><label for="new_password">New Password</label></th>
                    <td>
                        <input type="password" id="new_password" name="new_password" minlength="8" required>
                        <small>Minimum 8 characters</small>
                    </td>
                </tr>
                <tr>
                    <th><label for="confirm_password">Confirm New Password</label></th>
                    <td><input type="password" id="confirm_password" name="confirm_password" required></td>
                </tr>
            </table>
            <div class="ud-btn-row">
                <button type="submit" name="change_password" class="ud-btn ud-btn-primary">Update Password</button>
                <a href="user_dashboard.php" class="ud-btn ud-btn-secondary">Cancel</a>
            </div>
        </form>
    <?php endif; ?>

    <hr class="ud-divider">

    <!-- ── ORDER HISTORY SECTION ── -->
    <h2 class="ud-section-title">Your Orders</h2>

    <?php if (empty($orders)): ?>
        <p class="ud-empty">You have no orders yet. <a href="menu.php">Browse the menu</a></p>
    <?php else: ?>
        <table class="ud-table ud-orders-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Date</th>
                    <th>Total (£)</th>
                    <th>Status</th>
                    <th>Items</th>
                    <th>Reorder</th>
                    <th>Return</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= $o['order_id'] ?></td>
                    <td><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                    <td><?= number_format($o['total_price'], 2) ?></td>
                    <td class="status-<?= strtolower(str_replace(' ', '_', $o['status'])) ?>">
                        <?= ucfirst(str_replace('_', ' ', $o['status'])) ?>
                    </td>
                    <td>
                        <a href="view_order.php?order_id=<?= $o['order_id'] ?>" class="ud-btn ud-btn-sm ud-btn-primary">View Items</a>
                    </td>
                    <td>
                        <form method="POST" action="reorder.php">
                            <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                            <button type="submit" class="ud-btn ud-btn-sm ud-btn-primary">Reorder</button>
                        </form>
                    </td>
                    <td>
                        <?php if ($o['status'] === 'completed'): ?>
                            <a href="return_order.php?order_id=<?= $o['order_id'] ?>" class="ud-btn ud-btn-sm ud-btn-primary">Return</a>
                        <?php else: ?>
                            <span class="ud-dash">–</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</div><!-- end .ud-container -->

<!-- SITE FOOTER -->
<footer>
    <div class="footer-group">
        <h3 class="footer-h3">Dorm Diner</h3>
        <p class="footer-p">Aston University, Birmingham</p>
        <p class="footer-p">B4 7ET</p>
    </div>
    <div class="footer-nav">
        <a href="About-Us.html" class="footer-link"><p>About Us</p></a>
        <a href="admin_login.php" class="footer-link"><p>Staff Login</p></a>
        <a href="menu.php" class="footer-link"><p>Our Menu</p></a>
        <a href="chatbot.html" class="footer-link"><p>Help & Support</p></a>
    </div>
    <img src="images/DormDinerLogo.jpg" alt="Logo" class="footer-logo">
</footer>

</body>
</html>