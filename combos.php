<?php
require_once __DIR__ . '/lib/database.php';
require_once __DIR__ . '/lib/helpers.php';
$page_title       = 'Combos y Stacks — Modo BestIA';
$page_description = 'Combinaciones de suplementos con descuento. Armá tu stack ideal para ganar masa, recuperarte mejor y rendir más.';
require_once __DIR__ . '/includes/header.php';

$pdo = getPDO();

$combos = $pdo->query("SELECT * FROM combos WHERE active = 1 ORDER BY id ASC")->fetchAll();

$combo_data = [];
foreach ($combos as $combo) {
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.price, p.image, p.slug 
        FROM combo_products cp 
        JOIN products p ON p.id = cp.product_id 
        WHERE cp.combo_id = ?
    ");
    $stmt->execute([$combo['id']]);
    $products = $stmt->fetchAll();

    $total_original = array_sum(array_column($products, 'price'));
    $discount       = $combo['discount_percent'];
    $total_final    = $total_original * (1 - $discount / 100);

    $combo_data[] = [
        'combo'          => $combo,
        'products'       => $products,
        'total_original' => $total_original,
        'total_final'    => $total_final,
        'discount'       => $discount,
    ];
}
?>

<div class="products-hero">
    <div class="container">
        <div class="hero-content-mini">
            <h1>Stacks & Combos</h1>
            <p>Combinaciones pensadas para maximizar tus resultados.</p>
        </div>
    </div>
</div>

<div class="container">
    <h2 class="section-title">Nuestros Combos</h2>

    <?php if (empty($combo_data)): ?>
        <div class="empty-products">
            <i class="fas fa-box-open"></i>
            <p>No hay combos disponibles por el momento.</p>
        </div>
    <?php else: ?>

    <div class="combos-grid">
        <?php foreach($combo_data as $cd): 
            $combo    = $cd['combo'];
            $products = $cd['products'];
        ?>
        <div class="combo-card">

            <div class="combo-badge">
                <i class="fas fa-fire"></i> <?php echo $cd['discount']; ?>% OFF
            </div>

            <h2 class="combo-title"><?php echo htmlspecialchars($combo['name']); ?></h2>
            <p class="combo-description"><?php echo htmlspecialchars($combo['description']); ?></p>

            <div class="combo-products">
                <?php foreach($products as $i => $p): ?>
                    <?php if ($i > 0): ?>
                        <div class="combo-plus"><i class="fas fa-plus"></i></div>
                    <?php endif; ?>
                    <div class="combo-product-item">
                        <div class="combo-product-img">
                            <img src="<?php echo asset($p['image']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
                        </div>
                        <span><?php echo htmlspecialchars($p['name']); ?></span>
                        <small><?php echo money_ar($p['price']); ?></small>
                    </div>
                <?php endforeach; ?>
            </div>

          <div class="combo-pricing">
    <div class="combo-original">
        Precio normal: <s><?php echo money_ar($cd['total_original']); ?></s>
    </div>
    <div class="combo-final">
        <?php echo money_ar($cd['total_final']); ?>
    </div>
    <div class="combo-saving">
        Ahorrás <?php echo money_ar($cd['total_original'] - $cd['total_final']); ?>
    </div>
</div>

<button class="combo-btn-add" data-id="<?php echo $combo['id']; ?>">
    <i class="fas fa-shopping-cart"></i> Agregar al carrito
</button>

<a href="https://wa.me/<?php echo WHATSAPP_NUMBER; ?>?text=<?php echo rawurlencode('Hola Modo BestIA! Quiero el combo ' . $combo['name'] . ' por ' . money_ar($cd['total_final'])); ?>" 
   target="_blank" class="combo-btn">
    <i class="fab fa-whatsapp"></i> Consultar por WhatsApp
</a>
            </a>

        </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>