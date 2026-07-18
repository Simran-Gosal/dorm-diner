<?php
session_start();
if(!isset($_SESSION['admin_logged_in'])){
    header("location: admin_login.php");
    exit();
}

require_once 'config/db.php';

// Fetch all users
$result = $conn->query("
    SELECT user_id, firstname, lastname, email, DOB, sms_notifications, email_notifications
    FROM users
    ORDER BY user_id DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Customers</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>

<h2>All Customers</h2>
<a href="admin_dashboard.php">← Back to Dashboard</a>

<table border="1" cellpadding="10">
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>DOB</th>
        <th>SMS</th>
        <th>Email</th>
        <th>Actions</th>
    </tr>

    <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $row['user_id'] ?></td>
            <td><?= $row['firstname'] . " " . $row['lastname'] ?></td>
            <td><?= $row['email'] ?></td>
            <td><?= $row['DOB'] ?></td>
            <td><?= $row['sms_notifications'] ? "Yes" : "No" ?></td>
            <td><?= $row['email_notifications'] ? "Yes" : "No" ?></td>
            <td>
                <a href="edit_customer.php?id=<?= $row['user_id'] ?>">Edit</a> |
                <a href="delete_customer.php?id=<?= $row['user_id'] ?>" style="color:red;">Delete</a>
            </td>
        </tr>
    <?php endwhile; ?>

</table>

</body>
</html>
