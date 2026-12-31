<?php
require __DIR__ . '/../layouts/header.php';
echo Ui::banner('Emergency blood requests', $showMine ? 'My Blood Requests' : 'Urgent Blood Requests', 'Call the contact number if you can donate, or post a request for a patient.', 'page-requests.jpg', '<a class="btn btn-red" href="#post-request">' . Ui::icon('plus', 17) . ' Post a Request</a>');
$isFiltered = implode('', $filters) !== '';
?>

<main class="page" id="main">
    <?php echo Ui::alert($messageType, $message); ?>

    <?php if ($donor): ?>
        <nav class="tabs" aria-label="Requests">
            <a href="index.php?page=requests"<?php echo !$showMine ? ' class="active" aria-current="page"' : ''; ?>>All active requests</a>
            <a href="index.php?page=requests&amp;view=mine"<?php echo $showMine ? ' class="active" aria-current="page"' : ''; ?>>My requests</a>
        </nav>
    <?php endif; ?>

    <?php if (!$showMine): ?>
        <section class="card filter-card">
            <form method="GET" action="index.php">
                <input type="hidden" name="page" value="requests">
                <div class="filter-grid">
                    <div class="field">
                        <label for="f_group">Blood group</label>
                        <select id="f_group" name="blood_group"><?php echo Ui::options($allowedGroups, $filters['blood_group'], 'All blood groups'); ?></select>
                    </div>
                    <div class="field">
                        <label for="f_urgency">Urgency</label>
                        <select id="f_urgency" name="urgency"><?php echo Ui::options(array_keys(BloodRequest::URGENCIES), $filters['urgency'], 'Any urgency'); ?></select>
                    </div>
                    <div class="field">
                        <label for="f_state">State</label>
                        <select id="f_state" name="state"><?php echo Ui::options($states, $filters['state'], 'All states'); ?></select>
                    </div>
                    <div class="field">
                        <label for="f_city">City</label>
                        <input id="f_city" name="city" maxlength="80" value="<?php echo BaseController::e($filters['city']); ?>">
                    </div>
                </div>
                <div class="filter-foot">
                    <div class="filter-checks">
                        <?php if ($donor): ?>
                            <label class="check"><input type="checkbox" name="can_help" value="1"<?php echo $filters['can_help'] !== '' ? ' checked' : ''; ?>> Only patients I can help (I am <?php echo BaseController::e($donor['blood_group']); ?>)</label>
                        <?php endif; ?>
                    </div>
                    <div class="btn-row">
                        <?php if ($isFiltered): ?><a class="btn btn-white" href="index.php?page=requests">Clear</a><?php endif; ?>
                        <button class="btn btn-red" type="submit"><?php echo Ui::icon('search', 17); ?> Filter</button>
                    </div>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <div class="results-head">
        <h2><?php echo $showMine ? 'Requests you posted' : 'Active requests'; ?></h2>
        <span class="muted"><?php echo $total, $total === 1 ? ' request' : ' requests'; ?></span>
    </div>

    <div class="split">
        <section aria-label="Requests">
            <?php foreach ($requests as $request): ?>
                <article class="item-card" style="margin-bottom:14px;">
                    <div class="blood-badge"><?php echo BaseController::e($request['blood_group']); ?></div>
                    <div class="item-body">
                        <div class="item-head">
                            <h3><?php echo (int)$request['units_needed']; ?> unit<?php echo (int)$request['units_needed'] === 1 ? '' : 's'; ?> for <?php echo BaseController::e($request['can_manage'] || $request['is_own'] ? $request['patient_name'] : BloodRequest::maskPatientName($request['patient_name'])); ?></h3>
                            <div class="badge-row">
                                <?php if ($request['is_own'] && !$showMine) { echo Ui::badge('Your request', 'blue'); } ?>
                                <?php echo Ui::badge($request['urgency'], BloodRequest::URGENCIES[$request['urgency']]); ?>
                                <?php echo Ui::requestStatus($request); ?>
                            </div>
                        </div>
                        <div class="item-meta">
                            <div><?php echo Ui::icon('hospital', 15); ?><span><strong><?php echo BaseController::e($request['hospital_name']); ?></strong>
                                <?php echo $request['hospital_id'] !== null ? Ui::hospitalBadge($request['hospital_verification'] === 'Verified') : '<span class="small">(entered by the person who posted this)</span>'; ?></span></div>
                            <div><?php echo Ui::icon('pin', 15); ?><span><?php echo BaseController::e($request['city'] . ', ' . $request['state']); ?></span></div>
                            <div><?php echo Ui::icon('calendar', 15); ?><span><?php echo $request['required_date'] ? 'Needed by <strong>' . Ui::date($request['required_date']) . '</strong>. ' : ''; ?>Posted <?php echo BaseController::e(BloodRequest::timeAgo($request['created_at'])); ?></span></div>
                            <div><?php echo Ui::icon('user', 15); ?><span>Contact: <?php echo BaseController::e($request['contact_name']); ?></span></div>
                            <?php if ($request['notes']): ?>
                                <div><?php echo Ui::icon('chat', 15); ?><span><?php echo nl2br(BaseController::e($request['notes'])); ?></span></div>
                            <?php endif; ?>
                            <div><?php echo Ui::icon('swap', 15); ?><span>Can receive from: <?php echo implode(', ', BloodCompatibility::donorsFor($request['blood_group'])); ?></span></div>
                        </div>

                        <?php if ($showMine && $request['status'] !== 'Cancelled'): ?>
                            <?php $step = array_search($request['status'], ['Open', 'In Progress', 'Fulfilled'], true); ?>
                            <ol class="steps" aria-label="Progress">
                                <?php foreach (['Posted', 'Donor found', 'Fulfilled'] as $index => $label): ?>
                                    <li<?php echo $index <= $step ? ' class="done"' : ''; ?>><span class="dot" aria-hidden="true"></span><?php echo $label; ?></li>
                                <?php endforeach; ?>
                            </ol>
                        <?php endif; ?>

                        <div class="item-actions">
                            <?php if (!$request['is_own']): ?>
                                <a class="btn btn-red btn-sm" href="tel:<?php echo BaseController::e($request['contact_phone']); ?>"><?php echo Ui::icon('phone', 15); ?> Call <?php echo BaseController::e($request['contact_phone']); ?></a>
                            <?php endif; ?>
                            <?php if (BloodRequest::isActive($request)): ?>
                                <a class="btn btn-white btn-sm" href="<?php echo Ui::url(['page' => 'search', 'blood_group' => $request['blood_group'], 'compatible' => '1', 'state' => $request['state'], 'city' => $request['city']]); ?>">Find matching donors</a>
                            <?php endif; ?>
                        </div>
                        <?php if ($request['can_manage']): ?>
                            <div style="margin-top:10px;">
                                <?php
                                $statusAction = 'index.php?page=requests';
                                $statusName = 'set_request_status';
                                $statusReturn = $showMine ? 'mine' : '';
                                require __DIR__ . '/status_buttons.php';
                                ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if (!$requests): ?>
                <div class="empty-state">
                    <h3><?php echo $showMine ? 'You have not posted a request' : 'No active requests' . ($isFiltered ? ' match your filter' : ''); ?></h3>
                    <p>Use the form on this page if a patient needs blood.</p>
                </div>
            <?php elseif (!$showMine): ?>
                <?php echo Ui::pagination($page, $total, $perPage, ['page' => 'requests'] + $filters); ?>
            <?php endif; ?>
            <?php if ($requests): ?>
                <?php echo Ui::statusHelp(); ?>
                <p class="hint">Patient names are partly hidden to protect their privacy.</p>
            <?php endif; ?>
        </section>

        <aside class="card" id="post-request">
            <h2>Post a request</h2>
            <p class="card-sub">Every logged-in user can see the hospital, contact person, number, and notes.</p>
            <form class="form-stack" method="POST" action="index.php?page=requests#main">
                <?php echo BaseController::csrfField(); ?>
                <input type="hidden" name="action" value="create_request">
                <div class="field">
                    <label for="patient_name">Patient name or case number *</label>
                    <input id="patient_name" name="patient_name" minlength="2" maxlength="100" value="<?php echo BaseController::e($old['patient_name']); ?>" required>
                </div>
                <div class="field">
                    <label for="req_blood">Blood group *</label>
                    <select id="req_blood" name="blood_group" required><?php echo Ui::options($allowedGroups, $old['blood_group'], 'Select'); ?></select>
                </div>
                <div class="field">
                    <label for="units">Units needed (1&ndash;10) *</label>
                    <input id="units" name="units_needed" type="number" inputmode="numeric" min="1" max="10" value="<?php echo BaseController::e($old['units_needed']); ?>" required>
                </div>
                <div class="field">
                    <label for="hospital_name">Hospital or blood bank *</label>
                    <input id="hospital_name" name="hospital_name" maxlength="150" value="<?php echo BaseController::e($old['hospital_name']); ?>" required>
                </div>
                <div class="field">
                    <label for="req_city">City *</label>
                    <input id="req_city" name="city" maxlength="80" value="<?php echo BaseController::e($old['city']); ?>" required>
                </div>
                <div class="field">
                    <label for="req_state">State *</label>
                    <select id="req_state" name="state" required><?php echo Ui::options($states, $old['state'], 'Select state'); ?></select>
                </div>
                <div class="field">
                    <label for="contact_name">Contact person *</label>
                    <input id="contact_name" name="contact_name" maxlength="100" value="<?php echo BaseController::e($old['contact_name']); ?>" required>
                </div>
                <div class="field">
                    <label for="contact_phone">Contact number *</label>
                    <input id="contact_phone" name="contact_phone" type="tel" inputmode="numeric" title="Enter a 10-digit mobile number" pattern="[0-9]{10}" maxlength="10" value="<?php echo BaseController::e($old['contact_phone']); ?>" required>
                </div>
                <div class="field">
                    <label for="urgency">Urgency *</label>
                    <select id="urgency" name="urgency"><?php echo Ui::options(array_keys(BloodRequest::URGENCIES), $old['urgency']); ?></select>
                </div>
                <div class="field">
                    <label for="required_date">Needed by *</label>
                    <input id="required_date" name="required_date" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($old['required_date'] !== '' ? $old['required_date'] : date('Y-m-d')); ?>" required>
                </div>
                <div class="field">
                    <label for="notes">Ward or other notes</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="2000"><?php echo BaseController::e($old['notes']); ?></textarea>
                </div>
                <button type="submit" class="btn btn-red btn-block">Post Blood Request</button>
            </form>
        </aside>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
