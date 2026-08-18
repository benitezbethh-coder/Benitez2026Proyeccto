<?php
// Expects $p (product row with cat_slug)
$emoji = $emojiMap[$p['cat_slug'] ?? ''] ?? '📦';
$hasOferta = $p['precio_oferta'] && $p['precio_oferta'] < $p['precio'];
$displayPrice = $hasOferta ? $p['precio_oferta'] : $p['precio'];
$discount = $hasOferta ? round((1 - $p['precio_oferta'] / $p['precio']) * 100) : 0;
?>
<div class="product-card">
    <a href="producto.php?id=<?= $p['id'] ?>" class="product-img">
        <?php if ($p['imagen']): ?>
            <img src="<?= htmlspecialchars($p['imagen']) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>">
        <?php else: ?>
            <?= $emoji ?>
        <?php endif; ?>
        <?php if ($hasOferta): ?>
            <span class="badge-oferta">-<?= $discount ?>%</span>
        <?php endif; ?>
        <?php if ($p['destacado']): ?>
            <span class="badge-destacado">⭐ TOP</span>
        <?php endif; ?>
    </a>
    <div class="product-info">
        <div class="product-name">
            <a href="producto.php?id=<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></a>
        </div>
        <?php if (!empty($p['cat_nombre'])): ?>
            <div style="font-size:12px;color:var(--gray);"><?= htmlspecialchars($p['cat_nombre']) ?></div>
        <?php endif; ?>
        <div class="product-price">
            <?php if ($hasOferta): ?>
                <div class="price-oferta"><?= formatPrice($p['precio']) ?></div>
            <?php endif; ?>
            <div class="price-main <?= $hasOferta ? 'oferta' : '' ?>"><?= formatPrice($displayPrice) ?></div>
        </div>
        <?php if ($p['stock'] > 0): ?>
            <button class="btn-agregar" onclick="addToCart(<?= $p['id'] ?>, this)">🛒 Agregar al carrito</button>
        <?php else: ?>
            <button class="btn-agregar" disabled style="background:#333;cursor:not-allowed;">Sin stock</button>
        <?php endif; ?>
    </div>
</div>
