<?php
require_once 'config.php';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, c.nombre AS cat_nombre, c.slug AS cat_slug, c.icono AS cat_icono
    FROM productos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    WHERE p.id = ? AND p.activo = 1
");
$stmt->execute([$id]);
$p = $stmt->fetch();

if (!$p) {
    header('Location: index.php');
    exit;
}

$emojiMap = ['proteinas'=>'🥛','creatinas'=>'⚡','pre-entreno'=>'🔥','vitaminas'=>'💊','accesorios'=>'🏋️','ropa'=>'👕'];
$emoji = $emojiMap[$p['cat_slug'] ?? ''] ?? '📦';
$hasOferta = $p['precio_oferta'] && $p['precio_oferta'] < $p['precio'];
$displayPrice = $hasOferta ? $p['precio_oferta'] : $p['precio'];
$discount = $hasOferta ? round((1 - $p['precio_oferta'] / $p['precio']) * 100) : 0;

// Related products
$related = $pdo->prepare("SELECT p.*, c.slug AS cat_slug FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.categoria_id = ? AND p.id != ? AND p.activo = 1 LIMIT 4");
$related->execute([$p['categoria_id'], $p['id']]);
$related = $related->fetchAll();

$pageTitle = htmlspecialchars($p['nombre']);
require_once 'header.php';
?>

<div class="main">
    <!-- Breadcrumb -->
    <div style="font-size:13px;color:var(--gray);margin-bottom:24px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <a href="index.php" style="color:var(--gray);" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#888'">Inicio</a>
        <span>›</span>
        <a href="index.php?cat=<?= $p['cat_slug'] ?>" style="color:var(--gray);" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#888'"><?= htmlspecialchars($p['cat_nombre']) ?></a>
        <span>›</span>
        <span style="color:var(--light);"><?= htmlspecialchars($p['nombre']) ?></span>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:start;">

        <!-- Image -->
        <div style="
            background:var(--dark2);
            border:1.5px solid var(--border);
            border-radius:12px;
            aspect-ratio:1;
            display:flex;align-items:center;justify-content:center;
            font-size:10rem;
            position:relative;
            overflow:hidden;
        ">
            <?php if ($p['imagen']): ?>
                <img src="<?= htmlspecialchars($p['imagen']) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
                <?= $emoji ?>
            <?php endif; ?>
            <?php if ($hasOferta): ?>
                <div style="position:absolute;top:16px;left:16px;background:var(--red);color:#fff;font-size:14px;font-weight:700;padding:6px 14px;border-radius:6px;">-<?= $discount ?>% OFF</div>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div>
            <div style="font-size:13px;color:var(--red);text-transform:uppercase;letter-spacing:1px;font-weight:700;margin-bottom:8px;">
                <?= $p['cat_icono'] ?> <?= htmlspecialchars($p['cat_nombre']) ?>
            </div>
            <h1 style="font-family:'Barlow Condensed',sans-serif;font-size:2.2rem;font-weight:900;line-height:1.1;margin-bottom:16px;text-transform:uppercase;">
                <?= htmlspecialchars($p['nombre']) ?>
            </h1>

            <?php if ($p['destacado']): ?>
            <div style="display:inline-flex;align-items:center;gap:6px;background:#1a1200;border:1px solid var(--gold);color:var(--gold);font-size:12px;font-weight:700;padding:4px 12px;border-radius:20px;margin-bottom:16px;">
                ⭐ Producto Destacado
            </div>
            <?php endif; ?>

            <div style="margin-bottom:24px;">
                <?php if ($hasOferta): ?>
                    <div style="font-size:14px;color:var(--gray);text-decoration:line-through;margin-bottom:4px;"><?= formatPrice($p['precio']) ?></div>
                <?php endif; ?>
                <div style="font-family:'Barlow Condensed',sans-serif;font-size:3rem;font-weight:900;color:<?= $hasOferta ? 'var(--red)' : 'var(--white)' ?>;line-height:1;">
                    <?= formatPrice($displayPrice) ?>
                </div>
                <?php if ($hasOferta): ?>
                    <div style="font-size:13px;color:#2a9d5c;font-weight:600;margin-top:4px;">¡Ahorrás <?= formatPrice($p['precio'] - $p['precio_oferta']) ?>!</div>
                <?php endif; ?>
            </div>

            <div style="margin-bottom:24px;">
                <div style="font-size:13px;color:var(--gray);margin-bottom:6px;">Cantidad</div>
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="display:flex;align-items:center;border:1.5px solid var(--border);border-radius:8px;overflow:hidden;">
                        <button onclick="changeQty(-1)" style="background:var(--dark2);border:none;color:var(--white);width:40px;height:40px;font-size:18px;cursor:pointer;">−</button>
                        <span id="qty-display" style="width:44px;text-align:center;font-weight:700;font-size:16px;">1</span>
                        <button onclick="changeQty(1)" style="background:var(--dark2);border:none;color:var(--white);width:40px;height:40px;font-size:18px;cursor:pointer;">+</button>
                    </div>
                    <?php if ($p['stock'] <= 10 && $p['stock'] > 0): ?>
                        <span style="font-size:12px;color:var(--gold);">⚠️ Solo <?= $p['stock'] ?> disponibles</span>
                    <?php elseif ($p['stock'] > 0): ?>
                        <span style="font-size:12px;color:#2a9d5c;">✅ En stock</span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($p['stock'] > 0): ?>
            <button id="btn-add"
                onclick="addToCartQty(<?= $p['id'] ?>)"
                style="width:100%;background:var(--red);color:#fff;border:none;padding:16px;border-radius:10px;font-size:16px;font-weight:700;cursor:pointer;font-family:'Barlow',sans-serif;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;transition:background .2s;"
                onmouseover="this.style.background='#c1121f'" onmouseout="this.style.background='#e63946'">
                🛒 Agregar al carrito
            </button>
            <a href="carrito.php" style="display:block;width:100%;background:transparent;color:var(--white);border:1.5px solid var(--border);padding:14px;border-radius:10px;font-size:15px;font-weight:700;cursor:pointer;font-family:'Barlow',sans-serif;text-transform:uppercase;letter-spacing:1px;text-align:center;transition:border-color .2s;"
                onmouseover="this.style.borderColor='#e63946'" onmouseout="this.style.borderColor='#2a2a2a'">
                Ver carrito →
            </a>
            <?php else: ?>
            <div style="background:#1a0a0a;border:1.5px solid #444;padding:16px;border-radius:10px;text-align:center;color:var(--gray);">Sin stock disponible</div>
            <?php endif; ?>

            <!-- Trust badges -->
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:24px;">
                <?php foreach ([['🚚','Envío rápido'],['✅','Producto original'],['💳','Pago seguro']] as $b): ?>
                <div style="background:var(--dark2);border:1px solid var(--border);border-radius:8px;padding:10px;text-align:center;font-size:12px;color:var(--gray);">
                    <div style="font-size:1.4rem;"><?= $b[0] ?></div>
                    <?= $b[1] ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Description -->
    <?php if ($p['descripcion']): ?>
    <div style="margin-top:40px;background:var(--dark);border:1.5px solid var(--border);border-radius:12px;padding:28px;">
        <div class="section-title" style="font-size:1.4rem;">📋 Descripción</div>
        <p style="color:#ccc;line-height:1.8;font-size:15px;"><?= nl2br(htmlspecialchars($p['descripcion'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- Related -->
    <?php if ($related): ?>
    <div style="margin-top:48px;">
        <div class="section-title">🔗 Productos relacionados</div>
        <div class="products-grid">
            <?php foreach ($related as $p): ?>
                <?php include 'partials/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
let qty = 1;
function changeQty(d) {
    qty = Math.max(1, qty + d);
    document.getElementById('qty-display').textContent = qty;
}
function addToCartQty(id) {
    const btn = document.getElementById('btn-add');
    const formData = new FormData();
    formData.append('action', 'add');
    formData.append('producto_id', id);
    formData.append('cantidad', qty);
    fetch('cart.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            document.getElementById('cart-count').textContent = data.count;
            btn.style.background = '#2a9d5c';
            btn.textContent = `✓ ${qty} agregado${qty > 1 ? 's' : ''}`;
            setTimeout(() => {
                btn.style.background = '#e63946';
                btn.textContent = '🛒 Agregar al carrito';
            }, 2000);
            showToast('✅ Producto agregado al carrito');
        });
}
</script>

<?php require_once 'footer.php'; ?>
