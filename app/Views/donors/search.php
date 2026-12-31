<?php
require __DIR__ . '/../layouts/header.php';
echo Ui::banner('Voluntary donor directory', 'Find Blood Donors', 'Search by blood group and place, then call a donor directly. It is always free.', 'page-search.jpg');
$isFiltered = implode('', $filters) !== '';
?>

<main class="page" id="main">
    <section class="card filter-card">
        <form method="GET" action="index.php">
            <input type="hidden" name="page" value="search">
            <div class="filter-grid cols-3">
                <div class="field">
                    <label for="blood_group">Patient's blood group</label>
                    <select id="blood_group" name="blood_group"><?php echo Ui::options($allowedGroups, $filters['blood_group'], 'All blood groups'); ?></select>
                </div>
                <div class="field">
                    <label for="state">State</label>
                    <select id="state" name="state"><?php echo Ui::options($states, $filters['state'], 'All states'); ?></select>
                </div>
                <div class="field">
                    <label for="city">City</label>
                    <input id="city" type="text" name="city" maxlength="80" value="<?php echo BaseController::e($filters['city']); ?>" placeholder="e.g. Bhavnagar">
                </div>
            </div>
            <div class="filter-foot">
                <div class="filter-checks">
                    <label class="check"><input type="checkbox" name="compatible" value="1"<?php echo $filters['compatible'] !== '' ? ' checked' : ''; ?>> Include all compatible blood groups</label>
                    <label class="check"><input type="checkbox" name="eligible" value="1"<?php echo $filters['eligible'] !== '' ? ' checked' : ''; ?>> Only donors who can donate now</label>
                </div>
                <div class="btn-row">
                    <?php if ($isFiltered): ?><a href="index.php?page=search" class="btn btn-white">Clear</a><?php endif; ?>
                    <button class="btn btn-red" type="submit"><?php echo Ui::icon('search', 17); ?> Search</button>
                </div>
            </div>
        </form>
    </section>

    <?php if ($error !== ''): ?>
        <div style="margin-top:18px;"><?php echo Ui::alert('error', $error); ?></div>
    <?php endif; ?>
    <?php if ($filters['compatible'] !== '' && $filters['blood_group'] !== ''): ?>
        <div style="margin-top:18px;"><?php echo Ui::alert('info', 'Showing donors who can give red cells to ' . (str_starts_with($filters['blood_group'], 'B') ? 'a ' : 'an ') . $filters['blood_group'] . ' patient: ' . implode(', ', BloodCompatibility::donorsFor($filters['blood_group'])) . '. The hospital always does the final matching test.'); ?></div>
    <?php endif; ?>

    <div class="results-head">
        <h2><?php echo $isFiltered ? 'Matching donors' : 'Newest donors'; ?></h2>
        <span class="muted"><?php echo $total, $total === 1 ? ' donor' : ' donors'; ?></span>
    </div>

    <?php if ($donors): ?>
        <section class="grid-2" aria-label="Donors">
            <?php foreach ($donors as $donor): ?>
                <article class="item-card">
                    <div class="blood-badge"><?php echo BaseController::e($donor['blood_group']); ?></div>
                    <div class="item-body">
                        <div class="item-head">
                            <h3><?php echo BaseController::e($donor['name']); ?></h3>
                            <?php echo Ui::badge($donor['eligibility']['label'], $donor['eligibility']['tone']); ?>
                        </div>
                        <div class="item-meta">
                            <div><?php echo Ui::icon('pin', 15); ?><span><?php echo BaseController::e($donor['city'] . ', ' . $donor['state']); ?></span></div>
                            <div><?php echo Ui::icon('user', 15); ?><span><?php echo (int)$donor['age']; ?> years</span></div>
                        </div>
                        <div class="item-actions">
                            <?php if ($showPhones): ?>
                                <a class="btn btn-red btn-sm" href="tel:<?php echo BaseController::e($donor['phone']); ?>"><?php echo Ui::icon('phone', 15); ?> Call <?php echo BaseController::e($donor['phone']); ?></a>
                            <?php else: ?>
                                <a class="btn btn-white btn-sm" href="index.php">Log in to see the number</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
        <?php echo Ui::pagination($page, $total, $perPage, ['page' => 'search'] + $filters); ?>
    <?php else: ?>
        <div class="empty-state">
            <h3>No donors found</h3>
            <p>Try another city, clear the state, or include all compatible blood groups.</p>
            <div class="btn-row">
                <a class="btn btn-white" href="index.php?page=search">Clear filters</a>
                <?php if (BaseController::currentRole() !== 'hospital'): ?>
                    <a class="btn btn-red" href="index.php?page=requests#post-request">Post a blood request</a>
                <?php else: ?>
                    <a class="btn btn-red" href="index.php?page=hospital-dashboard#new-request">Post a blood request</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
