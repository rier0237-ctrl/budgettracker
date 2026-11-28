<?php
session_start();
include "db.php";

$error = "";

if (isset($_POST["login"])) {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if ($username === "" || $password === "") {
        $error = "Please enter your username and password.";
    } else {

        // 1. Check the new budget_users table
        $stmt = $conn->prepare(
            "SELECT id, username, password
             FROM budget_users
             WHERE username = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password"])) {

                // Successful login
                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["username"] = $user["username"];

                header("Location: index.php");
                exit();

            } else {
                $error = "Incorrect password.";
            }

        } else {

            // 2. Check old users table, if it exists
            $legacyUser = null;

            $tableCheck = $conn->query("SHOW TABLES LIKE 'users'");

            if ($tableCheck && $tableCheck->num_rows > 0) {

                $columnsResult = $conn->query("SHOW COLUMNS FROM users");
                $columns = [];

                while ($column = $columnsResult->fetch_assoc()) {
                    $columns[] = $column["Field"];
                }

                // Detect username column
                $nameColumn = null;

                foreach (["username", "email", "user_name"] as $possible) {
                    if (in_array($possible, $columns)) {
                        $nameColumn = $possible;
                        break;
                    }
                }

                // Detect password column
                $passwordColumn = null;

                foreach (["password", "user_password", "pass"] as $possible) {
                    if (in_array($possible, $columns)) {
                        $passwordColumn = $possible;
                        break;
                    }
                }

                if ($nameColumn && $passwordColumn && in_array("id", $columns)) {

                    $sql = "SELECT id, `$nameColumn` AS username,
                                   `$passwordColumn` AS password
                            FROM users
                            WHERE `$nameColumn` = ?
                            LIMIT 1";

                    $oldStmt = $conn->prepare($sql);
                    $oldStmt->bind_param("s", $username);
                    $oldStmt->execute();

                    $oldResult = $oldStmt->get_result();

                    if ($oldResult->num_rows === 1) {
                        $legacyUser = $oldResult->fetch_assoc();
                    }
                }
            }

            // 3. If old account found, verify its password
            if ($legacyUser) {

                $oldPassword = $legacyUser["password"];

                $passwordCorrect = password_verify(
                    $password,
                    $oldPassword
                );

                // Support old plain-text passwords for migration
                if (!$passwordCorrect && $password === $oldPassword) {
                    $passwordCorrect = true;
                }

                if ($passwordCorrect) {

                    // Copy old account to the new budget_users table
                    $newHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $insert = $conn->prepare(
                        "INSERT INTO budget_users (username, password)
                         VALUES (?, ?)"
                    );

                    $insert->bind_param(
                        "ss",
                        $username,
                        $newHash
                    );

                    $insert->execute();

                    // Get new account ID
                    $newID = $conn->insert_id;

                    if ($newID > 0) {

                        session_regenerate_id(true);

                        $_SESSION["user_id"] = $newID;
                        $_SESSION["username"] = $username;

                        header("Location: index.php");
                        exit();
                    }

                } else {
                    $error = "Incorrect password.";
                }

            } else {
                $error = "Account not found. Please sign up first.";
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

    <title>Login - Personal Budget Expense Tracker</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body class="auth-body">

<div class="auth-card">

    <div class="logo">₱</div>

    <p class="brand-name">
        Personal Budget Expense Tracker
    </p>

    <h1>Welcome back!</h1>

    <p class="subtitle">
        Login to manage your budget.
    </p>

    <?php if ($error != "") { ?>

        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php } ?>

    <form method="POST" action="login.php">

        <label for="username">Username or Email</label>

        <input
            type="text"
            id="username"
            name="username"
            placeholder="Enter username or email"
            required
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="Enter password"
            required
        >

        <button type="submit" name="login">
            Log in
        </button>

    </form>

    <p class="switch">
        Don't have an account?
        <a href="signup.php">Create account</a>
    </p>

</div>

</body>
</html>