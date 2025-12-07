<?php
$pageTitle = "Checkout";
require_once 'inc/header.php';

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

// Calculate Subtotal
$subtotal = 0;
$cartItems = [];
if (!empty($_SESSION['cart'])) {
    // Collect IDs
    $productIds = [];
    foreach ($_SESSION['cart'] as $item) {
        if (is_array($item)) $productIds[] = $item['product_id'];
    }

    if (!empty($productIds)) {
        $ids = implode(',', array_unique($productIds));
        $ids = preg_replace('/[^0-9,]/', '', $ids);
        
        if ($ids) {
            $stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $productMap = [];
            foreach ($products as $p) $productMap[$p['id']] = $p;

            foreach ($_SESSION['cart'] as $item) {
                if (!is_array($item)) continue;
                $pId = $item['product_id'];
                if (isset($productMap[$pId])) {
                    $product = $productMap[$pId];
                    $product['qty'] = $item['qty'];
                    $product['options'] = $item['options'];
                    $subtotal += $product['price'] * $item['qty'];
                    $cartItems[] = $product;
                }
            }
        }
    }
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Require Login
    if (!isset($_SESSION['user_id'])) {
        header("Location: auth/login.php?redirect=checkout.php");
        exit;
    }

    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $payment = $_POST['payment'] ?? 'cod';
    
    // Combine address info
    $shipping_address = "Name: $name\nEmail: $email\nPhone: $phone\nAddress: $address\nPayment: $payment";

    try {
        $pdo->beginTransaction();

        // Insert Order
        $itemsJson = json_encode($cartItems);
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status, shipping_address, items) VALUES (?, ?, 'Pending', ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $subtotal, $shipping_address, $itemsJson]);
        $orderId = $pdo->lastInsertId();

        // Insert Order Items
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, options) VALUES (?, ?, ?, ?, ?)");
        foreach ($cartItems as $item) {
            $optionsJson = !empty($item['options']) ? json_encode($item['options']) : null;
            $stmt->execute([$orderId, $item['id'], $item['qty'], $item['price'], $optionsJson]);
        }

        // Clear Cart (Session + DB)
        unset($_SESSION['cart']);
        $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$_SESSION['user_id']]);

        $pdo->commit();
        $message = "Order placed successfully! Order ID: " . $orderId;
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error placing order: " . $e->getMessage();
    }
}
?>

<div class="container" style="padding-top: 2rem;">
    <?php if ($message): ?>
        <div style="text-align: center; padding: 4rem;">
            <h1 style="color: #00ff00; margin-bottom: 1rem;">Thank You!</h1>
            <p style="font-size: 1.2rem; margin-bottom: 2rem;"><?php echo $message; ?></p>
            <a href="shop.php" class="btn">Continue Shopping</a>
        </div>
    <?php else: ?>
        <h1 style="color: #e10600; margin-bottom: 2rem;">Checkout</h1>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 4rem;">
            <div>
                <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid #333; padding-bottom: 0.5rem;">Billing Details</h3>
                <form method="POST">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: #ccc;">Full Name</label>
                        <input type="text" name="name" required style="width: 100%; padding: 0.8rem; background: #222; border: 1px solid #444; color: #fff;">
                    </div>
                    <div class="form-row">
                        <div class="form-col">
                            <label>Email</label>
                            <input type="email" name="email" required>
                        </div>
                        <div class="form-col">
                            <label>Phone</label>
                            <input type="tel" name="phone" required>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: #ccc;">Address</label>
                        <textarea name="address" rows="4" required style="width: 100%; padding: 0.8rem; background: #222; border: 1px solid #444; color: #fff;"></textarea>
                    </div>
                    
                    <h3 style="margin: 2rem 0 1rem; border-bottom: 1px solid #333; padding-bottom: 0.5rem;">Payment Method</h3>
                    <div style="background: #222; padding: 1rem; border: 1px solid #333; margin-bottom: 2rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="radio" name="payment" value="cod" checked>
                            Cash on Delivery / DM to Confirm
                        </label>
                    </div>

                    <button type="submit" class="btn" style="width: 100%;">Place Order</button>
                </form>
            </div>

            <div>
                <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid #333; padding-bottom: 0.5rem;">Order Summary</h3>
                <div style="background: #1a1a1a; padding: 2rem; border: 1px solid #333;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <?php foreach ($cartItems as $item): ?>
                            <tr>
                                <td style="padding: 0.5rem 0; border-bottom: 1px solid #333;">
                                    <?php echo htmlspecialchars($item['title']); ?> x <?php echo $item['qty']; ?>
                                </td>
                                <td style="padding: 0.5rem 0; border-bottom: 1px solid #333; text-align: right;">
                                    $<?php echo number_format($item['price'] * $item['qty'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td style="padding-top: 1rem; font-weight: bold;">Total</td>
                            <td style="padding-top: 1rem; font-weight: bold; text-align: right; color: #e10600; font-size: 1.2rem;">
                                $<?php echo number_format($subtotal, 2); ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'inc/footer.php'; ?>
