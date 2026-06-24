// --- FUNCIÓN TOAST ---
function showToast(mensaje) {
    let toast = document.createElement('div');
    toast.className = 'toast-msg';
    toast.innerHTML = `<i class="fas fa-check-circle"></i> ${mensaje}`;
    document.body.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 100);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

// --- AGREGAR COMBO AL CARRITO ---
document.addEventListener('click', function(e) {
    const comboBtn = e.target.closest('.combo-btn-add');
    if (!comboBtn) return;
    e.preventDefault();

    const id = comboBtn.dataset.id;
    comboBtn.disabled = true;

    fetch('/modobestia/lib/add_combo_to_cart.php?id=' + encodeURIComponent(id))
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                const c = document.querySelector('#cart-count');
                if (c) c.textContent = data.items;
                showToast('🔥 ¡Combo agregado al carrito!');
                if (typeof fbq !== 'undefined') fbq('track', 'AddToCart'); 
            } else {
                showToast('❌ Error al agregar el combo');
            }
            comboBtn.disabled = false;
        })
        .catch(() => {
            showToast('⚠️ Error de conexión');
            comboBtn.disabled = false;
        });
});

// --- LÓGICA PARA AGREGAR PRODUCTO ---
document.addEventListener('click', function(e){
    const addBtn = e.target.closest('[data-add]');
    if (!addBtn) return;
    e.preventDefault();

    const id = addBtn.dataset.id;
    fetch('/modobestia/lib/add_to_cart.php?id=' + encodeURIComponent(id))
        .then(r => {
            if (!r.ok) throw new Error('Error en el servidor');
            return r.json();
        })
        .then(data => {
            if (data.ok) {
                const c = document.querySelector('#cart-count');
                if (c) c.textContent = data.items;
                showToast('🚀 ¡Producto al carrito!');
                 if (typeof fbq !== 'undefined') fbq('track', 'AddToCart');
            } else {
                showToast('❌ Error al agregar');
            }
        })
        .catch(() => showToast('⚠️ Error de conexión'));
});

// --- LÓGICA PARA ELIMINAR ---
document.addEventListener('click', function(e){
    const del = e.target.closest('.btn-delete');
    if (!del) return;
    e.preventDefault();
    const id = del.dataset.id;
    fetch('/modobestia/lib/remove_from_cart.php?id=' + encodeURIComponent(id))
        .then(r => {
            if (!r.ok) throw new Error('No se encontró el archivo');
            return r.json();
        })
        .then(data => {
            if (data.ok) { 
                location.reload(); 
            } else {
                showToast('❌ ' + (data.error || 'No se pudo eliminar'));
            }
        })
        .catch(err => console.error(err));
});

// --- SELECTOR DE CANTIDAD EN CARRITO ---
document.addEventListener('click', function(e) {
    const minus = e.target.closest('.btn-qty-minus');
    const plus  = e.target.closest('.btn-qty-plus');
    if (!minus && !plus) return;

    const btn = minus || plus;
    const id  = btn.dataset.id;
    const span = document.getElementById('qty-' + id);
    if (!span) return;

    let qty = parseInt(span.textContent);
    if (minus) qty--;
    if (plus)  qty++;
    if (qty < 0) return;

    fetch('/modobestia/lib/update_cart.php?id=' + encodeURIComponent(id) + '&qty=' + qty)
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                const cartCount = document.querySelector('#cart-count');
                if (cartCount) cartCount.textContent = data.items;
                if (qty === 0) {
                    location.reload();
                } else {
                    span.textContent = qty;
                    const row = btn.closest('tr');
                    if (row) {
                        const priceText = row.querySelector('.price').textContent;
                        const price = parseFloat(
                            priceText.replace('$ ', '').replace(/\./g, '').replace(',', '.')
                        );
                        const subtotalCell = row.querySelector('.subtotal');
                        if (subtotalCell) {
                            const subtotal = price * qty;
                            subtotalCell.textContent = '$ ' + subtotal.toLocaleString('es-AR', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        }
                    }
                }
            }
        })
        .catch(err => console.error(err));
});

// --- LÓGICA DE BUSCADOR Y EFECTOS ---
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('global-search');
    const products = document.querySelectorAll('.card-premium'); 
    const countText = document.getElementById('search-results-count');
    const clearBtn = document.getElementById('clear-search');

    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const value = e.target.value.toLowerCase().trim();
            let visibleCount = 0;

            if (clearBtn) {
                clearBtn.classList.toggle('hidden', value === "");
            }

            products.forEach(card => {
                const titleElement = card.querySelector('h3');
                if (!titleElement) return;
                const title = titleElement.textContent.toLowerCase();
                if (title.includes(value)) {
                    card.style.display = ""; 
                    setTimeout(() => {
                        card.style.opacity = "1";
                        card.style.transform = "scale(1)";
                    }, 10);
                    visibleCount++;
                } else {
                    card.style.opacity = "0";
                    card.style.transform = "scale(0.95)";
                    setTimeout(() => {
                        if(card.style.opacity === "0") card.style.display = "none";
                    }, 400);
                }
            });

            if (countText) {
                countText.textContent = value === "" ? "" : `Se encontraron ${visibleCount} productos`;
            }
        });
    }

    if (clearBtn && searchInput) {
        clearBtn.addEventListener('click', () => {
            searchInput.value = "";
            searchInput.dispatchEvent(new Event('input'));
            searchInput.focus();
        });
    }

    const observerOptions = { threshold: 0.1 };
    const scrollObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = "1";
                entry.target.style.transform = "translateY(0) scale(1)";
            }
        });
    }, observerOptions);

    products.forEach(card => {
        card.style.transition = "all 0.6s cubic-bezier(0.165, 0.84, 0.44, 1)";
        card.style.opacity = "0";
        card.style.transform = "translateY(30px) scale(0.95)";
        scrollObserver.observe(card);
    });

    const header = document.querySelector('.site-header');
    if (header) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }, { passive: true });
    }
});