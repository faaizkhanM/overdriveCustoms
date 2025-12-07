<?php
require_once '../config.php';
require_once '../inc/auth.php';

requireAdmin();

$order_id = $_GET['id'] ?? null;
if (!$order_id) {
    header("Location: orders.php");
    exit;
}

// Fetch Order
$stmt = $pdo->prepare("
    SELECT o.*, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    echo "Order not found.";
    exit;
}

// Fetch Items
$stmt = $pdo->prepare("
    SELECT oi.*, p.title, p.image_url 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order #<?php echo $order['id']; ?> - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container { max-width: 900px; margin: 2rem auto; padding: 2rem; background: #1a1a1a; border: 1px solid #333; color: #fff; }
        .order-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #333; padding-bottom: 1rem; margin-bottom: 2rem; }
        .order-info { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem; }
        .info-box h3 { color: #e10600; margin-bottom: 1rem; }
        .info-box p { margin-bottom: 0.5rem; color: #ccc; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #333; }
        th { color: #888; }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="order-header">
            <h1>Order #<?php echo $order['id']; ?></h1>
            <a href="orders.php" class="btn btn-outline">Back to Orders</a>
        </div>

        <div class="order-info">
            <div class="info-box">
                <h3>Customer Details</h3>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                <p><strong>Date:</strong> <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                <p><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>
            </div>
            <div class="info-box">
                <h3>Shipping Info</h3>
                <p style="white-space: pre-line;"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
            </div>
        </div>

        <h3>Order Items</h3>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Options</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" width="50" height="50" style="object-fit: cover;">
                                <?php echo htmlspecialchars($item['title']); ?>
                            </div>
                        </td>
                        <td>
                            <?php 
                            if ($item['options']) {
                                $opts = json_decode($item['options'], true);
                                if ($opts) {
                                    foreach ($opts as $k => $v) {
                                        echo htmlspecialchars($k) . ": " . htmlspecialchars($v) . "<br>";
                                    }
                                }
                            } else {
                                echo "-";
                            }
                            ?>
                        </td>
                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="4" style="text-align: right; font-weight: bold;">Total</td>
                    <td style="font-weight: bold; color: #e10600;">$<?php echo number_format($order['total_amount'], 2); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
