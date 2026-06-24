<nav class="site-header">
  <div class="logo">
    <a href="<?php echo url('index.php'); ?>">
      <img src="<?php echo asset('assets/img/logomodo_2.jpeg'); ?>" alt="Modo BestIA">
      <span class="brand">Modo BestIA</span>
    </a>
  </div>

  <button class="nav-toggle" id="nav-toggle" aria-label="Abrir menú">
    <span></span>
    <span></span>
    <span></span>
  </button>

  <div class="nav" id="nav-menu">
    <a href="<?php echo url('index.php'); ?>" class="nav-link">Inicio</a>
    <a href="<?php echo url('products.php'); ?>" class="nav-link">Productos</a>
    <a href="<?php echo url('combos.php'); ?>" class="nav-link">Combos</a>
    <a href="<?php echo url('cart.php'); ?>" class="nav-link nav-cart">
      Carrito
      <span id="cart-count"><?php echo total_cart_items(); ?></span>
    </a>
    <a href="<?php echo url('admin/login.php'); ?>" class="nav-link">Admin</a>
  </div>
</nav>

<script>
document.getElementById('nav-toggle').addEventListener('click', function() {
    document.getElementById('nav-menu').classList.toggle('open');
    this.classList.toggle('active');
});

document.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', () => {
        document.getElementById('nav-menu').classList.remove('open');
        document.getElementById('nav-toggle').classList.remove('active');
    });
});
</script>