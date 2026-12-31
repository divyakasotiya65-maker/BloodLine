<?php
require __DIR__ . '/../layouts/header.php';
$isGuest = BaseController::currentRole() === 'guest';
echo Ui::banner(
    'Hospital directory',
    'Registered Hospitals',
    'Hospitals that created an account on BloodLine. Only those marked "Verified by admin" had their details checked by an administrator.',
    'page-requests.jpg',
    $isGuest ? '<a class="btn btn-red" href="index.php?page=hospital-register">Register a Hospital</a>' : ''
);
$isFiltered = implode('', $filters) !== '';
?>

<main class="page" id="main">
    <section class="card filter-card">
        <form method="GET" action="index.php">
            <input type="hidden" name="page" value="hospitals">
            <div class="filter-grid cols-3">
                <div class="field">
                    <label for="q">Hospital name or city</label>
                    <input id="q" name="q" type="search" maxlength="150" value="<?php echo BaseController::e($filters['q']); ?>">
                </div>
                <div class="field">
                    <label for="state">State</label>
                    <select id="state" name="state"><?php echo Ui::options($states, $filters['state'], 'All states'); ?></select>
                </div>
                <label class="check"><input type="checkbox" name="verified" value="1"<?php echo $filters['verified'] !== '' ? ' checked' : ''; ?>> Verified by admin only</label>
            </div>
            <div class="filter-foot">
                <span class="muted"><?php echo $total, $total === 1 ? ' hospital' : ' hospitals'; ?></span>
                <div class="btn-row">
                    <?php if ($isFiltered): ?><a class="btn btn-white" href="index.php?page=hospitals">Clear</a><?php endif; ?>
                    <button class="btn btn-red" type="submit"><?php echo Ui::icon('search', 17); ?> Search</button>
                </div>
            </div>
        </form>
    </section>

    <div style="height:20px;"></div>
    <?php if ($hospitals): ?>
        <div class="grid-3">
            <?php foreach ($hospitals as $hospital): ?>
                <article class="card">
                    <div style="margin-bottom:8px;"><?php echo Ui::hospitalBadge($hospital['is_verified']); ?></div>
                    <h2 style="font-size:17.5px;overflow-wrap:anywhere;"><?php echo BaseController::e($hospital['hospital_name']); ?></h2>
                    <div class="item-meta">
                        <div><?php echo Ui::icon('pin', 15); ?><span><?php echo BaseController::e($hospital['address'] . ', ' . $hospital['city'] . ', ' . $hospital['state']); ?></span></div>
                    </div>
                    <div class="item-actions">
                        <a class="btn btn-white btn-sm" href="tel:<?php echo BaseController::e($hospital['phone']); ?>"><?php echo Ui::icon('phone', 15); ?> <?php echo BaseController::e($hospital['phone']); ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php echo Ui::pagination($page, $total, $perPage, ['page' => 'hospitals'] + $filters); ?>
    <?php else: ?>
        <div class="empty-state">
            <h2><?php echo $isFiltered ? 'No hospitals match' : 'No hospitals yet'; ?></h2>
            <p><?php echo $isFiltered ? 'Try another name, city, or state.' : 'A hospital appears here as soon as it registers.'; ?></p>
            <?php if ($isGuest): ?>
                <div class="btn-row"><a class="btn btn-red" href="index.php?page=hospital-register">Register a Hospital</a></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
