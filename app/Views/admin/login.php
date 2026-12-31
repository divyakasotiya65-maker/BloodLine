<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page page-narrow" id="main">
    <?php echo Ui::alert('error', $message); ?>

    <section class="card">
        <h1 style="font-size:23px;">Administrator Login</h1>
        <p class="card-sub">For BloodLine administrators only.</p>
        <form class="form-stack" method="POST" action="index.php?page=admin">
            <?php echo BaseController::csrfField(); ?>
            <input type="hidden" name="action" value="admin_login">
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-red btn-block">Login as Admin</button>
        </form>
        <div class="card-foot"><a class="text-link" href="index.php">Donor or hospital login</a></div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
