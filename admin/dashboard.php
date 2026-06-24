<?php
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/database.php';
start_session_once();

if (!isset($_SESSION['admin'])) { 
    header('Location: login.php'); 
    exit; 
}

$pdo = getPDO();

// --- MÉTRICAS ---
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_orders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_revenue  = $pdo->query("SELECT SUM(total) FROM orders")->fetchColumn() ?? 0;
$low_stock      = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 3 AND stock > 0")->fetchColumn();
$out_of_stock   = $pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0")->fetchColumn();

// --- ÚLTIMOS PEDIDOS ---
$last_orders = $pdo->query("SELECT * FROM orders ORDER BY id DESC LIMIT 5")->fetchAll();

// --- PRODUCTOS CON POCO STOCK ---
$low_stock_products = $pdo->query("SELECT id, name, stock FROM products WHERE stock <= 3 ORDER BY stock ASC LIMIT 5")->fetchAll();

$admin_name = $_SESSION['admin_name'] ?? 'Admin';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — Modo BestIA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f4f7f9;
            color: #1a1a1a;
        }

        /* --- SIDEBAR --- */
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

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

        .sidebar-logo h2 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0aa9da;
        }

        .sidebar-logo p {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.5);
            margin-top: 4px;
        }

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

        .sidebar-bottom a {
            color: rgba(255,255,255,0.5);
            font-size: 0.85rem;
            padding: 0;
        }

        .sidebar-bottom a:hover {
            background: none;
            border: none;
            color: #e53e3e;
        }

        /* --- MAIN --- */
        .admin-main {
            margin-left: 240px;
            flex: 1;
            padding: 35px;
        }

        .admin-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .admin-topbar h1 {
            font-size: 1.6rem;
            font-weight: 700;
        }

        .admin-topbar span {
            font-size: 0.9rem;
            color: #888;
        }

        /* --- MÉTRICAS --- */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .metric-card {
            background: white;
            border-radius: 14px;
            padding: 22px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .metric-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .metric-icon.blue   { background: #e6f4fb; color: #0aa9da; }
        .metric-icon.green  { background: #e8f5e9; color: #2e7d32; }
        .metric-icon.purple { background: #f3e5f5; color: #7b1fa2; }
        .metric-icon.orange { background: #fff3e0; color: #e65100; }
        .metric-icon.red    { background: #fdecea; color: #c0392b; }

        .metric-info p {
            font-size: 0.8rem;
            color: #888;
            margin-bottom: 4px;
        }

        .metric-info strong {
            font-size: 1.5rem;
            font-weight: 700;
        }

        /* --- TABLAS --- */
        .admin-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .admin-card {
            background: white;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .admin-card h3 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 18px;
            color: #020f3d;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .admin-card h3 i { color: #0aa9da; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }

        th {
            text-align: left;
            padding: 8px 10px;
            color: #888;
            font-weight: 600;
            border-bottom: 1px solid #eee;
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        td {
            padding: 10px 10px;
            border-bottom: 1px solid #f5f5f5;
            color: #333;
        }

        tr:last-child td { border-bottom: none; }

        .badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .badge-green  { background: #e8f5e9; color: #2e7d32; }
        .badge-orange { background: #fff3e0; color: #e65100; }
        .badge-red    { background: #fdecea; color: #c0392b; }

        .btn-admin {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: #020f3d;
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-admin:hover { background: #0aa9da; }

        @media (max-width: 900px) {
            .sidebar { display: none; }
            .admin-main { margin-left: 0; padding: 20px; }
            .admin-grid { grid-template-columns: 1fr; }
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
        <a href="dashboard.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="products.php"><i class="fas fa-box"></i> Productos</a>
        <a href="orders.php"><i class="fas fa-shopping-bag"></i> Pedidos</a>
        <a href="<?php echo url('index.php'); ?>" target="_blank"><i class="fas fa-external-link-alt"></i> Ver tienda</a>
        <div class="sidebar-bottom">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="admin-main">
        <div class="admin-topbar">
            <h1>Dashboard</h1>
            <span>Bienvenido, <?php echo htmlspecialchars($admin_name); ?> 👋</span>
        </div>

        <!-- MÉTRICAS -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-icon blue"><i class="fas fa-box"></i></div>
                <div class="metric-info">
                    <p>Productos</p>
                    <strong><?php echo $total_products; ?></strong>
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-icon green"><i class="fas fa-shopping-bag"></i></div>
                <div class="metric-info">
                    <p>Pedidos</p>
                    <strong><?php echo $total_orders; ?></strong>
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-icon purple"><i class="fas fa-dollar-sign"></i></div>
                <div class="metric-info">
                    <p>Ingresos</p>
                    <strong><?php echo money_ar($total_revenue); ?></strong>
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-icon orange"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="metric-info">
                    <p>Poco stock</p>
                    <strong><?php echo $low_stock; ?></strong>
                </div>
            </div>
            <div class="metric-card">
                <div class="metric-icon red"><i class="fas fa-times-circle"></i></div>
                <div class="metric-info">
                    <p>Sin stock</p>
                    <strong><?php echo $out_of_stock; ?></strong>
                </div>
            </div>
        </div>

        <!-- TABLAS -->
        <div class="admin-grid">

            <!-- ÚLTIMOS PEDIDOS -->
            <div class="admin-card">
                <h3><i class="fas fa-shopping-bag"></i> Últimos pedidos</h3>
                <?php if (empty($last_orders)): ?>
                    <p style="color:#888; font-size:0.9rem;">No hay pedidos todavía.</p>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Cliente</th>
                            <th>Total</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($last_orders as $o): ?>
                        <tr>
                            <td>#<?php echo $o['id']; ?></td>
                            <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
                            <td><?php echo money_ar($o['total']); ?></td>
                            <td>
                                <span class="badge <?php echo $o['status'] === 'completado' ? 'badge-green' : ($o['status'] === 'pendiente' ? 'badge-orange' : 'badge-red'); ?>">
                                    <?php echo htmlspecialchars($o['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:16px;">
                    <a href="orders.php" class="btn-admin"><i class="fas fa-list"></i> Ver todos</a>
                </div>
                <?php endif; ?>
            </div>

            <!-- PRODUCTOS CON POCO STOCK -->
            <div class="admin-card">
                <h3><i class="fas fa-exclamation-triangle"></i> Poco stock</h3>
                <?php if (empty($low_stock_products)): ?>
                    <p style="color:#888; font-size:0.9rem;">Todos los productos tienen stock suficiente.</p>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Stock</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($low_stock_products as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td>
                                <span class="badge <?php echo $p['stock'] == 0 ? 'badge-red' : 'badge-orange'; ?>">
                                    <?php echo $p['stock']; ?> ud.
                                </span>
                            </td>
                            <td>
                                <a href="product-edit.php?id=<?php echo $p['id']; ?>" class="btn-admin">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:16px;">
                    <a href="products.php" class="btn-admin"><i class="fas fa-box"></i> Ver productos</a>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </main>
</div>
</body>
</html>