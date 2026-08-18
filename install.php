<?php
require_once 'config.php';

$pdo = getDB();

// Crear tablas
$sql = "
CREATE TABLE IF NOT EXISTS categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    icono VARCHAR(10) DEFAULT '💪',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT,
    nombre VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    precio_oferta DECIMAL(10,2) DEFAULT NULL,
    stock INT DEFAULT 0,
    imagen VARCHAR(255) DEFAULT NULL,
    destacado TINYINT(1) DEFAULT 0,
    activo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS carrito (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100) NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_pedido VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telefono VARCHAR(30),
    direccion TEXT NOT NULL,
    ciudad VARCHAR(100),
    provincia VARCHAR(100),
    total DECIMAL(10,2) NOT NULL,
    estado ENUM('pendiente','confirmado','enviado','entregado','cancelado') DEFAULT 'pendiente',
    notas TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pedido_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    producto_id INT NOT NULL,
    nombre_producto VARCHAR(200),
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
    FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

try {
    $pdo->exec($sql);
    echo "<p style='color:green'>✅ Tablas creadas correctamente.</p>";

    // Insertar categorías demo
    $cats = [
        ['Proteínas', 'proteinas', '🥛'],
        ['Creatinas', 'creatinas', '⚡'],
        ['Pre-Entreno', 'pre-entreno', '🔥'],
        ['Vitaminas', 'vitaminas', '💊'],
        ['Accesorios Gym', 'accesorios', '🏋️'],
        ['Ropa Deportiva', 'ropa', '👕'],
    ];
    $stmtC = $pdo->prepare("INSERT IGNORE INTO categorias (nombre, slug, icono) VALUES (?,?,?)");
    foreach ($cats as $c) $stmtC->execute($c);

    // Insertar productos demo
    $prods = [
        [1,'Whey Protein 1kg Chocolate','whey-chocolate','Proteína de suero de leche sabor chocolate. 24g de proteína por porción.',8500,7200,50,1],
        [1,'Whey Protein 1kg Vainilla','whey-vainilla','Proteína de suero de leche sabor vainilla. 24g de proteína por porción.',8500,null,30,0],
        [1,'Proteína Vegana 1kg','proteina-vegana','Base de guisante y arroz. Apta para veganos.',9800,8500,20,1],
        [2,'Creatina Monohidrato 300g','creatina-mono','Creatina pura micronizada. Aumenta fuerza y potencia.',4200,null,60,1],
        [2,'Creatina HCL 90 caps','creatina-hcl','Mayor absorción. Sin retención de líquidos.',5500,4800,25,0],
        [3,'Pre-Entreno RAGE 300g','pre-entreno-rage','Máxima energía, foco y bomba muscular. 30 servicios.',6800,6000,40,1],
        [4,'Multivitamínico 60 tabs','multivitaminico','Complejo vitamínico y mineral para deportistas.',3200,null,80,0],
        [4,'Omega 3 120 caps','omega3','Ácidos grasos esenciales. Antiinflamatorio natural.',3800,3200,45,1],
        [5,'Shaker 700ml','shaker','Vaso mezclador premium con malla metálica. Libre de BPA.',1500,null,100,0],
        [5,'Guantes de Gym','guantes-gym','Cuero sintético reforzado. Tallas S/M/L/XL.',2800,2400,35,1],
        [5,'Cinturón Lumbar','cinturon-lumbar','Soporte lumbar para levantamiento pesado.',4500,null,20,0],
        [6,'Remera Dry-Fit','remera-dryfit','Tejido técnico transpirable. Tallas XS a XXL.',3500,2900,55,1],
    ];
    $stmtP = $pdo->prepare("INSERT IGNORE INTO productos (categoria_id,nombre,slug,descripcion,precio,precio_oferta,stock,destacado) VALUES (?,?,?,?,?,?,?,?)");
    foreach ($prods as $p) $stmtP->execute($p);

    echo "<p style='color:green'>✅ Datos de ejemplo insertados.</p>";
    echo "<p><a href='index.php' style='color:#e63946'>→ Ir al sitio</a></p>";

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
