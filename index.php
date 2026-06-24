<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/lib/database.php';
require_once __DIR__ . '/lib/helpers.php';

start_session_once();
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

// --- CAROUSEL ---
$carousel_products = $pdo->query("SELECT id, name, image, slug FROM products WHERE image IS NOT NULL AND stock > 0 ORDER BY id ASC")->fetchAll();

// --- PRODUCTO DESTACADO ---
$featured = $pdo->query("SELECT * FROM products WHERE stock > 0 ORDER BY price DESC LIMIT 1")->fetch();

// --- CREATINA ---
$creatina = $pdo->query("SELECT * FROM products WHERE name LIKE '%reatina%' AND stock > 0 LIMIT 1")->fetch();

// --- RESEÑAS ---
$reviews = $pdo->query("SELECT * FROM reviews ORDER BY created_at DESC LIMIT 4")->fetchAll();
?>

<!-- HERO -->
<div class="hero-premium">
    <div class="hero-premium-text">
        <h1>Modo Bestia</h1>
        <h2>Suplementos Deportivos Premium</h2>
        <p>Aumentá tu rendimiento. Entrená fuerte. Construí tu mejor versión.</p>
        <a class="cta-big" href="<?php echo url('products.php'); ?>">Ver Catálogo</a>
    </div>
    <div class="hero-premium-img">
        <img src="<?php echo asset('assets/img/hero2.jpg'); ?>" alt="Hero Modo Bestia">
    </div>
</div>

<!-- CAROUSEL DINÁMICO -->
<div class="carousel-container">
    <div class="carousel-track">
        <?php foreach($carousel_products as $cp): ?>
            <a href="<?php echo product_url($cp); ?>" class="carousel-item">
                <img src="<?php echo asset($cp['image']); ?>" alt="<?php echo htmlspecialchars($cp['name']); ?>">
            </a>
        <?php endforeach; ?>
        <?php foreach($carousel_products as $cp): ?>
            <a href="<?php echo product_url($cp); ?>" class="carousel-item">
                <img src="<?php echo asset($cp['image']); ?>" alt="<?php echo htmlspecialchars($cp['name']); ?>">
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- CATEGORÍAS -->
<div class="category-nav-bar">
    <a href="<?php echo url('index.php'); ?>" class="cat-link <?php echo $cat_id === 0 ? 'active' : ''; ?>">Todos</a>
    <?php foreach($categories as $cat): ?>
        <a href="<?php echo url('index.php?cat=' . $cat['id']); ?>"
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
    <h2 class="section-title">Productos Destacados</h2>
    <div class="grid-premium">
        <?php foreach(array_slice($products, 0, 4) as $p): ?>
            <article class="card-premium">
                <div class="card-img">
                    <img src="<?php echo asset($p['image']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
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

<!-- DIVIDER CREATINA -->
<?php if ($creatina): ?>
<section class="hero-divider-science">
    <div class="divider-content-science container">
        <div class="divider-product-science">
            <img src="<?php echo asset($creatina['image']); ?>" alt="<?php echo htmlspecialchars($creatina['name']); ?>">
        </div>
        <div class="divider-text-science">
            <span class="badge-science">CIENCIA AVALADA</span>
            <h2>El suplemento con más evidencia</h2>
            <p>Más fuerza, más potencia y mejor recuperación. El aliado indispensable para tu entrenamiento diario, respaldado por estudios científicos.</p>
            <a href="<?php echo product_url($creatina); ?>" class="btn-divider-science">DESCUBRIR CREATINA</a>
        </div>
    </div>
    <div class="divider-overlay-science"></div>
</section>
<?php endif; ?>

<!-- BLOQUE 2 -->
<?php if (count($products) > 4): ?>
<div class="container">
    <div class="grid-premium">
        <?php foreach(array_slice($products, 4, 4) as $p): ?>
            <article class="card-premium">
                <div class="card-img">
                    <img src="<?php echo asset($p['image']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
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

<!-- DIVIDER DESTACADO -->
<?php if ($featured): ?>
<section class="hero-divider">
    <div class="divider-content container">
        <div class="divider-text">
            <span class="badge-new">DESTACADO DEL MES</span>
            <h2>Supera tus límites</h2>
            <p>La suplementación que eligen los que no se detienen. Calidad garantizada Modo Bestia.</p>
            <a href="<?php echo product_url($featured); ?>" class="btn-divider">VER PRODUCTO</a>
        </div>
        <div class="divider-product">
            <img src="<?php echo asset($featured['image']); ?>" alt="<?php echo htmlspecialchars($featured['name']); ?>">
        </div>
    </div>
    <div class="divider-overlay"></div>
</section>
<?php endif; ?>

<!-- BLOQUE 3 -->
<?php if (count($products) > 8): ?>
<div class="container">
    <div class="grid-premium">
        <?php foreach(array_slice($products, 8, 4) as $p): ?>
            <article class="card-premium">
                <div class="card-img">
                    <img src="<?php echo asset($p['image']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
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

<!-- RESEÑAS -->
<?php if (!empty($reviews)): ?>
<section class="reviews-section">
    <div class="container">
        <h2 class="section-title">Lo que dicen nuestros clientes:</h2>
        <div class="reviews-grid">
            <?php foreach($reviews as $r): ?>
            <div class="review-card">
                <div class="review-stars">
                    <?php for($i = 0; $i < $r['rating']; $i++): ?>
                        <i class="fas fa-star"></i>
                    <?php endfor; ?>
                </div>
                <p class="review-body">"<?php echo htmlspecialchars($r['body']); ?>"</p>
                <div class="review-author">
                    <div class="review-avatar">
                        <?php echo strtoupper(substr($r['name'], 0, 1)); ?>
                    </div>
                    <span><?php echo htmlspecialchars($r['name']); ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>