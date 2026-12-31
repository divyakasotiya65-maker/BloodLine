<?php
require __DIR__ . '/../layouts/header.php';
echo Ui::banner('Blood group help', 'Blood Group Compatibility', 'Choose a blood group to see who can give to whom.');
$isHospitalUser = $currentRole === 'hospital';
$columns = Donor::ALLOWED_GROUPS;
$article = str_starts_with($group, 'B') ? 'A' : 'An';
?>

<main class="page" id="main">
    <section class="card">
        <h2 id="pick">Choose a blood group</h2>
        <nav class="btn-row" style="margin-top:14px;" aria-labelledby="pick">
            <?php foreach ($columns as $option): ?>
                <a class="btn <?php echo $option === $group ? 'btn-red' : 'btn-white'; ?>" style="min-width:64px;" href="<?php echo Ui::url(['page' => 'compatibility', 'group' => $option]); ?>"<?php echo $option === $group ? ' aria-current="true"' : ''; ?>><?php echo $option; ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($group !== ''): ?>
            <div class="grid-2" style="margin-top:22px;">
                <?php foreach ([
                    ["{$article} {$group} patient can receive red cells from", BloodCompatibility::donorsFor($group)],
                    ["{$article} {$group} donor can give red cells to", BloodCompatibility::patientsFor($group)],
                ] as [$title, $groups]): ?>
                    <div class="aware">
                        <h3 style="margin-bottom:10px;"><?php echo $title; ?></h3>
                        <div class="badge-row" style="gap:9px;">
                            <?php foreach ($groups as $item): ?><span class="blood-badge"><?php echo $item; ?></span><?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($currentRole !== 'guest'): ?>
                <div class="form-actions">
                    <a class="btn btn-red" href="<?php echo Ui::url(['page' => 'search', 'blood_group' => $group, 'compatible' => '1']); ?>"><?php echo Ui::icon('search', 17); ?> Find donors for <?php echo strtolower($article) . ' ' . $group; ?> patient</a>
                </div>
            <?php else: ?>
                <div class="form-actions"><a class="btn btn-red" href="index.php">Log in to find donors</a></div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <div style="margin-top:20px;"><?php echo Ui::alert('warning', 'This page is about red cells only. Plasma and platelets follow different rules. The hospital must test and cross-match the blood before every transfusion.'); ?></div>

    <section class="card">
        <h2>Full table</h2>
        <p class="card-sub">Read across: a green cell means that the donor on the left can give red cells to the patient above.</p>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Compatibility table">
            <table class="data-table" style="min-width:500px;text-align:center;">
                <thead>
                    <tr><th scope="col">Donor</th><?php foreach ($columns as $patient): ?><th scope="col" style="text-align:center;"><?php echo $patient; ?></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                    <?php foreach ($columns as $donorGroup): ?>
                        <tr<?php echo $donorGroup === $group ? ' style="background:var(--bl-red-soft);"' : ''; ?>>
                            <th scope="row"><span class="group-tag"><?php echo $donorGroup; ?></span></th>
                            <?php foreach ($columns as $patient): ?>
                                <td style="text-align:center;"><?php echo BloodCompatibility::canDonate($donorGroup, $patient) ? '<span class="badge badge-green">Yes</span>' : '<span class="small" style="color:var(--bl-subtle);">No</span>'; ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
