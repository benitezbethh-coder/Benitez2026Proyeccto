<?php
$pageTitle = isset($_GET['cat']) ? '' : 'Suplementos & Gym';
require_once 'header.php';

$pdo = getDB();
$q   = trim($_GET['q'] ?? '');
$cat = trim($_GET['cat'] ?? '');

// Resolve category
$catData = null;
if ($cat) {
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE slug = ?");
    $stmt->execute([$cat]);
    $catData = $stmt->fetch();
}

// Build query
$where = ["p.activo = 1"];
$params = [];
if ($q) {
    $where[] = "(p.nombre LIKE ? OR p.descripcion LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%";
}
if ($catData) {
    $where[] = "p.categoria_id = ?";
    $params[] = $catData['id'];
}
$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

$productos = $pdo->prepare("
    SELECT p.*, c.nombre AS cat_nombre, c.slug AS cat_slug
    FROM productos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    $whereSQL
    ORDER BY p.destacado DESC, p.created_at DESC
");
$productos->execute($params);
$productos = $productos->fetchAll();

// Emoji map for products without images
$emojiMap = [
    'proteinas' => '🥛',
    'creatinas' => '⚡',
    'pre-entreno' => '🔥',
    'vitaminas' => '💊',
    'accesorios' => '🏋️',
    'ropa' => '👕',
];
?>

<?php if (!$q && !$cat): ?>
<!-- ── HERO BANNER ── -->
<div style="
    background: linear-gradient(135deg, #0a0a0a 0%, #1a0505 50%, #0a0a0a 100%);
    border-bottom: 2px solid #2a2a2a;
    padding: 0 20px;
    overflow: hidden;
    position: relative;
">
    <div style="max-width:1280px; margin:0 auto; display:flex; align-items:center; justify-content:space-between; min-height:300px; gap:20px; position:relative; z-index:2;">
        <div style="max-width:560px;">
            <div style="color:var(--red);font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:3px;margin-bottom:10px;">🔥 Suplementos Premium</div>
            <h1 style="font-family:'Barlow Condensed',sans-serif;font-size:clamp(2.4rem,5vw,4rem);font-weight:900;line-height:1;text-transform:uppercase;letter-spacing:2px;margin-bottom:16px;">
                ENTRENÁS FUERTE,<br><span style="color:var(--red);">RESULTADOS REALES</span>
            </h1>
            <p style="color:#aaa;font-size:1rem;margin-bottom:24px;max-width:420px;">
                Proteínas, creatinas, pre-entreno y accesorios de gym. Todo lo que necesitás para alcanzar tus objetivos.
            </p>
            <a href="#productos" style="
                display:inline-block;
                background:var(--red);
                color:#fff;
                padding:14px 32px;
                border-radius:8px;
                font-weight:700;
                font-size:15px;
                text-transform:uppercase;
                letter-spacing:1px;
                transition: background .2s, transform .1s;
            " onmouseover="this.style.background='#c1121f'" onmouseout="this.style.background='#e63946'">
                Ver productos →
            </a>
        </div>
        <div style="font-size:clamp(6rem,15vw,11rem);opacity:.15;position:absolute;right:0;top:50%;transform:translateY(-50%);user-select:none;pointer-events:none;">
            💪
        </div>
    </div>
</div>

<!-- ── CATEGORIES ROW ── -->
<div style="background:var(--dark2);border-bottom:1px solid var(--border);padding:20px;">
    <div style="max-width:1280px;margin:0 auto;">
        <div style="display:flex;gap:12px;overflow-x:auto;padding-bottom:4px;">
            <?php foreach ($cats as $c): ?>
            <a href="index.php?cat=<?= $c['slug'] ?>" style="
                flex-shrink:0;
                background:var(--dark);
                border:1.5px solid var(--border);
                border-radius:10px;
                padding:14px 20px;
                text-align:center;
                min-width:110px;
                transition: border-color .2s, transform .2s;
                display:flex; flex-direction:column; align-items:center; gap:6px;
            "
            onmouseover="this.style.borderColor='#e63946';this.style.transform='translateY(-3px)'"
            onmouseout="this.style.borderColor='#2a2a2a';this.style.transform='translateY(0)'">
                <span style="font-size:2rem;"><?= $c['icono'] ?></span>
                <span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#ccc;"><?= htmlspecialchars($c['nombre']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ── DESTAC PRODUCTS ── -->
<?php
$destacados = array_filter($productos, fn($p) => $p['destacado']);
if ($destacados):
?>
<div class="main" id="productos">
    <div class="section-title">⭐ Productos Destacados</div>
    <div class="products-grid">
        <?php foreach ($destacados as $p): ?>
            <?php include 'partials/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ── ALL PRODUCTS ── -->
<div class="main">
    <div class="section-title">🛍️ Todos los Productos</div>
    <?php if (empty($productos)): ?>
        <p style="color:var(--gray);text-align:center;padding:40px">No hay productos disponibles aún. <a href="install.php" style="color:var(--red)">Instalar datos de ejemplo</a></p>
    <?php else: ?>
    <div class="products-grid">
        <?php foreach ($productos as $p): ?>
            <?php include 'partials/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>

<!-- ── FILTERED VIEW ── -->
<div class="main">
    <?php if ($q): ?>
        <div class="section-title">🔍 Resultados para "<?= htmlspecialchars($q) ?>"</div>
    <?php elseif ($catData): ?>
        <div class="section-title"><?= $catData['icono'] ?> <?= htmlspecialchars($catData['nombre']) ?></div>
    <?php endif; ?>

    <?php if (empty($productos)): ?>
        <div style="text-align:center;padding:60px 20px;color:var(--gray);">
            <div style="font-size:4rem;margin-bottom:16px;">😕</div>
            <p style="font-size:1.2rem;margin-bottom:20px;">No encontramos productos.</p>
            <a href="index.php" style="color:var(--red);font-weight:700;">← Volver al inicio</a>
        </div>
    <?php else: ?>
    <div class="products-grid">
        <?php foreach ($productos as $p): ?>
            <?php include 'partials/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<?php require_once 'footer.php'; ?>
