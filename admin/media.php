<?php
require_once '../config.php';
require_once '../inc/auth.php';

requireAdmin();

$message = '';
$error = '';

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['media_file'])) {
    $targetDir = "../uploads/";
    $fileName = basename($_FILES["media_file"]["name"]);
    $targetFilePath = $targetDir . time() . '_' . $fileName;
    $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

    $allowTypes = array('jpg', 'png', 'jpeg', 'gif', 'mp4');
    if (in_array(strtolower($fileType), $allowTypes)) {
        if (move_uploaded_file($_FILES["media_file"]["tmp_name"], $targetFilePath)) {
            $dbFileName = time() . '_' . $fileName;
            $originalName = $fileName;
            $category = $_POST['category'] ?? 'Uncategorized';
            
            $stmt = $pdo->prepare("INSERT INTO media (filename, original_name, category) VALUES (?, ?, ?)");
            if ($stmt->execute([$dbFileName, $originalName, $category])) {
                $message = "File uploaded successfully.";
            } else {
                $error = "Database error.";
            }
        } else {
            $error = "Sorry, there was an error uploading your file.";
        }
    } else {
        $error = "Sorry, only JPG, JPEG, PNG, GIF, & MP4 files are allowed.";
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT filename FROM media WHERE id = ?");
    $stmt->execute([$id]);
    $file = $stmt->fetch();
    
    if ($file) {
        $filePath = "../uploads/" . $file['filename'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        $stmt = $pdo->prepare("DELETE FROM media WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Media deleted.";
    }
}

// Fetch Media
$stmt = $pdo->query("SELECT * FROM media ORDER BY uploaded_at DESC");
$mediaItems = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Media Library - Overdrive Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Admin styles reused */
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: #1a1a1a; padding: 2rem; border-right: 1px solid #333; }
        .admin-content { flex: 1; padding: 2rem; background: #111; color: #fff; }
        .admin-nav a { display: block; padding: 1rem; color: #ccc; text-decoration: none; border-bottom: 1px solid #333; }
        .admin-nav a:hover, .admin-nav a.active { color: #e10600; }
        
        .media-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; margin-top: 2rem; }
        .media-item { background: #222; padding: 0.5rem; border: 1px solid #333; border-radius: 4px; position: relative; }
        .media-item img, .media-item video { width: 100%; height: 150px; object-fit: cover; border-radius: 2px; }
        .media-info { font-size: 0.8rem; color: #ccc; margin-top: 0.5rem; word-break: break-all; }
        .delete-btn { display: inline-block; margin-top: 0.5rem; color: #ff4444; text-decoration: none; font-size: 0.8rem; }
        
        .upload-form { background: #222; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem; border: 1px solid #333; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #ccc; }
        .form-group input, .form-group select { padding: 0.5rem; background: #333; border: 1px solid #444; color: #fff; width: 100%; max-width: 300px; }
        .btn { padding: 0.5rem 1rem; background: #e10600; color: #fff; border: none; cursor: pointer; }
        
        .alert { padding: 1rem; margin-bottom: 1rem; border-radius: 4px; }
        .alert-success { background: rgba(0, 255, 0, 0.1); color: #00ff00; border: 1px solid #00ff00; }
        .alert-error { background: rgba(255, 0, 0, 0.1); color: #ff0000; border: 1px solid #ff0000; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h2 style="color: #e10600; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 2rem;">Overdrive</h2>
            <nav class="admin-nav">
                <a href="index.php">Dashboard</a>
                <a href="products.php">Products</a>
                <a href="media.php" class="active">Media Library</a>
                <a href="../index.php" target="_blank">View Storefront</a>
                <a href="logout.php">Logout</a>
            </nav>
        </aside>
        <main class="admin-content">
            <h1>Media Library</h1>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="upload-form">
                <h3>Upload New Media</h3>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Select File</label>
                        <input type="file" name="media_file" required>
                    </div>
                    <div class="form-group">
                        <label>Category (Optional)</label>
                        <select name="category">
                            <option value="General">General</option>
                            <option value="German">German</option>
                            <option value="Japanese">Japanese</option>
                            <option value="BMW">BMW</option>
                            <option value="Porsche">Porsche</option>
                        </select>
                    </div>
                    <button type="submit" class="btn">Upload</button>
                </form>
            </div>

            <div class="media-grid">
                <?php foreach ($mediaItems as $item): ?>
                    <div class="media-item">
                        <?php if (strpos($item['filename'], '.mp4') !== false): ?>
                            <video src="../uploads/<?php echo $item['filename']; ?>" controls></video>
                        <?php else: ?>
                            <img src="../uploads/<?php echo $item['filename']; ?>" alt="<?php echo htmlspecialchars($item['original_name']); ?>">
                        <?php endif; ?>
                        <div class="media-info">
                            <strong><?php echo htmlspecialchars($item['category']); ?></strong><br>
                            <?php echo htmlspecialchars($item['original_name']); ?>
                        </div>
                        <a href="?delete=<?php echo $item['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure?')">Delete</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</body>
</html>
