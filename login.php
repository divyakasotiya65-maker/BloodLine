<?php
$bodyStyle = 'background:#f5f7fa;';
$extraCss = <<<'CSS'
.admin-banner { background: #142335; color: #ffffff; padding: 30px 20px; }
.admin-banner h1 { font-size: 28px; margin-bottom: 4px; }
.admin-banner p { color: #cbd5e1; font-size: 14.5px; }
.wrap { max-width: 1180px; margin: 28px auto 60px; padding: 0 16px; }
.login-box { max-width: 440px; margin: 36px auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 28px; box-shadow: 0 10px 26px rgba(23, 38, 58, 0.06); }
.field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
input { width: 100%; padding: 10px 11px; border: 1px solid #d4dae2; border-radius: 8px; font: inherit; font-size: 14px; background: #ffffff; color: #17263a; }
input:focus { outline: none; border-color: #e50922; }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="admin-banner">
    <div class="container">
        <h1>BloodLine Admin Dashboard</h1>
        <p>Sign in with your administrator credentials to manage registered donors and urgent blood requests.</p>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <section class="login-box">
        <h2 style="margin-bottom:6px;">Admin Sign In</h2>
        <p style="font-size:13.5px;color:#5b687b;margin-bottom:18px;">Enter your administrator username and password to manage records.</p>

        <form method="POST" action="index.php?page=admin">
            <input type="hidden" name="action" value="admin_login">
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required>
            </div>
            <button type="submit" class="btn btn-red" style="width:100%;margin-top:6px;">Sign In</button>
        </form>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
