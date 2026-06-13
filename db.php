<?php
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function months(): array
{
    return [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];
}

function income_sources(): array
{
    return ['Aguacate', 'Cafe', 'Hospedaje', 'Frijol', 'Maiz', 'Otros'];
}

function avocado_varieties(): array
{
    return ['Hass', 'Choquet', 'Colin', 'Reed', 'Otro'];
}

function default_expense_categories(): array
{
    return [
        'Sueldos',
        'Seguridad social',
        'Facturas abonos',
        'Facturas otros',
        'Aseo',
        'Gasolina',
        'Flete',
        'Servicios publicos',
        'Internet',
        'Arreglos',
        'Cesantias',
        'Prima vacaciones otros',
        'Otros',
    ];
}

function parse_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new InvalidArgumentException('JSON invalido.');
    }
    return $data;
}

function parse_amount($value): float
{
    if ($value === null || $value === '') {
        throw new InvalidArgumentException('El valor es obligatorio.');
    }
    $text = trim((string)$value);
    $text = str_replace(['$', ' '], '', $text);
    if (str_contains($text, ',') && str_contains($text, '.')) {
        $text = str_replace('.', '', $text);
        $text = str_replace(',', '.', $text);
    } else {
        $text = str_replace(',', '', $text);
    }
    $amount = (float)$text;
    if ($amount <= 0) {
        throw new InvalidArgumentException('El valor debe ser mayor a cero.');
    }
    return $amount;
}

function parse_date_parts(string $value): array
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('La fecha debe venir en formato YYYY-MM-DD.');
    }
    return [$date->format('Y-m-d'), (int)$date->format('Y'), (int)$date->format('n')];
}

function json_response($payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
}

function require_user(): string
{
    if (empty($_SESSION['username'])) {
        json_response(['error' => 'No autenticado'], 401);
        exit;
    }
    return (string)$_SESSION['username'];
}
