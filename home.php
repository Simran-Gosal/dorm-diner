<?php
session_start();

require_once "config/db.php";

$randomMeals = $conn->query("
    SELECT meal_id, name, image 
    FROM meals 
    ORDER BY RAND() 
    LIMIT 4
")->fetch_all(MYSQLI_ASSOC);

$isAdminViewingCustomer = 
    isset($_SESSION['admin_logged_in']) &&
    isset($_SESSION['view_mode']) &&
    $_SESSION['view_mode'] === 'customer';

//TRUST BAR QUERIES
$mealCount     = $conn->query("SELECT COUNT(*) FROM meals")->fetch_row()[0];
$categoryCount = $conn->query("SELECT COUNT(DISTINCT category) FROM meals")->fetch_row()[0];

//Fetch latest 3 reviews from DB
$latestReviews = $conn->query("
    SELECT 
        r.rating,
        r.review_text,
        r.created_at,
        COALESCE(CONCAT(u.firstname, ' ', u.lastname), 'Anonymous') AS user_name
    FROM reviews r
    LEFT JOIN users u ON u.user_id = r.user_id
    ORDER BY r.created_at DESC
    LIMIT 2
")->fetch_all(MYSQLI_ASSOC);
?>
<!--customer mode banner -->
<?php if ($isAdminViewingCustomer): ?>
    <div style="background: #f8d110; padding:15px; text-align:center; border-bottom: 1px solid #ccc;">
        <strong>You are currently viewing the site as a CUSTOMER (Admin Mode)</strong>

        <form action="exit_customer_mode.php" method="post" style="display:inline;">
            <button type="submit" 
                    style="margin-left:15px; padding:6px 12px; background:#dc3545; color:white; border:none; border-radius:4px; cursor:pointer;">
                Return to Admin Dashboard
            </button>
        </form>
    </div>
<?php endif; ?>
<!DOCTYPE html>
<html>

<head>
    <!--Links CSS, icons and fonts to the page-->
    <title>Home</title>
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="stylesheet" type="text/css" href="css/header-style.css" />
    <link rel="stylesheet" type="text/css" href="css/footer-style.css" />
    <link rel="stylesheet" type="text/css" href="css/home-style.css" />
	<link rel="stylesheet" type="text/css" href="css/popular.css"/>
	<link rel="stylesheet" type="text/css" href="css/trust_bar.css" />
	<link rel="stylesheet" type="text/css" href="css/how_it_works.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=favorite,person,search,shopping_cart" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap"
        rel="stylesheet">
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
    <main>
        <!--The first section of the home page which shows an image, slogan and link to the menu-->
        <div class="slogan-section">
            <img src="images/home-background-image.png" alt="background image" id="backround-img1">
            <h2 class="slogan-text">Student Meals, <br> Made Simple</h2>
            <a href="menu.php" class="slogan-text" id="slogan-menu-link">Browse Our Menu!</a><!--Placeholder URL-->
        </div>

		<div class= "trust-bar">
    		<div class="trust-item">
        		<span class="trust-val">£0</span>
        		<span class="trust-lbl">delivery fee</span>
    		</div>
    		<div class="trust-divider"></div>
    		<div class="trust-item">
        		<span class="trust-val"><?= $mealCount ?>+</span>
        		<span class="trust-lbl">meals on the menu</span>
    		</div>
    		<div class="trust-divider"></div>
    		<div class="trust-item">
        		<span class="trust-val"><?= $categoryCount ?></span>
        		<span class="trust-lbl">meal categories</span>
    		</div>
    		<div class="trust-divider"></div>
    		<div class="trust-item">
        		<span class="trust-val">5★</span>
        		<span class="trust-lbl">FSA food safety rating</span>
    		</div>
		</div>

		<div class="popular-section">
    <h2>Featured Items</h2>

    <div class="row justify-content-center">
        <?php foreach ($randomMeals as $meal): ?>
            <div class="col-6 col-md-3">
                <div class="food-card">
                    <a href="meal.php?id=<?= $meal['meal_id'] ?>" class="menu-item">
                        <img src="images/<?= htmlspecialchars($meal['image']) ?>" 
                             alt="<?= htmlspecialchars($meal['name']) ?>">
                        <p><?= htmlspecialchars($meal['name']) ?></p>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
        
        <div class="how-it-works">
 
    <h2 class="hiw-title">How it works</h2>
 
    <div class="hiw-steps">
 
        <div class="hiw-step">
            <div class="hiw-num">1</div>
            <div class="hiw-label">Browse the menu</div>
        </div>
 
        <div class="hiw-divider"></div>
 
        <div class="hiw-step">
            <div class="hiw-num">2</div>
            <div class="hiw-label">Place your order</div>
        </div>
 
        <div class="hiw-divider"></div>
 
        <div class="hiw-step">
            <div class="hiw-num">3</div>
            <div class="hiw-label">We deliver fresh to your door</div>
        </div>
 
    </div>
 
</div>

        <!--Section to show off positive reviews-->
        <!-- REVIEWS SECTION — pulls from DB -->
<div class="reviews-section">
    <a href="review.php"><h2 class="reviews-title">Our Reviews</h2></a>

    <div class="home-reviews-grid">
        <?php if (!empty($latestReviews)): ?>
            <?php foreach ($latestReviews as $review):
                $name     = htmlspecialchars($review['user_name']);
                $words    = explode(' ', trim($name));
                $initials = strtoupper(($words[0][0] ?? '') . ($words[1][0] ?? ''));
                $colours  = ['#d88764','#004aad','#3a7a4a','#8a4a9a'];
                $colour   = $colours[crc32($name) % count($colours)];
                $diff     = time() - strtotime($review['created_at']);
                if ($diff < 3600)      $ago = floor($diff/60) . ' min ago';
                elseif ($diff < 86400) $ago = floor($diff/3600) . ' hours ago';
                elseif ($diff < 604800)$ago = floor($diff/86400) . ' days ago';
                else                   $ago = date('d M Y', strtotime($review['created_at']));
                $stars = str_repeat('★', $review['rating']) . str_repeat('★', 5 - $review['rating']);
            ?>
            <div class="home-review-card">
                <div class="home-review-top">
                    <div class="home-review-author">
                        <div class="home-review-avatar" style="background:<?= $colour ?>">
                            <?= $initials ?>
                        </div>
                        <div>
                            <div class="home-review-name">
                                <?= $name ?>
                                <span class="home-verified">✓ Verified</span>
                            </div>
                            <div class="home-review-date"><?= $ago ?></div>
                        </div>
                    </div>
                    <div class="home-review-stars"><?= $stars ?></div>
                </div>
                <div class="home-review-text">
                    "<?= htmlspecialchars($review['review_text']) ?>"
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="reviews">No reviews yet — be the first!</p>
        <?php endif; ?>
    </div>

    
</div>
        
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