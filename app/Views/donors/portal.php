<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page page-narrow" id="main">
    <?php echo Ui::alert('error', $message); ?>

    <section class="card">
        <h1 style="font-size:23px;">Donor Login</h1>
        <p class="card-sub">Use the mobile number or email saved on your donor account.</p>

        <form class="form-stack" method="POST" action="index.php?page=portal">
            <?php echo BaseController::csrfField(); ?>
            <input type="hidden" name="action" value="login">
            <div class="field">
                <label for="login_phone">Mobile number or email</label>
                <input id="login_phone" name="phone" type="text" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="login_password">PIN / Password</label>
                <input id="login_password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-red btn-block">Login as Donor</button>
        </form>

        <div class="card-foot">
            <a class="text-link" href="index.php?page=forgot-password">Forgot PIN / Password?</a>
            <a class="text-link" href="index.php?page=setup-pin">Registered earlier without a PIN?</a>
            <a class="text-link" href="index.php?page=register">Register as a new donor</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
