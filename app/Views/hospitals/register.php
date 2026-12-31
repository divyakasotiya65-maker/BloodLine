<?php
require __DIR__ . '/../layouts/header.php';
echo Ui::banner('Hospital sign up', 'Register Your Hospital', 'You are logged in as soon as you finish, and can post blood requests right away.', 'page-requests.jpg');
?>

<main class="page page-form" id="main">
    <?php echo Ui::alert('error', $message); ?>

    <section class="card">
        <h2>Hospital details</h2>
        <p class="card-sub">All fields are required. The name, address, and phone number appear in the public list of registered hospitals.</p>

        <form method="POST" action="index.php?page=hospital-register">
            <?php echo BaseController::csrfField(); ?>
            <input type="hidden" name="action" value="hospital_register">
            <div class="form-grid">
                <div class="field full">
                    <label for="hospital_name">Hospital name</label>
                    <input id="hospital_name" name="hospital_name" minlength="2" maxlength="150" value="<?php echo BaseController::e($old['hospital_name']); ?>" autocomplete="organization" required>
                </div>
                <div class="field">
                    <label for="email">Email (used to log in)</label>
                    <input id="email" name="email" type="email" maxlength="190" value="<?php echo BaseController::e($old['email']); ?>" autocomplete="email" required>
                </div>
                <div class="field">
                    <label for="phone">Phone number for donors</label>
                    <input id="phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" title="Enter a 10-digit phone number" value="<?php echo BaseController::e($old['phone']); ?>" placeholder="10 digits" autocomplete="tel-national" required>
                </div>
                <div class="field full">
                    <label for="address">Address</label>
                    <input id="address" name="address" maxlength="255" value="<?php echo BaseController::e($old['address']); ?>" autocomplete="street-address" required>
                </div>
                <div class="field">
                    <label for="city">City</label>
                    <input id="city" name="city" maxlength="80" value="<?php echo BaseController::e($old['city']); ?>" autocomplete="address-level2" required>
                </div>
                <div class="field">
                    <label for="state">State</label>
                    <select id="state" name="state" required><?php echo Ui::options($states, $old['state'], 'Select state'); ?></select>
                </div>
                <div class="field full">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" aria-describedby="password-hint" required>
                    <span class="hint" id="password-hint">At least 10 characters.</span>
                </div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-red">Create Hospital Account</button></div>
            <p class="hint" style="margin-top:14px;">Your hospital is listed as "Registered". The "Verified by admin" badge is added only after an administrator checks your details. <a class="text-link" href="index.php?page=privacy">Read about privacy</a>.</p>
        </form>

        <div class="card-foot">
            <span>Already registered? <a class="text-link" href="index.php?page=hospital-login">Hospital login</a></span>
            <a class="text-link" href="index.php?page=hospital-forgot-password">Forgot password?</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
