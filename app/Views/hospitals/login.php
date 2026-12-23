<?php
$extraCss = <<<'CSS'
.hospital-auth-wrap { max-width: 500px; margin: 42px auto 60px; padding: 0 16px; }
.hospital-auth-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 26px; box-shadow: 0 6px 20px rgba(20,35,53,.05); }
.hospital-auth-card h1 { color: #142335; font-size: 25px; margin-bottom: 5px; }
.hospital-auth-card > p { color: #526075; font-size: 13.5px; line-height: 1.6; margin-bottom: 20px; }
.hospital-field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
.hospital-field label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
.hospital-field input { width: 100%; padding: 10px 11px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14px; color: #142335; }
.hospital-field input:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200,16,46,.1); }
.hospital-auth-foot { margin-top: 16px; color: #526075; font-size: 13.5px; }
CSS;
require __DIR__ . '/../layouts/header.php';
?>

<main class="hospital-auth-wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <section class="hospital-auth-card">
        <h1>Hospital Login</h1>
        <p>Sign in to manage your hospital profile and blood requests. Only administrator-verified hospitals can access the dashboard.</p>
        <form method="POST" action="index.php?page=hospital-login">
            <?php echo BaseController::csrfField(); ?>
            <input type="hidden" name="action" value="hospital_login">
            <div class="hospital-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?php echo BaseController::e($email); ?>" autocomplete="username" required>
            </div>
            <div class="hospital-field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-red" style="width:100%;margin-top:4px;">Sign In</button>
        </form>
        <?php if (BaseController::currentRole() === 'guest'): ?>
            <div class="hospital-auth-foot">
                Need an account? <a href="index.php?page=hospital-register">Register Hospital</a>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
