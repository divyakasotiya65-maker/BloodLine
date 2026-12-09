<?php
$bodyStyle = 'background:#f7f8fb;';
$extraCss = <<<'CSS'
.req-hero { background: linear-gradient(125deg, #a90f20, #e50922); color: #ffffff; padding: 46px 20px 56px; }
.req-hero h1 { font-size: clamp(28px, 4.2vw, 40px); margin: 8px 0 8px; }
.req-hero p { max-width: 640px; color: #ffebed; font-size: 15.5px; }
.eyebrow { font-size: 12px; font-weight: 700; letter-spacing: 1.8px; text-transform: uppercase; opacity: 0.9; }
.wrap { max-width: 1140px; margin: 28px auto 56px; padding: 0 16px; }
.layout { display: grid; grid-template-columns: 1.25fr 0.75fr; gap: 22px; align-items: start; }
.filter-pills { display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 18px; align-items: center; }
.pill { padding: 5px 12px; border-radius: 999px; font-size: 13px; font-weight: 700; background: #ffffff; border: 1px solid #d5dbe3; color: #364152; }
.pill.active, .pill:hover { background: #e50922; border-color: #e50922; color: #ffffff; }
.req-card {
    background: #ffffff; border: 1px solid #e7ebf0; border-radius: 14px; padding: 20px; margin-bottom: 14px;
    box-shadow: 0 4px 14px rgba(23, 38, 58, 0.035);
    animation: blPopIn 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
}
.req-card:hover { transform: translateY(-3px); border-color: #f4c8cd; box-shadow: 0 12px 26px rgba(23, 38, 58, 0.08); }
.req-top { display: flex; gap: 14px; align-items: flex-start; }
.blood-badge {
    width: 52px; height: 52px; flex-shrink: 0; border-radius: 12px; background: #fff2f3; color: #e50922;
    font-weight: 800; font-size: 17px; display: grid; place-items: center;
    transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.25s ease, color 0.25s ease;
}
.req-card:hover .blood-badge { transform: scale(1.08); background: #e50922; color: #ffffff; }
.req-head { display: flex; justify-content: space-between; gap: 10px; align-items: center; flex-wrap: wrap; }
.req-head h3 { font-size: 17px; margin: 0; }
.urg-pill { font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 999px; }
.meta { font-size: 13.5px; color: #596579; margin-top: 6px; line-height: 1.65; }
.req-notes { margin-top: 10px; padding: 8px 11px; border-radius: 8px; background: #f9fafb; border: 1px solid #e5e7eb; font-size: 13.5px; color: #374151; }
.req-actions { margin-top: 14px; padding-top: 12px; border-top: 1px solid #eef1f5; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
.phone-btn { display: inline-flex; align-items: center; gap: 7px; background: #e50922; color: #ffffff; padding: 8px 13px; border-radius: 8px; font-size: 13.5px; font-weight: 700; }
.fulfill-btn { background: #ffffff; border: 1px solid #d5dbe3; color: #364152; padding: 8px 12px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
.fulfill-btn:hover { background: #ecfdf5; border-color: #6ee7b7; color: #047857; }
.form-card { background: #ffffff; border: 1px solid #f0d7db; border-radius: 14px; padding: 24px; box-shadow: 0 10px 26px rgba(23, 38, 58, 0.06); }
.form-card h2 { font-size: 20px; margin-bottom: 4px; }
.form-card > p { font-size: 13.5px; color: #5b687b; margin-bottom: 18px; }
.field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 13px; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
input, select, textarea { width: 100%; padding: 10px 11px; border: 1px solid #d4dae2; border-radius: 8px; font: inherit; font-size: 14px; background: #ffffff; color: #17263a; }
input:focus, select:focus, textarea:focus { outline: none; border-color: #e50922; box-shadow: 0 0 0 3px rgba(229, 9, 34, 0.1); }
.empty-box { background: #ffffff; border: 1px dashed #cfd6e0; border-radius: 12px; padding: 28px 20px; text-align: center; color: #5c687c; }
@media (max-width: 860px) { .layout { grid-template-columns: 1fr; } }
@media (max-width: 540px) { .two { grid-template-columns: 1fr; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="req-hero">
    <div class="container">
        <div class="eyebrow">Hospital &amp; Patient Needs</div>
        <h1>Urgent Blood Requests</h1>
        <p>Post an active hospital blood requirement so nearby donors can respond immediately, or browse open requests to help a patient in need.</p>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <div class="layout">
        <section>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:10px;">
                <h2 style="font-size:20px;">Active Blood Requests (<?php echo count($requests); ?>)</h2>
            </div>

            <div class="filter-pills">
                <a class="pill <?php echo $filterGroup === '' ? 'active' : ''; ?>" href="index.php?page=requests">All</a>
                <?php foreach ($allowedGroups as $bg): ?>
                    <a class="pill <?php echo $filterGroup === $bg ? 'active' : ''; ?>" href="index.php?page=requests&blood_group=<?php echo urlencode($bg); ?>">
                        <?php echo BaseController::e($bg); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($requests)): ?>
                <?php foreach ($requests as $req): ?>
                    <?php
                    $urgBg = '#f3f4f6';
                    $urgColor = '#4b5563';
                    if ($req['urgency'] === 'Critical') {
                        $urgBg = '#fee2e2';
                        $urgColor = '#b91c1c';
                    } elseif ($req['urgency'] === 'Urgent') {
                        $urgBg = '#fffbeb';
                        $urgColor = '#b45309';
                    }
                    ?>
                    <article class="req-card">
                        <div class="req-top">
                            <div class="blood-badge"><?php echo BaseController::e($req['blood_group']); ?></div>
                            <div style="flex:1;min-width:0;">
                                <div class="req-head">
                                    <h3><?php echo BaseController::e($req['patient_name']); ?> &middot; <?php echo (int)$req['units_needed']; ?> Unit(s)</h3>
                                    <span class="urg-pill" style="background:<?php echo $urgBg; ?>;color:<?php echo $urgColor; ?>;">
                                        <?php echo BaseController::e($req['urgency']); ?>
                                    </span>
                                </div>
                                <div class="meta">
                                    <div>Hospital: <strong><?php echo BaseController::e($req['hospital_name']); ?></strong></div>
                                    <div>Location: <?php echo BaseController::e($req['city']); ?>, <?php echo BaseController::e($req['state']); ?></div>
                                    <div>Attendant: <?php echo BaseController::e($req['contact_name']); ?> &middot; <?php echo BaseController::e(BloodRequest::timeAgo($req['created_at'])); ?></div>
                                </div>
                                <?php if (!empty($req['notes'])): ?>
                                    <div class="req-notes"><?php echo BaseController::e($req['notes']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="req-actions">
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <a class="phone-btn" href="tel:<?php echo BaseController::e($req['contact_phone']); ?>">
                                    Call: <?php echo BaseController::e($req['contact_phone']); ?>
                                </a>
                                <a class="btn btn-white" href="index.php?page=search&blood_group=<?php echo urlencode($req['blood_group']); ?>&city=<?php echo urlencode($req['city']); ?>&search=1">
                                    Find <?php echo BaseController::e($req['blood_group']); ?> Donors
                                </a>
                            </div>

                            <form method="POST" action="index.php?page=requests" onsubmit="return confirm('Mark this blood request as fulfilled?');">
                                <input type="hidden" name="action" value="mark_fulfilled">
                                <input type="hidden" name="request_id" value="<?php echo (int)$req['id']; ?>">
                                <button type="submit" class="fulfill-btn">Mark Fulfilled</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-box">
                    <h3 style="margin-bottom:6px;color:#17263a;">No active blood requests<?php echo $filterGroup !== '' ? ' for ' . BaseController::e($filterGroup) : ''; ?></h3>
                    <p>Use the form on the right to post a hospital blood requirement if a patient urgently needs blood.</p>
                </div>
            <?php endif; ?>
        </section>

        <aside class="form-card" id="post-request">
            <h2>Post Urgent Requirement</h2>
            <p>Enter hospital and attendant details for patients needing blood.</p>

            <form method="POST" action="index.php?page=requests#post-request">
                <input type="hidden" name="action" value="create_request">

                <div class="field">
                    <label for="patient_name">Patient Name / Case Ref *</label>
                    <input id="patient_name" name="patient_name" value="<?php echo BaseController::e($old['patient_name']); ?>" placeholder="e.g. Rameshbhai Patel" required>
                </div>

                <div class="two">
                    <div class="field">
                        <label for="req_blood">Blood Group *</label>
                        <select id="req_blood" name="blood_group" required>
                            <option value="">Select</option>
                            <?php foreach ($allowedGroups as $bg): ?>
                                <option value="<?php echo BaseController::e($bg); ?>" <?php echo $old['blood_group'] === $bg ? 'selected' : ''; ?>><?php echo BaseController::e($bg); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="units">Units Needed *</label>
                        <input id="units" name="units_needed" type="number" min="1" max="10" value="<?php echo BaseController::e($old['units_needed']); ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label for="hospital_name">Hospital / Blood Bank Name *</label>
                    <input id="hospital_name" name="hospital_name" value="<?php echo BaseController::e($old['hospital_name']); ?>" placeholder="e.g. Sir T General Hospital" required>
                </div>

                <div class="two">
                    <div class="field">
                        <label for="req_city">City *</label>
                        <input id="req_city" name="city" value="<?php echo BaseController::e($old['city']); ?>" placeholder="e.g. Bhavnagar" required>
                    </div>
                    <div class="field">
                        <label for="req_state">State *</label>
                        <input id="req_state" name="state" list="req-states" value="<?php echo BaseController::e($old['state']); ?>" placeholder="e.g. Gujarat" required>
                        <datalist id="req-states">
                            <?php foreach ($states as $st): ?>
                                <option value="<?php echo BaseController::e($st); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="two">
                    <div class="field">
                        <label for="contact_name">Attendant Name *</label>
                        <input id="contact_name" name="contact_name" value="<?php echo BaseController::e($old['contact_name']); ?>" placeholder="Contact person" required>
                    </div>
                    <div class="field">
                        <label for="contact_phone">Mobile Number *</label>
                        <input id="contact_phone" name="contact_phone" type="tel" pattern="[0-9]{10}" maxlength="10" value="<?php echo BaseController::e($old['contact_phone']); ?>" placeholder="10-digit mobile" required>
                    </div>
                </div>

                <div class="field">
                    <label for="urgency">Urgency *</label>
                    <select id="urgency" name="urgency">
                        <option value="Critical" <?php echo $old['urgency'] === 'Critical' ? 'selected' : ''; ?>>Critical (Immediate / ICU)</option>
                        <option value="Urgent" <?php echo $old['urgency'] === 'Urgent' ? 'selected' : ''; ?>>Urgent (Within 24 hours)</option>
                        <option value="Normal" <?php echo $old['urgency'] === 'Normal' ? 'selected' : ''; ?>>Normal (Scheduled Surgery)</option>
                    </select>
                </div>

                <div class="field">
                    <label for="notes">Ward / Notes (optional)</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="e.g. ICU Ward 2, Whole blood or platelets"><?php echo BaseController::e($old['notes']); ?></textarea>
                </div>

                <button type="submit" class="btn btn-red" style="width:100%;">Post Blood Request</button>
            </form>
        </aside>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
