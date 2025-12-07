<?php
$pageTitle = "My Account";
require_once __DIR__ . '/../inc/header.php';
require_once __DIR__ . '/../includes/session_check.php';

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>

<div class="container" style="padding: 4rem 0;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 style="color: #e10600;">My Account</h1>
        <a href="<?php echo BASE_URL; ?>auth/logout.php" class="btn btn-outline">Logout</a>
    </div>

    <div class="account-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
        <!-- Orders -->
        <a href="orders.php" class="account-card" style="background: #1a1a1a; padding: 2rem; border-radius: 8px; text-decoration: none; color: #fff; transition: transform 0.2s;">
            <h3 style="margin-bottom: 1rem; color: #e10600;">My Orders</h3>
            <p style="color: #888;">Track and view your order history.</p>
        </a>

        <!-- Addresses -->
        <a href="addresses.php" class="account-card" style="background: #1a1a1a; padding: 2rem; border-radius: 8px; text-decoration: none; color: #fff; transition: transform 0.2s;">
            <h3 style="margin-bottom: 1rem; color: #e10600;">Addresses</h3>
            <p style="color: #888;">Manage your shipping addresses.</p>
        </a>

        <!-- Wishlist -->
        <a href="wishlist.php" class="account-card" style="background: #1a1a1a; padding: 2rem; border-radius: 8px; text-decoration: none; color: #fff; transition: transform 0.2s;">
            <h3 style="margin-bottom: 1rem; color: #e10600;">Wishlist</h3>
            <p style="color: #888;">View your saved items.</p>
        </a>
    </div>
</div>

<style>
    .account-card:hover {
        transform: translateY(-5px);
        background: #222 !important;
    }
</style>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
