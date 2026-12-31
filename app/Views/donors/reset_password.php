<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page page-narrow" id="main">
    <?php echo Ui::alert($messageType, $message); ?>

    <section class="card">
        <?php if ($resetComplete): ?>
            <h1 style="font-size:23px;">New PIN Saved</h1>
            <p class="card-sub">You can log in with your new PIN / Password now.</p>
            <a href="index.php" class="btn btn-red btn-block">Go to Login</a>
        <?php elseif ($token !== '' && !$tokenAccount): ?>
            <h1 style="font-size:23px;">This Link No Longer Works</h1>
            <p class="card-sub">Reset links work once and expire after 15 minutes.</p>
            <a href="index.php?page=forgot-password" class="btn btn-red btn-block">Get a New Email</a>
        <?php else: ?>
            <h1 style="font-size:23px;">Set a New PIN / Password</h1>
            <p class="card-sub">
                <?php if ($token !== ''): ?>
                    For <strong><?php echo BaseController::e($tokenAccount['name']); ?></strong>, mobile number ending in <?php echo BaseController::e(substr($tokenAccount['phone'], -4)); ?>.
                <?php else: ?>
                    Enter the 6-digit code from the email.
                <?php endif; ?>
            </p>

            <form class="form-stack" method="POST" action="index.php?page=reset-password">
                <?php echo BaseController::csrfField(); ?>
                <?php if ($token !== ''): ?>
                    <input type="hidden" name="token" value="<?php echo BaseController::e($token); ?>">
                <?php else: ?>
                    <div class="field">
                        <label for="identifier">Registered mobile number or email</label>
                        <input id="identifier" name="identifier" type="text" value="<?php echo BaseController::e($identifier); ?>" autocomplete="username" required>
                    </div>
                    <div class="field">
                        <label for="otp">6-digit code</label>
                        <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                    </div>
                <?php endif; ?>
                <div class="field">
                    <label for="new_password">New PIN / Password</label>
                    <input id="new_password" name="new_password" type="password" minlength="4" maxlength="72" autocomplete="new-password" aria-describedby="pin-hint" required>
                    <span class="hint" id="pin-hint">At least 4 characters.</span>
                </div>
                <div class="field">
                    <label for="confirm_password">Type it again</label>
                    <input id="confirm_password" name="confirm_password" type="password" minlength="4" maxlength="72" autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn btn-red btn-block">Save New PIN</button>
            </form>
        <?php endif; ?>

        <div class="card-foot">
            <a class="text-link" href="index.php">Back to login</a>
            <a class="text-link" href="index.php?page=forgot-password">Send another email</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
