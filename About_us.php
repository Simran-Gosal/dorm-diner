<?php 
session_start();
?>
<!DOCTYPE html>
<html>
    <head>
        <!--Links CSS, icons and fonts to the page-->
        <title>About Us</title>
        <link rel="icon" type="image/png" href="images/favicon.png">
        <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" />
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=person,search,shopping_cart" />
		<link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap" rel="stylesheet">

		<link rel = "stylesheet" type="text/css" href="css/header-style.css" />
        <link rel = "stylesheet" type="text/css" href="css/about-us-style.css"/>
        <link rel = "stylesheet" type="text/css" href="css/footer-style.css" />
    </head>
    <body>
        <!--The header of the website which contains links to different parts of the website-->
        <header>
            <div class="header">
                <a href="home.php">  <img src="images/logo.png" alt="Logo" id="logo-header"> </a> 
                <form class="search" method = "get" action="search.php"> <!--Users can use this to search the website for meals-->
                    <span class="searchicon material-symbols-outlined">search</span>
                    <input class="searchinput" type="search" name="search" placeholder="Find your next craving..." required>
                    <input type="hidden" name="submitted" value="true"/>
                </form>
                <nav class="header-nav">
                    <div class="shopping-cart">
                        <a href="basket.php"> <span class="basketicon material-symbols-outlined">shopping_cart</span> </a> <!--Placeholder URL-->
                    </div>
                    <a href="About_us.php"> <img src="images/jukeboxicon.png" alt="About" class="jukebox"> </a> <!--Placeholder URL-->
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="logout.php" class="signin-header">Logout</a>
                    <?php else: ?>
                    <a href="login.php" class="signin-header">Sign In</a>
                    <?php endif; ?>
                    <div class="profile-header">
                        <a href="user_dashboard.php"> <span class="profileicon material-symbols-outlined">person</span> </a> <!--Placeholder URL-->
                    </div>
                </nav>
            </div>
        </header>
                    
        <main>
 
            <!-- HERO BANNER -->
            <div class="about-hero">
                <div class="about-hero-eyebrow">BY STUDENTS, FOR STUDENTS</div>
                <h1 class="about-hero-title">About Dorm Diner</h1>
                <p class="about-hero-sub">
                    A food delivery service built for campus life.
                </p>
            </div>
 
            <!-- WHO ARE WE -->
            <div class="who-are-we">
 
                <div class="who-left">
                    <p class="who-label">Our story</p>
                    <h2 class="about-us-header">Who<br>Are We?</h2>
                    <div class="who-divider"></div>
                </div>
 
                <div class="who-right">
                    <p class="w-a-w-text">
                        Our mission is to make good food more accessible and affordable for students,
                        whether you're cramming for exams, running between classes, or just craving
                        a late-night snack.
                    </p>
                    <p class="w-a-w-text">
                        Built by students, for students, we bring fast, reliable delivery right to your dorm or study spot.
                        We get student life — and we're here to make it a little easier (and a lot tastier)!
                    </p>
                </div>
 
            </div>
 
            <!-- OUR VALUES -->
            <div class="values">
 
                <p class="values-label">What we stand for</p>
                <h2 class="values-header">Our Values</h2>
 
                <div class="values-grid">
 
                    <div class="value-card">
                        <div class="value-title">Affordability Matters</div>
                        <div class="value-desc">
                            Good food shouldn't break your budget. We offer student-friendly
                            prices so you never have to go hungry.
                        </div>
                    </div>
 
                    <div class="value-card">
                        <div class="value-title">Quality You Can Trust</div>
                        <div class="value-desc">
                            All our kitchens hold a 5 star rating from the Food Standards
                            Agency — peace of mind with every bite.
                        </div>
                    </div>
 
                    <div class="value-card">
                        <div class="value-title">Convenience You Can Count On</div>
                        <div class="value-desc">
                            We're committed to making food ordering effortless so you can
                            focus on what matters most.
                        </div>
                    </div>
 
                    <div class="value-card">
                        <div class="value-title">Sustainability</div>
                        <div class="value-desc">
                            We aim to reduce waste by making all of our packaging
                            fully recyclable.
                        </div>
                    </div>
 
                    <!-- Growing Together — spans full width -->
                    <div class="value-card wide">
                        <div class="value-title">Growing Together</div>
                        <div class="value-desc">
                            We listen to feedback and continuously improve. Your ideas shape our
                            platform and together we're building the perfect food ordering experience
                            for students.
                        </div>
                    </div>
 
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