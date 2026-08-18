<?php
require_once 'auth.php';
require_once 'cart.php';

if (isLoggedIn()) { header('Location: mi-cuenta.php'); exit; }

$mode = $_GET['m'] ?? 'login'; // login | register | forgot | reset
$error = '';
$success = '';

// ── Handle POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($mode === 'login') {
        $ok = loginUser($_POST['email'] ?? '', $_POST['password'] ?? '');
        if ($ok) { header('Location: mi-cuenta.php'); exit; }
        else $error = 'Email o contraseña incorrectos.';
    }

    elseif ($mode === 'register') {
        $r = registerUser(
            $_POST['nombre']   ?? '',
            $_POST['email']    ?? '',
            $_POST['password'] ?? '',
            $_POST['telefono'] ?? ''
        );
        if ($r === true) {
            loginUser($_POST['email'], $_POST['password']);
            header('Location: mi-cuenta.php'); exit;
        } else $error = $r;
    }

    elseif ($mode === 'forgot') {
        $token = generateResetToken($_POST['email'] ?? '');
        if ($token) {
            $link = SITE_URL . "/login.php?m=reset&token=$token";
            // Send email (simple mail() - configure SMTP in hosting)
            $to      = $_POST['email'];
            $subject = 'Recuperar contraseña — BYBProtein';
            $body    = "Hola!\n\nHacé clic en el siguiente enlace para restablecer tu contraseña (válido 1 hora):\n\n$link\n\nSi no solicitaste esto, ignorá este email.\n\nBYBProtein";
            $headers = "From: no-reply@bybproteyn.iceiy.com\r\nContent-Type: text/plain; charset=UTF-8";
            @mail($to, $subject, $body, $headers);
            $success = 'Si el email existe, recibirás un enlace de recuperación. Revisá también tu carpeta de spam.';
        } else {
            $success = 'Si el email existe, recibirás un enlace de recuperación.';
        }
    }

    elseif ($mode === 'reset') {
        $r = resetPassword($_GET['token'] ?? '', $_POST['password'] ?? '');
        if ($r === true) {
            $success = '¡Contraseña actualizada! <a href="login.php" style="color:var(--red)">Iniciar sesión →</a>';
        } else $error = $r;
    }
}

$pageTitle = ['login'=>'Iniciar Sesión','register'=>'Crear Cuenta','forgot'=>'Recuperar Contraseña','reset'=>'Nueva Contraseña'][$mode] ?? 'Acceso';
$cartCount = getCartCount();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $pageTitle ?> — BYBProtein</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800;900&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--black:#0a0a0a;--dark:#111;--dark2:#1a1a1a;--border:#2a2a2a;--red:#e63946;--red-d:#c1121f;--gold:#f4a261;--white:#f0f0f0;--gray:#888;--radius:10px}
body{background:var(--black);color:var(--white);font-family:'Barlow',sans-serif;min-height:100vh;display:flex;flex-direction:column;}
a{color:inherit;text-decoration:none;}

/* Header minimal */
.header{background:var(--dark);border-bottom:2px solid var(--border);padding:0 20px;}
.header-inner{max-width:1280px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;height:64px;}
.logo{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:1.8rem;letter-spacing:2px;text-transform:uppercase;}
.logo span{color:var(--red);}

/* Auth box */
.auth-wrap{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 20px;}
.auth-box{background:var(--dark);border:1.5px solid var(--border);border-radius:16px;padding:40px;width:100%;max-width:420px;}
.auth-title{font-family:'Barlow Condensed',sans-serif;font-size:2rem;font-weight:900;text-transform:uppercase;letter-spacing:2px;margin-bottom:6px;}
.auth-sub{font-size:13px;color:var(--gray);margin-bottom:28px;}

/* Tabs */
.auth-tabs{display:flex;gap:4px;margin-bottom:28px;background:var(--dark2);border-radius:8px;padding:4px;}
.auth-tab{flex:1;text-align:center;padding:9px;border-radius:6px;font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray);cursor:pointer;transition:all .2s;}
.auth-tab.active{background:var(--red);color:#fff;}

/* Form */
.field{margin-bottom:16px;}
label{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray);margin-bottom:6px;}
input[type=text],input[type=email],input[type=tel]{
    width:100%;background:var(--dark2);border:1.5px solid var(--border);
    color:var(--white);padding:12px 14px;border-radius:8px;
    font-size:14px;outline:none;font-family:'Barlow',sans-serif;transition:border-color .2s;
}
input:focus{border-color:var(--red);}

/* PIN input — 6 boxes */
.pin-wrap{display:flex;gap:8px;justify-content:center;}
.pin-box{
    width:48px;height:56px;
    background:var(--dark2);
    border:1.5px solid var(--border);
    border-radius:8px;
    font-size:1.5rem;font-weight:900;
    text-align:center;color:var(--white);
    font-family:'Barlow Condensed',sans-serif;
    outline:none;transition:border-color .2s;
    -moz-appearance:textfield;
}
.pin-box:focus{border-color:var(--red);background:#1a0a0a;}
.pin-box::-webkit-outer-spin-button,.pin-box::-webkit-inner-spin-button{-webkit-appearance:none;}

.btn-main{
    display:block;width:100%;
    background:var(--red);color:#fff;
    border:none;padding:14px;border-radius:8px;
    font-size:15px;font-weight:700;cursor:pointer;
    font-family:'Barlow',sans-serif;text-transform:uppercase;letter-spacing:1px;
    transition:background .2s;margin-top:20px;
}
.btn-main:hover{background:var(--red-d);}

.msg-error{background:#1a0505;border:1px solid var(--red);color:#ff8080;padding:12px 14px;border-radius:8px;font-size:13px;margin-bottom:16px;}
.msg-ok{background:#0a1a0a;border:1px solid #2a9d5c;color:#7dde9a;padding:12px 14px;border-radius:8px;font-size:13px;margin-bottom:16px;}

.link-sm{font-size:13px;color:var(--gray);text-align:center;margin-top:16px;}
.link-sm a{color:var(--red);font-weight:600;}
</style>
</head>
<body>
<div class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">BYB<span>Protein</span></a>
        <a href="carrito.php" style="font-size:14px;color:var(--gray);">🛒 Carrito (<?= $cartCount ?>)</a>
    </div>
</div>

<div class="auth-wrap">
<div class="auth-box">

<?php if ($mode === 'login' || $mode === 'register'): ?>
    <div class="auth-tabs">
        <a href="login.php?m=login" class="auth-tab <?= $mode==='login'?'active':'' ?>">Ingresar</a>
        <a href="login.php?m=register" class="auth-tab <?= $mode==='register'?'active':'' ?>">Registrarse</a>
    </div>
<?php endif; ?>

<?php if ($error): ?><div class="msg-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="msg-ok">✅ <?= $success ?></div><?php endif; ?>

<?php if ($mode === 'login'): ?>
    <div class="auth-title">Bienvenido</div>
    <div class="auth-sub">Ingresá a tu cuenta para ver tus pedidos</div>
    <form method="POST">
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" placeholder="tu@email.com" required value="<?= htmlspecialchars($_POST['email']??'') ?>">
        </div>
        <div class="field">
            <label>Contraseña (6 dígitos)</label>
            <div class="pin-wrap" id="pinWrap">
                <?php for($i=0;$i<6;$i++): ?>
                <input type="number" class="pin-box" maxlength="1" min="0" max="9" inputmode="numeric">
                <?php endfor; ?>
            </div>
            <input type="hidden" name="password" id="pinValue">
        </div>
        <button type="submit" class="btn-main">Ingresar →</button>
    </form>
    <div class="link-sm" style="margin-top:12px;"><a href="login.php?m=forgot">¿Olvidaste tu contraseña?</a></div>

<?php elseif ($mode === 'register'): ?>
    <div class="auth-title">Crear Cuenta</div>
    <div class="auth-sub">Tu contraseña son 6 dígitos numéricos que recordarás fácilmente</div>
    <form method="POST">
        <div class="field">
            <label>Nombre completo</label>
            <input type="text" name="nombre" placeholder="Juan Pérez" required value="<?= htmlspecialchars($_POST['nombre']??'') ?>">
        </div>
        <div class="field">
            <label>Email (Gmail u otro)</label>
            <input type="email" name="email" placeholder="tu@gmail.com" required value="<?= htmlspecialchars($_POST['email']??'') ?>">
        </div>
        <div class="field">
            <label>Teléfono (opcional)</label>
            <input type="tel" name="telefono" placeholder="+54 9 11 1234-5678" value="<?= htmlspecialchars($_POST['telefono']??'') ?>">
        </div>
        <div class="field">
            <label>Contraseña — Elegí 6 dígitos</label>
            <div class="pin-wrap" id="pinWrap">
                <?php for($i=0;$i<6;$i++): ?>
                <input type="number" class="pin-box" maxlength="1" min="0" max="9" inputmode="numeric">
                <?php endfor; ?>
            </div>
            <input type="hidden" name="password" id="pinValue">
            <div style="font-size:11px;color:var(--gray);margin-top:8px;text-align:center;">Ejemplo: 1 2 3 4 5 6 · Solo números</div>
        </div>
        <button type="submit" class="btn-main">Crear cuenta →</button>
    </form>

<?php elseif ($mode === 'forgot'): ?>
    <div class="auth-title">Recuperar</div>
    <div class="auth-sub">Ingresá tu email y te enviamos un enlace para restablecer tu contraseña</div>
    <?php if (!$success): ?>
    <form method="POST">
        <div class="field">
            <label>Tu email (Gmail u otro)</label>
            <input type="email" name="email" placeholder="tu@gmail.com" required>
        </div>
        <button type="submit" class="btn-main">Enviar enlace →</button>
    </form>
    <?php endif; ?>
    <div class="link-sm"><a href="login.php">← Volver al login</a></div>

<?php elseif ($mode === 'reset'): ?>
    <div class="auth-title">Nueva contraseña</div>
    <div class="auth-sub">Elegí tus nuevos 6 dígitos</div>
    <?php if (!$success): ?>
    <form method="POST">
        <div class="field">
            <label>Nueva contraseña — 6 dígitos</label>
            <div class="pin-wrap" id="pinWrap">
                <?php for($i=0;$i<6;$i++): ?>
                <input type="number" class="pin-box" maxlength="1" min="0" max="9" inputmode="numeric">
                <?php endfor; ?>
            </div>
            <input type="hidden" name="password" id="pinValue">
        </div>
        <button type="submit" class="btn-main">Guardar contraseña →</button>
    </form>
    <?php endif; ?>
<?php endif; ?>

</div>
</div>

<script>
// PIN boxes logic
const pinWrap = document.getElementById('pinWrap');
const pinValue = document.getElementById('pinValue');
if (pinWrap) {
    const boxes = pinWrap.querySelectorAll('.pin-box');
    boxes.forEach((box, i) => {
        box.addEventListener('input', e => {
            const v = e.target.value.replace(/\D/g,'').slice(-1);
            e.target.value = v;
            if (v && i < boxes.length - 1) boxes[i+1].focus();
            updatePin();
        });
        box.addEventListener('keydown', e => {
            if (e.key === 'Backspace' && !box.value && i > 0) { boxes[i-1].focus(); boxes[i-1].value=''; updatePin(); }
            if (e.key === 'ArrowLeft' && i > 0) boxes[i-1].focus();
            if (e.key === 'ArrowRight' && i < boxes.length-1) boxes[i+1].focus();
        });
        box.addEventListener('paste', e => {
            e.preventDefault();
            const text = (e.clipboardData||window.clipboardData).getData('text').replace(/\D/g,'').slice(0,6);
            text.split('').forEach((c,j) => { if(boxes[j]) boxes[j].value = c; });
            updatePin();
            boxes[Math.min(text.length, boxes.length-1)].focus();
        });
    });
    function updatePin() {
        pinValue.value = Array.from(boxes).map(b=>b.value).join('');
    }
    // Auto-focus first box
    boxes[0].focus();
}
</script>
</body>
</html>
