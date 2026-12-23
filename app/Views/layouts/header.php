<?php
$pageTitle = $pageTitle ?? 'BloodLine - Every Drop Connects a Life';
$activePage = $activePage ?? 'home';
$bodyStyle = $bodyStyle ?? '';
$extraCss = $extraCss ?? '';
$cssVersion = @filemtime(__DIR__ . '/../../../assets/css/layout.css') ?: '1';
$passwordToggleVersion = @filemtime(__DIR__ . '/../../../assets/js/password-toggle.js') ?: '1';

$isDonor = BaseController::isDonorLoggedIn();
$isAdmin = BaseController::isAdminLoggedIn();
$isHospital = BaseController::isHospitalLoggedIn();
$currentRole = BaseController::currentRole();
$minimalAuthHeader = $currentRole === 'guest' && in_array($activePage, [
    'portal', 'register', 'forgot-password', 'reset-password', 'admin', 'hospital-register', 'hospital-login'
], true);
$profileName = $isDonor
    ? 'BloodLine Donor'
    : ($isHospital ? ($_SESSION['hospital_name'] ?? 'Hospital') : ($isAdmin ? ($_SESSION['admin_username'] ?? 'Administrator') : 'Welcome, Guest'));
$profileHref = $isDonor
    ? 'index.php?page=dashboard&amp;section=profile'
    : ($isHospital ? 'index.php?page=hospital-dashboard&amp;section=profile' : ($isAdmin ? 'index.php?page=admin' : 'index.php?page=portal'));
$settingsHref = $isDonor
    ? 'index.php?page=dashboard&amp;section=settings'
    : ($isHospital ? 'index.php?page=hospital-dashboard&amp;section=profile' : ($isAdmin ? 'index.php?page=admin' : 'index.php?page=portal'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo BaseController::e($pageTitle); ?></title>
    <link rel="stylesheet" href="assets/css/layout.css?v=<?php echo $cssVersion; ?>">
    <?php if ($extraCss !== ''): ?>
        <style><?php echo $extraCss; ?></style>
    <?php endif; ?>
</head>
<body<?php echo $bodyStyle !== '' ? ' style="' . BaseController::e($bodyStyle) . '"' : ''; ?>>

<?php if ($minimalAuthHeader): ?>
    <style>
        .auth-route-header { padding: 18px max(4%, calc((100% - 1120px) / 2)); background: #fff; border-bottom: 1px solid #e2e8f0; }
        .auth-route-brand { display: inline-flex; align-items: center; gap: 11px; }
        .auth-route-brand > span:last-child { display: flex; flex-direction: column; }
        .auth-route-brand .brand-name { font-size: 24px; }
    </style>
    <header class="auth-route-header">
        <a class="auth-route-brand" href="index.php" aria-label="BloodLine home">
            <span class="logo-drop" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
            </span>
            <span>
                <span class="brand-name">Blood<span>Line</span></span>
                <span class="tagline">Every Drop Connects a Life</span>
            </span>
        </a>
    </header>
<?php else: ?>
<div class="top-bar">
    <div class="container top-bar-row">
        <div class="top-bar-left">
            <span class="top-bar-item">National Voluntary Blood Donor &amp; Emergency Request Portal</span>
            <span class="top-bar-item">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                <a href="tel:104">Helpline: 104 / 1910</a>
            </span>
        </div>
        <div class="top-bar-right">
            <span class="top-bar-item">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                <a href="mailto:support@bloodline.in">support@bloodline.in</a>
            </span>
        </div>
    </div>
</div>

<header class="site-header">
    <div class="container site-nav-row">
        <div class="header-left">
            <button
                class="menu-drawer-btn"
                id="bl-drawer-open-btn"
                type="button"
                aria-expanded="false"
                aria-controls="bl-menu-drawer"
                aria-label="Open navigation menu"
                title="Menu"
            >
                <span></span>
                <span></span>
                <span></span>
            </button>

            <a class="brand" href="index.php">
                <div class="logo-drop" aria-hidden="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </div>
                <div>
                    <div class="brand-name">Blood<span>Line</span></div>
                    <div class="tagline">Every Drop Connects a Life</div>
                </div>
            </a>
        </div>

        <?php if ($currentRole === 'guest'): ?>
            <div class="nav-actions">
                <a class="btn btn-white nav-login-link" href="index.php?page=portal">Login</a>
                <a class="btn btn-red" href="index.php?page=register">Sign Up</a>
            </div>
        <?php endif; ?>
    </div>
</header>

<div class="bl-drawer-backdrop" id="bl-drawer-backdrop" aria-hidden="true"></div>
<aside class="bl-drawer" id="bl-menu-drawer" aria-label="BloodLine Navigation Menu" aria-hidden="true">
    <div class="bl-drawer-head">
        <div class="bl-drawer-title">
            <div class="logo-drop" style="width:32px;height:36px;" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
            </div>
            <div>
                <strong>Blood<span>Line</span></strong>
                <div style="font-size:11.5px;color:#526075;">Portal Menu</div>
            </div>
        </div>
        <button class="bl-drawer-close" id="bl-drawer-close-btn" type="button" aria-label="Close navigation menu">&times;</button>
    </div>

    <div class="bl-drawer-body">
        <?php if ($currentRole === 'donor'): ?>
            <div class="bl-drawer-role">Signed in as Registered Donor</div>
        <?php elseif ($currentRole === 'admin'): ?>
            <div class="bl-drawer-role">Signed in as Administrator (<?php echo BaseController::e($_SESSION['admin_username'] ?? 'admin'); ?>)</div>
        <?php elseif ($currentRole === 'hospital'): ?>
            <div class="bl-drawer-role">Signed in as Hospital (<?php echo BaseController::e($_SESSION['hospital_name'] ?? 'Hospital'); ?>)</div>
        <?php endif; ?>

        <div class="bl-drawer-label">Portal Menu</div>
        <nav class="bl-drawer-links" aria-label="Hamburger menu navigation">
            <a class="<?php echo $activePage === 'home' ? 'active' : ''; ?>" href="index.php">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Home
            </a>

            <?php if ($isAdmin): ?>
                <a class="<?php echo $activePage === 'admin' ? 'active' : ''; ?>" href="index.php?page=admin">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                    Dashboard
                </a>
            <?php elseif ($isDonor): ?>
                <a class="<?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="index.php?page=dashboard">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                    Dashboard
                </a>
            <?php elseif ($isHospital): ?>
                <a class="<?php echo $activePage === 'hospital-dashboard' ? 'active' : ''; ?>" href="index.php?page=hospital-dashboard">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                    Dashboard
                </a>
            <?php else: ?>
                <a href="index.php?page=portal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                    Dashboard
                </a>
            <?php endif; ?>

            <?php if ($currentRole === 'guest'): ?>
                <a class="<?php echo $activePage === 'register' ? 'active' : ''; ?>" href="index.php?page=register">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                    Register Donor
                </a>
            <?php endif; ?>

            <a class="<?php echo $activePage === 'search' ? 'active' : ''; ?>" href="index.php?page=search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                Search Donor
            </a>

            <a class="<?php echo $activePage === 'requests' ? 'active' : ''; ?>" href="index.php?page=requests">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                Urgent Requests
            </a>

            <a class="<?php echo $activePage === 'portal' ? 'active' : ''; ?>" href="index.php?page=<?php echo $isDonor ? 'dashboard&amp;section=profile' : 'portal'; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                Donor Updates
            </a>

            <a class="<?php echo $activePage === 'about' ? 'active' : ''; ?>" href="index.php?page=about">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="16" y2="12"/><line x1="12" x2="12.01" y1="8" y2="8"/></svg>
                About Us
            </a>

            <a class="<?php echo $activePage === 'contact' ? 'active' : ''; ?>" href="index.php?page=contact">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                Contact
            </a>

            <a class="<?php echo $activePage === 'hospitals' ? 'active' : ''; ?>" href="index.php?page=hospitals">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>
                Hospitals
            </a>

            <?php if ($currentRole === 'guest'): ?>
                <a class="<?php echo $activePage === 'hospital-register' ? 'active' : ''; ?>" href="index.php?page=hospital-register">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                    Register Hospital
                </a>
                <a class="<?php echo $activePage === 'hospital-login' ? 'active' : ''; ?>" href="index.php?page=hospital-login">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
                    Hospital Login
                </a>
                <a class="<?php echo $activePage === 'hospital-dashboard' ? 'active' : ''; ?>" href="index.php?page=hospital-login">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                    Hospital Dashboard
                </a>
            <?php elseif ($isHospital): ?>
                <a class="<?php echo $activePage === 'hospital-dashboard' ? 'active' : ''; ?>" href="index.php?page=hospital-dashboard">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                    Hospital Dashboard
                </a>
            <?php endif; ?>
        </nav>

        <div class="bl-drawer-label">Account</div>
        <nav class="bl-drawer-links" aria-label="Account menu">
            <?php if ($isDonor): ?>
                <a href="index.php?page=dashboard&amp;section=profile">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    My Profile
                </a>
                <a href="index.php?page=dashboard&amp;section=settings">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.7 2.94-.08-.03a1.7 1.7 0 0 0-1.8.48l-.06.07h-3.4l-.05-.08a1.7 1.7 0 0 0-1.81-.48l-.08.03-1.7-2.94.06-.06A1.7 1.7 0 0 0 9.5 15l-.09-.04v-3.4l.09-.04a1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.7-2.94.08.03a1.7 1.7 0 0 0 1.8-.48l.06-.07h3.4l.05.08a1.7 1.7 0 0 0 1.81.48l.08-.03 1.7 2.94-.06.06a1.7 1.7 0 0 0-.34 1.88l.09.04v3.4z"/></svg>
                    Settings
                </a>
                <form method="POST" action="index.php?page=portal">
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="logout">
                    <button type="submit">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                        Logout
                    </button>
                </form>
            <?php elseif ($isAdmin): ?>
                <a class="<?php echo $activePage === 'admin' ? 'active' : ''; ?>" href="index.php?page=admin">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    My Profile (Admin)
                </a>
                <a href="index.php?page=admin">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.7 2.94-.08-.03a1.7 1.7 0 0 0-1.8.48l-.06.07h-3.4l-.05-.08a1.7 1.7 0 0 0-1.81-.48l-.08.03-1.7-2.94.06-.06A1.7 1.7 0 0 0 9.5 15l-.09-.04v-3.4l.09-.04a1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.7-2.94.08.03a1.7 1.7 0 0 0 1.8-.48l.06-.07h3.4l.05.08a1.7 1.7 0 0 0 1.81.48l.08-.03 1.7 2.94-.06.06a1.7 1.7 0 0 0-.34 1.88l.09.04v3.4z"/></svg>
                    Settings
                </a>
                <form method="POST" action="index.php?page=admin">
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="admin_logout">
                    <button type="submit">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                        Logout
                    </button>
                </form>
            <?php elseif ($isHospital): ?>
                <a class="<?php echo $activePage === 'hospital-dashboard' ? 'active' : ''; ?>" href="index.php?page=hospital-dashboard&amp;section=profile">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    My Profile
                </a>
                <a href="index.php?page=hospital-dashboard&amp;section=profile">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.7 2.94-.08-.03a1.7 1.7 0 0 0-1.8.48l-.06.07h-3.4l-.05-.08a1.7 1.7 0 0 0-1.81-.48l-.08.03-1.7-2.94.06-.06A1.7 1.7 0 0 0 9.5 15l-.09-.04v-3.4l.09-.04a1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.7-2.94.08.03a1.7 1.7 0 0 0 1.8-.48l.06-.07h3.4l.05.08a1.7 1.7 0 0 0 1.81.48l.08-.03 1.7 2.94-.06.06a1.7 1.7 0 0 0-.34 1.88l.09.04v3.4z"/></svg>
                    Settings
                </a>
                <form method="POST" action="index.php?page=hospital-login">
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="hospital_logout">
                    <button type="submit">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                        Logout
                    </button>
                </form>
            <?php else: ?>
                <a href="index.php?page=portal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    My Profile
                </a>
                <a href="index.php?page=portal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.7 2.94-.08-.03a1.7 1.7 0 0 0-1.8.48l-.06.07h-3.4l-.05-.08a1.7 1.7 0 0 0-1.81-.48l-.08.03-1.7-2.94.06-.06A1.7 1.7 0 0 0 9.5 15l-.09-.04v-3.4l.09-.04a1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.7-2.94.08.03a1.7 1.7 0 0 0 1.8-.48l.06-.07h3.4l.05.08a1.7 1.7 0 0 0 1.81.48l.08-.03 1.7 2.94-.06.06a1.7 1.7 0 0 0-.34 1.88l.09.04v3.4z"/></svg>
                    Settings
                </a>
                <a href="index.php?page=portal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
                    Login
                </a>
                <a href="index.php?page=register">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                    Sign Up
                </a>
                <a class="<?php echo $activePage === 'admin' ? 'active' : ''; ?>" href="index.php?page=admin">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Admin Login
                </a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="bl-drawer-foot">
        <div class="bl-profile-card">
            <div class="bl-profile-avatar" aria-hidden="true"><?php echo BaseController::e(strtoupper(mb_substr((string)$profileName, 0, 1))); ?></div>
            <div class="bl-profile-info">
                <strong><?php echo BaseController::e($profileName); ?></strong>
                <span><?php echo $isHospital ? 'Hospital account' : ($isDonor ? 'BloodLine donor' : ($isAdmin ? 'Administrator' : 'Guest account')); ?></span>
            </div>
        </div>
        <div class="bl-drawer-helpline">
            <strong>24&times;7 National Blood Helpline:</strong> 104 / 1910<br>
            <strong>Email:</strong> support@bloodline.in
        </div>
    </div>
</aside>

<script>
document.addEventListener("DOMContentLoaded", function () {
    var openBtn = document.getElementById("bl-drawer-open-btn");
    var closeBtn = document.getElementById("bl-drawer-close-btn");
    var backdrop = document.getElementById("bl-drawer-backdrop");
    var drawer = document.getElementById("bl-menu-drawer");
    if (!openBtn || !drawer) return;
    drawer.setAttribute("aria-hidden", window.matchMedia("(max-width: 979px)").matches ? "true" : "false");

    function setDrawer(open) {
        document.body.classList.toggle("drawer-open", open);
        openBtn.setAttribute("aria-expanded", open ? "true" : "false");
        var isMobile = window.matchMedia("(max-width: 979px)").matches;
        drawer.setAttribute("aria-hidden", isMobile && !open ? "true" : "false");
        if (backdrop) {
            backdrop.setAttribute("aria-hidden", open ? "false" : "true");
        }
    }

    openBtn.addEventListener("click", function () {
        setDrawer(!document.body.classList.contains("drawer-open"));
    });
    if (closeBtn) {
        closeBtn.addEventListener("click", function () { setDrawer(false); });
    }
    if (backdrop) {
        backdrop.addEventListener("click", function () { setDrawer(false); });
    }
    drawer.addEventListener("click", function (event) {
        if (event.target.closest("a")) {
            setDrawer(false);
        }
    });
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && document.body.classList.contains("drawer-open")) {
            setDrawer(false);
        }
    });
    window.addEventListener("resize", function () {
        var isMobile = window.matchMedia("(max-width: 979px)").matches;
        var isExpanded = document.body.classList.contains("drawer-open");
        drawer.setAttribute("aria-hidden", isMobile && !isExpanded ? "true" : "false");
        if (!isMobile && backdrop) {
            backdrop.setAttribute("aria-hidden", "true");
        }
    });
});
</script>
<?php endif; ?>
