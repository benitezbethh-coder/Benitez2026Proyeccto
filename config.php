<?php
// ========================
// CONFIGURACIÓN DE LA BASE DE DATOS
// ========================
define('DB_HOST',     'sql101.iceiy.com');
define('DB_NAME',     'icei_41781113_protein');
define('DB_USER',     'icei_41781113');
define('DB_PASS',     'Elizabeth2024');

define('SITE_NAME',   'BYB Protein');
define('SITE_URL',    'https://bybproteyn.iceiy.com');
define('CURRENCY',    '$');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Error de conexión: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
?>
