<?php
session_start();
require_once('config/db.php'); // PDO connection

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// Fetch current user details
$stmt = $pdo->prepare("
    SELECT firstname, lastname, email, DOB, sms_notifications, email_notifications
    FROM users
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);
    $dob = trim($_POST['dob']);
    $sms = isset($_POST['sms_notifications']) ? 1 : 0;
    $emailNotif = isset($_POST['email_notifications']) ? 1 : 0;

    // Validation
    if (empty($firstname) || empty($lastname) || empty($email)) {
        $message = "<p style='color:red;'>Please fill in all required fields.</p>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "<p style='color:red;'>Invalid email format.</p>";
    } elseif (!preg_match("/@.*\.ac\.uk$/", $email)) {
        $message = "<p style='color:red;'>Email must end with .ac.uk</p>";
    } else {
        // Update user details
        $stmt = $pdo->prepare("
            UPDATE users 
            SET firstname = ?, lastname = ?, email = ?, DOB = ?, 
                sms_notifications = ?, email_notifications = ?
            WHERE user_id = ?
        ");

        $stmt->execute([
            $firstname,
            $lastname,
            $email,
            $dob,
            $sms,
            $emailNotif,
            $user_id
        ]);

        // Update session values
        $_SESSION['firstname'] = $firstname;
        $_SESSION['email'] = $email;

        header("Location: user_dashboard.php?updated=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile - Dorm Diner</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f8f9fa; margin:0; padding:0; }
        .container { max-width:600px; margin:40px auto; background:white; padding:25px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1); }
        h1 { color:#004aad; }
        label { display:block; margin-top:15px; font-weight:bold; }
        input[type="text"], input[type="email"], input[type="date"] {
            width:100%; padding:10px; margin-top:5px; border:1px solid #ccc; border-radius:5px;
        }
        .checkbox-group { margin-top:10px; }
        button {
            margin-top:20px; padding:10px 20px; background:#004aad; color:white;
            border:none; border-radius:5px; cursor:pointer; font-size:16px;
        }
        button:hover { background:#00337a; }
        a { display:inline-block; margin-top:15px; color:#004aad; text-decoration:none; }
        a:hover { text-decoration:underline; }
    </style>
</head>
<body>

<div class="container">
    <h1>Edit Profile</h1>

    <?= $message ?>

    <form method="POST">

        <label>First Name</label>
        <input type="text" name="firstname" value="<?= htmlspecialchars($user['firstname']) ?>" required>

        <label>Last Name</label>
        <input type="text" name="lastname" value="<?= htmlspecialchars($user['lastname']) ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

        <label>Date of Birth</label>
        <input type="date" name="dob" value="<?= htmlspecialchars($user['DOB']) ?>">

        <div class="checkbox-group">
            <label><input type="checkbox" name="sms_notifications" <?= $user['sms_notifications'] ? 'checked' : '' ?>> SMS Notifications</label>
            <label><input type="checkbox" name="email_notifications" <?= $user['email_notifications'] ? 'checked' : '' ?>> Email Notifications</label>
        </div>

        <button type="submit">Save Changes</button>
    </form>

    <a href="user_dashboard.php">← Back to Dashboard</a>
</div>

</body>
</html>
