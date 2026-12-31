<?php
require __DIR__ . '/../layouts/header.php';
echo Ui::banner('Donor sign up', 'Become a Blood Donor', 'It takes about a minute. You are logged in as soon as you finish.', 'page-register.jpg');
?>

<main class="page page-form" id="main">
    <?php echo Ui::alert('error', $message, $alreadyExistsPhone ? '<a href="index.php">Log in</a> or <a href="index.php?page=forgot-password">reset your PIN</a>.' : ''); ?>

    <section class="card">
        <h2>Your details</h2>
        <p class="card-sub">Fields marked * are required.</p>

        <form method="POST" action="index.php?page=register">
            <?php echo BaseController::csrfField(); ?>
            <div class="form-grid">
                <div class="field">
                    <label for="name">Full name *</label>
                    <input id="name" name="name" minlength="2" maxlength="100" value="<?php echo BaseController::e($form['name']); ?>" autocomplete="name" required>
                </div>
                <div class="field">
                    <label for="phone">Mobile number *</label>
                    <input id="phone" name="phone" type="tel" inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" title="10 digits, starting with 6, 7, 8, or 9" value="<?php echo BaseController::e($form['phone']); ?>" placeholder="10-digit mobile number" autocomplete="tel-national" required>
                </div>
                <div class="field">
                    <label for="blood">Blood group *</label>
                    <select id="blood" name="blood_group" required><?php echo Ui::options($allowedGroups, $form['blood_group'], 'Select blood group'); ?></select>
                </div>
                <div class="field">
                    <label for="age">Age (18&ndash;65) *</label>
                    <input id="age" name="age" type="number" inputmode="numeric" min="18" max="65" value="<?php echo BaseController::e($form['age']); ?>" required>
                </div>
                <div class="field">
                    <label for="city">City *</label>
                    <input id="city" name="city" maxlength="80" value="<?php echo BaseController::e($form['city']); ?>" placeholder="e.g. Bhavnagar" autocomplete="address-level2" required>
                </div>
                <div class="field">
                    <label for="state">State *</label>
                    <select id="state" name="state" required><?php echo Ui::options($states, $form['state'], 'Select state'); ?></select>
                </div>
                <div class="field">
                    <label for="email">Email <span class="optional">(recommended)</span></label>
                    <input id="email" name="email" type="email" maxlength="120" value="<?php echo BaseController::e($form['email']); ?>" placeholder="name@example.com" autocomplete="email" aria-describedby="email-hint">
                    <span class="hint" id="email-hint">Needed to get back in if you forget your PIN.</span>
                </div>
                <div class="field">
                    <label for="last">Last blood donation <span class="optional">(optional)</span></label>
                    <input id="last" name="last_donation" type="date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($form['last_donation']); ?>">
                </div>
                <div class="field full">
                    <label for="address">Area / Address <span class="optional">(optional)</span></label>
                    <textarea id="address" name="address" rows="2" maxlength="500" autocomplete="street-address"><?php echo BaseController::e($form['address']); ?></textarea>
                </div>
                <div class="field full">
                    <label for="password">Create a PIN / Password *</label>
                    <input id="password" name="password" type="password" minlength="4" maxlength="72" autocomplete="new-password" aria-describedby="pin-hint" required>
                    <span class="hint" id="pin-hint">At least 4 characters. A longer one is safer.</span>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-red" type="submit">Create Donor Account</button>
            </div>
            <p class="hint" style="margin-top:14px;">Logged-in donors, hospitals, and administrators can see your name, mobile number, blood group, age, city, and when you can next donate. Only administrators can also see your email and address. <a class="text-link" href="index.php?page=privacy">Read about privacy</a>.</p>
        </form>

        <div class="card-foot">
            <span>Already registered? <a class="text-link" href="index.php">Log in</a></span>
            <span>Hospital? <a class="text-link" href="index.php?page=hospital-register">Register a hospital</a></span>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
