<?php
require_once '../config.php';
require_once '../inc/auth.php';

requireAdmin();

$message = '';
$error = '';

// Handle Create/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    $title = $_POST['title'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    $category_id = $_POST['category_id'];
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $image_url = $_POST['image_url'] ?? '';

    if ($action === 'create') {
        $stmt = $pdo->prepare("INSERT INTO products (title, slug, price, description, category_id, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $slug, $price, $description, $category_id, $image_url])) {
            $message = "Product created successfully.";
        } else {
            $error = "Error creating product.";
        }
    } elseif ($action === 'edit') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE products SET title=?, price=?, description=?, category_id=?, image_url=? WHERE id=?");
        if ($stmt->execute([$title, $price, $description, $category_id, $image_url, $id])) {
            $message = "Product updated successfully.";
        } else {
            $error = "Error updating product.";
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Product deleted.";
}

// Fetch Products
$stmt = $pdo->query("SELECT p.*, c.title as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
$products = $stmt->fetchAll();

// Fetch Categories for Dropdown
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Overdrive Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Admin styles reused */
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: #1a1a1a; padding: 2rem; border-right: 1px solid #333; }
        .admin-content { flex: 1; padding: 2rem; background: #111; color: #fff; }
        .admin-nav a { display: block; padding: 1rem; color: #ccc; text-decoration: none; border-bottom: 1px solid #333; }
        .admin-nav a:hover, .admin-nav a.active { color: #e10600; }
        
        .product-table { width: 100%; border-collapse: collapse; margin-top: 2rem; background: #222; }
        .product-table th, .product-table td { padding: 1rem; text-align: left; border-bottom: 1px solid #333; color: #ccc; }
        .product-table th { background: #1a1a1a; color: #e10600; text-transform: uppercase; font-size: 0.9rem; }
        .product-table tr:hover { background: #2a2a2a; }
        
        .btn { padding: 0.5rem 1rem; background: #e10600; color: #fff; border: none; cursor: pointer; text-decoration: none; border-radius: 4px; display: inline-block; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.8rem; }
        .btn-delete { background: #ff4444; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; }
        .modal-content { background: #222; width: 500px; margin: 100px auto; padding: 2rem; border-radius: 8px; border: 1px solid #333; }
        .close { float: right; font-size: 1.5rem; cursor: pointer; color: #ccc; }
        
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #ccc; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 0.5rem; background: #333; border: 1px solid #444; color: #fff; box-sizing: border-box; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h2 style="color: #e10600; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 2rem;">Overdrive</h2>
            <nav class="admin-nav">
                <a href="index.php">Dashboard</a>
                <a href="products.php" class="active">Products</a>
                <a href="orders.php">Orders</a>
                <a href="users.php">Users</a>
                <a href="media.php">Media Library</a>
                <a href="settings.php">Settings</a>
                <a href="../index.php" target="_blank">View Storefront</a>
                <a href="../auth/logout.php">Logout</a>
            </nav>
        </aside>
        <main class="admin-content">
            <div class="header-bar" style="display: flex; justify-content: space-between; align-items: center;">
                <h1>Products</h1>
                <a href="product_form.php" class="btn">Add New Product</a>
            </div>
            
            <?php if ($message): ?>
                <div style="padding: 1rem; background: rgba(0,255,0,0.1); color: #00ff00; margin-bottom: 1rem;"><?php echo $message; ?></div>
            <?php endif; ?>

            <table class="product-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Price</th>
                        <th>Category</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($product['title']); ?></td>
                            <td>$<?php echo htmlspecialchars($product['price']); ?></td>
                            <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                            <td>
                                <a href="product_form.php?id=<?php echo $product['id']; ?>" class="btn btn-sm">Edit</a>
                                <a href="?delete=<?php echo $product['id']; ?>" class="btn btn-sm btn-delete" onclick="return confirm('Are you sure?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </main>
    </div>

    <!-- Product Modal -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">Add Product</h2>
            <form method="POST" id="productForm">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id" id="productId">
                
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" id="title" required>
                </div>
                <div class="form-group">
                    <label>Price</label>
                    <input type="number" step="0.01" name="price" id="price" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" id="category_id">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Image URL (e.g., assets/img/products/file.jpg)</label>
                    <input type="text" name="image_url" id="image_url">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="description" rows="4"></textarea>
                </div>
                <button type="submit" class="btn">Save Product</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(mode, data = null) {
            document.getElementById('productModal').style.display = 'block';
            if (mode === 'edit' && data) {
                document.getElementById('modalTitle').innerText = 'Edit Product';
                document.getElementById('formAction').value = 'edit';
                document.getElementById('productId').value = data.id;
                document.getElementById('title').value = data.title;
                document.getElementById('price').value = data.price;
                document.getElementById('category_id').value = data.category_id;
                document.getElementById('image_url').value = data.image_url;
                document.getElementById('description').value = data.description;
            } else {
                document.getElementById('modalTitle').innerText = 'Add Product';
                document.getElementById('formAction').value = 'create';
                document.getElementById('productForm').reset();
            }
        }

        function closeModal() {
            document.getElementById('productModal').style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('productModal')) {
                closeModal();
            }
        }
    </script>
</body>
</html>
