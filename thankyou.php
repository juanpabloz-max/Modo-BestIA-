<?php
$total = isset($_GET['total']) ? (float)$_GET['total'] : 0;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/lib/helpers.php';
start_session_once();

// Limpiamos el carrito después de la compra
unset($_SESSION['cart']);
?>

<div class="thankyou-page">
    <div class="thankyou-card">

        <div class="thankyou-icon">
            <i class="fas fa-check-circle"></i>
        </div>

        <h1>¡Gracias por tu pedido!</h1>
        <p class="thankyou-sub">Tu consulta fue enviada a WhatsApp. En breve te contactamos para coordinar el pago y el envío.</p>

        <div class="thankyou-steps">
            <div class="step">
                <i class="fas fa-whatsapp fab"></i>
                <span>Confirmamos tu pedido por WhatsApp</span>
            </div>
            <div class="step">
                <i class="fas fa-credit-card"></i>
                <span>Coordinamos el medio de pago</span>
            </div>
            <div class="step">
                <i class="fas fa-truck"></i>
                <span>Preparamos y enviamos tu pedido</span>
            </div>
        </div>

        <div class="thankyou-actions">
            <a href="<?php echo url('products.php'); ?>" class="btn-fill">
                <i class="fas fa-shopping-bag"></i> Seguir comprando
            </a>
            <a href="https://www.instagram.com/modobestiasuplementos" target="_blank" class="btn-instagram">
                <i class="fab fa-instagram"></i> Seguinos en Instagram
            </a>
        </div>

    </div>
</div>
<script>
    if (typeof fbq !== 'undefined') fbq('track', 'Purchase', {
        value: <?php echo $total ?? 0; ?>,
        currency: 'ARS'
    });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>