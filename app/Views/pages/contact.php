<?php
$extraCss = <<<'CSS'
.wrap { max-width: 1120px; margin: 34px auto 60px; padding: 0 16px; }
.contact-grid { display: grid; grid-template-columns: 0.9fr 1.1fr; gap: 24px; align-items: start; }
.card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 26px;
    box-shadow: 0 4px 14px rgba(20, 35, 53, 0.04);
}
.card h2 { font-size: 20px; color: #142335; margin-bottom: 6px; }
.card-sub { font-size: 13.5px; color: #526075; margin-bottom: 18px; }
.info-item { padding: 12px 0; border-bottom: 1px solid #eef2f6; }
.info-item:last-child { border-bottom: 0; padding-bottom: 0; }
.info-item strong { display: block; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #c8102e; margin-bottom: 3px; }
.info-item span { font-size: 14.5px; color: #1e293b; font-weight: 600; }
.info-item small { display: block; font-size: 12.5px; color: #64748b; margin-top: 2px; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
input, textarea { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14px; background: #ffffff; color: #142335; }
input:focus, textarea:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
@media (max-width: 860px) { .contact-grid { grid-template-columns: 1fr; } }
@media (max-width: 560px) { .two { grid-template-columns: 1fr; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container portal-banner-grid">
        <div>
            <span class="portal-banner-eyebrow">Support &amp; Helpline</span>
            <h1>Contact BloodLine</h1>
            <p>Reach out to the BloodLine support desk for donor profile corrections, hospital coordination queries, or technical help.</p>
        </div>
        <div class="portal-banner-photo">
            <img src="images/page-contact.jpg" alt="BloodLine helpline coordinator assisting callers at medical desk">
        </div>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <div class="contact-grid">
        <aside class="card">
            <h2>Helpline &amp; Support Desk</h2>
            <p class="card-sub">For immediate blood emergencies, please also check our Urgent Requests board or call the national blood helpline.</p>

            <div class="info-item">
                <strong>National Blood Helpline</strong>
                <span>104 / 1910</span>
                <small>24&times;7 emergency blood bank assistance across India</small>
            </div>
            <div class="info-item">
                <strong>Portal Support Email</strong>
                <span>support@bloodline.in</span>
                <small>Donor account support &amp; hospital verification</small>
            </div>
            <div class="info-item">
                <strong>Working Hours</strong>
                <span>Monday &ndash; Saturday, 9:00 AM &ndash; 6:00 PM IST</span>
                <small>Online directory &amp; urgent request posting available 24&times;7</small>
            </div>
        </aside>

        <section class="card">
            <h2>Send an Inquiry</h2>
            <p class="card-sub">Submit your message below. All inquiries are stored securely for administrator review.</p>

            <form method="POST" action="index.php?page=contact">
                <?php echo BaseController::csrfField(); ?>
                <div class="two">
                    <div class="field">
                        <label for="c_name">Full Name *</label>
                        <input id="c_name" name="name" value="<?php echo BaseController::e($form['name']); ?>" placeholder="Your full name" required>
                    </div>
                    <div class="field">
                        <label for="c_phone">Mobile Number (optional)</label>
                        <input id="c_phone" name="phone" type="tel" pattern="[0-9]{10}" maxlength="10" value="<?php echo BaseController::e($form['phone']); ?>" placeholder="10-digit mobile">
                    </div>
                </div>

                <div class="two">
                    <div class="field">
                        <label for="c_email">Email Address *</label>
                        <input id="c_email" name="email" type="email" value="<?php echo BaseController::e($form['email']); ?>" placeholder="name@example.com" required>
                    </div>
                    <div class="field">
                        <label for="c_subject">Subject *</label>
                        <input id="c_subject" name="subject" value="<?php echo BaseController::e($form['subject']); ?>" placeholder="e.g. Donor profile assistance" required>
                    </div>
                </div>

                <div class="field">
                    <label for="c_message">Message *</label>
                    <textarea id="c_message" name="message" rows="4" placeholder="Write your message or question..." required><?php echo BaseController::e($form['message']); ?></textarea>
                </div>

                <button type="submit" class="btn btn-red" style="padding:11px 22px;">Submit Inquiry</button>
            </form>
        </section>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
