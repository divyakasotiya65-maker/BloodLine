<?php
require __DIR__ . '/../layouts/header.php';
echo Ui::banner('Support and helpline', 'Contact BloodLine', 'Help with your account, a wrong detail, or a question. For an emergency, call the blood helpline.', 'page-contact.jpg');
?>

<main class="page" id="main">
    <?php echo Ui::alert($messageType, $message); ?>

    <div class="split">
        <section class="card">
            <h2>Send a message</h2>
            <p class="card-sub">An administrator reads every message and answers by email. Never send us your PIN or password.</p>

            <form method="POST" action="index.php?page=contact">
                <?php echo BaseController::csrfField(); ?>
                <div class="form-grid">
                    <div class="field">
                        <label for="c_name">Full name *</label>
                        <input id="c_name" name="name" maxlength="100" value="<?php echo BaseController::e($form['name']); ?>" autocomplete="name" required>
                    </div>
                    <div class="field">
                        <label for="c_phone">Mobile number <span class="optional">(optional)</span></label>
                        <input id="c_phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" title="Enter a 10-digit mobile number" value="<?php echo BaseController::e($form['phone']); ?>" autocomplete="tel-national">
                    </div>
                    <div class="field">
                        <label for="c_email">Email *</label>
                        <input id="c_email" name="email" type="email" maxlength="120" value="<?php echo BaseController::e($form['email']); ?>" autocomplete="email" required>
                    </div>
                    <div class="field">
                        <label for="c_subject">Subject *</label>
                        <input id="c_subject" name="subject" maxlength="150" value="<?php echo BaseController::e($form['subject']); ?>" required>
                    </div>
                    <div class="field full">
                        <label for="c_message">Message *</label>
                        <textarea id="c_message" name="message" rows="5" maxlength="5000" required><?php echo BaseController::e($form['message']); ?></textarea>
                    </div>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn-red">Send Message</button></div>
            </form>
        </section>

        <aside class="card">
            <h2 style="margin-bottom:10px;">Other ways to reach us</h2>
            <table class="info-table">
                <tr><th>Blood helpline</th><td><a class="text-link" href="tel:104">104</a> / <a class="text-link" href="tel:1910">1910</a><br><span class="hint">For emergencies</span></td></tr>
                <tr><th>Email</th><td><a class="text-link" href="mailto:<?php echo Ui::SUPPORT_EMAIL; ?>"><?php echo Ui::SUPPORT_EMAIL; ?></a></td></tr>
                <tr><th>Working hours</th><td>Monday to Saturday, 9:00 AM to 6:00 PM<br><span class="hint">You can search and post requests at any time.</span></td></tr>
            </table>
        </aside>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
