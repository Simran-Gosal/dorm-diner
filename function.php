<?php
session_start();

// Connect to the database
function db_connect()
{
    $connection = mysqli_connect(
        "localhost",
        "cs2team34",
        "IJx3HLbYg1PvUpQbYerU0Y4eo",
        "cs2team34_db"
    );

    if (!$connection) {
        die("Database connection failed: " . mysqli_connect_error());
    }

    return $connection;
}

// Validate email must end with .ac.uk
function verify_email($email) {
    if (preg_match("/@.*\.ac\.uk$/", $email)) {
        return true;
    }
    return false;
}

// Register a new user
function registerUser()
{
    $db = db_connect();

    // Get form values safely
    $firstName = trim($_POST['firstName']);
    $lastName = trim($_POST['lastName']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirmPassword']);
    $dob = $_POST['birthday'];

    // Notification checkboxes
    $sms = isset($_POST['sms_notifications']) ? 1 : 0;
    $emailNotif = isset($_POST['email_notifications']) ? 1 : 0;

    // 1. Check required fields
    if (empty($firstName) || empty($lastName) || empty($email) || empty($password) || empty($confirmPassword)) {
        return "<p style='color:red;'>Please fill in all required fields.</p>";
    }

    // 2. Check password match
    if ($password !== $confirmPassword) {
        return "<p style='color:red;'>Passwords do not match.</p>";
    }

    // 3. Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "<p style='color:red;'>Invalid email format.</p>";
    }

    // 4. Validate .ac.uk domain
    if (!verify_email($email)) {
        return "<p style='color:red;'>Only student emails ending with .ac.uk are allowed.</p>";
    }
	
	// 5. Validate age — must be 18 or older ← ADD THIS
	if (!empty($dob)) {
    	$dobDate      = new DateTime($dob);
    	$today        = new DateTime();
    	$age          = $today->diff($dobDate)->y;

    	if ($age < 18) {
        	return "<p style='color:red;'>You must be at least 18 years old to register.</p>";
    	}
		} else {
    		return "<p style='color:red;'>Please enter your date of birth.</p>";
    	}	

	// 6. Check if email already exists
    $check = mysqli_query($db, "SELECT * FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        return "<p style='color:red;'>Email already in use.</p>";
    }

    // 7. Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // 8. Insert user into updated table
    $sql_query = "
        INSERT INTO users (firstname, lastname, email, DOB, password, sms_notifications, email_notifications)
        VALUES ('$firstName', '$lastName', '$email', '$dob', '$hashedPassword', '$sms', '$emailNotif')
    ";

    if (mysqli_query($db, $sql_query)) {
        return "<p style='color:green;'>Registered successfully!</p>";
    } else {
        return "<p style='color:red;'>Error: " . mysqli_error($db) . "</p>";
    }
}

// Login user
function loginUser()
{
    $db = db_connect();

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "<p style='color:red;'>Invalid email format.</p>";
    }

    // Fetch user
    $query = "SELECT * FROM users WHERE email = '$email'";
    $result = mysqli_query($db, $query);

    if (mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {

            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['firstname'] = $user['firstname'];
            $_SESSION['lastname'] = $user['lastname'];
            $_SESSION['email'] = $email;

            return "success";
        }
    }

    return "<p style='color:red;'>Incorrect email or password.</p>";
}

// ─────────────────────────────────────────────
// FORGOT PASSWORD — generates a reset token
// and would normally email the link to the user
// ─────────────────────────────────────────────
function forgotPassword() {
    $db = db_connect();

    $email = trim($_POST['email']);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "<p style='color:red;'>Please enter a valid email address.</p>";
    }

    // Check if email exists
    $stmt = mysqli_prepare($db, "SELECT user_id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    // Always show the same message to prevent email enumeration attacks
    if (mysqli_stmt_num_rows($stmt) == 0) {
        return "<p style='color:green;'>If that email is registered, you'll receive a reset link shortly.</p>";
    }
    mysqli_stmt_close($stmt);

    // Generate a secure random token
    $token = bin2hex(random_bytes(32)); // 64-char hex string
    $expiry = date("Y-m-d H:i:s", strtotime("+1 hour"));

    // Save token to DB
    $stmt = mysqli_prepare($db, "UPDATE users SET reset_token=?, reset_expires=? WHERE email=?");
    mysqli_stmt_bind_param($stmt, "sss", $token, $expiry, $email);
    mysqli_stmt_execute($stmt);

    // Build the reset link
    $resetLink = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;

    // ── Email sending ──────────────────────────────────────────────────────
    // On XAMPP, PHP mail() may not work out of the box.
    // Option 1: Use PHP's mail() (configure php.ini SMTP settings first)
    // Option 2: Use PHPMailer with a real SMTP account (recommended for production)
    //
    // Uncomment the block below once your mail setup is working:
    //
    // $subject = "Dorm Diner - Password Reset Request";
    // $body    = "Hi,\n\nClick the link below to reset your password (valid for 1 hour):\n\n$resetLink\n\nIf you did not request this, ignore this email.";
    // $headers = "From: noreply@dormdiner.ac.uk";
    // mail($email, $subject, $body, $headers);
    // ──────────────────────────────────────────────────────────────────────

    // ── TESTING ONLY: show link on screen — REMOVE IN PRODUCTION ──────────
    return "<p style='color:green;'>Reset link generated! <a href='$resetLink'>Click here to reset your password</a>.</p>";
    // ──────────────────────────────────────────────────────────────────────
}

// ─────────────────────────────────────────────
// RESET PASSWORD — validates token, updates pw
// ─────────────────────────────────────────────
function resetPassword() {
    $db = db_connect();

    $token = trim($_POST['token']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];

    if (empty($token) || empty($password) || empty($confirmPassword)) {
        return "<p style='color:red;'>Please fill in all fields.</p>";
    }

    if ($password !== $confirmPassword) {
        return "<p style='color:red;'>Passwords do not match.</p>";
    }

    if (strlen($password) < 8) {
        return "<p style='color:red;'>Password must be at least 8 characters.</p>";
    }

    // Validate the token and check it hasn't expired
    $stmt = mysqli_prepare($db, "SELECT user_id FROM users WHERE reset_token=? AND reset_expires > NOW()");
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) != 1) {
        return "<p style='color:red;'>This reset link is invalid or has expired. <a href='forgot_password.php'>Request a new one</a>.</p>";
    }

    // Hash the new password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Update password and clear the reset token
    $stmt = mysqli_prepare($db, "UPDATE users SET password=?, reset_token=NULL, reset_expires=NULL WHERE reset_token=?");
    mysqli_stmt_bind_param($stmt, "ss", $hashedPassword, $token);
    mysqli_stmt_execute($stmt);

    return "<p style='color:green;'>Password reset successfully! <a href='login.php'>Login here</a>.</p>";
}

?>
