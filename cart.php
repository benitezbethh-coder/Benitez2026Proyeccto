<?php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = bin2hex(random_bytes(16));
}

function getSessionId() {
    return $_SESSION['session_id'];
}

function getCartCount() {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(cantidad),0) FROM carrito WHERE session_id = ?");
    $stmt->execute([getSessionId()]);
    return (int)$stmt->fetchColumn();
}

function getCartItems() {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT c.id, c.cantidad, p.id AS producto_id, p.nombre, p.imagen,
               COALESCE(p.precio_oferta, p.precio) AS precio
        FROM carrito c
        JOIN productos p ON c.producto_id = p.id
        WHERE c.session_id = ?
    ");
    $stmt->execute([getSessionId()]);
    return $stmt->fetchAll();
}

function getCartTotal() {
    $items = getCartItems();
    return array_sum(array_map(fn($i) => $i['precio'] * $i['cantidad'], $items));
}

function addToCart($producto_id, $cantidad = 1) {
    $pdo = getDB();
    $sid = getSessionId();
    $stmt = $pdo->prepare("SELECT id, cantidad FROM carrito WHERE session_id = ? AND producto_id = ?");
    $stmt->execute([$sid, $producto_id]);
    $existing = $stmt->fetch();
    if ($existing) {
        $pdo->prepare("UPDATE carrito SET cantidad = cantidad + ? WHERE id = ?")->execute([$cantidad, $existing['id']]);
    } else {
        $pdo->prepare("INSERT INTO carrito (session_id, producto_id, cantidad) VALUES (?,?,?)")->execute([$sid, $producto_id, $cantidad]);
    }
}

function removeFromCart($carrito_id) {
    $pdo = getDB();
    $pdo->prepare("DELETE FROM carrito WHERE id = ? AND session_id = ?")->execute([$carrito_id, getSessionId()]);
}

function clearCart() {
    $pdo = getDB();
    $pdo->prepare("DELETE FROM carrito WHERE session_id = ?")->execute([getSessionId()]);
}

function formatPrice($price) {
    return CURRENCY . number_format($price, 0, ',', '.');
}

// Manejar acciones AJAX del carrito
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    switch ($_POST['action']) {
        case 'add':
            addToCart((int)$_POST['producto_id'], (int)($_POST['cantidad'] ?? 1));
            echo json_encode(['success' => true, 'count' => getCartCount()]);
            break;
        case 'remove':
            removeFromCart((int)$_POST['carrito_id']);
            echo json_encode(['success' => true, 'count' => getCartCount(), 'total' => getCartTotal()]);
            break;
        case 'count':
            echo json_encode(['count' => getCartCount()]);
            break;
    }
    exit;
}
?>
