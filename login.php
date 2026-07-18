<?php
session_start();
require_once("function.php");

if (isset($_POST['login'])) {
    $login_status = loginUser();

    if ($login_status === "success") {
        // If pending add exists, add to basket
        if (!empty($_SESSION['pending_add'])) {
            $pending = $_SESSION['pending_add'];
            unset($_SESSION['pending_add']);

            if (!isset($_SESSION['basket'])) $_SESSION['basket'] = [];
            $_SESSION['basket'][] = $pending;

            header("Location: basket.php");
            exit();
        }

        // Otherwise go to dashboard 
        header("Location: home.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dorm Diner Login</title>
	<link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=favorite,person,search,shopping_cart" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="css/header2.css" />
    <link rel="stylesheet" href="css/style.css">
	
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
        <section class="auth-card" aria-labelledby="authTitle">
            <h2 id="authTitle">Welcome To Dorm Diner</h2>
        </section>

        <section id="login">
            <h2>Login Here</h2>

            <form action="login.php" method="POST">

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" placeholder="Email" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" placeholder="Password" required>
                </div>
                <div class="form-group">
    				<a href="forgotPassword.php">Forgot your password?</a>
				</div>
                <div class="form-group">
                    <input type="submit" name="login" value="Login" class="btn btn-primary">
                </div>

                <div class="form-group">
                    <p>Don't have an account? <a href="signUp.php">Sign Up Here</a></p>
                </div>
            </form>

            <?php
            if (isset($login_status)) {
                echo $login_status;
            }
            ?>
        </section>
    </main>



</body>

</html>