<?php
$extraCss = <<<'CSS'
.hero {
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    padding: 46px 0 48px;
}
.hero-grid {
    display: grid;
    grid-template-columns: 1.05fr 0.95fr;
    gap: 36px;
    align-items: center;
}
.hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: #fdf2f4;
    border: 1px solid #f3cfd5;
    color: #9e0b22;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.7px;
    text-transform: uppercase;
    padding: 5px 12px;
    border-radius: 999px;
    margin-bottom: 14px;
}
.hero-copy h1 {
    font-size: clamp(34px, 4.4vw, 50px);
    line-height: 1.1;
    font-weight: 800;
    color: #142335;
    letter-spacing: -0.8px;
    margin-bottom: 10px;
}
.hero-copy h1 span {
    color: #c8102e;
}
.hero-motto {
    font-size: 19px;
    font-weight: 700;
    color: #c8102e;
    margin-bottom: 12px;
}
.hero-copy p {
    max-width: 520px;
    font-size: 15.5px;
    color: #475569;
    margin-bottom: 24px;
}
.actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.hero-btn {
    padding: 12px 24px;
    font-size: 14.5px;
    border-radius: 7px;
}
.hero-visual {
    position: relative;
    padding-bottom: 18px;
    padding-left: 18px;
}
.hero-photo-frame {
    border-radius: 14px;
    overflow: hidden;
    border: 3px solid #ffffff;
    box-shadow: 0 14px 32px rgba(155, 16, 32, 0.14);
    background: #ffffff;
    animation: heroPhotoEnter 0.85s cubic-bezier(0.22, 1, 0.36, 1) both;
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.45s ease;
}
.hero-photo-frame:hover {
    transform: translateY(-4px);
    box-shadow: 0 22px 42px rgba(155, 16, 32, 0.2);
}
.hero-photo-frame img {
    width: 100%;
    height: 345px;
    object-fit: cover;
    object-position: center top;
    transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
}
.hero-photo-frame:hover img {
    transform: scale(1.045);
}
.hero-drop-badge {
    position: absolute;
    left: 0;
    bottom: 0;
    background: #ffffff;
    border: 1px solid #f4d6da;
    border-radius: 14px;
    padding: 12px 16px 12px 14px;
    box-shadow: 0 12px 26px rgba(20, 35, 53, 0.14);
    display: flex;
    align-items: center;
    gap: 14px;
    animation: badgeEnter 0.8s cubic-bezier(0.22, 1, 0.36, 1) 0.18s both, floatBadge 4.6s ease-in-out 1s infinite;
    transition: box-shadow 0.3s ease;
}
.hero-drop-badge:hover {
    box-shadow: 0 16px 32px rgba(200, 16, 46, 0.22);
}
.drop-emblem {
    position: relative;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.heart-outline {
    position: absolute;
    width: 56px;
    height: 50px;
    border: 3px solid #f47280;
    border-radius: 50% 50% 12% 50%;
    transform: rotate(-45deg);
    opacity: 0.85;
    animation: ringPulse 2.8s ease-in-out infinite;
}
.heart-drop {
    width: 40px;
    height: 46px;
    background: linear-gradient(145deg, #ff4355, #c8102e);
    border-radius: 55% 55% 55% 8%;
    transform: rotate(-45deg);
    box-shadow: 0 6px 14px rgba(180, 0, 24, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    position: relative;
    z-index: 2;
}
.heart-drop svg {
    transform: rotate(45deg);
    animation: blHeartbeat 2.4s ease-in-out infinite;
}
.drop-badge-copy { line-height: 1.25; }
.drop-badge-copy small { display: block; font-size: 12px; font-weight: 700; color: #142335; font-style: italic; }
.drop-badge-copy strong { display: block; font-size: 16px; font-weight: 800; color: #c8102e; font-style: italic; }
.hero-photo-caption {
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    padding: 10px 16px;
    font-size: 12.5px;
    color: #475569;
    display: flex;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
}
.hero-photo-caption strong {
    color: #142335;
}

/* Live Portal Stats Strip */
.stats-strip {
    background: #142335;
    color: #ffffff;
    padding: 22px 0;
}
.stats-strip-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}
.strip-card {
    border-left: 3px solid #c8102e;
    padding: 4px 0 4px 14px;
}
.strip-card strong {
    display: block;
    font-size: 24px;
    font-weight: 800;
    color: #ffffff;
    line-height: 1.15;
}
.strip-card span {
    font-size: 13px;
    color: #cbd5e1;
}

/* Donation Information Section */
.section {
    padding: 48px 0;
}
.section-head {
    margin-bottom: 26px;
}
.section-kicker {
    color: #c8102e;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    margin-bottom: 4px;
}
.section-head h2 {
    font-size: 27px;
    color: #142335;
    margin-bottom: 6px;
}
.section-head p {
    color: #526075;
    font-size: 15px;
    max-width: 680px;
}

.info-grid {
    display: grid;
    grid-template-columns: 0.95fr 1.05fr;
    gap: 30px;
    align-items: center;
}
.clinic-visual {
    position: relative;
    opacity: 0;
    transform: translateY(20px) scale(0.97);
    transition: opacity 0.75s cubic-bezier(0.22, 1, 0.36, 1), transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
}
.clinic-visual.is-visible {
    opacity: 1;
    transform: translateY(0) scale(1);
}
.clinic-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 8px 22px rgba(20, 35, 53, 0.06);
    transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.4s ease;
}
.clinic-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 32px rgba(20, 35, 53, 0.12);
}
.clinic-card img {
    width: 100%;
    height: 300px;
    object-fit: cover;
    transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
}
.clinic-card:hover img {
    transform: scale(1.045);
}
.about-blood-pill {
    position: absolute;
    right: 14px;
    top: 14px;
    background: rgba(255, 255, 255, 0.96);
    border: 1px solid #f3d4d8;
    border-radius: 999px;
    padding: 6px 12px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    font-weight: 700;
    color: #c8102e;
    box-shadow: 0 6px 16px rgba(20, 35, 53, 0.12);
}
.about-blood-pill svg {
    animation: pillPulse 2.2s ease-in-out infinite;
}
.clinic-card-body {
    padding: 16px 20px;
    border-top: 1px solid #e2e8f0;
    font-size: 13.5px;
    color: #475569;
}
.clinic-card-body strong {
    color: #142335;
}

.compat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 8px 22px rgba(20, 35, 53, 0.05);
}
.compat-card h3 {
    font-size: 18px;
    color: #142335;
    margin-bottom: 6px;
}
.compat-card > p {
    font-size: 13.5px;
    color: #526075;
    margin-bottom: 14px;
}
.compat-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.compat-table th,
.compat-table td {
    padding: 9px 10px;
    border-bottom: 1px solid #eef2f6;
    text-align: left;
}
.compat-table th {
    background: #f8fafc;
    color: #334155;
    font-weight: 700;
}
.bg-pill {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    background: #fdf2f4;
    color: #c8102e;
    font-weight: 800;
}

/* Awareness Grid */
.awareness-section {
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
    border-bottom: 1px solid #e2e8f0;
    padding: 46px 0;
}
.awareness-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}
.aware-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-top: 3px solid #c8102e;
    border-radius: 10px;
    padding: 22px;
}
.aware-card h3 {
    font-size: 16.5px;
    color: #142335;
    margin-bottom: 8px;
}
.aware-card p {
    font-size: 14px;
    color: #475569;
    line-height: 1.6;
}

@keyframes heroPhotoEnter {
    from { opacity: 0; transform: translateY(18px) scale(0.97); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes badgeEnter {
    from { opacity: 0; transform: translateY(16px) scale(0.92); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes floatBadge {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
}
@keyframes ringPulse {
    0%, 100% { transform: rotate(-45deg) scale(1); opacity: 0.85; }
    50% { transform: rotate(-45deg) scale(1.08); opacity: 0.45; }
}
@keyframes pillPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.2); }
}

@media (prefers-reduced-motion: reduce) {
    .hero-photo-frame,
    .hero-drop-badge,
    .heart-outline,
    .heart-drop svg,
    .about-blood-pill svg {
        animation: none !important;
    }
    .clinic-visual {
        opacity: 1 !important;
        transform: none !important;
        transition: none !important;
    }
    .hero-photo-frame img,
    .clinic-card img {
        transition: none !important;
    }
}

@media (max-width: 920px) {
    .hero-grid,
    .info-grid {
        grid-template-columns: 1fr;
    }
    .stats-strip-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .awareness-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 580px) {
    .hero {
        padding: 32px 0;
    }
    .hero-visual {
        padding-left: 0;
        padding-bottom: 0;
    }
    .hero-drop-badge {
        position: static;
        margin-top: 12px;
        width: fit-content;
    }
    .hero-photo-frame img,
    .clinic-card img {
        height: 240px;
    }
    .stats-strip-grid {
        grid-template-columns: 1fr;
    }
}
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <div class="hero-badge">Voluntary Blood Donor &amp; Hospital Support Portal</div>
            <h1>Blood<span>Line</span></h1>
            <div class="hero-motto">Every Drop Connects a Life</div>
            <p>
                BloodLine is a centralized voluntary blood donor directory and emergency request portal designed to help patients, families, and hospitals connect directly with eligible donors across India.
            </p>
            <div class="actions">
                <a class="btn btn-red hero-btn" href="index.php?page=search">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    Find Blood
                </a>
                <a class="btn btn-white hero-btn" href="index.php?page=register">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                    Become a Donor
                </a>
            </div>
        </div>

        <div class="hero-visual">
            <div class="hero-photo-frame">
                <img src="images/hero-donor.jpg" alt="Voluntary blood donor and nurse inside a blood donation clinic">
                <div class="hero-photo-caption">
                    <span><strong>Safe Voluntary Donation</strong> &middot; Certified Screening</span>
                    <span>Helpline: <strong>104 / 1910</strong></span>
                </div>
            </div>
            <div class="hero-drop-badge" aria-label="Donate Blood Save Lives">
                <div class="drop-emblem" aria-hidden="true">
                    <div class="heart-outline"></div>
                    <div class="heart-drop">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                    </div>
                </div>
                <div class="drop-badge-copy">
                    <small>Donate Blood</small>
                    <strong>Save Lives</strong>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="stats-strip" aria-label="Portal Statistics">
    <div class="container stats-strip-grid">
        <div class="strip-card">
            <strong><?php echo (int)$donorCount; ?></strong>
            <span>Registered Blood Donors</span>
        </div>
        <div class="strip-card">
            <strong>8 Types</strong>
            <span>A, B, AB &amp; O Blood Groups</span>
        </div>
        <div class="strip-card">
            <strong><?php echo (int)$cityCount; ?></strong>
            <span><?php echo $cityCount === 1 ? 'City' : 'Cities'; ?> Represented</span>
        </div>
        <div class="strip-card">
            <strong><?php echo (int)$openRequestCount; ?></strong>
            <span>Active Urgent Requests</span>
        </div>
    </div>
</section>

<section class="section" id="blood-info">
    <div class="container">
        <div class="section-head">
            <div class="section-kicker">Blood Donation Information</div>
            <h2>Compatible Blood Types &amp; Safe Screening</h2>
            <p>Matching blood compatibility and following safe donation intervals ensure every transfusion supports patient recovery safely.</p>
        </div>

        <div class="info-grid">
            <div class="clinic-visual">
                <div class="clinic-card">
                    <img src="images/about-clinic.jpg" alt="Medical staff consulting a voluntary blood donor in a clinic">
                    <div class="clinic-card-body">
                        <strong>Pre-Donation Health Screening:</strong> Every voluntary donor undergoes hemoglobin, blood pressure, and basic health screening before donating.
                    </div>
                </div>
                <div class="about-blood-pill">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.25c-.4 0-.77.18-1.02.49C8.2 6.2 5 10.65 5 14.5a7 7 0 0 0 14 0c0-3.85-3.2-8.3-5.98-11.76a1.3 1.3 0 0 0-1.02-.49Z"/></svg>
                    Safe Care &amp; Screening
                </div>
            </div>

            <div class="compat-card">
                <h3>Blood Group Compatibility Reference</h3>
                <p>Quick reference for red blood cell compatibility across all 8 ABO/Rh groups.</p>
                <table class="compat-table">
                    <thead>
                        <tr>
                            <th>Blood Type</th>
                            <th>Can Donate To</th>
                            <th>Can Receive From</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><span class="bg-pill">O-</span></td>
                            <td>All Blood Groups</td>
                            <td>O-</td>
                        </tr>
                        <tr>
                            <td><span class="bg-pill">O+</span></td>
                            <td>O+, A+, B+, AB+</td>
                            <td>O+, O-</td>
                        </tr>
                        <tr>
                            <td><span class="bg-pill">A+</span></td>
                            <td>A+, AB+</td>
                            <td>A+, A-, O+, O-</td>
                        </tr>
                        <tr>
                            <td><span class="bg-pill">A-</span></td>
                            <td>A+, A-, AB+, AB-</td>
                            <td>A-, O-</td>
                        </tr>
                        <tr>
                            <td><span class="bg-pill">B+</span></td>
                            <td>B+, AB+</td>
                            <td>B+, B-, O+, O-</td>
                        </tr>
                        <tr>
                            <td><span class="bg-pill">B-</span></td>
                            <td>B+, B-, AB+, AB-</td>
                            <td>B-, O-</td>
                        </tr>
                        <tr>
                            <td><span class="bg-pill">AB+</span></td>
                            <td>AB+ Only</td>
                            <td>All Blood Groups</td>
                        </tr>
                        <tr>
                            <td><span class="bg-pill">AB-</span></td>
                            <td>AB+, AB-</td>
                            <td>AB-, A-, B-, O-</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<section class="awareness-section" id="awareness">
    <div class="container">
        <div class="section-head">
            <div class="section-kicker">Donation Awareness</div>
            <h2>Who Can Donate Blood?</h2>
            <p>Standard medical guidelines help keep both blood donors and hospital patients safe.</p>
        </div>

        <div class="awareness-grid">
            <article class="aware-card">
                <h3>Age &amp; Health Criteria</h3>
                <p>Healthy adults aged 18 to 65 years weighing at least 45 kg with normal hemoglobin levels and stable blood pressure are eligible to donate voluntarily.</p>
            </article>
            <article class="aware-card">
                <h3>90-Day Safe Donation Gap</h3>
                <p>BloodLine tracks your last recorded donation date and highlights eligibility after the standard 90-day recovery interval between whole blood donations.</p>
            </article>
            <article class="aware-card">
                <h3>Direct Emergency Support</h3>
                <p>Families and hospital attendants can post urgent blood requirements or search verified registered donors by blood group, state, and city.</p>
            </article>
        </div>
    </div>
</section>

<?php
$extraScripts = <<<'JS'
<script>
document.addEventListener("DOMContentLoaded", function () {
    var clinicVisual = document.querySelector(".clinic-visual");
    if (!clinicVisual) return;
    if ("IntersectionObserver" in window) {
        var observer = new IntersectionObserver(function (entries, obs) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    clinicVisual.classList.add("is-visible");
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.18 });
        observer.observe(clinicVisual);
    } else {
        clinicVisual.classList.add("is-visible");
    }
});
</script>
JS;
require __DIR__ . '/../layouts/footer.php';
?>
