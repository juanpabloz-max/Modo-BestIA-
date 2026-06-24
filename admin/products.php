<?php
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/database.php';
start_session_once();

if (!isset($_SESSION['admin'])) { 
    header('Location: login.php'); 
    exit; 
}

$pdo = getPDO();

// --- BÚSQUEDA ---
$search = trim($_GET['search'] ?? '');
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE name LIKE ? ORDER BY id DESC");
    $stmt->execute(['%' . $search . '%']);
    $products = $stmt->fetchAll();
} else {
    $products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();
}

$admin_name = $_SESSION['admin_name'] ?? 'Admin';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Productos — Admin Modo BestIA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f4f7f9;
            color: #1a1a1a;
        }

        .admin-layout { display: flex; min-height: 100vh; }

        .sidebar {
            width: 240px;
            background: #020f3d;
            color: white;
            display: flex;
            flex-direction: column;
            padding: 30px 0;
            position: fixed;
            height: 100vh;
            z-index: 100;
        }

        .sidebar-logo {
            padding: 0 25px 30px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .sidebar-logo h2 { font-size: 1.1rem; font-weight: 700; color: #0aa9da; }
        .sidebar-logo p  { font-size: 0.8rem; color: rgba(255,255,255,0.5); margin-top: 4px; }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 25px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(10,169,218,0.15);
            color: #0aa9da;
            border-left: 3px solid #0aa9da;
        }

        .sidebar a i { width: 18px; text-align: center; }

        .sidebar-bottom {
            margin-top: auto;
            padding: 20px 25px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-bottom a { color: rgba(255,255,255,0.5); font-size: 0.85rem; padding: 0; }
        .sidebar-bottom a:hover { background: none; border: none; color: #e53e3e; }

        .admin-main { margin-left: 240px; flex: 1; padding: 35px; }

        .admin-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .admin-topbar h1 { font-size: 1.6rem; font-weight: 700; }

        .btn-admin {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 18px;
            background: #020f3d;
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-admin:hover { background: #0aa9da; }
        .btn-admin.green { background: #2e7d32; }
        .btn-admin.green:hover { background: #1b5e20; }
        .btn-admin.red { background: #c0392b; }
        .btn-admin.red:hover { background: #96281b; }

        /* BUSCADOR */
        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-bar input {
            flex: 1;
            padding: 10px 16px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 0.9rem;
            outline: none;
            transition: border-color 0.3s;
        }

        .search-bar input:focus { border-color: #0aa9da; }

        /* TABLA */
        .admin-card {
            background: white;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }

        th {
            text-align: left;
            padding: 10px 12px;
            color: #888;
            font-weight: 600;
            border-bottom: 2px solid #eee;
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        td {
            padding: 12px 12px;
            border-bottom: 1px solid #f5f5f5;
            color: #333;
            vertical-align: middle;
        }

        tr:last-child td { border-bottom: none; }

        tr:hover td { background: #fafafa; }

        .product-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .product-thumb {
            width: 45px;
            height: 45px;
            object-fit: contain;
            border-radius: 8px;
            background: #f8f8f8;
            border: 1px solid #eee;
            padding: 3px;
            flex-shrink: 0;
        }

        .product-name { font-weight: 600; color: #1a1a1a; }

        .badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .badge-green  { background: #e8f5e9; color: #2e7d32; }
        .badge-orange { background: #fff3e0; color: #e65100; }
        .badge-red    { background: #fdecea; color: #c0392b; }

        .actions { display: flex; gap: 8px; }

        .empty-state {
            text-align: center;
            padding: 50px;
            color: #888;
        }

        .empty-state i { font-size: 2.5rem; margin-bottom: 12px; display: block; }

        @media (max-width: 900px) {
            .sidebar { display: none; }
            .admin-main { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>
<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <h2>Modo BestIA</h2>
            <p>Panel Admin</p>
        </div>
        <a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="products.php" class="active"><i class="fas fa-box"></i> Productos</a>
        <a href="orders.php"><i class="fas fa-shopping-bag"></i> Pedidos</a>
        <a href="<?php echo url('index.php'); ?>" target="_blank"><i class="fas fa-external-link-alt"></i> Ver tienda</a>
        <div class="sidebar-bottom">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="admin-main">
        <div class="admin-topbar">
            <h1>Productos</h1>
            <a href="product-edit.php" class="btn-admin green">
                <i class="fas fa-plus"></i> Nuevo producto
            </a>
        </div>

        <!-- BUSCADOR -->
        <form method="get" class="search-bar">
            <input type="text" name="search" 
                   placeholder="Buscar producto..." 
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn-admin">
                <i class="fas fa-search"></i> Buscar
            </button>
            <?php if ($search): ?>
                <a href="products.php" class="btn-admin red">
                    <i class="fas fa-times"></i> Limpiar
                </a>
            <?php endif; ?>
        </form>

        <div class="admin-card">
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>No se encontraron productos.</p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Producto</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($products as $p): ?>
                    <tr>
                        <td style="color:#888;"><?php echo $p['id']; ?></td>
                        <td>
                            <div class="product-cell">
                                <?php if (!empty($p['image'])): ?>
                                    <img src="<?php echo asset($p['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                                         class="product-thumb">
                                <?php endif; ?>
                                <span class="product-name"><?php echo htmlspecialchars($p['name']); ?></span>
                            </div>
                        </td>
                        <td><?php echo money_ar($p['price']); ?></td>
                        <td>
                            <?php 
                            $stock = (int)$p['stock'];
                            if ($stock === 0) {
                                echo '<span class="badge badge-red">Sin stock</span>';
                            } elseif ($stock <= 3) {
                                echo '<span class="badge badge-orange">' . $stock . ' ud.</span>';
                            } else {
                                echo '<span class="badge badge-green">' . $stock . ' ud.</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="product-edit.php?id=<?php echo $p['id']; ?>" class="btn-admin">
                                    <i class="fas fa-edit"></i> Editar
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>