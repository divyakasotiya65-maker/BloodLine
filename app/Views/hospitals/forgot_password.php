<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page page-narrow" id="main">
    <?php echo Ui::alert($messageType, $message); ?>

    <section class="card">
        <h1 style="font-size:23px;">Forgot Hospital Password</h1>
        <p class="card-sub">We email a 6-digit code and a link to your hospital's login email. Both work for 15 minutes.</p>

        <?php if ($sentIdentifier !== ''): ?>
            <a href="<?php echo Ui::url(['page' => 'hospital-reset-password', 'identifier' => $sentIdentifier]); ?>" class="btn btn-red btn-block">Enter the Code and Set a New Password</a>
            <p class="hint" style="margin:18px 0 10px;">No email yet? Check the spam folder, wait a minute, then send it again.</p>
        <?php endif; ?>

        <form class="form-stack" method="POST" action="index.php?page=hospital-forgot-password">
            <?php echo BaseController::csrfField(); ?>
            <div class="field">
                <label for="identifier">Hospital login email</label>
                <input id="identifier" name="identifier" type="email" maxlength="190" value="<?php echo BaseController::e($identifier); ?>" autocomplete="username" placeholder="name@hospital.org" required>
            </div>
            <button type="submit" class="btn <?php echo $sentIdentifier !== '' ? 'btn-white' : 'btn-red'; ?> btn-block"><?php echo $sentIdentifier !== '' ? 'Send the Email Again' : 'Send Code'; ?></button>
        </form>

        <div class="card-foot">
            <a class="text-link" href="index.php?page=hospital-login">Back to hospital login</a>
            <a class="text-link" href="index.php?page=hospital-reset-password">I already have a code</a>
        </div>
        <p class="hint" style="margin-top:14px;">Can't open that mailbox any more? <a class="text-link" href="index.php?page=contact">Contact us</a>. Donor account? <a class="text-link" href="index.php?page=forgot-password">Reset your donor PIN</a>.</p>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
