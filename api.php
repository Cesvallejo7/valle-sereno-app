<?php
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
session_start();

require_once __DIR__ . '/db.php';

$action = $_GET['action'] ?? '';

try {
    if ($action === 'login') {
        $body = parse_json_body();
        $username = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');

        $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            json_response(['error' => 'Usuario o contraseña incorrectos.'], 401);
            exit;
        }

        $_SESSION['username'] = $username;
        json_response(['username' => $username]);
        exit;
    }

    if ($action === 'logout') {
        session_destroy();
        json_response(['ok' => true]);
        exit;
    }

    $username = require_user();

    if ($action === 'me') {
        json_response(['username' => $username]);
        exit;
    }

    if ($action === 'categories') {
        $stmt = db()->query(
            "SELECT DISTINCT category AS value
             FROM transactions
             WHERE type = 'expense' AND category IS NOT NULL AND category != ''
             ORDER BY category"
        );
        $categories = array_unique(array_merge(
            default_expense_categories(),
            array_column($stmt->fetchAll(), 'value')
        ));
        sort($categories);
        json_response([
            'incomeSources' => income_sources(),
            'expenseCategories' => array_values($categories),
            'avocadoVarieties' => avocado_varieties(),
        ]);
        exit;
    }

    if ($action === 'summary') {
        $year = (int)($_GET['year'] ?? date('Y'));
        $selectedMonth = $_GET['month'] ?? 'all';
        $monthFilter = ($selectedMonth === 'all' || $selectedMonth === '') ? null : (int)$selectedMonth;
        if ($monthFilter !== null && ($monthFilter < 1 || $monthFilter > 12)) {
            throw new InvalidArgumentException('Mes invalido.');
        }

        $monthlyStmt = db()->prepare(
            "SELECT month,
                    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS income,
                    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS expense,
                    SUM(CASE WHEN type = 'income' THEN quantity_kg ELSE 0 END) AS kg
             FROM transactions
             WHERE year = ?
             GROUP BY month
             ORDER BY month"
        );
        $monthlyStmt->execute([$year]);
        $monthlyRaw = [];
        foreach ($monthlyStmt->fetchAll() as $row) {
            $monthlyRaw[(int)$row['month']] = $row;
        }

        $where = 'year = ?';
        $args = [$year];
        if ($monthFilter !== null) {
            $where .= ' AND month = ?';
            $args[] = $monthFilter;
        }

        $incomeStmt = db()->prepare(
            "SELECT COALESCE(source, category) AS label, SUM(amount) AS total
             FROM transactions
             WHERE $where AND type = 'income'
             GROUP BY label
             ORDER BY total DESC"
        );
        $incomeStmt->execute($args);

        $expenseStmt = db()->prepare(
            "SELECT category AS label, SUM(amount) AS total
             FROM transactions
             WHERE $where AND type = 'expense'
             GROUP BY category
             ORDER BY total DESC"
        );
        $expenseStmt->execute($args);

        $recentStmt = db()->prepare(
            "SELECT *
             FROM transactions
             WHERE $where
             ORDER BY date DESC, id DESC
             LIMIT 8"
        );
        $recentStmt->execute($args);

        $monthly = [];
        $totalIncome = 0.0;
        $totalExpense = 0.0;
        $totalKg = 0.0;
        foreach (months() as $index => $label) {
            $item = $monthlyRaw[$index] ?? ['income' => 0, 'expense' => 0, 'kg' => 0];
            $income = (float)($item['income'] ?? 0);
            $expense = (float)($item['expense'] ?? 0);
            $kg = (float)($item['kg'] ?? 0);
            if ($monthFilter === null || $monthFilter === $index) {
                $totalIncome += $income;
                $totalExpense += $expense;
                $totalKg += $kg;
            }
            $monthly[] = [
                'month' => $index,
                'label' => $label,
                'income' => $income,
                'expense' => $expense,
                'net' => $income - $expense,
                'kg' => $kg,
            ];
        }

        json_response([
            'year' => $year,
            'month' => $monthFilter,
            'totals' => [
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'net' => $totalIncome - $totalExpense,
                'avocadoKg' => $totalKg,
            ],
            'monthly' => $monthly,
            'incomeBySource' => $incomeStmt->fetchAll(),
            'expenseByCategory' => $expenseStmt->fetchAll(),
            'recent' => $recentStmt->fetchAll(),
        ]);
        exit;
    }

    if ($action === 'transactions' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = parse_json_body();
        $type = $body['type'] ?? '';
        if (!in_array($type, ['income', 'expense'], true)) {
            throw new InvalidArgumentException('El tipo debe ser ingreso o egreso.');
        }
        [$txDate, $year, $month] = parse_date_parts((string)($body['date'] ?? date('Y-m-d')));
        $amount = parse_amount($body['amount'] ?? null);
        $category = trim((string)($body['category'] ?? ''));
        if ($category === '') {
            throw new InvalidArgumentException('La categoria es obligatoria.');
        }

        $quantity = ($body['quantity_kg'] ?? '') === '' ? null : (float)$body['quantity_kg'];
        $unitPrice = ($body['unit_price'] ?? '') === '' ? null : (float)$body['unit_price'];
        $source = $type === 'income' ? trim((string)($body['source'] ?? '')) : null;
        $source = $source === '' ? null : $source;

        $stmt = db()->prepare(
            "INSERT INTO transactions (
                date, year, month, type, source, category, description, counterparty,
                variety, quantity_kg, unit_price, amount, created_by
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $txDate,
            $year,
            $month,
            $type,
            $source,
            $category,
            trim((string)($body['description'] ?? '')) ?: null,
            trim((string)($body['counterparty'] ?? '')) ?: null,
            trim((string)($body['variety'] ?? '')) ?: null,
            $quantity,
            $unitPrice,
            $amount,
            $username,
        ]);

        $id = (int)db()->lastInsertId();
        $stmt = db()->prepare('SELECT * FROM transactions WHERE id = ?');
        $stmt->execute([$id]);
        json_response($stmt->fetch(), 201);
        exit;
    }

    if ($action === 'export') {
        $year = (int)($_GET['year'] ?? date('Y'));
        $selectedMonth = $_GET['month'] ?? 'all';
        $where = 'year = ?';
        $args = [$year];
        if ($selectedMonth !== 'all' && $selectedMonth !== '') {
            $where .= ' AND month = ?';
            $args[] = (int)$selectedMonth;
        }

        $stmt = db()->prepare(
            "SELECT date, type, source, category, description, variety, quantity_kg,
                    unit_price, amount, origin_file, created_by, created_at
             FROM transactions
             WHERE $where
             ORDER BY date, id"
        );
        $stmt->execute($args);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="valle-sereno-' . $year . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['date', 'type', 'source', 'category', 'description', 'variety', 'quantity_kg', 'unit_price', 'amount', 'origin_file', 'created_by', 'created_at']);
        foreach ($stmt->fetchAll() as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    json_response(['error' => 'Ruta no encontrada'], 404);
} catch (InvalidArgumentException $exc) {
    json_response(['error' => $exc->getMessage()], 400);
} catch (Throwable $exc) {
    json_response(['error' => 'Error interno: ' . $exc->getMessage()], 500);
}
