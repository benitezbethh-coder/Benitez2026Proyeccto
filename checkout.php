<?php
$pageTitle = 'Finalizar Compra';
require_once 'header.php';

$items = getCartItems();
$total = getCartTotal();

if (empty($items)) {
    header('Location: carrito.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $ciudad   = trim($_POST['ciudad'] ?? '');
    $provincia = trim($_POST['provincia'] ?? '');
    $notas    = trim($_POST['notas'] ?? '');

    if (!$nombre)   $errors[] = 'El nombre es obligatorio.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido.';
    if (!$direccion) $errors[] = 'La dirección es obligatoria.';

    if (empty($errors)) {
        $numero = 'BYB-' . strtoupper(bin2hex(random_bytes(4)));
        $pdo = getDB();
        $pdo->prepare("
            INSERT INTO pedidos (numero_pedido,nombre,email,telefono,direccion,ciudad,provincia,total,notas)
            VALUES (?,?,?,?,?,?,?,?,?)
        ")->execute([$numero,$nombre,$email,$telefono,$direccion,$ciudad,$provincia,$total,$notas]);
        $pedidoId = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO pedido_items (pedido_id,producto_id,nombre_producto,cantidad,precio_unitario) VALUES (?,?,?,?,?)");
        foreach ($items as $item) {
            $stmt->execute([$pedidoId, $item['producto_id'], $item['nombre'], $item['cantidad'], $item['precio']]);
        }
        clearCart();
        $success = true;
        $successMsg = "¡Pedido confirmado! Tu número es <strong>$numero</strong>. Te contactaremos al email $email.";
    }
}
?>

<div class="main">
    <div class="section-title">🛒 Finalizar Compra</div>

    <?php if ($success): ?>
    <div style="background:#0a1a0a;border:1.5px solid #2a9d5c;border-radius:12px;padding:40px;text-align:center;">
        <div style="font-size:4rem;margin-bottom:16px;">🎉</div>
        <h2 style="font-family:'Barlow Condensed',sans-serif;font-size:2rem;color:#2a9d5c;margin-bottom:12px;">¡Pedido Recibido!</h2>
        <p style="font-size:15px;color:var(--light);"><?= $successMsg ?></p>
        <a href="index.php" style="display:inline-block;margin-top:24px;background:var(--red);color:#fff;padding:12px 28px;border-radius:8px;font-weight:700;">Seguir comprando</a>
    </div>

    <?php else: ?>

    <?php if ($errors): ?>
    <div style="background:#1a0a0a;border:1px solid var(--red);border-radius:8px;padding:16px;margin-bottom:20px;">
        <?php foreach ($errors as $e): ?>
            <div style="color:#ff8080;font-size:14px;">⚠️ <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:24px;">
        <!-- Form -->
        <div style="background:var(--dark);border:1.5px solid var(--border);border-radius:12px;padding:28px;">
            <form method="POST">
                <h3 style="font-family:'Barlow Condensed',sans-serif;font-size:1.3rem;font-weight:800;text-transform:uppercase;margin-bottom:20px;">Datos de entrega</h3>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
                    <div>
                        <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:var(--gray);text-transform:uppercase;">Nombre completo *</label>
                        <input type="text" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"
                               style="width:100%;background:var(--dark2);border:1.5px solid var(--border);color:var(--white);padding:11px 14px;border-radius:8px;font-size:14px;outline:none;font-family:'Barlow',sans-serif;"
                               onfocus="this.style.borderColor='#e63946'" onblur="this.style.borderColor='#2a2a2a'">
                    </div>
                    <div>
                        <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:var(--gray);text-transform:uppercase;">Email *</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               style="width:100%;background:var(--dark2);border:1.5px solid var(--border);color:var(--white);padding:11px 14px;border-radius:8px;font-size:14px;outline:none;font-family:'Barlow',sans-serif;"
                               onfocus="this.style.borderColor='#e63946'" onblur="this.style.borderColor='#2a2a2a'">
                    </div>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:var(--gray);text-transform:uppercase;">Teléfono / WhatsApp</label>
                    <input type="text" name="telefono" value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>"
                           style="width:100%;background:var(--dark2);border:1.5px solid var(--border);color:var(--white);padding:11px 14px;border-radius:8px;font-size:14px;outline:none;font-family:'Barlow',sans-serif;"
                           onfocus="this.style.borderColor='#e63946'" onblur="this.style.borderColor='#2a2a2a'">
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:var(--gray);text-transform:uppercase;">Dirección *</label>
                    <input type="text" name="direccion" value="<?= htmlspecialchars($_POST['direccion'] ?? '') ?>"
                           style="width:100%;background:var(--dark2);border:1.5px solid var(--border);color:var(--white);padding:11px 14px;border-radius:8px;font-size:14px;outline:none;font-family:'Barlow',sans-serif;"
                           onfocus="this.style.borderColor='#e63946'" onblur="this.style.borderColor='#2a2a2a'">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
                    <div>
                        <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:var(--gray);text-transform:uppercase;">Ciudad</label>
                        <input type="text" name="ciudad" value="<?= htmlspecialchars($_POST['ciudad'] ?? '') ?>"
                               style="width:100%;background:var(--dark2);border:1.5px solid var(--border);color:var(--white);padding:11px 14px;border-radius:8px;font-size:14px;outline:none;font-family:'Barlow',sans-serif;"
                               onfocus="this.style.borderColor='#e63946'" onblur="this.style.borderColor='#2a2a2a'">
                    </div>
                    <div>
                        <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:var(--gray);text-transform:uppercase;">Provincia</label>
                        <select name="provincia" style="width:100%;background:var(--dark2);border:1.5px solid var(--border);color:var(--white);padding:11px 14px;border-radius:8px;font-size:14px;outline:none;font-family:'Barlow',sans-serif;">
                            <option value="">-- Seleccionar --</option>
                            <?php foreach (['Buenos Aires','Córdoba','Santa Fe','Mendoza','Tucumán','Entre Ríos','Salta','Misiones','Chaco','Corrientes','Santiago del Estero','San Juan','Jujuy','Río Negro','Neuquén','Formosa','Chubut','San Luis','Catamarca','La Rioja','La Pampa','Santa Cruz','Tierra del Fuego','CABA'] as $prov): ?>
                            <option value="<?= $prov ?>" <?= ($_POST['provincia'] ?? '') === $prov ? 'selected' : '' ?>><?= $prov ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="margin-bottom:24px;">
                    <label style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:var(--gray);text-transform:uppercase;">Notas del pedido</label>
                    <textarea name="notas" rows="3"
                              style="width:100%;background:var(--dark2);border:1.5px solid var(--border);color:var(--white);padding:11px 14px;border-radius:8px;font-size:14px;outline:none;font-family:'Barlow',sans-serif;resize:vertical;"
                              onfocus="this.style.borderColor='#e63946'" onblur="this.style.borderColor='#2a2a2a'"
                    ><?= htmlspecialchars($_POST['notas'] ?? '') ?></textarea>
                </div>

                <button type="submit" style="width:100%;background:var(--red);color:#fff;border:none;padding:16px;border-radius:10px;font-size:16px;font-weight:700;cursor:pointer;font-family:'Barlow',sans-serif;text-transform:uppercase;letter-spacing:1px;"
                        onmouseover="this.style.background='#c1121f'" onmouseout="this.style.background='#e63946'">
                    ✅ Confirmar Pedido
                </button>
            </form>
        </div>

        <!-- Order summary -->
        <div style="background:var(--dark);border:1.5px solid var(--border);border-radius:12px;padding:24px;position:sticky;top:90px;">
            <div style="font-family:'Barlow Condensed',sans-serif;font-size:1.2rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;margin-bottom:16px;">Tu pedido</div>
            <?php foreach ($items as $item): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border);gap:8px;">
                <div style="font-size:13px;flex:1;min-width:0;">
                    <div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($item['nombre']) ?></div>
                    <div style="color:var(--gray);">x<?= $item['cantidad'] ?></div>
                </div>
                <div style="font-family:'Barlow Condensed',sans-serif;font-size:1.1rem;font-weight:800;flex-shrink:0;"><?= formatPrice($item['precio'] * $item['cantidad']) ?></div>
            </div>
            <?php endforeach; ?>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-top:16px;">
                <span style="font-weight:700;">TOTAL</span>
                <span style="font-family:'Barlow Condensed',sans-serif;font-size:1.8rem;font-weight:900;color:var(--red);"><?= formatPrice($total) ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
