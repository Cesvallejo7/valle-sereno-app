<?php
// Copia este archivo a config.local.php en Hostinger y llena los datos reales.
// No publiques config.local.php en GitHub.

$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_NAME') || define('DB_NAME', 'REEMPLAZAR_DB_NAME');
defined('DB_USER') || define('DB_USER', 'REEMPLAZAR_DB_USER');
defined('DB_PASS') || define('DB_PASS', 'REEMPLAZAR_DB_PASSWORD');

// Cambia esto por una frase larga antes de instalar.
defined('SETUP_TOKEN') || define('SETUP_TOKEN', 'cambiar-este-token-largo');

// Usuario inicial que crea setup.php.
defined('ADMIN_USER') || define('ADMIN_USER', 'cesar');
defined('ADMIN_PASSWORD') || define('ADMIN_PASSWORD', 'cambiar-esta-clave');

// Cambia a false despues de ejecutar setup.php.
defined('SETUP_ENABLED') || define('SETUP_ENABLED', true);
