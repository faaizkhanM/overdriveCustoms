<?php
$pageTitle = "Contact";
require_once 'inc/header.php';
require_once 'inc/mail.php';

$messageSent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];

    if (sendContactEmail($name, $email, $message)) {
        $messageSent = true;
    } else {
        $error = "Failed to send message. Please try again later.";
    }
}
?>

<div class="container" style="padding-top: 2rem;">
    <h1 style="color: #e10600; margin-bottom: 2rem; text-align: center;">Get in Touch</h1>

    <div style="max-width: 600px; margin: 0 auto;">
        <?php if ($messageSent): ?>
            <div style="padding: 2rem; background: rgba(0,255,0,0.1); border: 1px solid #00ff00; color: #00ff00; text-align: center; margin-bottom: 2rem;">
                <h3>Message Sent!</h3>
                <p>We'll get back to you as soon as possible.</p>
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div style="padding: 1rem; background: rgba(255,0,0,0.1); border: 1px solid #ff0000; color: #ff0000; margin-bottom: 1rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" style="background: #1a1a1a; padding: 2rem; border: 1px solid #333; border-radius: 8px;">
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; color: #ccc;">Name</label>
                    <input type="text" name="name" required style="width: 100%; padding: 0.8rem; background: #222; border: 1px solid #444; color: #fff;">
                </div>
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; color: #ccc;">Email</label>
                    <input type="email" name="email" required style="width: 100%; padding: 0.8rem; background: #222; border: 1px solid #444; color: #fff;">
                </div>
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label style="display: block; margin-bottom: 0.5rem; color: #ccc;">Message</label>
                    <textarea name="message" rows="5" required style="width: 100%; padding: 0.8rem; background: #222; border: 1px solid #444; color: #fff;"></textarea>
                </div>
                <button type="submit" class="btn" style="width: 100%;">Send Message</button>
            </form>

            <div style="margin-top: 3rem; text-align: center; color: #ccc;">
                <p style="margin-bottom: 0.5rem;">Or reach us directly:</p>
                <p><strong style="color: #fff;">Email:</strong> support@overdrivecustoms.shop</p>
                <p><strong style="color: #fff;">Phone:</strong> +92 337 3333696</p>
                <p><strong style="color: #fff;">Instagram:</strong> <a href="https://instagram.com/overdrivecustoms" target="_blank" style="color: #e10600;">@overdrivecustoms</a></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'inc/footer.php'; ?>
