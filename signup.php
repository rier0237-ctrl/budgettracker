<?php
session_start();
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["signup"])) {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Check empty fields
    if ($username === "" || $password === "" || $confirm_password === "") {
        $error = "Please fill in all fields.";
    }

    // Validate username or email
    elseif (
        !preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username) &&
        !filter_var($username, FILTER_VALIDATE_EMAIL)
    ) {
        $error = "Enter a valid username or email.";
    }

    // Password length
    elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    }

    // Confirm password
    elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    }

    else {

        // Check if account already exists
        $check = $conn->prepare(
            "SELECT id FROM budget_users WHERE username = ? LIMIT 1"
        );

        $check->bind_param("s", $username);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "Username or email already exists.";

        } else {

            // Securely hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Save account
            $stmt = $conn->prepare(
                "INSERT INTO budget_users (username, password) VALUES (?, ?)"
            );

            $stmt->bind_param("ss", $username, $hashed_password);

            if ($stmt->execute()) {

                // Get newly created account ID
                $new_user_id = $conn->insert_id;

                // Automatically login the new user
                session_regenerate_id(true);

                $_SESSION["user_id"] = $new_user_id;
                $_SESSION["username"] = $username;

                // Automatically go to dashboard
                header("Location: index.php");
                exit();

            } else {

                $error = "Registration failed: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account - Budget Tracker</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body class="auth-body">

<div class="auth-card">

    <div class="logo">₱</div>

    <h1>Budget Tracker</h1>

    <p>Create your account</p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="signup.php">

        <label for="username">Username or Email</label>

        <input
            type="text"
            id="username"
            name="username"
            placeholder="Enter username or email"
            value="<?php echo htmlspecialchars($username ?? ""); ?>"
            required
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="At least 8 characters"
            minlength="8"
            required
        >

        <label for="confirm_password">Confirm Password</label>

        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            placeholder="Confirm your password"
            minlength="8"
            required
        >

        <button type="submit" name="signup">
            Create Account
        </button>

    </form>

    <p class="switch">
        Already have an account?
        <a href="login.php">Login</a>
    </p>

</div>

</body>
</html>