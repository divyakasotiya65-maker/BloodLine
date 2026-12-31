<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page page-narrow" id="main">
    <?php echo Ui::alert($messageType, $message); ?>

    <section class="card">
        <h1 style="font-size:23px;">Hospital Login</h1>
        <p class="card-sub">Manage your hospital's blood requests and profile.</p>
        <form class="form-stack" method="POST" action="index.php?page=hospital-login">
            <?php echo BaseController::csrfField(); ?>
            <input type="hidden" name="action" value="hospital_login">
            <div class="field">
                <label for="email">Hospital email</label>
                <input id="email" name="email" type="email" value="<?php echo BaseController::e($email); ?>" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-red btn-block">Login as Hospital</button>
        </form>
        <div class="card-foot">
            <span>No account yet? <a class="text-link" href="index.php?page=hospital-register">Register a hospital</a></span>
            <a class="text-link" href="index.php?page=hospital-forgot-password">Forgot password?</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
