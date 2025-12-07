<?php
require_once '../config.php';
require_once '../inc/auth.php';

requireAdmin();

// --- Analytics Queries ---

// 1. Total Revenue
$stmt = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status != 'Cancelled'");
$totalRevenue = $stmt->fetchColumn() ?: 0;

// 2. Orders Count
$stmt = $pdo->query("SELECT COUNT(*) FROM orders");
$orderCount = $stmt->fetchColumn();

// 3. Products Count
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$productCount = $stmt->fetchColumn();

// 4. User Count
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'");
$userCount = $stmt->fetchColumn();

// 5. Recent Orders
$stmt = $pdo->query("
    SELECT o.*, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recentOrders = $stmt->fetchAll();

// 6. Traffic (Page Views Today)
$stmt = $pdo->query("SELECT COUNT(*) FROM analytics WHERE DATE(created_at) = CURDATE()");
$viewsToday = $stmt->fetchColumn();

// 7. Best Selling Products
$stmt = $pdo->query("
    SELECT p.title, SUM(oi.quantity) as sold
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY p.id
    ORDER BY sold DESC
    LIMIT 5
");
$bestSellers = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Overdrive</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: #1a1a1a; padding: 2rem; border-right: 1px solid #333; }
        .admin-content { flex: 1; padding: 2rem; background: #111; color: #fff; }
        .admin-nav a { display: block; padding: 1rem; color: #ccc; text-decoration: none; border-bottom: 1px solid #333; transition: color 0.3s; }
        .admin-nav a:hover, .admin-nav a.active { color: #e10600; }
        
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; margin-top: 2rem; }
        .stat-card { background: #222; padding: 2rem; border-radius: 8px; text-align: center; border: 1px solid #333; }
        .stat-card h3 { font-size: 2.5rem; color: #e10600; margin: 0; }
        .stat-card p { color: #ccc; margin-top: 0.5rem; text-transform: uppercase; letter-spacing: 1px; font-size: 0.9rem; }
        
        .section-header { margin-top: 3rem; margin-bottom: 1.5rem; border-bottom: 1px solid #333; padding-bottom: 0.5rem; color: #fff; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; background: #1a1a1a; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #333; }
        th { color: #888; text-transform: uppercase; font-size: 0.8rem; }
        
        .header-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid #333; padding-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h2 style="color: #e10600; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 2rem;">Overdrive</h2>
            <nav class="admin-nav">
                <a href="index.php" class="active">Dashboard</a>
                <a href="products.php">Products</a>
                <a href="orders.php">Orders</a>
                <a href="users.php">Users</a>
                <a href="media.php">Media Library</a>
                <a href="settings.php">Settings</a>
                <a href="../index.php" target="_blank">View Storefront</a>
                <a href="../auth/logout.php">Logout</a>
            </nav>
        </aside>
        <main class="admin-content">
            <div class="header-bar">
                <h1>Dashboard</h1>
                <span>Welcome Admin</span>
            </div>

            <!-- Stats Grid -->
            <div class="dashboard-grid">
                <div class="stat-card">
                    <h3>$<?php echo number_format($totalRevenue, 2); ?></h3>
                    <p>Total Revenue</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $orderCount; ?></h3>
                    <p>Total Orders</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $viewsToday; ?></h3>
                    <p>Page Views Today</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $userCount; ?></h3>
                    <p>Customers</p>
                </div>
            </div>

            <!-- Recent Orders -->
            <h3 class="section-header">Recent Orders</h3>
            <?php if (empty($recentOrders)): ?>
                <p>No orders yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo htmlspecialchars($order['email']); ?></td>
                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td>
                                    <span style="color: <?php echo $order['status'] === 'Pending' ? '#ffc107' : ($order['status'] === 'Cancelled' ? '#dc3545' : '#28a745'); ?>">
                                        <?php echo htmlspecialchars($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j', strtotime($order['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top: 1rem; text-align: right;">
                    <a href="orders.php" style="color: #e10600;">View All Orders &rarr;</a>
                </div>
            <?php endif; ?>

            <!-- Best Sellers -->
            <h3 class="section-header">Best Selling Products</h3>
            <?php if (empty($bestSellers)): ?>
                <p>No sales data yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Units Sold</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bestSellers as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['title']); ?></td>
                                <td><?php echo $item['sold']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

        </main>
    </div>
</body>
</html>
