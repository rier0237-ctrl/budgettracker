<?php
require 'db.php';
require_login();
$uid = $_SESSION['user_id'];

$categories = ['Food', 'Transport', 'Bills', 'Rent', 'Shopping', 'Health', 'Entertainment', 'Salary', 'Other'];

// Selected month (YYYY-MM)
$month = $_REQUEST['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');
$start = $month . '-01';
$end   = date('Y-m-d', strtotime($start . ' +1 month'));

$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrf_ok()) {
        $_SESSION['flash_error'] = 'Your session expired. Try again.';
    } elseif ($action === 'add') {
        $type   = $_POST['type'] ?? '';
        $cat    = $_POST['category'] ?? '';
        $desc   = trim($_POST['description'] ?? '');
        $amount = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_FLOAT);
        $date   = $_POST['trans_date'] ?? '';
        $d      = DateTime::createFromFormat('Y-m-d', $date);

        if (!in_array($type, ['income', 'expense'], true) || !in_array($cat, $categories, true)) {
            $_SESSION['flash_error'] = 'Choose a valid type and category.';
        } elseif ($amount === false || $amount <= 0 || $amount > 99999999.99) {
            $_SESSION['flash_error'] = 'Enter an amount greater than zero.';
        } elseif (!$d || $d->format('Y-m-d') !== $date) {
            $_SESSION['flash_error'] = 'Enter a valid date.';
        } else {
            $pdo->prepare('INSERT INTO transactions (user_id, type, category, description, amount, trans_date) VALUES (?,?,?,?,?,?)')
                ->execute([$uid, $type, $cat, mb_substr($desc, 0, 255), round($amount, 2), $date]);
            $month = substr($date, 0, 7); // jump to the month that was just edited
        }
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?')
            ->execute([(int)($_POST['id'] ?? 0), $uid]);
    } elseif ($action === 'budget') {
        $b = filter_var($_POST['monthly_budget'] ?? '', FILTER_VALIDATE_FLOAT);
        if ($b === false || $b < 0 || $b > 99999999.99) {
            $_SESSION['flash_error'] = 'Enter a budget of zero or more.';
        } else {
            $pdo->prepare('UPDATE users SET monthly_budget = ? WHERE id = ?')->execute([round($b, 2), $uid]);
        }
    }
    header('Location: welcome.php?month=' . urlencode($month));
    exit;
}

// Monthly budget
$stmt = $pdo->prepare('SELECT monthly_budget FROM users WHERE id = ?');
$stmt->execute([$uid]);
$budget = (float)$stmt->fetchColumn();

// Totals for the selected month
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(CASE WHEN type='income'  THEN amount END), 0) AS inc,
            COALESCE(SUM(CASE WHEN type='expense' THEN amount END), 0) AS exp
     FROM transactions WHERE user_id = ? AND trans_date >= ? AND trans_date < ?"
);
$stmt->execute([$uid, $start, $end]);
$totals  = $stmt->fetch();
$balance = $totals['inc'] - $totals['exp'];

// Budget progress
$spent   = (float)$totals['exp'];
$pct     = $budget > 0 ? min(100, round($spent / $budget * 100)) : 0;
$over    = $budget > 0 && $spent > $budget;
$left    = $budget - $spent;

// Spending by category
$stmt = $pdo->prepare(
    "SELECT category, SUM(amount) AS total FROM transactions
     WHERE user_id = ? AND type = 'expense' AND trans_date >= ? AND trans_date < ?
     GROUP BY category ORDER BY total DESC"
);
$stmt->execute([$uid, $start, $end]);
$byCat = $stmt->fetchAll();

// Transactions
$stmt = $pdo->prepare(
    'SELECT * FROM transactions WHERE user_id = ? AND trans_date >= ? AND trans_date < ?
     ORDER BY trans_date DESC, id DESC LIMIT 500'
);
$stmt->execute([$uid, $start, $end]);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard – Personal Budget Expense Tracker</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="topbar">
    <strong>Personal Budget Expense Tracker</strong>
    <span><?= e($_SESSION['username']) ?> · <a href="logout.php">Log out</a></span>
</header>

<main class="wrap">
    <form method="get" class="month-picker">
        <label>Month
            <input type="month" name="month" value="<?= e($month) ?>" data-autosubmit>
        </label>
        <noscript><button type="submit">Show</button></noscript>
    </form>

    <section class="summary" aria-label="Summary for <?= e(date('F Y', strtotime($start))) ?>">
        <div class="balance <?= $balance < 0 ? 'neg' : '' ?>">
            <span>Balance, <?= e(date('F Y', strtotime($start))) ?></span>
            <strong><?= peso($balance) ?></strong>
        </div>
        <div><span>Income</span><strong class="inc"><?= peso($totals['inc']) ?></strong></div>
        <div><span>Expenses</span><strong class="exp"><?= peso($totals['exp']) ?></strong></div>
    </section>

    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>

    <section class="panel">
        <h2>Monthly budget</h2>
        <form method="post" class="budget-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="budget">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <label>Spending limit (₱)
                <input type="number" name="monthly_budget" step="0.01" min="0" value="<?= e($budget) ?>">
            </label>
            <button type="submit">Save budget</button>
        </form>
        <?php if ($budget > 0): ?>
            <div class="meter" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>">
                <div class="meter-fill <?= $over ? 'over' : '' ?>" data-pct="<?= $pct ?>"></div>
            </div>
            <p class="meter-note <?= $over ? 'exp' : '' ?>">
                <?= $over
                    ? 'Over budget by ' . peso(-$left) . '.'
                    : peso($spent) . ' spent, ' . peso($left) . ' left of ' . peso($budget) . '.' ?>
            </p>
        <?php else: ?>
            <p class="empty">Set a spending limit to see how much you have left each month.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Add a transaction</h2>
        <form method="post" class="tx-form">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <label>Type
                <select name="type">
                    <option value="expense">Expense</option>
                    <option value="income">Income</option>
                </select>
            </label>
            <label>Category
                <select name="category">
                    <?php foreach ($categories as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Amount (₱)
                <input type="number" name="amount" step="0.01" min="0.01" required>
            </label>
            <label>Date
                <input type="date" name="trans_date" value="<?= e(date('Y-m') === $month ? date('Y-m-d') : $start) ?>" required>
            </label>
            <label class="wide">Description
                <input type="text" name="description" maxlength="255" placeholder="Optional">
            </label>
            <button type="submit">Add transaction</button>
        </form>
    </section>

    <?php if ($byCat): $max = (float)$byCat[0]['total']; ?>
    <section class="panel">
        <h2>Spending by category</h2>
        <ul class="bars">
            <?php foreach ($byCat as $c): ?>
            <li>
                <span class="bar-label"><?= e($c['category']) ?></span>
                <span class="bar-track"><span class="bar-fill" data-pct="<?= round($c['total'] / $max * 100) ?>"></span></span>
                <span class="bar-value"><?= peso($c['total']) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <section class="panel">
        <h2>Transactions</h2>
        <?php if (!$rows): ?>
            <p class="empty">No transactions in <?= e(date('F Y', strtotime($start))) ?>. Add one above.</p>
        <?php else: ?>
        <div class="filters">
            <input type="search" id="tx-search" placeholder="Search category or description" aria-label="Search transactions">
            <select id="tx-type" aria-label="Filter by type">
                <option value="">All types</option>
                <option value="income">Income</option>
                <option value="expense">Expense</option>
            </select>
        </div>
        <div class="table-scroll">
        <table id="tx-table">
            <thead><tr><th>Date</th><th>Category</th><th>Description</th><th class="num">Amount</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr data-type="<?= e($r['type']) ?>">
                    <td><?= e($r['trans_date']) ?></td>
                    <td><?= e($r['category']) ?></td>
                    <td><?= e($r['description']) ?></td>
                    <td class="num <?= $r['type'] === 'income' ? 'inc' : 'exp' ?>">
                        <?= $r['type'] === 'income' ? '+' : '−' ?><?= peso($r['amount']) ?>
                    </td>
                    <td>
                        <form method="post" data-confirm="Delete this transaction?">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="month" value="<?= e($month) ?>">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="link-btn" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <p class="empty" id="tx-none" hidden>No transactions match your search.</p>
        <?php endif; ?>
    </section>
</main>
<script src="app.js"></script>
</body>
</html>
