<?php
require_once __DIR__ . '/lib/database.php';
require_once __DIR__ . '/lib/helpers.php';

start_session_once();

$page_title = 'Tu Carrito — Modo BestIA';

require_once __DIR__ . '/includes/header.php';

$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) { 
?>
<div class="container empty-cart">
    <div class="empty-cart-box">
        <i class="fas fa-shopping-cart"></i>
        <h2>Tu carrito está vacío</h2>
        <p>Todavía no agregaste ningún producto.</p>
        <a href="<?php echo url('products.php'); ?>" class="btn-fill">Ver productos</a>
    </div>
</div>
<?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pdo = getPDO();

// Separamos productos normales de combos
$normal_ids = [];
$products   = [];

foreach ($cart as $key => $item) {
    if (isset($item['is_combo']) && $item['is_combo']) {
        // Los combos ya tienen todo en sesión
        $products[] = [
            'id'       => $key,
            'name'     => $item['name'],
            'price'    => $item['price'],
            'image'    => $item['image'],
            'qty'      => $item['qty'],
            'is_combo' => true,
        ];
    } else {
        $normal_ids[] = $key;
    }
}

// Traemos productos normales de la DB
if (!empty($normal_ids)) {
    $placeholders = implode(',', array_fill(0, count($normal_ids), '?'));
    $stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE id IN ($placeholders)");
    $stmt->execute($normal_ids);
    $dbProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dbProducts as $p) {
        $p['image'] = $cart[$p['id']]['image'] ?? '';
        $p['qty']   = $cart[$p['id']]['qty'] ?? 1;
        $products[] = $p;
    }
}

$total = 0;
?>

<div class="cart-page">
    <div class="container">
        <h1>Tu Carrito</h1>

        <table id="cart-items" class="cart-table">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio unitario</th>
                    <th>Subtotal</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($products as $p): 
                    $subtotal = $p['price'] * $p['qty'];
                    $total   += $subtotal;
                ?>
                <tr data-id="<?php echo $p['id']; ?>">
                    <td>
                        <div class="cart-product-cell">
                            <?php if (!empty($p['image'])): ?>
                                <img src="<?php echo asset($p['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($p['name']); ?>" 
                                     class="cart-thumb">
                            <?php endif; ?>
                            <span>
                                <?php echo htmlspecialchars($p['name']); ?>
                                <?php if (!empty($p['is_combo'])): ?>
                                    <span class="combo-tag">COMBO</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </td>
                    <td>
                        <div class="qty-control">
                            <button class="qty-btn btn-qty-minus" data-id="<?php echo $p['id']; ?>">−</button>
                            <span class="qty-value" id="qty-<?php echo $p['id']; ?>"><?php echo $p['qty']; ?></span>
                            <button class="qty-btn btn-qty-plus" data-id="<?php echo $p['id']; ?>">+</button>
                        </div>
                    </td>
                    <td class="price"><?php echo money_ar($p['price']); ?></td>
                    <td class="subtotal"><?php echo money_ar($subtotal); ?></td>
                    <td>
                        <button class="btn btn-delete" data-id="<?php echo $p['id']; ?>">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="cart-summary">
            <div id="cart-total-container">
                <p>Total a pagar:</p>
                <strong><?php echo money_ar($total); ?></strong>
            </div>
            <div class="cart-actions">
                <a href="<?php echo url('lib/clear_cart.php'); ?>" class="btn-clear-cart">
                    <i class="fas fa-trash"></i> Vaciar carrito
                </a>
                <a class="btn-fill" href="<?php echo url('checkout.php'); ?>">Finalizar compra</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>