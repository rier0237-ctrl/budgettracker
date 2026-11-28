<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$username = $_SESSION["username"] ?? "User";

// DELETE TRANSACTION
if (isset($_POST["delete"])) {

    $transaction_id = (int) $_POST["transaction_id"];

    $stmt = $conn->prepare(
        "DELETE FROM transactions WHERE id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $transaction_id, $user_id);
    $stmt->execute();

    header("Location: index.php");
    exit;
}

// ADD TRANSACTION
if (isset($_POST["save"])) {

    $type = $_POST["type"] ?? "";
    $category = $_POST["category"] ?? "";
    $description = trim($_POST["description"] ?? "");
    $amount = (float) ($_POST["amount"] ?? 0);
    $trans_date = $_POST["trans_date"] ?? date("Y-m-d");

    if (
        ($type === "Income" || $type === "Expense") &&
        $category !== "" &&
        $amount > 0
    ) {

        $stmt = $conn->prepare(
            "INSERT INTO transactions
            (user_id, type, category, description, amount, trans_date)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isssds",
            $user_id,
            $type,
            $category,
            $description,
            $amount,
            $trans_date
        );

        $stmt->execute();
    }

    header("Location: index.php");
    exit;
}

// TOTAL INCOME
$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM transactions
     WHERE user_id = ? AND type = 'Income'"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$totalIncome = $stmt->get_result()->fetch_assoc()["total"];

// TOTAL EXPENSE
$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM transactions
     WHERE user_id = ? AND type = 'Expense'"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$totalExpense = $stmt->get_result()->fetch_assoc()["total"];

// BALANCE
$balance = $totalIncome - $totalExpense;

// TRANSACTION HISTORY
$stmt = $conn->prepare(
    "SELECT * FROM transactions
     WHERE user_id = ?
     ORDER BY trans_date DESC, id DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$transactions = $stmt->get_result();

// EXPENSE CATEGORIES
$stmt = $conn->prepare(
    "SELECT category, SUM(amount) AS total
     FROM transactions
     WHERE user_id = ? AND type = 'Expense'
     GROUP BY category
     ORDER BY total DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$categories = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Budget Tracker Dashboard</title>

    <link rel="stylesheet" href="styles.css">
</head>

<body class="dashboard-body">

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <div class="logo">₱</div>
            <h2>Budget<br>Tracker</h2>
        </div>

        <nav>
            <a href="index.php" class="active">▣ Dashboard</a>
            <a href="#add">＋ Add Transaction</a>
            <a href="#history">☷ History</a>
            <a href="#reports">▥ Reports</a>
            <a href="logout.php">⇥ Logout</a>
        </nav>

        <div class="sidebar-bottom">
            <p>Save today,<br>for a brighter tomorrow.</p>
            <div class="pig">🐷</div>
        </div>

    </aside>

    <!-- MAIN DASHBOARD -->
    <main class="main-content">

        <header class="topbar">
            <div></div>

            <div class="user">
                👤 Welcome,
                <?php echo htmlspecialchars($username); ?>!
            </div>
        </header>

        <section class="welcome">

            <div>
                <h1>Hello, <?php echo htmlspecialchars($username); ?>!</h1>
                <p>Here's your budget overview.</p>
            </div>

            <div class="date-box">
                📅 <?php echo date("F d, Y"); ?>
            </div>

        </section>

        <!-- SUMMARY -->
        <section class="summary">

            <div class="summary-card income-card">
                <div class="summary-icon">💰</div>
                <div>
                    <p>Total Income</p>
                    <h2>₱<?php echo number_format($totalIncome, 2); ?></h2>
                </div>
            </div>

            <div class="summary-card expense-card">
                <div class="summary-icon">🛒</div>
                <div>
                    <p>Total Expenses</p>
                    <h2>₱<?php echo number_format($totalExpense, 2); ?></h2>
                </div>
            </div>

            <div class="summary-card balance-card">
                <div class="summary-icon">⚖️</div>
                <div>
                    <p>Current Balance</p>
                    <h2>₱<?php echo number_format($balance, 2); ?></h2>
                </div>
            </div>

        </section>

        <!-- ADD TRANSACTION + HISTORY -->
        <section class="content-grid">

            <!-- ADD TRANSACTION -->
            <div class="panel" id="add">

                <h2>🔴 Add Transaction</h2>

                <form method="POST" action="index.php">

                    <label>Transaction Type</label>

                    <select name="type" required>
                        <option value="">Select Type</option>
                        <option value="Income">Income</option>
                        <option value="Expense">Expense</option>
                    </select>

                    <label>Category</label>

                    <select name="category" required>
                        <option value="">Select Category</option>
                        <option value="Allowance">Allowance</option>
                        <option value="Salary">Salary</option>
                        <option value="Food">Food</option>
                        <option value="Transportation">Transportation</option>
                        <option value="School">School</option>
                        <option value="Shopping">Shopping</option>
                        <option value="Bills">Bills</option>
                        <option value="Entertainment">Entertainment</option>
                        <option value="Others">Others</option>
                    </select>

                    <label>Description</label>

                    <input type="text"
                           name="description"
                           placeholder="Enter description">

                    <label>Amount</label>

                    <input type="number"
                           name="amount"
                           step="0.01"
                           min="0.01"
                           placeholder="Enter amount"
                           required>

                    <label>Date</label>

                    <input type="date"
                           name="trans_date"
                           value="<?php echo date('Y-m-d'); ?>"
                           required>

                    <button type="submit"
                            name="save"
                            class="save-button">
                        💾 Save Transaction
                    </button>

                </form>

            </div>

            <!-- HISTORY -->
            <div class="panel" id="history">

                <div class="panel-heading">
                    <h2>📊 Transactions</h2>
                </div>

                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Delete</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($transactions->num_rows > 0): ?>

                            <?php while ($row = $transactions->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars($row["trans_date"]); ?>
                                    </td>

                                    <td>
                                        <span class="badge <?php echo strtolower($row["type"]); ?>">
                                            <?php echo htmlspecialchars($row["type"]); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["category"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row["description"] ?? ""); ?>
                                    </td>

                                    <td class="<?php echo strtolower($row["type"]); ?>-text">
                                        ₱<?php echo number_format($row["amount"], 2); ?>
                                    </td>

                                    <td>
                                        <form method="POST" action="index.php">

                                            <input type="hidden"
                                                   name="transaction_id"
                                                   value="<?php echo $row["id"]; ?>">

                                            <button type="submit"
                                                    name="delete"
                                                    class="delete-button"
                                                    onclick="return confirm('Delete this transaction?')">
                                                🗑
                                            </button>

                                        </form>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty">
                                    No transactions yet. Add your first transaction!
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

        <!-- REPORTS -->
        <section class="reports" id="reports">

            <div class="panel">

                <h2>📈 Expense Categories</h2>

                <?php if ($categories->num_rows > 0): ?>

                    <?php while ($cat = $categories->fetch_assoc()): ?>

                        <?php
                        $percentage = $totalExpense > 0
                            ? ($cat["total"] / $totalExpense) * 100
                            : 0;
                        ?>

                        <div class="category-row">

                            <div class="category-info">
                                <span><?php echo htmlspecialchars($cat["category"]); ?></span>

                                <span>₱<?php echo number_format($cat["total"], 2); ?></span>
                            </div>

                            <div class="progress">
                                <div class="progress-fill"
                                     style="width: <?php echo $percentage; ?>%">
                                </div>
                            </div>

                            <small><?php echo number_format($percentage, 1); ?>%</small>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p class="empty">No expense data yet.</p>

                <?php endif; ?>

            </div>

            <div class="motivation">
                <h2>Manage your finances wisely!</h2>
                <p>Track your spending. Save for your goals. Build better habits.</p>
                <div class="chart-icon">📈</div>
            </div>

        </section>

        <footer>
            Personal Budget & Expense Tracker © <?php echo date("Y"); ?>
        </footer>

    </main>

</div>

</body>
</html>