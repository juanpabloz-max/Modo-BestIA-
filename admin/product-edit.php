<?php
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/database.php';
start_session_once();

if (!isset($_SESSION['admin'])) { 
    header('Location: login.php'); 
    exit; 
}

$pdo = getPDO();
$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors  = [];
$success = false;

// --- ELIMINAR IMAGEN ADICIONAL ---
if (isset($_GET['delete_img']) && $id) {
    $del_id = (int)$_GET['delete_img'];
    $stmt = $pdo->prepare("DELETE FROM product_images WHERE id = ? AND product_id = ?");
    $stmt->execute([$del_id, $id]);
    header('Location: product-edit.php?id=' . $id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $price       = $_POST['price'] ?? '';
    $stock       = $_POST['stock'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $nutrition   = trim($_POST['nutrition_info'] ?? '');
    $usage       = trim($_POST['usage_instructions'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);

    if (empty($name))                          $errors[] = 'El nombre es obligatorio.';
    if (!is_numeric($price) || $price < 0)     $errors[] = 'El precio debe ser un número válido.';
    if (!is_numeric($stock) || $stock < 0)     $errors[] = 'El stock debe ser un número válido.';

    if (empty($errors)) {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($name));

        // Imagen principal
        $image_path = null;
        if (!empty($_FILES['image']['name'])) {
            $allowed = ['image/jpeg', 'image/png', 'image/webp'];
            $mime    = mime_content_type($_FILES['image']['tmp_name']);
            if (!in_array($mime, $allowed)) {
                $errors[] = 'Formato de imagen no válido. Usá JPG, PNG o WEBP.';
            } else {
                $ext        = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename   = $slug . '-' . time() . '.' . $ext;
                $upload_dir = __DIR__ . '/../../assets/img/';
                move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename);
                $image_path = 'assets/img/' . $filename;
            }
        }

        if (empty($errors)) {
            if ($id) {
                if ($image_path) {
                    $stmt = $pdo->prepare('UPDATE products SET name=?, slug=?, price=?, stock=?, description=?, nutrition_info=?, usage_instructions=?, category_id=?, image=? WHERE id=?');
                    $stmt->execute([$name, $slug, $price, $stock, $description, $nutrition, $usage, $category_id, $image_path, $id]);
                } else {
                    $stmt = $pdo->prepare('UPDATE products SET name=?, slug=?, price=?, stock=?, description=?, nutrition_info=?, usage_instructions=?, category_id=? WHERE id=?');
                    $stmt->execute([$name, $slug, $price, $stock, $description, $nutrition, $usage, $category_id, $id]);
                }
            } else {
                $stmt = $pdo->prepare('INSERT INTO products (name, slug, price, stock, description, nutrition_info, usage_instructions, category_id, image) VALUES (?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$name, $slug, $price, $stock, $description, $nutrition, $usage, $category_id, $image_path]);
                $id = $pdo->lastInsertId();
            }

            // Imágenes adicionales
            if (!empty($_FILES['extra_images']['name'][0])) {
                $allowed    = ['image/jpeg', 'image/png', 'image/webp'];
                $upload_dir = __DIR__ . '/../../assets/img/';
                $position   = 1;

                foreach($_FILES['extra_images']['tmp_name'] as $key => $tmp) {
                    if (empty($tmp)) continue;
                    $mime = mime_content_type($tmp);
                    if (!in_array($mime, $allowed)) continue;

                    $ext      = pathinfo($_FILES['extra_images']['name'][$key], PATHINFO_EXTENSION);
                 $short_slug = substr($slug, 0, 30);
$filename = $short_slug . '-extra-' . uniqid() . '-' . $key . '.' . $ext;
                    move_uploaded_file($tmp, $upload_dir . $filename);

                    $stmt = $pdo->prepare("INSERT INTO product_images (product_id, path, position) VALUES (?, ?, ?)");
                    $stmt->execute([$id, 'assets/img/' . $filename, $position]);
                    $position++;
                }
            }

            $success = true;
        }
    }
}

// Cargar producto
$product = [
    'name' => '', 'price' => '', 'stock' => '',
    'description' => '', 'nutrition_info' => '',
    'usage_instructions' => '', 'category_id' => 0, 'image' => ''
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if ($found) $product = $found;
}

// Imágenes adicionales
$extra_images = [];
if ($id) {
    $stmt_imgs = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY position ASC");
    $stmt_imgs->execute([$id]);
    $extra_images = $stmt_imgs->fetchAll();
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $id ? 'Editar' : 'Nuevo'; ?> Producto — Admin Modo BestIA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f4f7f9; color: #1a1a1a; }
        .admin-layout { display: flex; min-height: 100vh; }
        .sidebar {
            width: 240px; background: #020f3d; color: white;
            display: flex; flex-direction: column; padding: 30px 0;
            position: fixed; height: 100vh; z-index: 100;
        }
        .sidebar-logo { padding: 0 25px 30px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .sidebar-logo h2 { font-size: 1.1rem; font-weight: 700; color: #0aa9da; }
        .sidebar-logo p  { font-size: 0.8rem; color: rgba(255,255,255,0.5); margin-top: 4px; }
        .sidebar a {
            display: flex; align-items: center; gap: 12px; padding: 12px 25px;
            color: rgba(255,255,255,0.7); text-decoration: none;
            font-size: 0.9rem; font-weight: 600; transition: all 0.2s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(10,169,218,0.15); color: #0aa9da; border-left: 3px solid #0aa9da;
        }
        .sidebar a i { width: 18px; text-align: center; }
        .sidebar-bottom { margin-top: auto; padding: 20px 25px; border-top: 1px solid rgba(255,255,255,0.1); }
        .sidebar-bottom a { color: rgba(255,255,255,0.5); font-size: 0.85rem; padding: 0; }
        .sidebar-bottom a:hover { background: none; border: none; color: #e53e3e; }
        .admin-main { margin-left: 240px; flex: 1; padding: 35px; }
        .admin-topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .admin-topbar h1 { font-size: 1.6rem; font-weight: 700; }
        .btn-admin {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 10px 18px; background: #020f3d; color: white;
            border-radius: 8px; text-decoration: none; font-size: 0.85rem;
            font-weight: 600; transition: 0.2s; border: none; cursor: pointer;
        }
        .btn-admin:hover { background: #0aa9da; color: white; }
        .btn-admin.green { background: #2e7d32; }
        .btn-admin.green:hover { background: #1b5e20; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .admin-card { background: white; border-radius: 14px; padding: 28px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .admin-card h3 {
            font-size: 1rem; font-weight: 700; color: #020f3d;
            margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #eee;
            display: flex; align-items: center; gap: 8px;
        }
        .admin-card h3 i { color: #0aa9da; }
        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block; font-size: 0.82rem; font-weight: 600; color: #555;
            margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 10px 14px; border: 1px solid #ddd;
            border-radius: 8px; font-size: 0.9rem; font-family: 'Inter', sans-serif;
            outline: none; transition: border-color 0.3s; background: #fafafa;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #0aa9da; background: white;
        }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .image-preview-box {
            width: 100%; height: 200px; border: 2px dashed #ddd; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden; margin-bottom: 10px; background: #fafafa;
            cursor: pointer; transition: border-color 0.3s;
        }
        .image-preview-box:hover { border-color: #0aa9da; }
        .image-preview-box img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .image-preview-box .placeholder { text-align: center; color: #aaa; }
        .image-preview-box .placeholder i { font-size: 2rem; margin-bottom: 8px; display: block; }
        .image-preview-box .placeholder p { font-size: 0.85rem; }
        .alert { padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: flex-start; gap: 10px; font-size: 0.9rem; }
        .alert-error   { background: #fdecea; color: #c0392b; }
        .alert-success { background: #e8f5e9; color: #2e7d32; }
        .alert ul { margin: 6px 0 0 18px; }
        .alert ul li { margin-bottom: 3px; }
        .form-actions { display: flex; gap: 12px; margin-top: 25px; align-items: center; }

        /* Imágenes adicionales */
       .extra-images-grid {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 15px;
}

.extra-img-item {
    position: relative !important;
    width: calc(25% - 10px) !important;
    min-width: 120px !important;
    height: auto !important;
    aspect-ratio: 1 / 1 !important;
}

.extra-img-item img {
    width: 100% !important;
    height: 100% !important;
    object-fit: contain !important;
    border-radius: 8px;
    border: 1px solid #eee;
    background: #f8f8f8;
    padding: 3px;

        }
        .btn-delete-img {
            position: absolute; top: -6px; right: -6px;
            width: 20px; height: 20px; background: #c0392b; color: white;
            border-radius: 50%; display: flex; align-items: center;
            justify-content: center; font-size: 0.65rem;
            text-decoration: none; transition: 0.2s;
        }
        .btn-delete-img:hover { background: #96281b; color: white; }

        @media (max-width: 900px) {
            .sidebar { display: none; }
            .admin-main { margin-left: 0; padding: 20px; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="admin-layout">

    <aside class="sidebar">
        <div class="sidebar-logo">
            <h2>Modo BestIA</h2>
            <p>Panel Admin</p>
        </div>
        <a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="products.php" class="active"><i class="fas fa-box"></i> Productos</a>
        <a href="orders.php"><i class="fas fa-shopping-bag"></i> Pedidos</a>
        <a href="<?php echo url('index.php'); ?>" target="_blank"><i class="fas fa-external-link-alt"></i> Ver tienda</a>
        <div class="sidebar-bottom">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
        </div>
    </aside>

    <main class="admin-main">
        <div class="admin-topbar">
            <h1><?php echo $id ? 'Editar producto' : 'Nuevo producto'; ?></h1>
            <a href="products.php" class="btn-admin">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Producto guardado correctamente. <a href="products.php" style="color:#2e7d32; font-weight:600;">Ver productos</a></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <div>
                    <strong>Corregí los siguientes errores:</strong>
                    <ul>
                        <?php foreach($errors as $e): ?>
                            <li><?php echo $e; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <div class="form-grid">

                <!-- COLUMNA IZQUIERDA -->
                <div>
                    <div class="admin-card" style="margin-bottom: 25px;">
                        <h3><i class="fas fa-info-circle"></i> Información básica</h3>

                        <div class="form-group">
                            <label>Nombre del producto *</label>
                            <input type="text" name="name" 
                                   value="<?php echo htmlspecialchars($product['name']); ?>" 
                                   placeholder="Ej: Whey Protein 3kg">
                        </div>

                        <div class="form-group">
                            <label>Categoría</label>
                            <select name="category_id">
                                <option value="0">Sin categoría</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"
                                        <?php echo $product['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Precio (ARS) *</label>
                            <input type="number" name="price" step="0.01" min="0"
                                   value="<?php echo htmlspecialchars($product['price']); ?>"
                                   placeholder="0.00">
                        </div>

                        <div class="form-group">
                            <label>Stock *</label>
                            <input type="number" name="stock" min="0"
                                   value="<?php echo htmlspecialchars($product['stock']); ?>"
                                   placeholder="0">
                        </div>
                    </div>

                    <div class="admin-card">
                        <h3><i class="fas fa-align-left"></i> Descripciones</h3>

                        <div class="form-group">
                            <label>Descripción general</label>
                            <textarea name="description" placeholder="Descripción del producto..."><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Info nutricional</label>
                            <textarea name="nutrition_info" placeholder="Calorías, proteínas, carbohidratos..."><?php echo htmlspecialchars($product['nutrition_info'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Uso sugerido</label>
                            <textarea name="usage_instructions" placeholder="Cómo y cuándo tomarlo..."><?php echo htmlspecialchars($product['usage_instructions'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- COLUMNA DERECHA -->
                <div>
                    <div class="admin-card" style="margin-bottom: 25px;">
                        <h3><i class="fas fa-image"></i> Imagen principal</h3>

                        <div class="image-preview-box" onclick="document.getElementById('image-input').click()">
                            <?php if (!empty($product['image'])): ?>
                                <img id="preview-img" src="<?php echo asset($product['image']); ?>" alt="Preview">
                            <?php else: ?>
                                <div class="placeholder" id="preview-placeholder">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p>Clic para subir imagen</p>
                                    <p style="font-size:0.75rem; margin-top:4px;">JPG, PNG o WEBP</p>
                                </div>
                                <img id="preview-img" src="" alt="Preview" style="display:none;">
                            <?php endif; ?>
                        </div>

                        <input type="file" id="image-input" name="image" 
                               accept="image/jpeg,image/png,image/webp" 
                               style="display:none;">

                        <p style="font-size:0.8rem; color:#888; margin-top:8px;">
                            <?php echo $id ? 'Dejá vacío para mantener la imagen actual.' : 'Subí una imagen para el producto.'; ?>
                        </p>
                    </div>

                    <!-- IMÁGENES ADICIONALES -->
                    <?php if ($id): ?>
                    <div class="admin-card">
                        <h3><i class="fas fa-images"></i> Imágenes adicionales</h3>

                        <?php if (!empty($extra_images)): ?>
                            <div class="extra-images-grid">
                                <?php foreach($extra_images as $img): ?>
                                    <div class="extra-img-item">
                                        <img src="<?php echo asset($img['path']); ?>" alt="Imagen adicional">
                                        <a href="product-edit.php?id=<?php echo $id; ?>&delete_img=<?php echo $img['id']; ?>" 
                                           class="btn-delete-img"
                                           onclick="return confirm('¿Eliminar esta imagen?')">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Agregar imágenes</label>
                            <input type="file" name="extra_images[]" multiple 
                                   accept="image/jpeg,image/png,image/webp">
                            <p style="font-size:0.8rem; color:#888; margin-top:6px;">
                                Podés seleccionar varias imágenes a la vez.
                            </p>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="admin-card">
                        <h3><i class="fas fa-images"></i> Imágenes adicionales</h3>
                        <p style="color:#888; font-size:0.9rem;">Guardá el producto primero para poder agregar imágenes adicionales.</p>
                    </div>
                    <?php endif; ?>

                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn-admin green">
                    <i class="fas fa-save"></i> Guardar producto
                </button>
                <a href="products.php" class="btn-admin">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    </main>
</div>

<script>
document.getElementById('image-input').addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = document.getElementById('preview-img');
        const placeholder = document.getElementById('preview-placeholder');
        img.src = e.target.result;
        img.style.display = 'block';
        if (placeholder) placeholder.style.display = 'none';
    };
    reader.readAsDataURL(file);
});
</script>

</body>
</html>