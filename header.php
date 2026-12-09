<?php
$pageTitle = $pageTitle ?? 'BloodLine - Every Drop Connects a Life';
$activePage = $activePage ?? 'home';
$bodyStyle = $bodyStyle ?? '';
$extraCss = $extraCss ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo BaseController::e($pageTitle); ?></title>
<?php
$cssVersion = @filemtime(__DIR__ . '/../../../assets/css/layout.css') ?: '1';
?>
    <link rel="stylesheet" href="assets/css/layout.css?v=<?php echo $cssVersion; ?>">
    <?php if ($extraCss !== ''): ?>
        <style><?php echo $extraCss; ?></style>
    <?php endif; ?>
</head>
<body<?php echo $bodyStyle !== '' ? ' style="' . BaseController::e($bodyStyle) . '"' : ''; ?>>

<div class="bl-bg-canvas" aria-hidden="true">
    <div class="bl-bg-mesh"></div>
    <div class="bl-orb bl-orb-1"></div>
    <div class="bl-orb bl-orb-2"></div>
    <div class="bl-orb bl-orb-3"></div>
    <div class="bl-orb bl-orb-4"></div>
    <div class="bl-glow-ring bl-glow-ring-1"></div>
    <div class="bl-glow-ring bl-glow-ring-2"></div>
    <canvas id="bl-particles" class="bl-particles-canvas"></canvas>
</div>

<header class="site-header">
    <div class="container site-nav-row">
        <a class="brand" href="index.php">
            <div class="logo-drop" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
            </div>
            <div>
                <div class="brand-name">Blood<span>Line</span></div>
                <div class="tagline">Every Drop Connects a Life</div>
            </div>
        </a>

        <nav class="main-nav" id="main-navigation" aria-label="Main navigation">
            <a class="<?php echo $activePage === 'home' ? 'active' : ''; ?>" href="index.php">Home</a>
            <a class="<?php echo $activePage === 'register' ? 'active' : ''; ?>" href="index.php?page=register">Register Donor</a>
            <a class="<?php echo $activePage === 'search' ? 'active' : ''; ?>" href="index.php?page=search">Search Donor</a>
            <a class="<?php echo $activePage === 'requests' ? 'active' : ''; ?>" href="index.php?page=requests">Urgent Requests</a>
            <a class="<?php echo $activePage === 'portal' ? 'active' : ''; ?>" href="index.php?page=portal">Donor Update</a>
        </nav>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-navigation" aria-label="Open navigation">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <div class="nav-buttons">
            <a class="btn btn-white" href="index.php?page=search">Find Blood</a>
            <a class="btn btn-red" href="index.php?page=register">Become Donor</a>
        </div>
    </div>
</header>

<script>
document.addEventListener("DOMContentLoaded", function () {
    var toggle = document.querySelector(".nav-toggle");
    var nav = document.querySelector(".main-nav");
    if (!toggle || !nav) return;

    toggle.addEventListener("click", function () {
        var open = document.body.classList.toggle("nav-open");
        toggle.setAttribute("aria-expanded", open ? "true" : "false");
        toggle.setAttribute("aria-label", open ? "Close navigation" : "Open navigation");
    });

    nav.addEventListener("click", function (event) {
        if (event.target.closest("a")) {
            document.body.classList.remove("nav-open");
            toggle.setAttribute("aria-expanded", "false");
            toggle.setAttribute("aria-label", "Open navigation");
        }
    });
});
</script>
