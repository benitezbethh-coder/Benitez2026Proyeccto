<?php
// ============================================================
// ADMIN PANEL — Proteger con usuario/contraseña
// ============================================================
session_start();
require_once 'config.php';

define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'byb2024'); // ← Cambiá esto

// Login
if (isset($_POST['login'])) {
    if ($_POST['user'] === ADMIN_USER && $_POST['pass'] === ADMIN_PASS) {
        $_SESSION['admin'] = true;
    } else {
        $loginError = 'Credenciales incorrectas.';
    }
}
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}
if (!isset($_SESSION['admin'])) { showLogin($loginError ?? null); exit; }

$pdo = getDB();

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_product'])) {
        $data = [
            $_POST['categoria_id'] ?: null,
            $_POST['nombre'],
            strtolower(preg_replace('/[^a-z0-9]+/i','-', $_POST['nombre'])) . '-' . time(),
            $_POST['descripcion'],
            $_POST['precio'],
            $_POST['precio_oferta'] ?: null,
            $_POST['stock'],
            $_POST['imagen'] ?: null,
            isset($_POST['destacado']) ? 1 : 0,
            isset($_POST['activo']) ? 1 : 0,
        ];
        if (!empty($_POST['id'])) {
            array_push($data, $_POST['id']);
            $pdo->prepare("UPDATE productos SET categoria_id=?,nombre=?,slug=?,descripcion=?,precio=?,precio_oferta=?,stock=?,imagen=?,destacado=?,activo=? WHERE id=?")->execute($data);
            $msg = '✅ Producto actualizado.';
        } else {
            $pdo->prepare("INSERT INTO productos (categoria_id,nombre,slug,descripcion,precio,precio_oferta,stock,imagen,destacado,activo) VALUES (?,?,?,?,?,?,?,?,?,?)")->execute($data);
            $msg = '✅ Producto creado.';
        }
    }
    if (isset($_POST['delete_product'])) {
        $pdo->prepare("DELETE FROM productos WHERE id=?")->execute([$_POST['id']]);
        $msg = '🗑️ Producto eliminado.';
    }
    if (isset($_POST['update_status'])) {
        $pdo->prepare("UPDATE pedidos SET estado=? WHERE id=?")->execute([$_POST['estado'], $_POST['pedido_id']]);
        $msg = '✅ Estado actualizado.';
    }
}

// Edit product?
$editProduct = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editProduct = $stmt->fetch();
}

$section = $_GET['s'] ?? 'dashboard';

// ── Data queries ──
$totalProductos = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
$totalPedidos   = $pdo->query("SELECT COUNT(*) FROM pedidos")->fetchColumn();
$totalVentas    = $pdo->query("SELECT COALESCE(SUM(total),0) FROM pedidos WHERE estado != 'cancelado'")->fetchColumn();
$pendientes     = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado='pendiente'")->fetchColumn();

function showLogin($err) { ?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Admin — BYBProtein</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@900&family=Barlow:wght@400;600&display=swap" rel="stylesheet">
<style>*{box-sizing:border-box;margin:0;padding:0}body{background:#0a0a0a;color:#f0f0f0;font-family:'Barlow',sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;}
.box{background:#111;border:1.5px solid #2a2a2a;border-radius:12px;padding:40px;width:360px;}
.logo{font-family:'Barlow Condensed',sans-serif;font-size:2rem;font-weight:900;text-transform:uppercase;letter-spacing:2px;text-align:center;margin-bottom:8px;}
.logo span{color:#e63946;}.sub{text-align:center;color:#888;font-size:13px;margin-bottom:28px;}
input{width:100%;background:#1a1a1a;border:1.5px solid #2a2a2a;color:#f0f0f0;padding:12px 14px;border-radius:8px;font-size:14px;margin-bottom:12px;font-family:'Barlow',sans-serif;outline:none;}
input:focus{border-color:#e63946;}
button{width:100%;background:#e63946;color:#fff;border:none;padding:13px;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;font-family:'Barlow',sans-serif;text-transform:uppercase;letter-spacing:1px;}
.err{background:#1a0505;border:1px solid #e63946;color:#ff8080;padding:10px 14px;border-radius:6px;font-size:13px;margin-bottom:16px;}
</style></head><body>
<div class="box">
    <div class="logo">BYB<span>Protein</span></div>
    <div class="sub">Panel de Administración</div>
    <?php if ($err): ?><div class="err"><?= $err ?></div><?php endif; ?>
    <form method="POST">
        <input type="text" name="user" placeholder="Usuario" required>
        <input type="password" name="pass" placeholder="Contraseña" required>
        <button type="submit" name="login">Ingresar →</button>
    </form>
</div></body></html>
<?php } ?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin — BYBProtein</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800;900&family=Barlow:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--black:#0a0a0a;--dark:#111;--dark2:#1a1a1a;--border:#2a2a2a;--red:#e63946;--white:#f0f0f0;--gray:#888}
body{background:var(--black);color:var(--white);font-family:'Barlow',sans-serif;display:flex;min-height:100vh;}
a{color:inherit;text-decoration:none;}
.sidebar{width:220px;background:var(--dark);border-right:1px solid var(--border);display:flex;flex-direction:column;flex-shrink:0;position:sticky;top:0;height:100vh;overflow-y:auto;}
.sidebar-logo{padding:20px;font-family:'Barlow Condensed',sans-serif;font-size:1.5rem;font-weight:900;text-transform:uppercase;letter-spacing:2px;border-bottom:1px solid var(--border);}
.sidebar-logo span{color:var(--red);}
.sidebar-nav{padding:12px 0;flex:1;}
.nav-item{display:flex;align-items:center;gap:10px;padding:11px 20px;font-size:14px;font-weight:600;color:var(--gray);transition:color .2s,background .2s;cursor:pointer;}
.nav-item:hover,.nav-item.active{color:var(--white);background:rgba(230,57,70,.1);border-right:3px solid var(--red);}
.sidebar-footer{padding:16px 20px;border-top:1px solid var(--border);}
.main{flex:1;padding:28px;overflow-x:auto;}
.page-title{font-family:'Barlow Condensed',sans-serif;font-size:2rem;font-weight:900;text-transform:uppercase;letter-spacing:1px;margin-bottom:24px;}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:28px;}
.card{background:var(--dark);border:1.5px solid var(--border);border-radius:10px;padding:20px;}
.card-val{font-family:'Barlow Condensed',sans-serif;font-size:2.2rem;font-weight:900;line-height:1;margin-bottom:4px;}
.card-label{font-size:12px;color:var(--gray);text-transform:uppercase;letter-spacing:.5px;}
.table{width:100%;border-collapse:collapse;font-size:14px;}
.table th{text-align:left;padding:10px 14px;font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--gray);border-bottom:1px solid var(--border);}
.table td{padding:11px 14px;border-bottom:1px solid #1a1a1a;vertical-align:middle;}
.table tr:hover td{background:rgba(255,255,255,.02);}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;text-transform:uppercase;}
.badge-pendiente{background:#1a1200;color:#f4a261;border:1px solid #f4a261;}
.badge-confirmado{background:#0a1a0a;color:#2a9d5c;border:1px solid #2a9d5c;}
.badge-enviado{background:#0a0a1a;color:#4895ef;border:1px solid #4895ef;}
.badge-entregado{background:#0a1a0a;color:#2a9d5c;border:1px solid #2a9d5c;}
.badge-cancelado{background:#1a0505;color:#e63946;border:1px solid #e63946;}
.btn{display:inline-block;padding:7px 16px;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;border:none;font-family:'Barlow',sans-serif;text-transform:uppercase;letter-spacing:.5px;}
.btn-red{background:var(--red);color:#fff;}
.btn-ghost{background:transparent;color:var(--gray);border:1px solid var(--border);}
.btn-ghost:hover{color:var(--white);border-color:var(--white);}
input,select,textarea{background:var(--dark2);border:1.5px solid var(--border);color:var(--white);padding:10px 14px;border-radius:8px;font-size:14px;font-family:'Barlow',sans-serif;width:100%;outline:none;margin-bottom:14px;}
input:focus,select:focus,textarea:focus{border-color:var(--red);}
label{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray);margin-bottom:5px;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.msg{padding:12px 16px;border-radius:8px;margin-bottom:20px;font-weight:600;font-size:14px;background:#0a1a0a;border:1px solid #2a9d5c;color:#2a9d5c;}
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-logo">BYB<span>Admin</span></div>
    <nav class="sidebar-nav">
        <a href="admin.php?s=dashboard" class="nav-item <?= $section==='dashboard'?'active':'' ?>">📊 Dashboard</a>
        <a href="admin.php?s=products" class="nav-item <?= $section==='products'?'active':'' ?>">📦 Productos</a>
        <a href="admin.php?s=new_product" class="nav-item <?= $section==='new_product'?'active':'' ?>">➕ Nuevo Producto</a>
        <a href="admin.php?s=orders" class="nav-item <?= $section==='orders'?'active':'' ?>">🛒 Pedidos <?php if($pendientes>0): ?><span style="background:var(--red);color:#fff;border-radius:20px;padding:1px 7px;font-size:11px;"><?= $pendientes ?></span><?php endif; ?></a>
        <a href="index.php" class="nav-item" target="_blank">🌐 Ver Tienda</a>
    </nav>
    <div class="sidebar-footer">
        <a href="admin.php?logout=1" style="color:var(--gray);font-size:13px;">← Cerrar sesión</a>
    </div>
</div>

<div class="main">
<?php if (isset($msg)): ?>
    <div class="msg"><?= $msg ?></div>
<?php endif; ?>

<?php if ($section === 'dashboard'): ?>
    <div class="page-title">📊 Dashboard</div>
    <div class="cards">
        <div class="card"><div class="card-val"><?= $totalProductos ?></div><div class="card-label">Productos</div></div>
        <div class="card"><div class="card-val"><?= $totalPedidos ?></div><div class="card-label">Pedidos</div></div>
        <div class="card"><div class="card-val" style="color:var(--red);">$<?= number_format($totalVentas,0,',','.') ?></div><div class="card-label">Ventas totales</div></div>
        <div class="card"><div class="card-val" style="color:#f4a261;"><?= $pendientes ?></div><div class="card-label">Pendientes</div></div>
    </div>

    <div style="background:var(--dark);border:1.5px solid var(--border);border-radius:10px;padding:20px;">
        <div style="font-family:'Barlow Condensed',sans-serif;font-size:1.2rem;font-weight:800;margin-bottom:16px;">Últimos pedidos</div>
        <?php $recientes = $pdo->query("SELECT * FROM pedidos ORDER BY created_at DESC LIMIT 5")->fetchAll(); ?>
        <table class="table">
            <tr><th>Número</th><th>Cliente</th><th>Total</th><th>Estado</th><th>Fecha</th></tr>
            <?php foreach ($recientes as $r): ?>
            <tr>
                <td><strong><?= $r['numero_pedido'] ?></strong></td>
                <td><?= htmlspecialchars($r['nombre']) ?></td>
                <td style="font-family:'Barlow Condensed',sans-serif;font-size:1.1rem;font-weight:800;">$<?= number_format($r['total'],0,',','.') ?></td>
                <td><span class="badge badge-<?= $r['estado'] ?>"><?= $r['estado'] ?></span></td>
                <td style="color:var(--gray);font-size:13px;"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

<?php elseif ($section === 'products'): ?>
    <div class="page-title">📦 Productos</div>
    <div style="margin-bottom:16px;"><a href="admin.php?s=new_product" class="btn btn-red">+ Nuevo Producto</a></div>
    <div style="background:var(--dark);border:1.5px solid var(--border);border-radius:10px;overflow:hidden;">
        <table class="table">
            <tr><th>ID</th><th>Nombre</th><th>Precio</th><th>Stock</th><th>Estado</th><th>Acciones</th></tr>
            <?php $prods = $pdo->query("SELECT p.*,c.nombre AS cat FROM productos p LEFT JOIN categorias c ON p.categoria_id=c.id ORDER BY p.id DESC")->fetchAll();
            foreach ($prods as $p): ?>
            <tr>
                <td style="color:var(--gray);">#<?= $p['id'] ?></td>
                <td>
                    <div style="font-weight:600;"><?= htmlspecialchars($p['nombre']) ?></div>
                    <div style="font-size:12px;color:var(--gray);"><?= htmlspecialchars($p['cat'] ?? '') ?></div>
                </td>
                <td style="font-family:'Barlow Condensed',sans-serif;font-size:1.1rem;font-weight:800;">
                    $<?= number_format($p['precio'],0,',','.') ?>
                    <?php if ($p['precio_oferta']): ?><br><span style="color:var(--red);font-size:.9rem;">$<?= number_format($p['precio_oferta'],0,',','.') ?></span><?php endif; ?>
                </td>
                <td><?= $p['stock'] > 0 ? '<span style="color:#2a9d5c;">'.$p['stock'].'</span>' : '<span style="color:var(--red);">0</span>' ?></td>
                <td>
                    <?= $p['activo'] ? '<span class="badge badge-confirmado">Activo</span>' : '<span class="badge badge-cancelado">Inactivo</span>' ?>
                    <?= $p['destacado'] ? '<span class="badge" style="background:#1a1200;color:#f4a261;border:1px solid #f4a261;">⭐Top</span>' : '' ?>
                </td>
                <td>
                    <a href="admin.php?s=new_product&edit=<?= $p['id'] ?>" class="btn btn-ghost">Editar</a>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar?')">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button type="submit" name="delete_product" class="btn" style="background:#1a0505;color:var(--red);border:1px solid var(--red);">🗑️</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

<?php elseif ($section === 'new_product'): ?>
    <div class="page-title"><?= $editProduct ? '✏️ Editar Producto' : '➕ Nuevo Producto' ?></div>
    <?php $cats = $pdo->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll(); ?>
    <div style="background:var(--dark);border:1.5px solid var(--border);border-radius:12px;padding:28px;max-width:800px;">
        <form method="POST">
            <?php if ($editProduct): ?><input type="hidden" name="id" value="<?= $editProduct['id'] ?>"><?php endif; ?>
            <div class="form-grid">
                <div>
                    <label>Nombre del producto *</label>
                    <input type="text" name="nombre" value="<?= htmlspecialchars($editProduct['nombre'] ?? '') ?>" required>
                </div>
                <div>
                    <label>Categoría</label>
                    <select name="categoria_id">
                        <option value="">-- Sin categoría --</option>
                        <?php foreach ($cats as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($editProduct['categoria_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Precio *</label>
                    <input type="number" name="precio" step="0.01" value="<?= $editProduct['precio'] ?? '' ?>" required>
                </div>
                <div>
                    <label>Precio oferta (opcional)</label>
                    <input type="number" name="precio_oferta" step="0.01" value="<?= $editProduct['precio_oferta'] ?? '' ?>">
                </div>
                <div>
                    <label>Stock</label>
                    <input type="number" name="stock" value="<?= $editProduct['stock'] ?? 0 ?>">
                </div>
                <div>
                    <label>URL Imagen (opcional)</label>
                    <input type="text" name="imagen" value="<?= htmlspecialchars($editProduct['imagen'] ?? '') ?>">
                </div>
            </div>
            <div>
                <label>Descripción</label>
                <textarea name="descripcion" rows="4"><?= htmlspecialchars($editProduct['descripcion'] ?? '') ?></textarea>
            </div>
            <div style="display:flex;gap:20px;margin-bottom:20px;">
                <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:14px;cursor:pointer;">
                    <input type="checkbox" name="destacado" style="width:auto;margin:0;" <?= ($editProduct['destacado'] ?? 0) ? 'checked' : '' ?>>
                    ⭐ Producto destacado
                </label>
                <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:14px;cursor:pointer;">
                    <input type="checkbox" name="activo" style="width:auto;margin:0;" <?= ($editProduct['activo'] ?? 1) ? 'checked' : '' ?>>
                    ✅ Activo (visible en tienda)
                </label>
            </div>
            <button type="submit" name="save_product" class="btn btn-red" style="padding:12px 32px;font-size:14px;">
                <?= $editProduct ? '💾 Guardar cambios' : '➕ Crear producto' ?>
            </button>
            <a href="admin.php?s=products" style="margin-left:12px;color:var(--gray);font-size:14px;">Cancelar</a>
        </form>
    </div>

<?php elseif ($section === 'orders'): ?>
    <div class="page-title">🛒 Pedidos</div>
    <div style="background:var(--dark);border:1.5px solid var(--border);border-radius:10px;overflow:hidden;">
        <table class="table">
            <tr><th>Número</th><th>Cliente</th><th>Total</th><th>Estado</th><th>Fecha</th><th>Acción</th></tr>
            <?php $pedidos = $pdo->query("SELECT * FROM pedidos ORDER BY created_at DESC")->fetchAll();
            foreach ($pedidos as $ped): ?>
            <tr>
                <td><strong><?= $ped['numero_pedido'] ?></strong></td>
                <td>
                    <div style="font-weight:600;"><?= htmlspecialchars($ped['nombre']) ?></div>
                    <div style="font-size:12px;color:var(--gray);"><?= htmlspecialchars($ped['email']) ?></div>
                    <?php if ($ped['telefono']): ?><div style="font-size:12px;color:var(--gray);"><?= htmlspecialchars($ped['telefono']) ?></div><?php endif; ?>
                </td>
                <td style="font-family:'Barlow Condensed',sans-serif;font-size:1.2rem;font-weight:900;color:var(--red);">$<?= number_format($ped['total'],0,',','.') ?></td>
                <td><span class="badge badge-<?= $ped['estado'] ?>"><?= $ped['estado'] ?></span></td>
                <td style="color:var(--gray);font-size:13px;"><?= date('d/m/Y H:i', strtotime($ped['created_at'])) ?></td>
                <td>
                    <form method="POST" style="display:flex;gap:6px;align-items:center;">
                        <input type="hidden" name="pedido_id" value="<?= $ped['id'] ?>">
                        <select name="estado" style="padding:6px 10px;font-size:12px;margin:0;width:auto;">
                            <?php foreach (['pendiente','confirmado','enviado','entregado','cancelado'] as $st): ?>
                            <option value="<?= $st ?>" <?= $ped['estado']===$st?'selected':''?>><?= ucfirst($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-red" style="padding:6px 12px;font-size:11px;">OK</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php endif; ?>
</div>
</body></html>
