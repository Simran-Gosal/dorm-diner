<?php
session_start();
include __DIR__ . '/config/db.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
 	<meta charset="UTF-8">
	<title>Our Meals - Dorm Diner</title>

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
	<link rel= "stylesheet" type="text/css" href="css/menu-styles.css" />
    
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

	<div class="menu-hero">
        <h1 class="menu-hero-title">Our Meals</h1>
        <p class="menu-hero-sub">Freshly prepared meals delivered straight to your door!</p>
    </div>

	<div class="filter-bar">
    <div class="cat-pills">
        <button class="cat-pill active" onclick="scrollToSection('breakfast',this)">Breakfast</button>
        <button class="cat-pill" onclick="scrollToSection('lunch',this)">Lunch</button>
        <button class="cat-pill" onclick="scrollToSection('dinner',this)">Dinner</button>
        <button class="cat-pill" onclick="scrollToSection('snack',this)">Snacks</button>
        <button class="cat-pill" onclick="scrollToSection('bento',this)">Bento</button>
        <button class="cat-pill" onclick="scrollToSection('dessert',this)">Dessert</button>
    </div>
</div>

    <main class="menu-main">

        <!--CATEGORY TEMPLATE FUNCTION-->
        <?php
        function renderCategory($pdo, $categoryName, $displayTitle)
        {
            echo "<section class='menu-category' id='" . htmlspecialchars($categoryName) . "'>";
            echo "<h2>{$displayTitle}</h2>";
            echo "<div class='menu-grid'>";

            $stmt = $pdo->prepare("SELECT * FROM meals WHERE category = ? ORDER BY name");
            $stmt->execute([$categoryName]);

            foreach ($stmt as $meal) {
                echo "<a href='meal.php?id=" . $meal['meal_id'] . "' class='menu-link'>";
                echo "<div class='menu-item'>";


                // Image (load from images folder - assume it is named menu item name)
                echo "<img src='images/" . htmlspecialchars($meal['image']) . "' alt='" . htmlspecialchars($meal['name']) . "'>";

                echo "<div class='item-details'>";
                echo "<span class='item-price'>£" . number_format($meal['price'], 2) . "</span>";

                echo "<h3>" . htmlspecialchars($meal['name']) . "</h3>";
                echo "<p>" . htmlspecialchars($meal['description']) . "</p>";

                if ($meal['stock'] > 5) {
    				echo "<p class='in-stock'>In Stock</p>";
				} elseif ($meal['stock'] > 0 && $meal['stock'] <= 5) {
    				echo "<p class='out-of-stock-banner'><b>Only " . 
         			htmlspecialchars($meal['stock']) . 
         			" left in stock!</b></p>";
				}            
            	else {
    				echo "<p class='out-of-stock-banner'>Out of Stock</p>";
				}
                
                echo "<div class='card-actions'>";

                // Wishlist button — same POST logic as meal.php
                echo "<form method='post' action='add_to_wishlist.php' onclick='event.stopPropagation()'>
                        <input type='hidden' name='meal_id' value='" . $meal['meal_id'] . "'>
                        <button type='submit' class='card-btn wish-btn' title='Add to wishlist'>
                            <span class='material-symbols-outlined'>favorite</span>
                        </button>
                      </form>";

                // Basket button — same POST logic as meal.php, only if in stock
                if ($meal['stock'] > 0) {
                    echo "<form method='post' action='add_to_basket.php' onclick='event.stopPropagation()'>
                            <input type='hidden' name='meal_id' value='" . $meal['meal_id'] . "'>
                            <input type='hidden' name='quantity' value='1'>
                            <button type='submit' class='card-btn basket-btn' title='Add to basket'>
                                <span class='material-symbols-outlined'>shopping_cart</span>
                            </button>
                          </form>";
                } else {
                    echo "<span class='card-btn basket-btn disabled' title='Out of stock'>
                            <span class='material-symbols-outlined'>shopping_cart</span>
                          </span>";
                }

                echo "</div>";
            

                echo "</div></div></a>";
            }

            echo "</div></section>";
        }
        ?>

        <!-- BREAKFAST-->
        <?php renderCategory($pdo, "breakfast", "Breakfast Options"); ?>

        <!-- LUNCH -->
        <?php renderCategory($pdo, "lunch", "Lunch Options"); ?>

        <!-- DINNER -->
        <?php renderCategory($pdo, "dinner", "Dinner Options"); ?>

        <!-- BENTO -->
        <?php renderCategory($pdo, "bento", "Bento Boxes"); ?>

        <!-- SNACKS -->
        <?php renderCategory($pdo, "snack", "Snacks"); ?>

        <!-- DESSERTS -->
        <?php renderCategory($pdo, "dessert", "Dessert Options"); ?>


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
        
    <script>
function filterCards(query) {
    const q = query.toLowerCase();
    document.querySelectorAll('.menu-item').forEach(card => {
        const name = card.querySelector('h3') ? card.querySelector('h3').textContent.toLowerCase() : '';
        card.closest('a').style.display = name.includes(q) ? '' : 'none';
    });
}
function scrollToSection(id, el) {
    document.querySelectorAll('.cat-pill').forEach(p => p.classList.remove('active'));
    el.classList.add('active');
    const t = document.getElementById(id);
    if (t) t.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

</body>

</html>