<?php
$extraCss = <<<'CSS'
.wrap { max-width: 1140px; margin: 34px auto 60px; padding: 0 16px; }
.about-layout {
    display: grid;
    grid-template-columns: 1.1fr 0.9fr;
    gap: 28px;
    align-items: start;
    margin-bottom: 32px;
}
.card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 26px;
    box-shadow: 0 4px 14px rgba(20, 35, 53, 0.04);
}
.card h2 { font-size: 22px; color: #142335; margin-bottom: 10px; }
.card p { font-size: 14.5px; color: #475569; line-height: 1.7; margin-bottom: 14px; }
.photo-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 6px 18px rgba(20, 35, 53, 0.06);
}
.photo-card img { width: 100%; height: 290px; object-fit: cover; }
.photo-card-cap { padding: 14px 18px; font-size: 13px; color: #475569; border-top: 1px solid #e2e8f0; }
.pillars {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 28px;
}
.pillar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 3px solid #c8102e;
    border-radius: 10px;
    padding: 20px;
}
.pillar h3 { font-size: 16px; color: #142335; margin-bottom: 6px; }
.pillar p { font-size: 13.5px; color: #526075; }
.stats-bar {
    background: #142335;
    color: #ffffff;
    border-radius: 12px;
    padding: 22px 24px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}
.stats-bar strong { display: block; font-size: 24px; color: #ffffff; }
.stats-bar span { font-size: 13px; color: #cbd5e1; }
@media (max-width: 860px) { .about-layout, .pillars, .stats-bar { grid-template-columns: 1fr; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container portal-banner-grid">
        <div>
            <span class="portal-banner-eyebrow">About The Portal</span>
            <h1>About BloodLine</h1>
            <p>A public-interest voluntary blood donor directory and emergency hospital coordination platform connecting patients and blood donors across India.</p>
        </div>
        <div class="portal-banner-photo">
            <img src="images/page-about.jpg" alt="BloodLine clinical team inside a modern accredited blood center">
        </div>
    </div>
</section>

<main class="wrap">
    <div class="about-layout">
        <section class="card">
            <h2>Our Mission &amp; Vision</h2>
            <p>
                <strong>BloodLine</strong> was built to reduce the critical time lost when patients or hospital attendants search for compatible blood during medical emergencies, surgeries, and trauma care.
            </p>
            <p>
                Inspired by national blood transfusion networks such as e-RaktKosh, BloodLine maintains a transparent, direct connection between voluntary blood donors and families in urgent need without middlemen or fees.
            </p>
            <p style="margin-bottom:20px;">
                Registered donors can maintain their own city, contact information, and last donation date through a secure personal dashboard that tracks the 90-day safe recovery interval.
            </p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <a href="index.php?page=search" class="btn btn-red">Search Blood Donors</a>
                <?php if (BaseController::currentRole() === 'guest'): ?>
                    <a href="index.php?page=register" class="btn btn-white">Register as Donor</a>
                <?php endif; ?>
            </div>
        </section>

        <div class="photo-card">
            <img src="images/page-about.jpg" alt="Doctors and nurses standing inside an accredited blood bank">
            <div class="photo-card-cap">
                <strong>Accredited Medical Standards:</strong> BloodLine promotes strictly voluntary, non-remunerated blood donation in accordance with standard national transfusion safety guidelines.
            </div>
        </div>
    </div>

    <div class="pillars">
        <article class="pillar">
            <h3>Verified Donor Registry</h3>
            <p>Real donor records stored securely in MySQL with blood group, state, city, age, and donation eligibility status.</p>
        </article>
        <article class="pillar">
            <h3>Privacy &amp; Data Protection</h3>
            <p>Passwords and PINs are cryptographically hashed (`password_hash`), and public request boards mask patient surnames for privacy.</p>
        </article>
        <article class="pillar">
            <h3>24&times;7 Emergency Coordination</h3>
            <p>Hospitals and attendants can publish active blood requests with urgency level and required date for immediate donor outreach.</p>
        </article>
    </div>

    <section class="stats-bar" aria-label="Live Portal Overview">
        <div>
            <strong><?php echo (int)$donorCount; ?></strong>
            <span>Registered Voluntary Donors</span>
        </div>
        <div>
            <strong><?php echo (int)$cityCount; ?></strong>
            <span><?php echo $cityCount === 1 ? 'City' : 'Cities'; ?> Connected</span>
        </div>
        <div>
            <strong><?php echo (int)$openRequestCount; ?></strong>
            <span>Open Hospital Requests</span>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
