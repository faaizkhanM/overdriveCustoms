<?php
$pageTitle = "Home";
require_once 'inc/header.php';

// Fetch featured products (e.g., first 4)
$stmt = $pdo->query("SELECT * FROM products WHERE visible = 1 ORDER BY created_at DESC LIMIT 4");
$featuredProducts = $stmt->fetchAll();

// Fetch Site Settings
$settings = [];
$stmt = $pdo->query("SELECT * FROM site_settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$heroHeading = !empty($settings['hero_heading']) ? $settings['hero_heading'] : 'OVERDRIVE';
$heroSubheading = !empty($settings['hero_subheading']) ? $settings['hero_subheading'] : 'FUEL YOUR PASSION';
$heroVideo = !empty($settings['hero_video']) ? $settings['hero_video'] : '';
?>

<!-- Hero Section -->
<section class="hero">
    <?php if ($heroVideo): ?>
        <video autoplay muted loop playsinline class="hero-video">
            <source src="<?php echo $heroVideo; ?>" type="video/mp4">
        </video>
    <?php endif; ?>
    <div class="hero-content">
        <h1><?php echo htmlspecialchars($heroHeading); ?></h1>
        <p class="hero-subheading"><?php echo htmlspecialchars($heroSubheading); ?></p>
        <div class="hero-actions">
            <a href="shop.php" class="btn">Visit Shop</a>
            <button class="btn btn-outline" onclick="document.querySelector('.support-bubble').click()">I have a question</button>
        </div>
    </div>
</section>

<div class="container">
    <!-- Featured Collections -->
    <h2 class="section-title">Collections</h2>
    <div class="collections-grid">
        <div class="collection-card">
            <img src="assets/img/german-collection.jpg" alt="German Collection" onerror="this.src='https://placehold.co/600x400/111/e10600?text=German+Collection'">
            <div class="collection-info">
                <h3>German Collection</h3>
                <p>Precision engineering meets street style.</p>
                <a href="shop.php?category=german" class="btn">Shop Now</a>
            </div>
        </div>
        <div class="collection-card">
            <img src="assets/img/japanese-collection.jpg" alt="Japanese Collection" onerror="this.src='https://placehold.co/600x400/111/e10600?text=Japanese+Collection'">
            <div class="collection-info">
                <h3>Japanese Collection</h3>
                <p>JDM legends and drift culture.</p>
                <a href="shop.php?category=japanese" class="btn">Shop Now</a>
            </div>
        </div>
    </div>

    <!-- Product Highlights -->
    <h2 class="section-title">Latest Drops</h2>
    <div class="product-grid">
        <?php foreach ($featuredProducts as $product): ?>
            <div class="product-card">
                <div class="product-img">
                    <img src="<?php echo htmlspecialchars($product['image_url'] ?: 'assets/img/placeholder.jpg'); ?>" 
                         alt="<?php echo htmlspecialchars($product['title']); ?>"
                         onerror="this.src='https://placehold.co/400x400/222/e10600?text=Product'">
                </div>
                <div class="product-details">
                    <h3 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                    <span class="product-price">$<?php echo htmlspecialchars($product['price']); ?></span>
                    <button class="btn" style="width: 100%" onclick="addToCart(<?php echo $product['id']; ?>)">Add to Cart</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Story/Highlights -->
    <section style="margin-bottom: 4rem; display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: center;">
        <div>
            <h2 style="color: #e10600; font-size: 2.5rem; margin-bottom: 1rem;">Welcome to M Town</h2>
            <p style="color: #ccc; margin-bottom: 1.5rem;">1200 HP BMW — Where the streets are always wet and the tires are always smoking. Experience the thrill of the ultimate driving machine through our exclusive M-Town collection.</p>
            <a href="shop.php?category=german" class="btn btn-outline">Explore M Town</a>
        </div>
        <div>
            <img src="assets/img/m-town.jpg" alt="M Town" style="border-radius: 4px;" onerror="this.src='https://placehold.co/600x400/111/e10600?text=M+Town'">
        </div>
    </section>
</div>

<?php require_once 'inc/footer.php'; ?>
