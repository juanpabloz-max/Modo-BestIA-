<?php
require_once __DIR__ . '/lib/database.php';
require_once __DIR__ . '/lib/helpers.php';
$page_title       = 'Catálogo de Suplementos — Modo BestIA';
$page_description = 'Todos nuestros suplementos deportivos. Proteínas, creatinas, BCAA, glutamina y más. Envíos a Santa Rosa y toda La Pampa.';
require_once __DIR__ . '/includes/header.php';


$pdo = getPDO();

// --- CATEGORÍAS ---
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$cat_id = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;

if ($cat_id > 0) {
    $stmt = $pdo->prepare("SELECT id, name, price, image, slug FROM products WHERE category_id = ? AND stock > 0 ORDER BY id ASC");
    $stmt->execute([$cat_id]);
    $products = $stmt->fetchAll();
} else {
    $products = $pdo->query("SELECT id, name, price, image, slug FROM products WHERE stock > 0 ORDER BY id ASC")->fetchAll();
}
?>

<!-- HERO CATÁLOGO -->
<div class="products-hero">
    <div class="container">
        <div class="hero-content-mini">
            <h1>Nuestro Arsenal</h1>
            <p>Seleccionados para llevar tu rendimiento al nivel BestIA.</p>
        </div>
    </div>
</div>

<!-- CATEGORÍAS -->
<div class="category-nav-bar">
    <a href="<?php echo url('products.php'); ?>" class="cat-link <?php echo $cat_id === 0 ? 'active' : ''; ?>">Todos</a>
    <?php foreach($categories as $cat): ?>
        <a href="<?php echo url('products.php?cat=' . $cat['id']); ?>"
           class="cat-link <?php echo $cat_id == $cat['id'] ? 'active' : ''; ?>">
            <?php echo htmlspecialchars($cat['name']); ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- BUSCADOR -->
<div class="search-wrapper">
    <div class="search-input-group">
        <i class="fas fa-search search-icon"></i>
        <input type="text" id="global-search" placeholder="¿Qué estás buscando hoy?">
        <button id="clear-search" class="hidden">&times;</button>
    </div>
    <p id="search-results-count" class="search-status"></p>
</div>

<!-- BLOQUE 1 -->
<div class="container">
    <h2 class="section-title">Todos los productos</h2>
    <?php if (empty($products)): ?>
        <div class="empty-products">
            <i class="fas fa-box-open"></i>
            <p>No hay productos disponibles en esta categoría.</p>
        </div>
    <?php else: ?>
    <div class="grid-premium">
        <?php foreach(array_slice($products, 0, 6) as $p): ?>
            <article class="card-premium">
                <div class="card-img skeleton-loader">
                    <img src="<?php echo asset($p['image']); ?>" 
                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                         onload="this.parentElement.classList.remove('skeleton-loader')">
                </div>
                <div class="card-body">
                    <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                    <p class="price"><?php echo money_ar($p['price']); ?></p>
                    <div class="btn-group">
                        <a href="<?php echo product_url($p); ?>" class="btn-card-index btn-outline-custom">Ver</a>
                        <button class="btn-card-index btn-fill-home" data-add data-id="<?php echo $p['id']; ?>">Agregar</button>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- SECCIÓN ASESORAMIENTO -->
<section class="catalog-divider">
    <div class="container divider-flex">
        <div class="divider-info">
            <h2>¿No sabés por dónde empezar?</h2>
            <p>Escribinos y te armamos un stack a medida según tus objetivos.</p>
            <div class="catalog-divider-btns">
                <a href="https://wa.me/<?php echo WHATSAPP_NUMBER; ?>?text=Hola%20Modo%20BestIA%21%20Necesito%20asesoramiento%20para%20elegir%20mis%20suplementos." 
                   target="_blank" class="btn-divider-wa">
                    <i class="fab fa-whatsapp"></i> Escribinos por WhatsApp
                </a>
                <a href="https://www.instagram.com/modobestiasuplementos" 
                   target="_blank" class="btn-divider-ig">
                    <i class="fab fa-instagram"></i> Seguinos en Instagram
                </a>
            </div>
        </div>
    </div>
</section>

<!-- BLOQUE 2 -->
<?php if (count($products) > 6): ?>
<div class="container">
    <div class="grid-premium">
        <?php foreach(array_slice($products, 6, 6) as $p): ?>
            <article class="card-premium">
                <div class="card-img skeleton-loader">
                    <img src="<?php echo asset($p['image']); ?>" 
                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                         onload="this.parentElement.classList.remove('skeleton-loader')">
                </div>
                <div class="card-body">
                    <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                    <p class="price"><?php echo money_ar($p['price']); ?></p>
                    <div class="btn-group">
                        <a href="<?php echo product_url($p); ?>" class="btn-card-index btn-outline-custom">Ver</a>
                        <button class="btn-card-index btn-fill-home" data-add data-id="<?php echo $p['id']; ?>">Agregar</button>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- BLOQUE 3 -->
<?php if (count($products) > 12): ?>
<div class="container">
    <div class="grid-premium">
        <?php foreach(array_slice($products, 12) as $p): ?>
            <article class="card-premium">
                <div class="card-img skeleton-loader">
                    <img src="<?php echo asset($p['image']); ?>" 
                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                         onload="this.parentElement.classList.remove('skeleton-loader')">
                </div>
                <div class="card-body">
                    <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                    <p class="price"><?php echo money_ar($p['price']); ?></p>
                    <div class="btn-group">
                        <a href="<?php echo product_url($p); ?>" class="btn-card-index btn-outline-custom">Ver</a>
                        <button class="btn-card-index btn-fill-home" data-add data-id="<?php echo $p['id']; ?>">Agregar</button>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>