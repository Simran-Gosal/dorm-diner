<?php
require_once "config/db.php";

$meals = $conn->query("
    SELECT meal_id, name, image 
    FROM meals 
    ORDER BY RAND() 
    LIMIT 4
")->fetch_all(MYSQLI_ASSOC);

foreach ($meals as $meal): ?>
    <div class="food-card">
        <a href="meal.php?id=<?= $meal['meal_id'] ?>" class="menu-item">
            <img src="images/<?= htmlspecialchars($meal['image']) ?>" 
                 alt="<?= htmlspecialchars($meal['name']) ?>">
            <p><?= htmlspecialchars($meal['name']) ?></p>
        </a>
    </div>
<?php endforeach; ?>
