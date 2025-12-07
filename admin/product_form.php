<?php
require_once '../config.php';
require_once '../inc/auth.php';

requireAdmin();

$id = $_GET['id'] ?? null;
$product = null;
$images = [];
$options = [];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    // Fetch Images
    $stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ?");
    $stmt->execute([$id]);
    $images = $stmt->fetchAll();

    // Fetch Options
    $stmt = $pdo->prepare("SELECT * FROM product_options WHERE product_id = ?");
    $stmt->execute([$id]);
    $options = $stmt->fetchAll();
}

// Fetch Categories
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll();

// Handle Form Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    $category_id = $_POST['category_id'];
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $image_url = $_POST['image_url']; // Main image

    try {
        $pdo->beginTransaction();

        if ($id) {
            $stmt = $pdo->prepare("UPDATE products SET title=?, price=?, description=?, category_id=?, image_url=? WHERE id=?");
            $stmt->execute([$title, $price, $description, $category_id, $image_url, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (title, slug, price, description, category_id, image_url) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $slug, $price, $description, $category_id, $image_url]);
            $id = $pdo->lastInsertId();
        }

        // Handle Additional Images
        // For simplicity, we'll just delete and re-insert for now or handle via AJAX in a real app
        // Here we will just handle the main image update above. 
        // A full image manager would require file uploads which is complex for this single file.
        // Let's assume user adds image URLs manually for now as per previous pattern.
        
        if (isset($_POST['new_images']) && is_array($_POST['new_images'])) {
            $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
            foreach ($_POST['new_images'] as $url) {
                if (!empty($url)) $stmt->execute([$id, $url]);
            }
        }

        // Handle Options
        // Clear old options and re-insert (simple way)
        if ($id) {
            $pdo->prepare("DELETE FROM product_options WHERE product_id = ?")->execute([$id]);
        }
        
        if (isset($_POST['options']) && is_array($_POST['options'])) {
            $stmt = $pdo->prepare("INSERT INTO product_options (product_id, option_group, option_value, price_modifier) VALUES (?, ?, ?, ?)");
            foreach ($_POST['options'] as $opt) {
                if (!empty($opt['group']) && !empty($opt['value'])) {
                    $stmt->execute([$id, $opt['group'], $opt['value'], $opt['price'] ?? 0]);
                }
            }
        }

        $pdo->commit();
        header("Location: products.php?msg=saved");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error saving product: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $id ? 'Edit' : 'Add'; ?> Product - Overdrive Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container { max-width: 800px; margin: 2rem auto; padding: 2rem; background: #1a1a1a; border: 1px solid #333; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #ccc; }
        .form-control { width: 100%; padding: 0.8rem; background: #222; border: 1px solid #444; color: #fff; }
        .row { display: flex; gap: 1rem; }
        .col { flex: 1; }
        .dynamic-list { margin-top: 0.5rem; }
        .dynamic-item { display: flex; gap: 0.5rem; margin-bottom: 0.5rem; }
    </style>
</head>
<body>
    <div class="admin-container">
        <h1 style="color: #e10600; margin-bottom: 2rem;"><?php echo $id ? 'Edit' : 'Add'; ?> Product</h1>
        
        <form method="POST">
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($product['title'] ?? ''); ?>" required>
            </div>
            
            <div class="row">
                <div class="col form-group">
                    <label>Price</label>
                    <input type="number" step="0.01" name="price" class="form-control" value="<?php echo htmlspecialchars($product['price'] ?? ''); ?>" required>
                </div>
                <div class="col form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($product['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Main Image URL</label>
                <input type="text" name="image_url" class="form-control" value="<?php echo htmlspecialchars($product['image_url'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="5"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
            </div>

            <!-- Additional Images -->
            <div class="form-group">
                <label>Additional Images (URLs)</label>
                <div id="image-list">
                    <?php foreach ($images as $img): ?>
                        <div class="dynamic-item">
                            <input type="text" name="new_images[]" class="form-control" value="<?php echo htmlspecialchars($img['image_url']); ?>">
                            <button type="button" class="btn btn-outline" onclick="this.parentElement.remove()">X</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-sm" onclick="addImageField()">+ Add Image</button>
            </div>

            <!-- Options -->
            <div class="form-group">
                <label>Product Options (Size, Color, etc.)</label>
                <div id="option-list">
                    <?php foreach ($options as $i => $opt): ?>
                        <div class="dynamic-item">
                            <input type="text" name="options[<?php echo $i; ?>][group]" class="form-control" placeholder="Group (e.g. Size)" value="<?php echo htmlspecialchars($opt['option_group']); ?>">
                            <input type="text" name="options[<?php echo $i; ?>][value]" class="form-control" placeholder="Value (e.g. M)" value="<?php echo htmlspecialchars($opt['option_value']); ?>">
                            <input type="number" step="0.01" name="options[<?php echo $i; ?>][price]" class="form-control" placeholder="Price Mod" value="<?php echo htmlspecialchars($opt['price_modifier']); ?>">
                            <button type="button" class="btn btn-outline" onclick="this.parentElement.remove()">X</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-sm" onclick="addOptionField()">+ Add Option</button>
            </div>

            <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                <button type="submit" class="btn">Save Product</button>
                <a href="products.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        function addImageField() {
            const div = document.createElement('div');
            div.className = 'dynamic-item';
            div.innerHTML = `
                <input type="text" name="new_images[]" class="form-control" placeholder="Image URL">
                <button type="button" class="btn btn-outline" onclick="this.parentElement.remove()">X</button>
            `;
            document.getElementById('image-list').appendChild(div);
        }

        let optIndex = <?php echo count($options); ?>;
        function addOptionField() {
            const div = document.createElement('div');
            div.className = 'dynamic-item';
            div.innerHTML = `
                <input type="text" name="options[${optIndex}][group]" class="form-control" placeholder="Group (e.g. Size)">
                <input type="text" name="options[${optIndex}][value]" class="form-control" placeholder="Value (e.g. M)">
                <input type="number" step="0.01" name="options[${optIndex}][price]" class="form-control" placeholder="Price Mod">
                <button type="button" class="btn btn-outline" onclick="this.parentElement.remove()">X</button>
            `;
            document.getElementById('option-list').appendChild(div);
            optIndex++;
        }
    </script>
</body>
</html>
