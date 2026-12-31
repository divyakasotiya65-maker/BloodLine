<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something went wrong | BloodLine</title>
    <?php require __DIR__ . '/../layouts/theme_head.php'; ?>
    <link rel="stylesheet" href="assets/css/layout.css">
</head>
<body>
    <main class="page page-narrow">
        <section class="card" style="margin-top:40px;text-align:center;">
            <h1 style="margin-bottom:8px;font-size:25px;">Something went wrong</h1>
            <p class="muted">We could not load this page. Please try again in a few minutes. For an emergency, call the blood helpline: <strong>104 / 1910</strong>.</p>
            <div class="form-actions" style="justify-content:center;"><a class="btn btn-red" href="index.php">Back to BloodLine</a></div>
        </section>
        <?php if ($debugDetails !== ''): ?>
            <pre class="card small" style="overflow-wrap:anywhere;white-space:pre-wrap;"><?php echo htmlspecialchars($debugDetails, ENT_QUOTES, 'UTF-8'); ?></pre>
        <?php endif; ?>
    </main>
</body>
</html>
