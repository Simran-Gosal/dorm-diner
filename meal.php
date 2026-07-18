<?php
session_start();
include __DIR__ . '/config/db.php';

if (!isset($_GET['id'])) {
    die("Meal not found.");
}

$meal_id = (int) $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM meals WHERE meal_id = ?");
$stmt->execute([$meal_id]);
$meal = $stmt->fetch();

if (!$meal) {
    die("Meal not found.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($meal['name']); ?></title>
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
    <link rel="stylesheet" type="text/css" href="css/footer-style.css" />
	<link rel= "stylesheet" type="text/css" href="css/meal-style.css" />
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

    <header class="page-header">
        <h1><?php echo htmlspecialchars($meal['name']); ?> - <?php echo $meal['calories']; ?> kcal</h1>
        <p class="meal-desc"><?php echo htmlspecialchars($meal['description']); ?></p>
    </header>
    <main>
        <div class="meal-card">

            <!-- IMAGE -->
            <div class="meal-image">
                <img src="images/<?php echo htmlspecialchars($meal['image']); ?>"
                    alt="<?php echo htmlspecialchars($meal['name']); ?>">
            </div>

            <!-- DETAILS -->
            <div class="meal-info">

                <span class="meal-price">£<?php echo number_format($meal['price'], 2); ?></span>
                <?php if ($meal['stock'] > 0 && $meal['stock'] <= 5): ?>
                    <p class="out-of-stock-banner">Only <?php echo htmlspecialchars($meal['stock']) ?> left in stock!</p>
                <?php endif; ?>

                <!-- Add to Basket -->
                <?php if ($meal['stock'] > 0): ?>
                    <form class="add-form" method="POST" action="add_to_basket.php">
                        <input type="hidden" name="meal_id" value="<?php echo $meal['meal_id']; ?>">
                        <label>Qty:</label>
                        <input type="number" name="quantity" value="1" min="1">
                        <button type="submit">Add to Basket</button>
                    </form>
                <?php else: ?>
                    <p class="out-of-stock">Out of Stock</p>
                <?php endif; ?>
                
                 <!-- Add to Wishlist -->
            	<form method="post" action="add_to_wishlist.php">
                	<input type="hidden" name="meal_id" value="<?= $meal['meal_id'] ?>">
                	<button type="submit">♡ Add to Wishlist</button>
            	</form>

                <a class="back-link" href="menu.php">← Back to menu</a>
            </div>

            <!-- NUTRITION TABLE -->
            <div class="nutrition-box">
                <h2>Nutritional Information</h2>

                <table class="nutrition-table">
                    <tr>
                        <th>Protein</th>
                        <td><?php echo $meal['protein']; ?> g</td>
                    </tr>
                    <tr>
                        <th>Carbohydrates</th>
                        <td><?php echo $meal['carbs']; ?> g</td>
                    </tr>
                    <tr>
                        <th>of which sugars</th>
                        <td><?php echo $meal['sugars']; ?> g</td>
                    </tr>
                    <tr>
                        <th>Fat</th>
                        <td><?php echo $meal['fat']; ?> g</td>
                    </tr>
                    <tr>
                        <th>of which saturates</th>
                        <td><?php echo $meal['saturates']; ?> g</td>
                    </tr>
                    <tr>
                        <th>Fibre</th>
                        <td><?php echo $meal['fiber']; ?> g</td>
                    </tr>
                    <tr>
                        <th>Salt</th>
                        <td><?php echo $meal['salt']; ?> g</td>
                    </tr>
                </table>
            </div>

        </div>
 
    </main>
        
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
	    <a href="contact.html" class="footer-link">
        	<p>Contact Us</p>
    	    	</a>
        </div>
        <img src="images/DormDinerLogo.jpg" alt="Logo" class="footer-logo">
    </footer>

</body>

</html>