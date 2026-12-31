<?php
$pageTitle = $pageTitle ?? 'BloodLine - Every Drop Connects a Life';
$activePage = $activePage ?? '';
$extraCss = $extraCss ?? '';
$assetVersion = static fn(string $file): string => (string)(@filemtime(__DIR__ . '/../../../assets/' . $file) ?: '1');

$currentRole = BaseController::currentRole();
// Login, sign-up, and recovery pages have no menu, so that nothing distracts from the form.
$isPlainLayout = $currentRole === 'guest' && in_array($activePage, [
    'login', 'portal', 'register', 'setup-pin', 'forgot-password', 'reset-password', 'admin', 'hospital-register', 'hospital-login',
    'hospital-forgot-password', 'hospital-reset-password',
], true);
$dashboardUrl = BaseController::dashboardUrl();
$profileName = [
    'donor' => 'Donor account',
    'hospital' => $_SESSION['hospital_name'] ?? 'Hospital',
    'admin' => $_SESSION['admin_username'] ?? 'Administrator',
    'guest' => 'Welcome',
][$currentRole];

// page => [label, icon]
$mainMenu = [
    'home' => ['Home', 'home'],
    'search' => ['Find Donors', 'search'],
    'requests' => ['Blood Requests', 'drop'],
    'compatibility' => ['Compatibility', 'swap'],
    'hospitals' => ['Hospitals', 'hospital'],
    'about' => ['About', 'info'],
    'contact' => ['Contact', 'mail'],
    'support' => ['Support Us', 'heart'],
];
if ($currentRole === 'guest') {
    // These open only after a login, so guests are not sent in circles.
    unset($mainMenu['search'], $mainMenu['requests']);
    $mainMenu['home'][0] = 'Login';
}
if ($currentRole === 'hospital') {
    // A hospital manages its requests in its own dashboard.
    unset($mainMenu['requests']);
}
$logoutForm = [
    'donor' => ['portal', 'logout'],
    'hospital' => ['hospital-login', 'hospital_logout'],
    'admin' => ['admin', 'admin_logout'],
][$currentRole] ?? null;
$brand = '<span class="logo-drop" aria-hidden="true">' . Ui::icon('heart', 16) . '</span>'
    . '<span><span class="brand-name">Blood<span>Line</span></span><span class="tagline">Every Drop Connects a Life</span></span>';
// The name is hidden while the desktop menu shows only icons, so it is also the tooltip of the icon.
$menuItem = static fn(string $icon, string $label): string => '<span title="' . $label . '">' . Ui::icon($icon, 20) . '</span><span class="bl-label">' . $label . '</span>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#142335">
    <title><?php echo BaseController::e($pageTitle); ?></title>
    <link rel="icon" href="assets/icon.svg" type="image/svg+xml">
    <?php require __DIR__ . '/theme_head.php'; ?>
    <link rel="stylesheet" href="assets/css/layout.css?v=<?php echo $assetVersion('css/layout.css'); ?>">
    <?php if ($extraCss !== ''): ?>
        <style><?php echo $extraCss; ?></style>
    <?php endif; ?>
</head>
<body<?php echo $isPlainLayout ? '' : ' class="has-menu"'; ?>>
<a class="skip-link" href="#main">Skip to content</a>

<?php if ($isPlainLayout): ?>
<header class="plain-header">
    <div class="container">
        <a class="brand" href="index.php" aria-label="BloodLine home"><?php echo $brand; ?></a>
        <div class="nav-actions">
            <?php echo Ui::themeToggle(); ?>
            <?php if ($activePage !== 'login'): ?>
                <a class="btn btn-white btn-sm" href="index.php"><?php echo Ui::icon('login', 16); ?> Login</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php else: ?>
<div class="top-bar">
    <div class="container top-bar-row">
        <span class="top-bar-item"><?php echo Ui::icon('phone', 13); ?> Blood helpline: <a href="tel:104">104</a> / <a href="tel:1910">1910</a></span>
        <span class="top-bar-item is-extra">Voluntary donors. Blood is never sold here.</span>
    </div>
</div>

<header class="site-header">
    <div class="container site-nav-row">
        <div class="header-left">
            <button class="menu-drawer-btn" id="bl-drawer-open-btn" type="button" aria-expanded="false" aria-controls="bl-menu-drawer" aria-label="Open menu">
                <span></span><span></span><span></span>
            </button>
            <a class="brand" href="index.php" aria-label="BloodLine home"><?php echo $brand; ?></a>
        </div>
        <div class="nav-actions">
            <?php echo Ui::themeToggle(); ?>
            <?php if ($currentRole === 'guest'): ?>
                <a class="btn btn-red btn-sm btn-login" href="index.php">Login / Sign Up</a>
            <?php else: ?>
                <a class="btn btn-red btn-sm" href="<?php echo $dashboardUrl; ?>"><?php echo Ui::icon('dashboard', 16); ?> Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="bl-drawer-backdrop" id="bl-drawer-backdrop"></div>
<aside class="bl-drawer" id="bl-menu-drawer" aria-label="Menu">
    <div class="bl-drawer-head">
        <div class="brand">
            <span class="logo-drop" aria-hidden="true"><?php echo Ui::icon('heart', 16); ?></span>
            <span><span class="brand-name">Blood<span>Line</span></span><span class="tagline">Portal Menu</span></span>
        </div>
        <button class="bl-drawer-close" id="bl-drawer-close-btn" type="button" aria-label="Close menu">&times;</button>
    </div>
    <div class="bl-profile">
        <span class="bl-profile-avatar" aria-hidden="true"><?php echo BaseController::e(mb_strtoupper(mb_substr($profileName, 0, 1))); ?></span>
        <div>
            <strong><?php echo BaseController::e($profileName); ?></strong>
            <span><?php echo ['donor' => 'Logged in as donor', 'hospital' => 'Logged in as hospital', 'admin' => 'Logged in as administrator', 'guest' => 'You are not logged in'][$currentRole]; ?></span>
        </div>
    </div>

    <div class="bl-drawer-body">
        <nav class="menu-list" aria-label="Pages">
            <?php foreach ($mainMenu as $key => [$label, $icon]): ?>
                <a href="<?php echo $key === 'home' ? 'index.php' : 'index.php?page=' . $key; ?>"<?php echo $activePage === $key ? ' class="active" aria-current="page"' : ''; ?>><?php echo $menuItem($icon, $label); ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="bl-drawer-label"><span>Account</span></div>
        <nav class="menu-list" aria-label="Account">
            <?php if ($currentRole === 'guest'): ?>
                <a href="index.php?page=register"><?php echo $menuItem('user-plus', 'Register as Donor'); ?></a>
                <a href="index.php?page=hospital-register"><?php echo $menuItem('hospital', 'Register Hospital'); ?></a>
                <a href="index.php?page=hospital-login"><?php echo $menuItem('login', 'Hospital Login'); ?></a>
                <a href="index.php?page=admin"><?php echo $menuItem('shield', 'Admin Login'); ?></a>
            <?php else: ?>
                <a href="<?php echo $dashboardUrl; ?>"><?php echo $menuItem('dashboard', 'Dashboard'); ?></a>
                <?php if ($currentRole === 'donor'): ?>
                    <a href="index.php?page=requests&amp;view=mine"><?php echo $menuItem('drop', 'My Requests'); ?></a>
                    <a href="index.php?page=dashboard&amp;section=profile"><?php echo $menuItem('user', 'My Profile'); ?></a>
                    <a href="index.php?page=dashboard&amp;section=settings"><?php echo $menuItem('lock', 'Settings'); ?></a>
                <?php elseif ($currentRole === 'hospital'): ?>
                    <a href="index.php?page=hospital-dashboard&amp;section=profile"><?php echo $menuItem('user', 'Hospital Profile'); ?></a>
                <?php endif; ?>
                <form method="POST" action="index.php?page=<?php echo $logoutForm[0]; ?>">
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="<?php echo $logoutForm[1]; ?>">
                    <button type="submit"><?php echo $menuItem('logout', 'Logout'); ?></button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
    <div class="bl-drawer-foot">
        <a class="text-link" href="index.php?page=privacy">Privacy</a><br>
        Blood helpline: <a href="tel:104"><strong>104</strong></a> / <a href="tel:1910"><strong>1910</strong></a>
    </div>
</aside>
<?php endif; ?>
