<?php
require_once 'auth.php';
require_once 'cart.php';

if (!isLoggedIn()) { header('Location: login.php'); exit; }

$pdo  = getDB();
$user = currentUser();
$tab  = $_GET['tab'] ?? 'pedidos';
$msg  = '';

// ── Handle profile update ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['update_profile'])) {
        $pdo->prepare("UPDATE usuarios SET nombre=?,telefono=?,direccion=?,ciudad=?,provincia=? WHERE id=?")
            ->execute([
                trim($_POST['nombre']),
                trim($_POST['telefono']),
                trim($_POST['direccion']),
                trim($_POST['ciudad']),
                trim($_POST['provincia']),
                $user['id']
            ]);
        // Refresh session
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id=?");
        $stmt->execute([$user['id']]);
        $_SESSION['user'] = $stmt->fetch();
        $user = $_SESSION['user'];
        $msg = ['type'=>'ok','text'=>'✅ Datos actualizados correctamente.'];
    }

    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        if (!password_verify($current, $user['password'])) {
            $msg = ['type'=>'err','text'=>'La contraseña actual es incorrecta.'];
        } elseif (!preg_match('/^\d{6}$/', $new)) {
            $msg = ['type'=>'err','text'=>'La nueva contraseña debe tener exactamente 6 dígitos.'];
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE usuarios SET password=? WHERE id=?")->execute([$hash, $user['id']]);
            $msg = ['type'=>'ok','text'=>'✅ Contraseña actualizada.'];
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id=?");
            $stmt->execute([$user['id']]);
            $_SESSION['user'] = $stmt->fetch();
            $user = $_SESSION['user'];
        }
    }

    if (isset($_POST['cancel_order'])) {
        $pdo->prepare("UPDATE pedidos SET estado='cancelado' WHERE id=? AND email=? AND estado='pendiente'")
            ->execute([$_POST['pedido_id'], $user['email']]);
        $msg = ['type'=>'ok','text'=>'Pedido cancelado.'];
    }
}

// Pedidos del usuario
$pedidos = $pdo->prepare("SELECT * FROM pedidos WHERE email=? ORDER BY created_at DESC");
$pedidos->execute([$user['email']]);
$pedidos = $pedidos->fetchAll();

$cartCount = getCartCount();
$pageTitle = 'Mi Cuenta';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mi Cuenta — BYBProtein</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800;900&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--black:#0a0a0a;--dark:#111;--dark2:#1a1a1a;--border:#2a2a2a;--red:#e63946;--red-d:#c1121f;--gold:#f4a261;--white:#f0f0f0;--gray:#888;--radius:10px}
body{background:var(--black);color:var(--white);font-family:'Barlow',sans-serif;min-height:100vh;}
a{color:inherit;text-decoration:none;}

/* ── TOPBAR ── */
.topbar{background:var(--red);text-align:center;padding:7px 16px;font-size:13px;font-weight:600;letter-spacing:.5px;}

/* ── HEADER ── */
.header{background:var(--dark);border-bottom:2px solid var(--border);position:sticky;top:0;z-index:100;}
.header-inner{max-width:1280px;margin:0 auto;padding:0 20px;display:flex;align-items:center;gap:16px;height:64px;}
.logo{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:1.9rem;letter-spacing:2px;text-transform:uppercase;}
.logo span{color:var(--red);}
.header-inner .spacer{flex:1;}

/* Hamburger */
.hamburger{display:flex;flex-direction:column;gap:5px;cursor:pointer;padding:6px;border-radius:6px;transition:background .2s;}
.hamburger:hover{background:rgba(255,255,255,.07);}
.hamburger span{display:block;width:24px;height:2px;background:var(--white);border-radius:2px;transition:all .3s;}
.hamburger.open span:nth-child(1){transform:translateY(7px) rotate(45deg);}
.hamburger.open span:nth-child(2){opacity:0;}
.hamburger.open span:nth-child(3){transform:translateY(-7px) rotate(-45deg);}

/* Drawer */
.drawer{position:fixed;top:0;right:-320px;width:300px;height:100vh;background:var(--dark);border-left:1.5px solid var(--border);z-index:200;transition:right .3s cubic-bezier(.4,0,.2,1);display:flex;flex-direction:column;padding:24px;overflow-y:auto;}
.drawer.open{right:0;}
.drawer-overlay{position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:199;opacity:0;pointer-events:none;transition:opacity .3s;}
.drawer-overlay.open{opacity:1;pointer-events:all;}
.drawer-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;}
.drawer-logo{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:1.4rem;letter-spacing:2px;text-transform:uppercase;}
.drawer-logo span{color:var(--red);}
.drawer-close{background:none;border:none;color:var(--white);font-size:22px;cursor:pointer;padding:4px;}
.drawer-user{background:var(--dark2);border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:20px;}
.drawer-user-name{font-weight:700;font-size:15px;margin-bottom:2px;}
.drawer-user-email{font-size:12px;color:var(--gray);}
.drawer-nav{display:flex;flex-direction:column;gap:4px;flex:1;}
.drawer-link{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:8px;font-size:14px;font-weight:600;color:var(--gray);transition:all .2s;}
.drawer-link:hover,.drawer-link.active{background:rgba(230,57,70,.1);color:var(--white);border-left:3px solid var(--red);}
.drawer-footer{margin-top:auto;padding-top:16px;border-top:1px solid var(--border);}

/* Cart btn */
.cart-btn{display:flex;align-items:center;gap:8px;background:var(--red);color:#fff;padding:8px 16px;border-radius:var(--radius);font-weight:700;font-size:13px;white-space:nowrap;}
.cart-count{background:#fff;color:var(--red);border-radius:50%;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;}

/* ── MAIN LAYOUT ── */
.account-wrap{max-width:1100px;margin:0 auto;padding:28px 20px 60px;display:grid;grid-template-columns:220px 1fr;gap:24px;align-items:start;}

/* Sidebar tabs */
.acc-sidebar{background:var(--dark);border:1.5px solid var(--border);border-radius:12px;overflow:hidden;position:sticky;top:90px;}
.acc-tab{display:flex;align-items:center;gap:10px;padding:14px 18px;font-size:14px;font-weight:600;color:var(--gray);border-bottom:1px solid var(--border);transition:all .2s;cursor:pointer;}
.acc-tab:last-child{border-bottom:none;}
.acc-tab:hover,.acc-tab.active{background:rgba(230,57,70,.1);color:var(--white);border-left:3px solid var(--red);}

/* Content */
.acc-content{background:var(--dark);border:1.5px solid var(--border);border-radius:12px;padding:28px;}
.section-title{font-family:'Barlow Condensed',sans-serif;font-size:1.6rem;font-weight:900;text-transform:uppercase;letter-spacing:1px;margin-bottom:20px;display:flex;align-items:center;gap:10px;}
.section-title::after{content:'';flex:1;height:2px;background:linear-gradient(to right,var(--red),transparent);}

/* Form */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.field{margin-bottom:0;}
label{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray);margin-bottom:6px;}
input[type=text],input[type=email],input[type=tel],select,textarea{
    width:100%;background:var(--dark2);border:1.5px solid var(--border);
    color:var(--white);padding:11px 14px;border-radius:8px;
    font-size:14px;outline:none;font-family:'Barlow',sans-serif;transition:border-color .2s;
}
input:focus,select:focus,textarea:focus{border-color:var(--red);}

/* PIN boxes */
.pin-wrap{display:flex;gap:8px;}
.pin-box{width:44px;height:52px;background:var(--dark2);border:1.5px solid var(--border);border-radius:8px;font-size:1.4rem;font-weight:900;text-align:center;color:var(--white);font-family:'Barlow Condensed',sans-serif;outline:none;transition:border-color .2s;-moz-appearance:textfield;}
.pin-box:focus{border-color:var(--red);}
.pin-box::-webkit-outer-spin-button,.pin-box::-webkit-inner-spin-button{-webkit-appearance:none;}

.btn-main{background:var(--red);color:#fff;border:none;padding:12px 24px;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;font-family:'Barlow',sans-serif;text-transform:uppercase;letter-spacing:1px;transition:background .2s;}
.btn-main:hover{background:var(--red-d);}
.btn-ghost{background:transparent;color:var(--gray);border:1.5px solid var(--border);padding:8px 16px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;font-family:'Barlow',sans-serif;transition:all .2s;}
.btn-ghost:hover{color:var(--white);border-color:var(--white);}

/* Order cards */
.order-card{background:var(--dark2);border:1.5px solid var(--border);border-radius:10px;margin-bottom:14px;overflow:hidden;}
.order-header{display:flex;align-items:center;gap:12px;padding:14px 18px;flex-wrap:wrap;}
.order-num{font-family:'Barlow Condensed',sans-serif;font-size:1.2rem;font-weight:900;}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;text-transform:uppercase;}
.badge-pendiente{background:#1a1200;color:#f4a261;border:1px solid #f4a261;}
.badge-confirmado{background:#0a1a0a;color:#2a9d5c;border:1px solid #2a9d5c;}
.badge-enviado{background:#0a0a1a;color:#4895ef;border:1px solid #4895ef;}
.badge-entregado{background:#0a1a0a;color:#2a9d5c;border:1px solid #2a9d5c;}
.badge-cancelado{background:#1a0505;color:#e63946;border:1px solid #e63946;}
.order-total{margin-left:auto;font-family:'Barlow Condensed',sans-serif;font-size:1.4rem;font-weight:900;color:var(--red);}
.order-body{padding:0 18px 14px;font-size:13px;color:var(--gray);}

/* Msg */
.msg{padding:12px 16px;border-radius:8px;margin-bottom:20px;font-size:14px;font-weight:600;}
.msg-ok{background:#0a1a0a;border:1px solid #2a9d5c;color:#7dde9a;}
.msg-err{background:#1a0505;border:1px solid var(--red);color:#ff8080;}

@media(max-width:700px){
    .account-wrap{grid-template-columns:1fr;}
    .acc-sidebar{display:flex;overflow-x:auto;}
    .acc-tab{flex-shrink:0;border-bottom:none;border-right:1px solid var(--border);}
    .form-grid{grid-template-columns:1fr;}
}
</style>
</head>
<body>

<div class="topbar">🚚 Envíos a todo el país · Pagos seguros · Suplementos originales</div>

<!-- ── HEADER ── -->
<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">BYB<span>Protein</span></a>
        <div class="spacer"></div>
        <a href="carrito.php" class="cart-btn">
            🛒 <span class="cart-count"><?= $cartCount ?></span>
        </a>
        <!-- 3 barritas -->
        <div class="hamburger" id="hamburger" onclick="toggleDrawer()">
            <span></span><span></span><span></span>
        </div>
    </div>
</header>

<!-- ── DRAWER ── -->
<div class="drawer-overlay" id="overlay" onclick="toggleDrawer()"></div>
<div class="drawer" id="drawer">
    <div class="drawer-header">
        <div class="drawer-logo">BYB<span>Protein</span></div>
        <button class="drawer-close" onclick="toggleDrawer()">✕</button>
    </div>
    <div class="drawer-user">
        <div class="drawer-user-name">👤 <?= htmlspecialchars($user['nombre']) ?></div>
        <div class="drawer-user-email"><?= htmlspecialchars($user['email']) ?></div>
    </div>
    <nav class="drawer-nav">
        <a href="index.php" class="drawer-link">🏠 Inicio</a>
        <a href="index.php?cat=proteinas" class="drawer-link">🥛 Proteínas</a>
        <a href="index.php?cat=creatinas" class="drawer-link">⚡ Creatinas</a>
        <a href="index.php?cat=pre-entreno" class="drawer-link">🔥 Pre-Entreno</a>
        <a href="index.php?cat=accesorios" class="drawer-link">🏋️ Accesorios</a>
        <a href="index.php?cat=ropa" class="drawer-link">👕 Ropa</a>
        <hr style="border-color:var(--border);margin:8px 0;">
        <a href="mi-cuenta.php?tab=pedidos" class="drawer-link">📦 Mis Pedidos</a>
        <a href="mi-cuenta.php?tab=perfil" class="drawer-link">👤 Mi Perfil</a>
        <a href="mi-cuenta.php?tab=password" class="drawer-link">🔒 Contraseña</a>
        <a href="carrito.php" class="drawer-link">🛒 Carrito</a>
    </nav>
    <div class="drawer-footer">
        <a href="logout.php" style="display:flex;align-items:center;gap:8px;color:var(--gray);font-size:14px;font-weight:600;">
            🚪 Cerrar sesión
        </a>
    </div>
</div>

<!-- ── ACCOUNT CONTENT ── -->
<div class="account-wrap">

    <!-- Sidebar -->
    <div class="acc-sidebar">
        <a href="mi-cuenta.php?tab=pedidos" class="acc-tab <?= $tab==='pedidos'?'active':'' ?>">📦 Mis Pedidos</a>
        <a href="mi-cuenta.php?tab=perfil"  class="acc-tab <?= $tab==='perfil'?'active':'' ?>">👤 Mi Perfil</a>
        <a href="mi-cuenta.php?tab=password" class="acc-tab <?= $tab==='password'?'active':'' ?>">🔒 Contraseña</a>
        <a href="mi-cuenta.php?tab=direccion" class="acc-tab <?= $tab==='direccion'?'active':'' ?>">📍 Dirección</a>
        <a href="logout.php" class="acc-tab" style="color:var(--red);">🚪 Salir</a>
    </div>

    <!-- Content -->
    <div class="acc-content">
        <?php if ($msg): ?>
            <div class="msg msg-<?= $msg['type'] ?>"><?= $msg['text'] ?></div>
        <?php endif; ?>

        <?php if ($tab === 'pedidos'): ?>
            <div class="section-title">📦 Mis Pedidos</div>
            <?php if (empty($pedidos)): ?>
                <div style="text-align:center;padding:40px;color:var(--gray);">
                    <div style="font-size:3rem;margin-bottom:12px;">📭</div>
                    <p>Todavía no realizaste ningún pedido.</p>
                    <a href="index.php" style="display:inline-block;margin-top:16px;background:var(--red);color:#fff;padding:10px 22px;border-radius:8px;font-weight:700;font-size:13px;">Ver productos</a>
                </div>
            <?php else: ?>
                <?php foreach ($pedidos as $ped):
                    $items = $pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id=?");
                    $items->execute([$ped['id']]);
                    $items = $items->fetchAll();
                ?>
                <div class="order-card">
                    <div class="order-header">
                        <span class="order-num"><?= $ped['numero_pedido'] ?></span>
                        <span class="badge badge-<?= $ped['estado'] ?>"><?= $ped['estado'] ?></span>
                        <span style="font-size:12px;color:var(--gray);"><?= date('d/m/Y H:i', strtotime($ped['created_at'])) ?></span>
                        <span class="order-total">$<?= number_format($ped['total'],0,',','.') ?></span>
                        <?php if ($ped['estado'] === 'pendiente'): ?>
                        <form method="POST" onsubmit="return confirm('¿Cancelar pedido?')">
                            <input type="hidden" name="pedido_id" value="<?= $ped['id'] ?>">
                            <button type="submit" name="cancel_order" class="btn-ghost" style="font-size:11px;padding:5px 10px;color:var(--red);border-color:var(--red);">Cancelar</button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <div class="order-body">
                        <?php foreach ($items as $it): ?>
                        <div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #222;">
                            <span><?= htmlspecialchars($it['nombre_producto']) ?> x<?= $it['cantidad'] ?></span>
                            <span>$<?= number_format($it['precio_unitario']*$it['cantidad'],0,',','.') ?></span>
                        </div>
                        <?php endforeach; ?>
                        <?php if ($ped['direccion']): ?>
                        <div style="margin-top:8px;font-size:12px;">📍 <?= htmlspecialchars($ped['direccion']) ?><?= $ped['ciudad'] ? ', '.$ped['ciudad'] : '' ?><?= $ped['provincia'] ? ', '.$ped['provincia'] : '' ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

        <?php elseif ($tab === 'perfil'): ?>
            <div class="section-title">👤 Mi Perfil</div>
            <form method="POST">
                <div class="form-grid" style="margin-bottom:16px;">
                    <div class="field">
                        <label>Nombre completo</label>
                        <input type="text" name="nombre" value="<?= htmlspecialchars($user['nombre']) ?>" required>
                    </div>
                    <div class="field">
                        <label>Email</label>
                        <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled style="opacity:.5;cursor:not-allowed;">
                        <div style="font-size:11px;color:var(--gray);margin-top:4px;">El email no se puede modificar</div>
                    </div>
                    <div class="field">
                        <label>Teléfono / WhatsApp</label>
                        <input type="tel" name="telefono" value="<?= htmlspecialchars($user['telefono']??'') ?>">
                    </div>
                    <div class="field">
                        <label>Ciudad</label>
                        <input type="text" name="ciudad" value="<?= htmlspecialchars($user['ciudad']??'') ?>">
                    </div>
                </div>
                <div class="field" style="margin-bottom:20px;">
                    <label>Dirección</label>
                    <input type="text" name="direccion" value="<?= htmlspecialchars($user['direccion']??'') ?>">
                </div>
                <div class="field" style="margin-bottom:20px;">
                    <label>Provincia</label>
                    <select name="provincia">
                        <option value="">-- Seleccionar --</option>
                        <?php foreach (['Buenos Aires','Córdoba','Santa Fe','Mendoza','Tucumán','Entre Ríos','Salta','Misiones','Chaco','Corrientes','Santiago del Estero','San Juan','Jujuy','Río Negro','Neuquén','Formosa','Chubut','San Luis','Catamarca','La Rioja','La Pampa','Santa Cruz','Tierra del Fuego','CABA'] as $prov): ?>
                        <option value="<?= $prov ?>" <?= ($user['provincia']??'') === $prov ? 'selected' : '' ?>><?= $prov ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="update_profile" class="btn-main">💾 Guardar cambios</button>
            </form>

        <?php elseif ($tab === 'password'): ?>
            <div class="section-title">🔒 Cambiar Contraseña</div>
            <form method="POST" style="max-width:400px;">
                <div class="field" style="margin-bottom:20px;">
                    <label>Contraseña actual (6 dígitos)</label>
                    <div class="pin-wrap" id="pinWrap1">
                        <?php for($i=0;$i<6;$i++): ?>
                        <input type="number" class="pin-box" maxlength="1" min="0" max="9" inputmode="numeric">
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="current_password" id="pinCurrent">
                </div>
                <div class="field" style="margin-bottom:24px;">
                    <label>Nueva contraseña (6 dígitos)</label>
                    <div class="pin-wrap" id="pinWrap2">
                        <?php for($i=0;$i<6;$i++): ?>
                        <input type="number" class="pin-box" maxlength="1" min="0" max="9" inputmode="numeric">
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="new_password" id="pinNew">
                    <div style="font-size:11px;color:var(--gray);margin-top:8px;">Solo números, exactamente 6 dígitos</div>
                </div>
                <button type="submit" name="change_password" class="btn-main">🔒 Actualizar contraseña</button>
            </form>
            <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border);">
                <div style="font-size:13px;color:var(--gray);margin-bottom:10px;">¿Olvidaste tu contraseña?</div>
                <a href="login.php?m=forgot" style="color:var(--red);font-size:14px;font-weight:600;">Recuperar por email →</a>
            </div>

        <?php elseif ($tab === 'direccion'): ?>
            <div class="section-title">📍 Mi Dirección</div>
            <form method="POST" style="max-width:500px;">
                <div class="field" style="margin-bottom:16px;">
                    <label>Dirección</label>
                    <input type="text" name="direccion" value="<?= htmlspecialchars($user['direccion']??'') ?>" placeholder="Av. Siempre Viva 123, Piso 4">
                </div>
                <div class="form-grid" style="margin-bottom:16px;">
                    <div class="field">
                        <label>Ciudad</label>
                        <input type="text" name="ciudad" value="<?= htmlspecialchars($user['ciudad']??'') ?>" placeholder="Buenos Aires">
                    </div>
                    <div class="field">
                        <label>Provincia</label>
                        <select name="provincia">
                            <option value="">-- Seleccionar --</option>
                            <?php foreach (['Buenos Aires','Córdoba','Santa Fe','Mendoza','Tucumán','Entre Ríos','Salta','Misiones','Chaco','Corrientes','Santiago del Estero','San Juan','Jujuy','Río Negro','Neuquén','Formosa','Chubut','San Luis','Catamarca','La Rioja','La Pampa','Santa Cruz','Tierra del Fuego','CABA'] as $prov): ?>
                            <option value="<?= $prov ?>" <?= ($user['provincia']??'') === $prov ? 'selected' : '' ?>><?= $prov ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="nombre" value="<?= htmlspecialchars($user['nombre']) ?>">
                <input type="hidden" name="telefono" value="<?= htmlspecialchars($user['telefono']??'') ?>">
                <button type="submit" name="update_profile" class="btn-main">📍 Guardar dirección</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleDrawer() {
    document.getElementById('drawer').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
    document.getElementById('hamburger').classList.toggle('open');
}

// PIN boxes helper
function initPin(wrapId, hiddenId) {
    const wrap = document.getElementById(wrapId);
    if (!wrap) return;
    const boxes = wrap.querySelectorAll('.pin-box');
    const hidden = document.getElementById(hiddenId);
    const update = () => { hidden.value = Array.from(boxes).map(b=>b.value).join(''); };
    boxes.forEach((box, i) => {
        box.addEventListener('input', e => {
            const v = e.target.value.replace(/\D/g,'').slice(-1);
            e.target.value = v;
            if (v && i < boxes.length-1) boxes[i+1].focus();
            update();
        });
        box.addEventListener('keydown', e => {
            if (e.key==='Backspace' && !box.value && i>0){ boxes[i-1].focus(); boxes[i-1].value=''; update(); }
        });
    });
}
initPin('pinWrap1','pinCurrent');
initPin('pinWrap2','pinNew');
</script>
</body>
</html>
