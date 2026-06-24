<?php
require_once __DIR__ . '/lib/database.php';
require_once __DIR__ . '/lib/helpers.php';

// Acepta tanto slug como id
$pdo = getPDO();

if (isset($_GET['slug'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE slug = ? LIMIT 1');
    $stmt->execute([$_GET['slug']]);
    $product = $stmt->fetch();
} elseif (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
} else {
    header("Location: index.php");
    exit;
}

if (!$product) {
    header("Location: index.php");
    exit;
}

$id = $product['id'];

// SEO dinámico
$page_title       = htmlspecialchars($product['name']) . ' — Modo BestIA';
$page_description = htmlspecialchars($product['short_description'] ?? $product['name']) . ' — Suplementos deportivos en Santa Rosa, La Pampa.';

require_once __DIR__ . '/includes/header.php';

$images = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY position ASC');
$images->execute([$product['id']]);
$imgs = $images->fetchAll();
?>

<div class="container">
    <a href="<?php echo url('index.php'); ?>" class="btn-volver">
        <i class="fas fa-arrow-left"></i> Volver al Inicio
    </a>
</div>

<div class="container product-page-wrapper">
    <div class="product-detail-premium">

        <!-- GALERÍA -->
        <div class="product-gallery">
            <div class="main-image-container skeleton-loader">
                <img id="main-view" 
                     src="<?php echo asset($product['image']); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     onload="this.parentElement.classList.remove('skeleton-loader')">
            </div>
            <?php if (!empty($imgs)): ?>
                <div class="thumbnails-grid">
                    <?php foreach($imgs as $img): ?>
                        <div class="thumb-wrapper">
                            <img src="<?php echo asset($img['path']); ?>" 
                                 class="thumb" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 onclick="changeMainImage(this.src)">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- INFO -->
        <div class="product-info-premium">
            <nav class="breadcrumb">
                <a href="<?php echo url('index.php'); ?>">Catálogo</a> / 
                <?php echo htmlspecialchars($product['name']); ?>
            </nav>

            <h1><?php echo htmlspecialchars($product['name']); ?></h1>

            <div class="price-container">
                <span class="price-big"><?php echo money_ar($product['price']); ?></span>
                <?php if ((int)$product['stock'] > 0): ?>
                    <span class="stock-badge">
                        <i class="fas fa-check-circle"></i> Disponible
                    </span>
                <?php else: ?>
                    <span class="stock-badge out-of-stock">
                        <i class="fas fa-times-circle"></i> Sin stock
                    </span>
                <?php endif; ?>
            </div>

            <div class="purchase-box">
                <?php if ((int)$product['stock'] > 0): ?>
                    <button class="btn-bestia-add" data-add data-id="<?php echo $product['id']; ?>">
                        <i class="fas fa-shopping-cart"></i> AGREGAR AL CARRITO
                    </button>
                <?php else: ?>
                    <button class="btn-bestia-add btn-bestia-disabled" disabled>
                        <i class="fas fa-ban"></i> SIN STOCK
                    </button>
                <?php endif; ?>
            </div>

            <!-- TABS -->
            <div class="product-tabs">
                <div class="tabs-header">
                    <button class="tab-btn active" data-tab="desc">Descripción</button>
                    <button class="tab-btn" data-tab="info">Info Nutricional</button>
                    <button class="tab-btn" data-tab="uso">Uso Sugerido</button>
                </div>
                <div class="tabs-content">
                    <div id="desc" class="tab-pane active">
                        <p><?php echo nl2br(htmlspecialchars($product['description'] ?? 'Sin descripción disponible.')); ?></p>
                    </div>
                    <div id="info" class="tab-pane">
                        <p><?php echo nl2br(htmlspecialchars($product['nutrition_info'] ?? 'Consulte el envase para más información.')); ?></p>
                    </div>
                    <div id="uso" class="tab-pane">
                        <p><?php echo nl2br(htmlspecialchars($product['usage_instructions'] ?? 'Consultar con un profesional de la salud.')); ?></p>
                    </div>
                </div>
            </div>

        </div><!-- /.product-info-premium -->
    </div><!-- /.product-detail-premium -->
</div><!-- /.container -->

<script>
function changeMainImage(src) {
    const main = document.getElementById('main-view');
    main.style.opacity = '0';
    setTimeout(() => {
        main.src = src;
        main.style.opacity = '1';
    }, 200);
}

document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn, .tab-pane').forEach(el => el.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(btn.dataset.tab).classList.add('active');
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>