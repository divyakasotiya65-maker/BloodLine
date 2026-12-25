<?php
$extraCss = <<<'CSS'
.hospital-wrap { max-width: 1120px; margin: 30px auto 60px; padding: 0 16px; }
.hospital-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
.hospital-card { background: #fff; border: 1px solid #e2e8f0; border-top: 3px solid #c8102e; border-radius: 12px; padding: 20px; box-shadow: 0 4px 12px rgba(20,35,53,.04); }
.hospital-card h2 { color: #142335; font-size: 18px; margin-bottom: 10px; }
.hospital-card p { color: #526075; font-size: 13.5px; line-height: 1.6; margin-bottom: 5px; }
.hospital-empty { background: #fff; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 32px 20px; text-align: center; color: #526075; }
CSS;
require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container portal-banner-grid">
        <div>
            <span class="portal-banner-eyebrow">Hospital Directory</span>
            <h1>Verified Hospitals</h1>
            <p>Find hospitals approved by BloodLine to coordinate urgent blood requests. New hospital registrations appear here after administrator verification.</p>
            <?php if (BaseController::currentRole() === 'guest'): ?>
                <a class="btn btn-red" style="margin-top:16px;" href="index.php?page=hospital-register">Register a Hospital</a>
            <?php endif; ?>
        </div>
        <div class="portal-banner-photo">
            <img src="images/page-requests.jpg" alt="Doctor and nurse reviewing blood request paperwork at a hospital desk">
        </div>
    </div>
</section>

<main class="hospital-wrap">
    <?php if (!empty($hospitals)): ?>
        <div class="hospital-grid">
            <?php foreach ($hospitals as $hospital): ?>
                <article class="hospital-card">
                    <h2><?php echo BaseController::e($hospital['hospital_name']); ?></h2>
                    <p><?php echo BaseController::e($hospital['address']); ?></p>
                    <p><strong><?php echo BaseController::e($hospital['city']); ?>, <?php echo BaseController::e($hospital['state']); ?></strong></p>
                    <p><a href="tel:<?php echo BaseController::e($hospital['phone']); ?>"><?php echo BaseController::e($hospital['phone']); ?></a></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="hospital-empty">
            <h2 style="color:#142335;margin-bottom:6px;">No verified hospitals listed yet</h2>
            <p>Hospitals can register independently. A listing will appear after admin verification.</p>
            <?php if (BaseController::currentRole() === 'guest'): ?>
                <a class="btn btn-red" style="margin-top:16px;" href="index.php?page=hospital-register">Register Hospital</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
