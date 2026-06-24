<?php
require_once __DIR__ . '/lib/database.php';
require_once __DIR__ . '/lib/helpers.php';
$page_title = 'Finalizar Pedido — Modo BestIA';
require_once __DIR__ . '/includes/header.php';

start_session_once();

$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) { 
    echo '<div class="container"><p>Carrito vacío.</p></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$total = 0;
$lines = [];

foreach ($cart as $it) {
    $subtotal = $it['price'] * $it['qty'];
    $total   += $subtotal;
    $lines[]  = '• ' . $it['qty'] . 'x ' . $it['name'] . ' — ' . money_ar($subtotal);
}

// --- REGISTRAR PEDIDO EN LA DB ---
$order_id = null;
try {
    $pdo  = getPDO();
    $stmt = $pdo->prepare("
        INSERT INTO orders (customer_name, email, address, city, province, postal_code, total, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente')
    ");
    $stmt->execute([
        'Cliente WhatsApp',
        'sin-email@modobestia.com',
        'A confirmar por WhatsApp',
        'Santa Rosa',
        'La Pampa',
        '6300',
        $total
    ]);
    $order_id = $pdo->lastInsertId();
} catch (Exception $e) {
    // Si falla el registro igual dejamos continuar al cliente
    error_log('Error registrando orden: ' . $e->getMessage());
}

// --- ARMAR MENSAJE WHATSAPP ---
$texto  = "Hola Modo BestIA! 👋 Quiero realizar el siguiente pedido:";
$texto .= "\n\n" . implode("\n", $lines);
$texto .= "\n\n" . '💰 *Total: ' . money_ar($total) . '*';
if ($order_id) {
    $texto .= "\n" . '🔖 *N° de pedido: #' . $order_id . '*';
}
$texto .= "\n\n" . '¿Cómo coordino el pago y el envío?';

$wa = 'https://wa.me/' . WHATSAPP_NUMBER . '?text=' . rawurlencode($texto);
?>

<div class="checkout-premium-page">
    <div class="checkout-container">
        <div class="checkout-card">

            <div class="checkout-header">
                <i class="fas fa-shield-alt checkout-shield"></i>
                <h1>Finalizar Pedido</h1>
                <p>Estás a un paso de obtener tu suplementación Modo BestIA.</p>
            </div>

            <div class="order-summary">
                <h3>Resumen de tu compra</h3>
                <?php if ($order_id): ?>
                    <p class="order-number">N° de pedido: <strong>#<?php echo $order_id; ?></strong></p>
                <?php endif; ?>
                <ul class="order-list">
                    <?php foreach($cart as $it): ?>
                    <li>
                        <div class="checkout-item-left">
                            <?php if (!empty($it['image'])): ?>
                                <img src="<?php echo asset($it['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($it['name']); ?>"
                                     class="checkout-thumb">
                            <?php endif; ?>
                            <span class="item-name">
                                <?php echo $it['qty']; ?>x <?php echo htmlspecialchars($it['name']); ?>
                            </span>
                        </div>
                        <span class="item-price"><?php echo money_ar($it['price'] * $it['qty']); ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>

                <div class="order-total">
                    <span>Total a pagar</span>
                    <strong><?php echo money_ar($total); ?></strong>
                </div>
            </div>

            <div class="checkout-actions">
                <p class="wa-info">
                    <i class="fab fa-whatsapp"></i> 
                    Serás redirigido a WhatsApp para coordinar pago y envío.
                </p>
                <a href="<?php echo $wa; ?>" 
                   class="finalize-whatsapp-btn" 
                   target="_blank"
                  onclick="setTimeout(() => { window.location.href='<?php echo url('thankyou.php'); ?>?total=<?php echo $total; ?>'; }, 1500)">
                    <span>FINALIZAR COMPRA</span>
                    <small>Contactar a Modo BestIA</small>
                </a>
                <a href="<?php echo url('cart.php'); ?>" class="back-to-cart">
                    <i class="fas fa-arrow-left"></i> Volver al carrito
                </a>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>