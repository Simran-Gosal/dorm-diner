<?php
session_start();
require_once "config/db.php";

$user_id = $_SESSION['user_id'] ?? null;

//Handle form submission 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $meal_id     = intval($_POST['meal_id']);
    $rating      = intval($_POST['rating']);
    $review_text = trim($_POST['review_text']);

    if ($rating && $review_text) {
        $stmt = $conn->prepare("
            INSERT INTO reviews (user_id, meal_id, rating, review_text)
            VALUES (?, ?, ?, ?)
        ");
        $meal_id_param = $meal_id ?: null;  // null if no meal selected
		$stmt->bind_param("iiis", $user_id, $meal_id_param, $rating, $review_text);
        $stmt->execute();
        $stmt->close();
        $success = "Your review has been submitted — thank you!";
    } else {
        $error = "Please fill in all fields before submitting.";
    }
}

//Fetch user's ordered meals (logged in only)
if ($user_id) {
    $meals = $conn->query("
        SELECT DISTINCT m.meal_id, m.name
        FROM meals m
        JOIN order_items oi ON oi.meal_id = m.meal_id
        JOIN orders o ON o.order_id = oi.order_id
        WHERE o.user_id = $user_id
        ORDER BY m.name ASC
    ")->fetch_all(MYSQLI_ASSOC);

    if (empty($meals)) {
        $meals = $conn->query("
            SELECT meal_id, name FROM meals ORDER BY name ASC
        ")->fetch_all(MYSQLI_ASSOC);
    }
}

//Fetch all reviews
$reviews = $conn->query("
    SELECT 
        r.review_id,
        r.rating,
        r.review_text,
        r.created_at,
        m.name AS meal_name,
        COALESCE(CONCAT(u.firstname, ' ', u.lastname), 'Anonymous') AS user_name
    FROM reviews r
    LEFT JOIN meals m ON m.meal_id = r.meal_id
    LEFT JOIN users u ON u.user_id = r.user_id
    ORDER BY r.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

//Stats 
$totalReviews = count($reviews);
$avgRating    = $totalReviews > 0
    ? number_format(array_sum(array_column($reviews, 'rating')) / $totalReviews, 1)
    : null;

//Helpers
function renderStars(int $rating): string {
    return str_repeat('<span class="star filled">★</span>', $rating)
         . str_repeat('<span class="star empty">★</span>', 5 - $rating);
}

function initials(string $name): string {
    $words = explode(' ', trim($name));
    $init  = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $init .= strtoupper($w[0] ?? '');
    }
    return $init ?: '?';
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'just now';
    if ($diff < 3600)    return floor($diff / 60)    . ' min ago';
    if ($diff < 86400)   return floor($diff / 3600)  . ' hours ago';
    if ($diff < 604800)  return floor($diff / 86400) . ' days ago';
    if ($diff < 2592000) return floor($diff / 604800). ' weeks ago';
    return date('d M Y', strtotime($datetime));
}

$avatarColours = ['#d88764', '#004aad', '#3a7a4a', '#8a4a9a', '#b86a42'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews — Dorm Diner</title>
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="stylesheet" type="text/css" href="css/reviews.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:opsz,wght@6..144,1..1000&display=swap"
        rel="stylesheet">
</head>
<body>

    <!-- HERO BANNER -->
    <div class="reviews-hero">
        <h1 class="reviews-hero-title">Customer Reviews</h1>
        <p class="reviews-hero-sub">Real feedback from our students.</p>
        <div class="reviews-hero-stats">
            <div class="hero-stat">
                <span class="hero-stat-val"><?= $avgRating ? $avgRating : 'N/A' ?></span>
                <span class="hero-stat-lbl">avg. rating</span>
            </div>
            <div class="hero-stat">
                <span class="hero-stat-val"><?= $totalReviews ?></span>
                <span class="hero-stat-lbl">total reviews</span>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <main class="reviews-main">
                
        <!-- LEFT: FORM OR SIGN-IN PROMPT -->
        <div class="form-side">
            <h2 class="form-title">Leave a Review</h2>
            <p class="form-sub">Share your experience and help other students choose their next meal.</p>

            <?php if (!$user_id): ?>
                <!-- NOT LOGGED IN -->
                <div class="signin-prompt">

                    <div class="signin-prompt-title">Sign in to leave a review</div>
                    <div class="signin-prompt-sub">
                        You need to be logged in to share your experience with other students.
                    </div>
                    <a href="login.php" class="btn-signin-prompt">Sign In</a>
                    <p class="signin-prompt-register">
                        Don't have an account? <a href="signUp.php">Register here</a>
                    </p>
                </div>
                <a href="home.php" class="back-home-link">← Back to Home</a>

            <?php else: ?>
                <!-- LOGGED IN — show form -->
                <?php if (!empty($success)): ?>
                    <div class="alert-success">✓ <?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert-error">⚠ <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="review.php">

                    <div class="field">
    					<label for="meal_id">Meal ordered <span style="font-weight:400;color:#a89880;">(optional)</span></label>
    					<select name="meal_id" id="meal_id">  <!-- removed required -->
        					<option value="">General review (no specific meal)</option>
                            <?php foreach ($meals as $meal): ?>
                                <option value="<?= $meal['meal_id'] ?>">
                                    <?= htmlspecialchars($meal['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Your rating</label>
                        <div class="star-input">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="rating"
                                       id="star<?= $i ?>" value="<?= $i ?>">
                                <label for="star<?= $i ?>">★</label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="field">
                        <label for="review_text">Your review</label>
                        <textarea name="review_text" id="review_text" rows="4"
                            placeholder="What did you think? Was the meal good? Was delivery on time?"></textarea>
                    </div>

                    <button type="submit" name="submit_review" class="btn-submit">
                        Submit Review
                    </button>

                </form>
            <?php endif; ?>
        </div>

        <!-- RIGHT: REVIEWS LIST -->
		<div class="reviews-side">
    		<div class="reviews-side-head">
        		<h2 class="reviews-side-title">Recent Reviews</h2>
    		</div>

            <?php if (empty($reviews)): ?>
                <div class="no-reviews">
                    <p>No reviews yet — be the first to leave one!</p>
                </div>
            <?php else: ?>
                <?php foreach ($reviews as $i => $review): ?>
                    <?php
                        $colour   = $avatarColours[$i % count($avatarColours)];
                        $initials = initials($review['user_name']);
                    ?>
                    <div class="review-card">
                        <div class="review-top">
                            <div class="review-author">
                                <div class="review-avatar" style="background:<?= $colour ?>">
                                    <?= htmlspecialchars($initials) ?>
                                </div>
                                <div class="review-author-info">
                                    <div class="review-name-row">
                                        <span class="review-name"><?= htmlspecialchars($review['user_name']) ?></span>
                                        <span class="verified-badge">✓ Verified</span>
                                    </div>
                                    <div class="review-date"><?= timeAgo($review['created_at']) ?></div>
                                </div>
                            </div>
                            <div class="review-stars">
                                <?= renderStars((int)$review['rating']) ?>
                            </div>
                        </div>

                        <?php if ($review['meal_name']): ?>
                            <div class="review-meal-tag">
                                <?= htmlspecialchars($review['meal_name']) ?>
                            </div>
                        <?php endif; ?>

                        <div class="review-text">
                            "<?= htmlspecialchars($review['review_text']) ?>"
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>

</body>
</html>