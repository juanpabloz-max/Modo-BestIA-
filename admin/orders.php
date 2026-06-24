<?php
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/database.php';
start_session_once();

if (!isset($_SESSION['admin'])) { 
    header('Location: login.php'); 
    exit; 
}

$pdo = getPDO();

// --- CAMBIO DE ESTADO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $allowed_statuses = ['pendiente', 'confirmado', 'enviado', 'completado', 'cancelado'];
    $new_status = $_POST['status'];
    if (in_array($new_status, $allowed_statuses)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, (int)$_POST['order_id']]);
    }
    header('Location: orders.php');
    exit;
}

// --- FILTRO POR ESTADO ---
$filter = $_GET['status'] ?? '';
$allowed_filters = ['pendiente', 'confirmado', 'enviado', 'completado', 'cancelado'];

if ($filter && in_array($filter, $allowed_filters)) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE status = ? ORDER BY id DESC");
    $stmt->execute([$filter]);
    $orders = $stmt->fetchAll();
} else {
    $orders = $pdo->query("SELECT * FROM orders ORDER BY id DESC")->fetchAll();
    $filter = '';
}

// --- CONTADORES POR ESTADO ---
$counters = [];
foreach ($allowed_filters as $s) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = ?");
    $stmt->execute([$s]);
    $counters[$s] = $stmt->fetchColumn();
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pedidos — Admin Modo BestIA</title>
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
        }

        .admin-topbar h1 { font-size: 1.6rem; font-weight: 700; }

        /* FILTROS */
        .filter-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 600;
            border: 1px solid #ddd;
            background: white;
            color: #555;
            transition: all 0.2s;
        }

        .filter-btn:hover { border-color: #0aa9da; color: #0aa9da; }
        .filter-btn.active { background: #020f3d; color: white; border-color: #020f3d; }

        .filter-btn .count {
            background: rgba(255,255,255,0.2);
            padding: 1px 7px;
            border-radius: 10px;
            font-size: 0.75rem;
        }

        .filter-btn:not(.active) .count {
            background: #f0f0f0;
            color: #888;
        }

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
            padding: 14px 12px;
            border-bottom: 1px solid #f5f5f5;
            color: #333;
            vertical-align: middle;
        }

        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #fafafa; }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: capitalize;
        }

        .badge-pendiente  { background: #fff3e0; color: #e65100; }
        .badge-confirmado { background: #e3f2fd; color: #1565c0; }
        .badge-enviado    { background: #f3e5f5; color: #7b1fa2; }
        .badge-completado { background: #e8f5e9; color: #2e7d32; }
        .badge-cancelado  { background: #fdecea; color: #c0392b; }

        /* SELECT DE ESTADO */
        .status-select {
            padding: 6px 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.82rem;
            font-family: 'Inter', sans-serif;
            outline: none;
            cursor: pointer;
            background: #fafafa;
            transition: border-color 0.2s;
        }

        .status-select:focus { border-color: #0aa9da; }

        .btn-save-status {
            padding: 6px 12px;
            background: #020f3d;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-save-status:hover { background: #0aa9da; }

        .empty-state {
            text-align: center;
            padding: 50px;
            color: #888;
        }

        .empty-state i { font-size: 2.5rem; margin-bottom: 12px; display: block; }

        @media (max-width: 900px) {
            .sidebar { display: none; }
            .admin-main { margin-left: 0; padding: 20px; }
            table { font-size: 0.8rem; }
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
        <a href="products.php"><i class="fas fa-box"></i> Productos</a>
        <a href="orders.php" class="active"><i class="fas fa-shopping-bag"></i> Pedidos</a>
        <a href="<?php echo url('index.php'); ?>" target="_blank"><i class="fas fa-external-link-alt"></i> Ver tienda</a>
        <div class="sidebar-bottom">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="admin-main">
        <div class="admin-topbar">
            <h1>Pedidos</h1>
            <span style="color:#888; font-size:0.9rem;">
                <?php echo count($orders); ?> pedido<?php echo count($orders) !== 1 ? 's' : ''; ?>
                <?php echo $filter ? 'en estado "' . $filter . '"' : 'en total'; ?>
            </span>
        </div>

        <!-- FILTROS -->
        <div class="filter-bar">
            <a href="orders.php" class="filter-btn <?php echo $filter === '' ? 'active' : ''; ?>">
                Todos
                <span class="count"><?php echo array_sum($counters); ?></span>
            </a>
            <?php foreach($counters as $estado => $count): ?>
                <a href="orders.php?status=<?php echo $estado; ?>" 
                   class="filter-btn <?php echo $filter === $estado ? 'active' : ''; ?>">
                    <?php echo ucfirst($estado); ?>
                    <span class="count"><?php echo $count; ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="admin-card">
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-bag"></i>
                    <p>No hay pedidos <?php echo $filter ? 'con estado "' . $filter . '"' : 'todavía'; ?>.</p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cliente</th>
                        <th>Total</th>
                        <th>Estado actual</th>
                        <th>Cambiar estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($orders as $o): ?>
                    <tr>
                        <td style="color:#888; font-weight:600;">#<?php echo $o['id']; ?></td>
                        <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
                        <td><strong><?php echo money_ar($o['total']); ?></strong></td>
                        <td>
                            <span class="badge badge-<?php echo $o['status']; ?>">
                                <?php echo ucfirst($o['status']); ?>
                            </span>
                        </td>
                        <td>
                            <form method="post" style="display:flex; gap:8px; align-items:center;">
                                <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                <select name="status" class="status-select">
                                    <?php foreach(['pendiente','confirmado','enviado','completado','cancelado'] as $s): ?>
                                        <option value="<?php echo $s; ?>" 
                                            <?php echo $o['status'] === $s ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($s); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn-save-status">
                                    <i class="fas fa-check"></i>
                                </button>
                            </form>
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