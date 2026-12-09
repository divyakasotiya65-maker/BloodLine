<?php
$bodyStyle = 'background:#f7f8fb;';
$extraCss = <<<'CSS'
.search-hero { background: linear-gradient(125deg, #a90f20, #e50922); color: #ffffff; padding: 50px 20px 74px; }
.hero-inner { max-width: 1120px; margin: auto; }
.eyebrow { font-size: 12px; font-weight: 700; letter-spacing: 1.8px; text-transform: uppercase; opacity: 0.9; }
.search-hero h1 { font-size: clamp(30px, 4.5vw, 44px); margin: 10px 0 10px; letter-spacing: -0.6px; }
.search-hero p { max-width: 620px; line-height: 1.65; margin: 0; color: #ffebed; font-size: 15.5px; }
.wrap { max-width: 1050px; margin: -38px auto 64px; padding: 0 20px; position: relative; }
.search-panel { background: #ffffff; border: 1px solid #e9edf2; border-radius: 16px; padding: 25px; box-shadow: 0 14px 36px rgba(23, 38, 58, 0.08); }
.panel-title { font-size: 19px; font-weight: 800; margin: 0 0 4px; }
.panel-sub { font-size: 13.5px; color: #616d80; margin: 0 0 20px; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr auto; gap: 14px; align-items: end; }
label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 7px; color: #364152; }
select, input { width: 100%; height: 46px; border: 1px solid #d5dbe3; border-radius: 8px; padding: 0 13px; font-size: 14.5px; background: #ffffff; color: #17263a; outline: none; }
select:focus, input:focus { border-color: #e50922; box-shadow: 0 0 0 3px rgba(229, 9, 34, 0.1); }
.search-btn { height: 46px; border: 0; border-radius: 8px; background: #e50922; color: #ffffff; font-weight: 700; padding: 0 22px; cursor: pointer; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; }
.search-btn:hover { background: #c5071d; }
.results-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 30px 2px 16px; }
.results-head h2 { font-size: 20px; margin: 0; }
.count { font-size: 13.5px; color: #616d80; }
.cards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.donor-card {
    background: #ffffff; border: 1px solid #e9edf2; border-radius: 14px; padding: 20px;
    display: flex; gap: 15px; align-items: flex-start; box-shadow: 0 4px 14px rgba(23, 38, 58, 0.03);
    animation: blPopIn 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
}
.donor-card:hover { transform: translateY(-3px); border-color: #f4c8cd; box-shadow: 0 12px 26px rgba(23, 38, 58, 0.08); }
.blood-icon {
    width: 52px; height: 52px; flex: 0 0 52px; border-radius: 12px; background: #fff2f3; color: #e50922;
    display: grid; place-items: center; font-weight: 800; font-size: 17px;
    transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.25s ease, color 0.25s ease;
}
.donor-card:hover .blood-icon { transform: scale(1.08); background: #e50922; color: #ffffff; }
.donor-info { min-width: 0; flex: 1; }
.donor-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.donor-info h3 { margin: 0; font-size: 17px; }
.elig-pill { font-size: 12px; font-weight: 700; padding: 3px 9px; border-radius: 999px; }
.meta { font-size: 13.5px; color: #616d80; line-height: 1.7; margin-top: 6px; }
.meta-row { display: flex; align-items: center; gap: 6px; }
.phone { display: inline-flex; align-items: center; gap: 7px; margin-top: 12px; background: #fff2f3; color: #e50922; padding: 7px 12px; border-radius: 8px; font-size: 13.5px; font-weight: 700; }
.phone:hover { background: #ffe2e5; }
.notice { background: #ffffff; border: 1px solid #e9edf2; border-radius: 12px; padding: 22px; color: #616d80; font-size: 14.5px; }
.error { background: #fff0f0; border: 1px solid #ffd5d8; color: #a31825; border-radius: 9px; padding: 12px 15px; margin-top: 16px; font-size: 14px; }
@media (max-width: 760px) { .form-grid { grid-template-columns: 1fr; } .search-btn { width: 100%; justify-content: center; } .cards { grid-template-columns: 1fr; } .search-panel { padding: 20px; } .search-hero { padding: 42px 20px 66px; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="search-hero">
    <div class="hero-inner">
        <div class="eyebrow">Voluntary Donor Directory</div>
        <h1>Find Blood Donors</h1>
        <p>Search our voluntary donor network by blood group and city to reach matching donors directly.</p>
    </div>
</section>

<main class="wrap">
    <section class="search-panel">
        <h2 class="panel-title">Search for a donor</h2>
        <p class="panel-sub">Select a blood group and enter a city name to filter registered donors.</p>

        <form method="GET" action="index.php">
            <input type="hidden" name="page" value="search">
            <div class="form-grid">
                <div>
                    <label for="blood_group">Blood Group</label>
                    <select id="blood_group" name="blood_group">
                        <option value="">All blood groups</option>
                        <?php foreach ($allowedGroups as $group): ?>
                            <option value="<?php echo BaseController::e($group); ?>" <?php echo $bloodGroup === $group ? 'selected' : ''; ?>>
                                <?php echo BaseController::e($group); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="city">City</label>
                    <input id="city" type="text" name="city" value="<?php echo BaseController::e($city); ?>" placeholder="e.g. Bhavnagar, Rajkot">
                </div>
                <button class="search-btn" type="submit" name="search" value="1">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    Search Donors
                </button>
            </div>
        </form>

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo BaseController::e($error); ?></div>
        <?php endif; ?>
    </section>

    <?php if ($error === ''): ?>
        <div class="results-head">
            <h2><?php echo $searched ? 'Search Results' : 'Registered Donors'; ?></h2>
            <span class="count"><?php echo count($donors); ?> donor(s) <?php echo $searched ? 'found' : 'listed'; ?></span>
        </div>

        <?php if (count($donors) > 0): ?>
            <section class="cards">
                <?php foreach ($donors as $donor): ?>
                    <?php $elig = $donor['eligibility']; ?>
                    <article class="donor-card">
                        <div class="blood-icon"><?php echo BaseController::e($donor['blood_group']); ?></div>
                        <div class="donor-info">
                            <div class="donor-head">
                                <h3><?php echo BaseController::e($donor['name']); ?></h3>
                                <span class="elig-pill" style="background:<?php echo $elig['bg']; ?>;color:<?php echo $elig['color']; ?>;">
                                    <?php echo BaseController::e($elig['label']); ?>
                                </span>
                            </div>
                            <div class="meta">
                                <div class="meta-row">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span><?php echo BaseController::e($donor['city']); ?><?php echo !empty($donor['state']) ? ', ' . BaseController::e($donor['state']) : ''; ?></span>
                                </div>
                                <div>Blood group: <strong><?php echo BaseController::e($donor['blood_group']); ?></strong> &middot; Age: <?php echo (int)$donor['age']; ?> yrs</div>
                            </div>
                            <a class="phone" href="tel:<?php echo BaseController::e($donor['phone']); ?>">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                <?php echo BaseController::e($donor['phone']); ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php else: ?>
            <div class="notice">No matching donors were found. Try another blood group or city, or clear the filters to see all registered donors.</div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
