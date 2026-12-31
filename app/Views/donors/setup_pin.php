<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page page-narrow" id="main">
    <?php echo Ui::alert($messageType, $message); ?>

    <section class="card">
        <h1 style="font-size:23px;">Set Up Your Donor PIN</h1>
        <p class="card-sub">Only for donors who registered before PINs were introduced. We first confirm that it is really you.</p>

        <?php if ($messageType === 'success'): ?>
            <a href="<?php echo Ui::url(['page' => 'reset-password', 'identifier' => $form['phone']]); ?>" class="btn btn-red btn-block">Enter the Code and Set a PIN</a>
            <p class="hint" style="margin-top:14px;">Codes expire after 15 minutes. If yours has expired, use <a class="text-link" href="index.php?page=forgot-password">Forgot PIN</a> to get a new one.</p>
        <?php else: ?>
            <form class="form-stack" method="POST" action="index.php?page=setup-pin">
                <?php echo BaseController::csrfField(); ?>
                <div class="field">
                    <label for="phone">Registered mobile number</label>
                    <input id="phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" title="Enter the 10-digit mobile number" value="<?php echo BaseController::e($form['phone']); ?>" autocomplete="tel-national" required>
                </div>
                <div class="field">
                    <label for="blood_group">Registered blood group</label>
                    <select id="blood_group" name="blood_group" required><?php echo Ui::options($allowedGroups, $form['blood_group'], 'Select blood group'); ?></select>
                </div>
                <div class="field">
                    <label for="email">Your email</label>
                    <input id="email" name="email" type="email" maxlength="120" value="<?php echo BaseController::e($form['email']); ?>" autocomplete="email" aria-describedby="email-hint" required>
                    <span class="hint" id="email-hint">If your account already has an email, the code goes to that one. Otherwise an administrator calls your registered number and then sends the code to this address.</span>
                </div>
                <button type="submit" class="btn btn-red btn-block">Verify My Account</button>
            </form>
        <?php endif; ?>

        <div class="card-foot">
            <a class="text-link" href="index.php">Back to login</a>
            <a class="text-link" href="index.php?page=register">Register as a new donor</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
