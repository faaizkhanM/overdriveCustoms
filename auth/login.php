<?php
$pageTitle = "Login";
require_once __DIR__ . '/../inc/header.php';

$error = '';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "admin/");
    } else {
        header("Location: " . BASE_URL . "customer/");
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];

            // Merge guest cart if exists (Optional, but good UX)
            // For now, just redirect
            
            if ($user['role'] === 'admin') {
                header("Location: " . BASE_URL . "admin/");
            } else {
                header("Location: " . BASE_URL . "customer/");
            }
            exit;
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>

<div class="container" style="max-width: 500px; margin: 4rem auto; padding: 2rem; background: #1a1a1a; border-radius: 8px;">
    <h2 style="text-align: center; margin-bottom: 2rem; color: #fff;">Login</h2>
    
    <?php if ($error): ?>
        <div style="background: #e10600; color: #fff; padding: 10px; border-radius: 4px; margin-bottom: 1rem;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div style="margin-bottom: 1rem;">
            <label style="display: block; margin-bottom: 0.5rem; color: #ccc;">Email Address</label>
            <input type="email" name="email" required style="width: 100%; padding: 10px; border-radius: 4px; border: 1px solid #333; background: #222; color: #fff;">
        </div>
        
        <div style="margin-bottom: 1.5rem;">
            <label style="display: block; margin-bottom: 0.5rem; color: #ccc;">Password</label>
            <input type="password" name="password" required style="width: 100%; padding: 10px; border-radius: 4px; border: 1px solid #333; background: #222; color: #fff;">
        </div>

        <button type="submit" class="btn" style="width: 100%;">Login</button>
    </form>
    
    <p style="text-align: center; margin-top: 1rem; color: #888;">
        Don't have an account? <a href="signup.php" style="color: #e10600;">Sign Up</a>
    </p>
</div>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>
