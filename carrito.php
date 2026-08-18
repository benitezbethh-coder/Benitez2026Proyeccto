<?php
$pageTitle = 'Mi Carrito';
require_once 'header.php';

$items = getCartItems();
$total = getCartTotal();
?>

<div class="main">
    <div class="section-title">🛒 Mi Carrito</div>

    <?php if (empty($items)): ?>
    <div style="text-align:center;padding:80px 20px;background:var(--dark);border:1.5px solid var(--border);border-radius:12px;">
        <div style="font-size:5rem;margin-bottom:16px;">🛒</div>
        <h2 style="font-family:'Barlow Condensed',sans-serif;font-size:1.8rem;margin-bottom:8px;">Tu carrito está vacío</h2>
        <p style="color:var(--gray);margin-bottom:24px;">¡Agregá productos y empezá a armar tu pedido!</p>
        <a href="index.php" style="display:inline-block;background:var(--red);color:#fff;padding:12px 28px;border-radius:8px;font-weight:700;font-size:15px;">
            Ver productos
        </a>
    </div>

    <?php else: ?>
    <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;">

        <!-- Items -->
        <div style="background:var(--dark);border:1.5px solid var(--border);border-radius:12px;overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-size:13px;color:var(--gray);text-transform:uppercase;letter-spacing:.5px;font-weight:700;">
                <?= count($items) ?> producto<?= count($items) > 1 ? 's' : '' ?>
            </div>
            <?php foreach ($items as $item): ?>
            <div id="item-<?= $item['id'] ?>" style="display:flex;align-items:center;gap:16px;padding:16px 20px;border-bottom:1px solid var(--border);">
                <div style="width:70px;height:70px;background:var(--dark2);border:1px solid var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:2.2rem;flex-shrink:0;">
                    <?= $item['imagen'] ? '<img src="'.htmlspecialchars($item['imagen']).'" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">' : '📦' ?>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;font-size:15px;margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        <?= htmlspecialchars($item['nombre']) ?>
                    </div>
                    <div style="font-family:'Barlow Condensed',sans-serif;font-size:1.3rem;font-weight:800;color:var(--red);">
                        <?= formatPrice($item['precio']) ?>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
                    <span style="font-size:14px;color:var(--gray);">x<?= $item['cantidad'] ?></span>
                    <div style="font-family:'Barlow Condensed',sans-serif;font-size:1.3rem;font-weight:800;white-space:nowrap;">
                        <?= formatPrice($item['precio'] * $item['cantidad']) ?>
                    </div>
                    <button onclick="removeItem(<?= $item['id'] ?>)" style="background:none;border:none;color:#666;cursor:pointer;font-size:18px;padding:4px;" title="Eliminar">🗑️</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Summary -->
        <div style="background:var(--dark);border:1.5px solid var(--border);border-radius:12px;padding:24px;position:sticky;top:90px;">
            <div style="font-family:'Barlow Condensed',sans-serif;font-size:1.3rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;margin-bottom:20px;">
                Resumen del pedido
            </div>

            <div style="display:flex;flex-direction:column;gap:12px;margin-bottom:20px;">
                <?php foreach ($items as $item): ?>
                <div style="display:flex;justify-content:space-between;font-size:14px;color:var(--gray);">
                    <span><?= htmlspecialchars(mb_substr($item['nombre'], 0, 30)) ?>... x<?= $item['cantidad'] ?></span>
                    <span><?= formatPrice($item['precio'] * $item['cantidad']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="border-top:1px solid var(--border);padding-top:16px;margin-bottom:20px;">
                <div style="display:flex;justify-content:space-between;font-size:14px;color:var(--gray);margin-bottom:8px;">
                    <span>Subtotal</span><span><?= formatPrice($total) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:14px;color:var(--gray);margin-bottom:16px;">
                    <span>Envío</span><span style="color:#2a9d5c;">A calcular</span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:baseline;" id="total-display">
                    <span style="font-weight:700;font-size:15px;">TOTAL</span>
                    <span style="font-family:'Barlow Condensed',sans-serif;font-size:2rem;font-weight:900;color:var(--red);"><?= formatPrice($total) ?></span>
                </div>
            </div>

            <a href="checkout.php" style="display:block;background:var(--red);color:#fff;padding:15px;border-radius:10px;font-size:15px;font-weight:700;text-align:center;text-transform:uppercase;letter-spacing:1px;transition:background .2s;"
               onmouseover="this.style.background='#c1121f'" onmouseout="this.style.background='#e63946'">
                Finalizar compra →
            </a>
            <a href="index.php" style="display:block;text-align:center;margin-top:12px;color:var(--gray);font-size:14px;"
               onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#888'">← Seguir comprando</a>

            <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);display:flex;gap:8px;justify-content:center;">
                <span style="font-size:11px;color:var(--gray);">💳 Pagos seguros</span>
                <span style="font-size:11px;color:var(--gray);">·</span>
                <span style="font-size:11px;color:var(--gray);">🔒 SSL</span>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function removeItem(carritoId) {
    const formData = new FormData();
    formData.append('action', 'remove');
    formData.append('carrito_id', carritoId);
    fetch('cart.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            document.getElementById('item-' + carritoId)?.remove();
            document.getElementById('cart-count').textContent = data.count;
            if (data.count === 0) location.reload();
            showToast('🗑️ Producto eliminado');
        });
}
</script>

<?php require_once 'footer.php'; ?>
