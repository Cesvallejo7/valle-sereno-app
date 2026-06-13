<?php
require_once __DIR__ . '/db.php';

header('Content-Type: text/html; charset=utf-8');

if (!defined('SETUP_ENABLED') || SETUP_ENABLED !== true) {
    http_response_code(403);
    echo '<h1>Setup deshabilitado</h1><p>Cambia SETUP_ENABLED solo si necesitas reinstalar.</p>';
    exit;
}

$token = $_GET['token'] ?? '';
if (!hash_equals(SETUP_TOKEN, $token)) {
    http_response_code(403);
    echo '<h1>Token invalido</h1>';
    exit;
}

function execute_sql_file(PDO $pdo, string $path): int
{
    if (!is_file($path)) {
        return 0;
    }
    $sql = file_get_contents($path);
    if ($sql === false || trim($sql) === '') {
        return 0;
    }
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    $count = 0;
    foreach ($statements as $statement) {
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
        $count++;
    }
    return $count;
}

$pdo = db();
$pdo->beginTransaction();
try {
    $schemaCount = execute_sql_file($pdo, __DIR__ . '/schema.sql');

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $stmt->execute([ADMIN_USER]);
    if ((int)$stmt->fetchColumn() === 0) {
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)');
        $stmt->execute([ADMIN_USER, password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT), 'admin']);
    }

    $txCount = (int)$pdo->query('SELECT COUNT(*) FROM transactions')->fetchColumn();
    $seedCount = 0;
    if ($txCount === 0) {
        $seedCount = execute_sql_file($pdo, __DIR__ . '/seed_2026.sql');
    }

    $pdo->commit();
} catch (Throwable $exc) {
    $pdo->rollBack();
    throw $exc;
}

$users = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$transactions = (int)$pdo->query('SELECT COUNT(*) FROM transactions')->fetchColumn();
?>
<!doctype html>
<html lang="es">
  <head><meta charset="utf-8"><title>Valle Sereno setup</title></head>
  <body style="font-family: system-ui, sans-serif; max-width: 760px; margin: 40px auto;">
    <h1>Instalacion completada</h1>
    <p>Tablas revisadas: <?= htmlspecialchars((string)$schemaCount) ?></p>
    <p>Sentencias de datos cargadas: <?= htmlspecialchars((string)$seedCount) ?></p>
    <p>Usuarios: <?= htmlspecialchars((string)$users) ?></p>
    <p>Movimientos: <?= htmlspecialchars((string)$transactions) ?></p>
    <p><strong>Importante:</strong> cambia <code>SETUP_ENABLED</code> a <code>false</code> en <code>config.local.php</code>.</p>
    <p><a href="index.php">Abrir la app</a></p>
  </body>
</html>
