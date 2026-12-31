<?php
$extraCss = <<<'CSS'
.hero { padding: 44px 0; border-bottom: 1px solid var(--bl-border); background: linear-gradient(120deg, #fff 55%, var(--bl-red-soft)); }
.hero-grid { display: grid; grid-template-columns: 1.05fr 0.95fr; gap: 40px; align-items: center; }
.hero h1 { font-size: clamp(36px, 5vw, 54px); font-weight: 800; letter-spacing: -1px; }
.hero h1 span { color: var(--bl-red); }
.hero-motto { margin: 4px 0 12px; color: var(--bl-red); font-size: 19px; font-weight: 700; }
.hero-text { max-width: 520px; margin-bottom: 24px; color: #475569; font-size: 16px; }
.hero-photo { position: relative; }
.hero-photo img { width: 100%; height: 330px; border-radius: 18px; box-shadow: 0 18px 40px rgba(155, 16, 32, 0.16); object-fit: cover; object-position: center top; }
.hero-chip { position: absolute; left: -12px; bottom: 18px; display: flex; align-items: center; gap: 11px; padding: 11px 17px; border: 1px solid var(--bl-red-border); border-radius: 13px; background: #fff; box-shadow: 0 10px 24px rgba(20, 35, 53, 0.14); color: var(--bl-red); font-weight: 800; line-height: 1.25; }
.hero-chip small { display: block; color: var(--bl-navy); font-size: 12.5px; }
.stats-strip { padding: 20px 0; background: var(--bl-navy); color: #fff; }
.stats-strip .grid-4 > div { padding-left: 14px; border-left: 3px solid var(--bl-red); }
.stats-strip strong { display: block; font-size: 25px; line-height: 1.2; }
.stats-strip span { color: #cbd5e1; font-size: 13.5px; }
.info-photo { display: flex; flex-direction: column; overflow: hidden; padding: 0; }
.info-photo img { flex: 1 1 260px; width: 100%; height: 260px; min-height: 0; object-fit: cover; }
.info-photo p { padding: 16px 20px; color: #475569; font-size: 14px; }
.aware-card { padding: 22px; border: 1px solid var(--bl-border); border-top: 3px solid var(--bl-red); border-radius: 12px; background: #f8fafc; }
.aware-card h3 { margin-bottom: 7px; font-size: 17px; }
.aware-card p { color: #475569; }
@media (max-width: 960px) { .hero { padding: 28px 0; } .hero-grid { grid-template-columns: minmax(0, 1fr); gap: 26px; } }
@media (max-width: 720px) { .hero-photo img { height: 220px; } .hero-chip { left: 12px; bottom: 12px; } .hero .btn { flex: 1 1 100%; } }
CSS;
require __DIR__ . '/../layouts/header.php';
?>

<main id="main">
<section class="hero">
    <div class="container hero-grid">
        <div>
            <h1>Blood<span>Line</span></h1>
            <div class="hero-motto">Every Drop Connects a Life</div>
            <p class="hero-text">Find voluntary blood donors near you, or post an urgent request for a patient. Free for donors, families, and hospitals across India.</p>
            <div class="btn-row">
                <a class="btn btn-red" href="index.php?page=search"><?php echo Ui::icon('search', 18); ?> Find Blood Donors</a>
                <?php if ($currentRole === 'hospital'): ?>
                    <a class="btn btn-white" href="index.php?page=hospital-dashboard#new-request">Post a Blood Request</a>
                <?php else: ?>
                    <a class="btn btn-white" href="index.php?page=requests">See Blood Requests</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-photo">
            <img src="images/hero-donor.jpg" alt="A nurse with a voluntary blood donor in a donation clinic" width="1100" height="614">
            <div class="hero-chip"><?php echo Ui::icon('heart', 26); ?><div><small>Donate blood</small>Save lives</div></div>
        </div>
    </div>
</section>

<section class="stats-strip" aria-label="BloodLine in numbers">
    <div class="container grid-4">
        <div><strong><?php echo $donorCount; ?></strong><span>Registered donors</span></div>
        <div><strong>8</strong><span>Blood groups</span></div>
        <div><strong><?php echo $cityCount; ?></strong><span><?php echo $cityCount === 1 ? 'City' : 'Cities'; ?></span></div>
        <div><strong><?php echo $openRequestCount; ?></strong><span>Active requests</span></div>
    </div>
</section>

<?php if ($latestRequests): ?>
<section class="section">
    <div class="container">
        <div class="results-head" style="margin-top:0;">
            <h2 style="font-size:24px;">Patients who need blood now</h2>
            <?php if ($currentRole !== 'hospital'): ?>
                <a class="text-link" href="index.php?page=requests">See all requests</a>
            <?php endif; ?>
        </div>
        <div class="grid-3">
            <?php foreach ($latestRequests as $request): ?>
                <article class="item-card">
                    <div class="blood-badge"><?php echo BaseController::e($request['blood_group']); ?></div>
                    <div class="item-body">
                        <div class="item-head">
                            <h3><?php echo (int)$request['units_needed']; ?> unit<?php echo (int)$request['units_needed'] === 1 ? '' : 's'; ?></h3>
                            <?php echo Ui::badge($request['urgency'], BloodRequest::URGENCIES[$request['urgency']]); ?>
                        </div>
                        <div class="item-meta">
                            <div><?php echo Ui::icon('hospital', 15); ?><span><?php echo BaseController::e($request['hospital_name']); ?></span></div>
                            <div><?php echo Ui::icon('pin', 15); ?><span><?php echo BaseController::e($request['city'] . ', ' . $request['state']); ?></span></div>
                            <div><?php echo Ui::icon('calendar', 15); ?><span><?php echo $request['required_date'] ? 'Needed by ' . Ui::date($request['required_date']) : 'Posted ' . BaseController::e(BloodRequest::timeAgo($request['created_at'])); ?></span></div>
                        </div>
                        <div class="item-actions">
                            <a class="btn btn-red btn-sm" href="tel:<?php echo BaseController::e($request['contact_phone']); ?>"><?php echo Ui::icon('phone', 15); ?> Call <?php echo BaseController::e($request['contact_phone']); ?></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-alt" id="blood-info">
    <div class="container">
        <div class="section-head">
            <div class="section-kicker">Blood donation information</div>
            <h2>Which blood groups match?</h2>
            <p>This table is for red cells. The hospital always does the final matching test before a transfusion.</p>
        </div>
        <div class="grid-2">
            <div class="card info-photo">
                <img src="images/about-clinic.jpg" alt="Medical staff talking to a blood donor" width="1100" height="821" loading="lazy">
                <p><strong>Health check before donating:</strong> the blood bank checks haemoglobin, blood pressure, and general health before every donation.</p>
            </div>
            <div class="card">
                <table class="data-table">
                    <thead><tr><th>Group</th><th style="white-space:normal;">Can give to</th><th style="white-space:normal;">Can receive from</th></tr></thead>
                    <tbody>
                        <?php foreach (Donor::ALLOWED_GROUPS as $bloodGroup): ?>
                            <tr>
                                <td><span class="group-tag"><?php echo $bloodGroup; ?></span></td>
                                <?php foreach ([BloodCompatibility::patientsFor($bloodGroup), BloodCompatibility::donorsFor($bloodGroup)] as $groups): ?>
                                    <td><?php echo count($groups) === 8 ? 'All groups' : implode(', ', $groups); ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="form-actions"><a class="btn btn-white" href="index.php?page=compatibility"><?php echo Ui::icon('swap', 17); ?> Check a Blood Group</a></div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="awareness">
    <div class="container">
        <div class="section-head">
            <div class="section-kicker">Donation awareness</div>
            <h2>Who can donate blood?</h2>
            <p>General rules only. The blood bank decides on the day whether you can donate.</p>
        </div>
        <div class="grid-3">
            <article class="aware-card">
                <h3>Age and health</h3>
                <p>Healthy people aged 18 to 65 who weigh at least 45 kg, with normal haemoglobin and blood pressure.</p>
            </article>
            <article class="aware-card">
                <h3>Time between donations</h3>
                <p>At least 90 days for men and 120 days for women. BloodLine works out your next date from your last donation, using 90 days.</p>
            </article>
            <article class="aware-card">
                <h3>Never pay for blood</h3>
                <p>Donors here are volunteers. Searching, calling donors, and posting requests are always free.</p>
            </article>
        </div>
    </div>
</section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
