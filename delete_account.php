<?php
session_start();
require_once('config/db.php'); // PDO connection

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// If user confirms deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {

    // Delete user from database
    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);

    // Destroy session
    session_unset();
    session_destroy();

    // Redirect to goodbye page or homepage
    header("Location: goodbye.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Account - Dorm Diner</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f8f9fa; margin:0; padding:0; }
        .container { max-width:600px; margin:40px auto; background:white; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1); text-align:center; }
        h1 { color:#b30000; }
        p { font-size:16px; }
        .btn { padding:10px 20px; border:none; border-radius:5px; cursor:pointer; font-size:16px; }
        .btn-danger { background:#b30000; color:white; }
        .btn-danger:hover { background:#800000; }
        .btn-cancel { background:#004aad; color:white; margin-left:10px; }
        .btn-cancel:hover { background:#00337a; }
        a { text-decoration:none; }
    </style>
</head>
<body>

<div class="container">
    <h1>Delete Your Account</h1>
    <p>Are you sure you want to delete your Dorm Diner account?</p>
    <p>This action is <strong>permanent</strong> and cannot be undone.</p>

    <form method="POST">
        <button type="submit" name="confirm_delete" class="btn btn-danger">Yes, Delete My Account</button>
        <a href="user_dashboard.php" class="btn btn-cancel">Cancel</a>
    </form>
</div>

</body>
</html>
