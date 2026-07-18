<?php 
require_once("function.php");

if (isset($_POST['register'])) {
    $registration_status = registerUser();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Dorm Diner</title>
	<link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=favorite,person,search,shopping_cart" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="css/header2.css" />
    <link rel="stylesheet" href="css/style2.css">
</head>

<body>
	<header>
    <div class="header2">
        <a href="home.php"><img src="images/logo.png" id="logo-header" alt="Dorm Diner"></a>
        <nav class="header2-nav">
            <a href="login.php">Log In</a>
            <a href="home.php">Return Home</a>
            <a href="contact.html">Contact</a>
        </nav>
    </div>
</header>

<main>
<section id="signUp-form">
    <h2>Create An Account</h2>

    <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">

        <div class="mb-3">
            <label>First Name</label>
            <input type="text" name="firstName" placeholder="Enter your first name" required>
        </div>

        <div class="mb-3">
            <label>Last Name</label>
            <input type="text" name="lastName" placeholder="Enter your last name" required>
        </div>

        <div class="mb-3">
            <label>Student Email</label>
            <input type="email" name="email" placeholder="Enter your .ac.uk email" required>
        </div>

        <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" placeholder="Enter your password" minlength="8" required>
            <small style="color: grey;">Must be at least 8 characters.</small>
        </div>

        <div class="mb-3">
            <label>Confirm Password</label>
            <input type="password" name="confirmPassword" placeholder="Confirm your password" minlength="8" required>
        </div>

        <div class="mb-3">
            <label>Birthday</label>
            <input type="date" name="birthday">
        </div>

        <div class="mb-3">
            <label><input type="checkbox" name"sms_notifications" value="1"> Receive SMS notifications</label>
        </div>

        <div class="mb-3">
            <label><input type="checkbox" name="email_notifications" value="1"> Receive Email notifications</label>
        </div>

        <button type="submit" name="register" class="btn btn-primary">Register</button>

    </form>

    <?php 
        if (isset($registration_status)) {
            echo $registration_status;
        }
    ?>
</section>
</main>


</body>
</html>