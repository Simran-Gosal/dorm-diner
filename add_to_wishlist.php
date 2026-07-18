<?php
session_start();
require_once "config/db.php";

// add_to_wishlist.php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$meal_id = (int) $_POST['meal_id'];

if ($meal_id > 0) {
    // INSERT IGNORE prevents duplicate entries
    $stmt = $conn->prepare("
        INSERT IGNORE INTO wishlist (user_id, meal_id) VALUES (?, ?)
    ");
    $stmt->bind_param("ii", $user_id, $meal_id);
    $stmt->execute();
}

// Redirect back to where they came from
$redirect = $_SERVER['HTTP_REFERER'] ?? 'menu.php';
header("Location: $redirect");
exit;
?>