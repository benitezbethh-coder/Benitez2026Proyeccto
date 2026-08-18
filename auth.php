<?php
// ============================================================
// AUTH.PHP — Sistema de usuarios: registro, login, logout,
//            recuperación de contraseña por Gmail
// ============================================================
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// ── Crear tablas si no existen ──
function initUserTables() {
    $pdo = getDB();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `usuarios` (
            `id`                INT AUTO_INCREMENT PRIMARY KEY,
            `nombre`            VARCHAR(100) NOT NULL,
            `email`             VARCHAR(150) NOT NULL UNIQUE,
            `password`          VARCHAR(255) NOT NULL,
            `telefono`          VARCHAR(30) DEFAULT NULL,
            `direccion`         TEXT DEFAULT NULL,
            `ciudad`            VARCHAR(100) DEFAULT NULL,
            `provincia`         VARCHAR(100) DEFAULT NULL,
            `reset_token`       VARCHAR(64) DEFAULT NULL,
            `reset_expiry`      DATETIME DEFAULT NULL,
            `activo`            TINYINT(1) DEFAULT 1,
            `created_at`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

// ── Helpers ──
function isLoggedIn()   { return isset($_SESSION['user_id']); }
function currentUser()  { return $_SESSION['user'] ?? null; }

function loginUser($email, $password) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND activo = 1");
    $stmt->execute([trim($email)]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user']    = $user;
        return true;
    }
    return false;
}

function logoutUser() {
    unset($_SESSION['user_id'], $_SESSION['user']);
    session_regenerate_id(true);
}

function registerUser($nombre, $email, $password, $telefono = '') {
    $pdo = getDB();
    // Validate 6-digit PIN
    if (!preg_match('/^\d{6}$/', $password)) return 'La contraseña debe ser exactamente 6 dígitos numéricos.';
    $check = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
    $check->execute([trim($email)]);
    if ($check->fetch()) return 'El email ya está registrado.';
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO usuarios (nombre,email,password,telefono) VALUES (?,?,?,?)")
        ->execute([trim($nombre), trim($email), $hash, trim($telefono)]);
    return true;
}

function generateResetToken($email) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND activo = 1");
    $stmt->execute([trim($email)]);
    $user = $stmt->fetch();
    if (!$user) return false;
    $token  = bin2hex(random_bytes(32));
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    $pdo->prepare("UPDATE usuarios SET reset_token=?, reset_expiry=? WHERE id=?")
        ->execute([$token, $expiry, $user['id']]);
    return $token;
}

function resetPassword($token, $newPassword) {
    if (!preg_match('/^\d{6}$/', $newPassword)) return 'La contraseña debe ser exactamente 6 dígitos numéricos.';
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE reset_token=? AND reset_expiry > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if (!$user) return 'Token inválido o expirado.';
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE usuarios SET password=?, reset_token=NULL, reset_expiry=NULL WHERE id=?")
        ->execute([$hash, $user['id']]);
    return true;
}

// ── Initialize tables ──
try { initUserTables(); } catch (Exception $e) {}
?>
