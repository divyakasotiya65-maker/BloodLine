<?php
$extraCss = <<<'CSS'
.wrap { max-width: 1120px; margin: 28px auto 64px; padding: 0 16px; }
.search-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 6px 20px rgba(20, 35, 53, 0.05);
}
.panel-title { font-size: 19px; font-weight: 800; color: #142335; margin: 0 0 4px; }
.panel-sub { font-size: 13.5px; color: #526075; margin: 0 0 18px; }
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr auto;
    gap: 14px;
    align-items: end;
}
label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; color: #2b3a4f; }
select, input {
    width: 100%; height: 44px; border: 1px solid #cbd5e1; border-radius: 7px;
    padding: 0 12px; font-size: 14px; background: #ffffff; color: #142335; outline: none;
}
select:focus, input:focus { border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
.search-btn { height: 44px; padding: 0 22px; }
.results-head {
    display: flex; justify-content: space-between; align-items: center;
    gap: 12px; margin: 28px 2px 16px; flex-wrap: wrap;
}
.results-head h2 { font-size: 20px; color: #142335; margin: 0; }
.count { font-size: 13.5px; color: #526075; font-weight: 600; }
.cards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.donor-card {
    background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px;
    display: flex; gap: 15px; align-items: flex-start; box-shadow: 0 4px 12px rgba(20, 35, 53, 0.04);
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.donor-card:hover { border-color: #f3cfd5; box-shadow: 0 8px 20px rgba(20, 35, 53, 0.08); }
.blood-icon {
    width: 52px; height: 52px; flex: 0 0 52px; border-radius: 10px;
    background: #fdf2f4; border: 1px solid #f3cfd5; color: #c8102e;
    display: grid; place-items: center; font-weight: 800; font-size: 17px;
}
.donor-info { min-width: 0; flex: 1; }
.donor-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.donor-info h3 { margin: 0; font-size: 17px; color: #142335; }
.elig-pill { font-size: 12px; font-weight: 700; padding: 3px 9px; border-radius: 999px; }
.meta { font-size: 13.5px; color: #526075; line-height: 1.7; margin-top: 6px; }
.meta-row { display: flex; align-items: center; gap: 6px; }
.phone {
    display: inline-flex; align-items: center; gap: 7px; margin-top: 12px;
    background: #fdf2f4; border: 1px solid #f3cfd5; color: #c8102e;
    padding: 7px 12px; border-radius: 7px; font-size: 13.5px; font-weight: 700;
}
.phone:hover { background: #fbe4e8; }
.notice { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 22px; color: #526075; font-size: 14.5px; }
@media (max-width: 900px) { .form-grid { grid-template-columns: 1fr 1fr; } .search-btn { grid-column: 1 / -1; justify-content: center; } }
@media (max-width: 640px) { .form-grid { grid-template-columns: 1fr; } .cards { grid-template-columns: 1fr; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container portal-banner-grid">
        <div>
            <span class="portal-banner-eyebrow">Voluntary Donor Directory</span>
            <h1>Search Blood Donors</h1>
            <p>Filter registered blood donors by blood group, state, and city to contact compatible donors directly without middlemen.</p>
        </div>
        <div class="portal-banner-photo">
            <img src="images/page-search.jpg" alt="Blood bank specialist inspecting temperature-controlled blood storage">
        </div>
    </div>
</section>

<main class="wrap">
    <section class="search-panel">
        <h2 class="panel-title">Donor Availability Filter</h2>
        <p class="panel-sub">Select blood group, state, or enter a city name to view matching registered donors from our database.</p>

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
                    <label for="state">State</label>
                    <select id="state" name="state">
                        <option value="">All states</option>
                        <?php foreach ($states as $st): ?>
                            <option value="<?php echo BaseController::e($st); ?>" <?php echo strcasecmp($state, $st) === 0 ? 'selected' : ''; ?>>
                                <?php echo BaseController::e($st); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="city">City</label>
                    <input id="city" type="text" name="city" value="<?php echo BaseController::e($city); ?>" placeholder="e.g. Bhavnagar, Rajkot">
                </div>

                <button class="btn btn-red search-btn" type="submit" name="search" value="1">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    Search Donors
                </button>
            </div>
        </form>

        <?php if ($error !== ''): ?>
            <div class="note note-error" style="margin-top:16px;margin-bottom:0;"><?php echo BaseController::e($error); ?></div>
        <?php endif; ?>
    </section>

    <?php if ($error === ''): ?>
        <div class="results-head">
            <h2><?php echo $searched ? 'Matching Registered Donors' : 'Recently Registered Donors'; ?></h2>
            <div style="display:flex;align-items:center;gap:12px;">
                <span class="count"><?php echo count($donors); ?> donor(s) <?php echo $searched ? 'found' : 'listed'; ?></span>
                <?php if ($searched): ?>
                    <a href="index.php?page=search" class="btn btn-white" style="padding:6px 12px;font-size:12.5px;">Clear Filters</a>
                <?php endif; ?>
            </div>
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
                                <div>Blood Group: <strong><?php echo BaseController::e($donor['blood_group']); ?></strong> &middot; Age: <?php echo (int)$donor['age']; ?> yrs</div>
                            </div>
                            <?php if ($showPhones): ?>
                            <a class="phone" href="tel:<?php echo BaseController::e($donor['phone']); ?>">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                <?php echo BaseController::e($donor['phone']); ?>
                            </a>
                            <?php else: ?>
                            <a class="phone" href="index.php">Log in to see the phone number</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php else: ?>
            <div class="notice">No matching donors were found for your selected criteria. Try broadening the state/city filter, or post an <a href="index.php?page=requests" style="color:#c8102e;font-weight:700;text-decoration:underline;">Urgent Blood Request</a>.</div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
