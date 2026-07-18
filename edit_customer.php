<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'config/db.php';

if (!isset($_GET['id'])) {
    header("Location: admin_customers.php");
    exit();
}

$id = (int) $_GET['id'];

// Fetch customer from users table
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();

if (!$customer) {
    die("Customer not found.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $firstname = $_POST['firstname'];
    $lastname = $_POST['lastname'];
    $email = $_POST['email'];
    $dob = $_POST['dob'];
    $sms = isset($_POST['sms_notifications']) ? 1 : 0;
    $emailNotif = isset($_POST['email_notifications']) ? 1 : 0;

    $stmt = $conn->prepare("
        UPDATE users SET 
            firstname = ?, 
            lastname = ?, 
            email = ?, 
            DOB = ?, 
            sms_notifications = ?, 
            email_notifications = ?
        WHERE user_id = ?
    ");

    $stmt->bind_param("ssssiii", 
        $firstname, 
        $lastname, 
        $email, 
        $dob, 
        $sms, 
        $emailNotif, 
        $id
    );

    $stmt->execute();

    header("Location: admin_customers.php");
    exit();
}
?>

<h2>Edit Customer</h2>

<form method="POST">

First Name:<br>
<input type="text" name="firstname" value="<?= htmlspecialchars($customer['firstname']) ?>" required><br><br>

Last Name:<br>
<input type="text" name="lastname" value="<?= htmlspecialchars($customer['lastname']) ?>" required><br><br>

Email:<br>
<input type="email" name="email" value="<?= htmlspecialchars($customer['email']) ?>" required><br><br>

Date of Birth:<br>
<input type="date" name="dob" value="<?= htmlspecialchars($customer['DOB']) ?>"><br><br>

SMS Notifications:
<input type="checkbox" name="sms_notifications" <?= $customer['sms_notifications'] ? "checked" : "" ?>><br><br>

Email Notifications:
<input type="checkbox" name="email_notifications" <?= $customer['email_notifications'] ? "checked" : "" ?>><br><br>

<button type="submit">Update Customer</button>

</form>
