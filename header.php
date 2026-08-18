<?php
require_once __DIR__ . '/cart.php';
$cartCount = getCartCount();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' — ' . SITE_NAME : SITE_NAME . ' | Suplementos & Gym' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800;900&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --black:   #0a0a0a;
            --dark:    #111111;
            --dark2:   #1a1a1a;
            --border:  #2a2a2a;
            --red:     #e63946;
            --red-d:   #c1121f;
            --gold:    #f4a261;
            --white:   #f0f0f0;
            --gray:    #888;
            --light:   #e0e0e0;
            --radius:  10px;
            --shadow:  0 4px 24px rgba(0,0,0,0.5);
        }

        html { scroll-behavior: smooth; }

        body {
            background: var(--black);
            color: var(--white);
            font-family: 'Barlow', sans-serif;
            font-size: 15px;
            line-height: 1.6;
            min-height: 100vh;
        }

        a { color: inherit; text-decoration: none; }

        /* ── TOP BAR ── */
        .topbar {
            background: var(--red);
            text-align: center;
            padding: 7px 16px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: .5px;
        }

        /* ── HEADER ── */
        .header {
            background: var(--dark);
            border-bottom: 2px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow);
        }
        .header-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            gap: 20px;
            height: 70px;
        }
        .logo {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900;
            font-size: 2rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            line-height: 1;
            white-space: nowrap;
        }
        .logo span { color: var(--red); }

        .search-form {
            flex: 1;
            display: flex;
            max-width: 600px;
        }
        .search-form input {
            flex: 1;
            background: var(--dark2);
            border: 1.5px solid var(--border);
            border-right: none;
            color: var(--white);
            padding: 10px 16px;
            font-size: 14px;
            border-radius: var(--radius) 0 0 var(--radius);
            outline: none;
            font-family: 'Barlow', sans-serif;
            transition: border-color .2s;
        }
        .search-form input:focus { border-color: var(--red); }
        .search-form button {
            background: var(--red);
            color: #fff;
            border: none;
            padding: 0 20px;
            cursor: pointer;
            border-radius: 0 var(--radius) var(--radius) 0;
            font-size: 18px;
            transition: background .2s;
        }
        .search-form button:hover { background: var(--red-d); }

        .header-actions { display: flex; align-items: center; gap: 12px; margin-left: auto; }

        .cart-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--red);
            color: #fff;
            padding: 9px 18px;
            border-radius: var(--radius);
            font-weight: 700;
            font-size: 14px;
            transition: background .2s, transform .1s;
            white-space: nowrap;
        }
        .cart-btn:hover { background: var(--red-d); transform: translateY(-1px); }
        .cart-count {
            background: #fff;
            color: var(--red);
            border-radius: 50%;
            width: 22px; height: 22px;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 900;
        }

        /* ── NAV ── */
        .nav {
            background: var(--dark2);
            border-bottom: 1px solid var(--border);
        }
        .nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            gap: 4px;
            overflow-x: auto;
        }
        .nav-inner::-webkit-scrollbar { display: none; }
        .nav-link {
            padding: 12px 16px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .5px;
            white-space: nowrap;
            color: var(--gray);
            border-bottom: 3px solid transparent;
            transition: color .2s, border-color .2s;
        }
        .nav-link:hover, .nav-link.active {
            color: var(--white);
            border-bottom-color: var(--red);
        }

        /* ── MAIN ── */
        .main { max-width: 1280px; margin: 0 auto; padding: 24px 20px 60px; }

        /* ── PRODUCT CARDS ── */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 18px;
        }
        .product-card {
            background: var(--dark);
            border: 1.5px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            transition: transform .2s, border-color .2s, box-shadow .2s;
            display: flex;
            flex-direction: column;
        }
        .product-card:hover {
            transform: translateY(-4px);
            border-color: var(--red);
            box-shadow: 0 8px 32px rgba(230,57,70,.2);
        }
        .product-img {
            aspect-ratio: 1;
            background: var(--dark2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 5rem;
            border-bottom: 1px solid var(--border);
            position: relative;
            overflow: hidden;
        }
        .product-img img { width: 100%; height: 100%; object-fit: cover; }
        .badge-oferta {
            position: absolute;
            top: 10px; left: 10px;
            background: var(--red);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .badge-destacado {
            position: absolute;
            top: 10px; right: 10px;
            background: var(--gold);
            color: #000;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 4px;
        }
        .product-info { padding: 14px; flex: 1; display: flex; flex-direction: column; gap: 6px; }
        .product-name {
            font-size: 14px;
            font-weight: 600;
            line-height: 1.4;
            color: var(--light);
        }
        .product-name a:hover { color: var(--red); }
        .product-price { margin-top: auto; }
        .price-oferta { font-size: 11px; color: var(--gray); text-decoration: line-through; }
        .price-main {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--white);
            line-height: 1;
        }
        .price-main.oferta { color: var(--red); }
        .btn-agregar {
            display: block;
            width: 100%;
            margin-top: 10px;
            background: var(--red);
            color: #fff;
            border: none;
            padding: 10px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Barlow', sans-serif;
            text-transform: uppercase;
            letter-spacing: .5px;
            transition: background .2s;
        }
        .btn-agregar:hover { background: var(--red-d); }
        .btn-agregar.added { background: #2a9d5c; }

        /* ── SECTION TITLE ── */
        .section-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 2rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .section-title::after {
            content: '';
            flex: 1;
            height: 2px;
            background: linear-gradient(to right, var(--red), transparent);
        }

        /* ── TOAST ── */
        #toast {
            position: fixed;
            bottom: 30px; right: 30px;
            background: var(--dark2);
            border: 1.5px solid var(--red);
            color: var(--white);
            padding: 14px 22px;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 14px;
            transform: translateY(100px);
            opacity: 0;
            transition: all .3s;
            z-index: 999;
        }
        #toast.show { transform: translateY(0); opacity: 1; }

        /* ── FOOTER ── */
        .footer {
            background: var(--dark);
            border-top: 2px solid var(--border);
            padding: 40px 20px 20px;
            margin-top: 60px;
        }
        .footer-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 32px;
            margin-bottom: 30px;
        }
        .footer-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.1rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--red);
            margin-bottom: 12px;
        }
        .footer p, .footer a { color: var(--gray); font-size: 14px; line-height: 1.8; }
        .footer a:hover { color: var(--white); }
        .footer-copy {
            text-align: center;
            color: var(--gray);
            font-size: 12px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            max-width: 1280px;
            margin: 0 auto;
        }

        @media (max-width: 640px) {
            .search-form { display: none; }
            .header-inner { justify-content: space-between; }
            .products-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
        }
    </style>
</head>
<body>

<div class="topbar">🚚 Envíos a todo el país · Pagos seguros · Suplementos 100% originales</div>

<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">BYB<span>Protein</span></a>
        <form class="search-form" action="index.php" method="GET">
            <input type="text" name="q" placeholder="Buscar proteínas, creatinas, accesorios..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
            <button type="submit">🔍</button>
        </form>
        <div class="header-actions">
            <a href="carrito.php" class="cart-btn">
                🛒 Carrito
                <span class="cart-count" id="cart-count"><?= $cartCount ?></span>
            </a>
        </div>
    </div>
</header>

<nav class="nav">
    <div class="nav-inner">
        <a href="index.php" class="nav-link <?= $currentPage === 'index.php' && !isset($_GET['cat']) ? 'active' : '' ?>">🏠 Inicio</a>
        <?php
        $pdo = getDB();
        $cats = $pdo->query("SELECT * FROM categorias ORDER BY id")->fetchAll();
        foreach ($cats as $cat):
        ?>
        <a href="index.php?cat=<?= $cat['slug'] ?>"
           class="nav-link <?= ($_GET['cat'] ?? '') === $cat['slug'] ? 'active' : '' ?>">
            <?= $cat['icono'] ?> <?= htmlspecialchars($cat['nombre']) ?>
        </a>
        <?php endforeach; ?>
    </div>
</nav>

<div id="toast"></div>

<script>
function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2800);
}

function addToCart(productoId, btn) {
    const formData = new FormData();
    formData.append('action', 'add');
    formData.append('producto_id', productoId);
    fetch('cart.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            document.getElementById('cart-count').textContent = data.count;
            if (btn) {
                btn.classList.add('added');
                btn.textContent = '✓ Agregado';
                setTimeout(() => {
                    btn.classList.remove('added');
                    btn.textContent = '🛒 Agregar al carrito';
                }, 1800);
            }
            showToast('✅ Producto agregado al carrito');
        });
}
</script>
