<?php
$extraCss = <<<'CSS'
.wrap { max-width: 1120px; margin: 34px auto 60px; padding: 0 16px; }
.login-box {
    max-width: 460px;
    margin: 24px auto;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 28px;
    box-shadow: 0 6px 20px rgba(20, 35, 53, 0.06);
}
.login-box h2 { font-size: 20px; color: #142335; margin-bottom: 6px; }
.login-box p { font-size: 13.5px; color: #526075; margin-bottom: 18px; }
.field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
input { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14px; background: #ffffff; color: #142335; }
input:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
.security-note {
    margin-top: 16px;
    padding-top: 12px;
    border-top: 1px solid #e2e8f0;
    font-size: 12.5px;
    color: #64748b;
}
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container" style="padding:32px 0;">
        <span class="portal-banner-eyebrow">Restricted Portal Access</span>
        <h1>BloodLine Admin Portal</h1>
        <p>Authorized administrators only. Sign in to manage registered donors, urgent hospital blood requests, and portal inquiries.</p>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>" style="max-width:460px;margin:0 auto 18px;">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <section class="login-box">
        <h2>Administrator Sign In</h2>
        <p>Enter your administrator username and password to access the BloodLine management console.</p>

        <form method="POST" action="index.php?page=admin">
            <?php echo BaseController::csrfField(); ?>
            <input type="hidden" name="action" value="admin_login">
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" required autocomplete="username">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-red" style="width:100%;margin-top:6px;padding:11px 18px;">Sign In to Admin Dashboard</button>
        </form>

        <div class="security-note">
            Public admin registration is disabled for security. Donor users cannot access administrative tools.
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
