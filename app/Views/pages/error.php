<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Something went wrong | BloodLine</title>
    <link rel="stylesheet" href="assets/css/layout.css">
    <style>
        .error-wrap { max-width: 560px; margin: 70px auto; padding: 0 16px; text-align: center; }
        .error-wrap h1 { color: #142335; font-size: 26px; margin-bottom: 8px; }
        .error-wrap p { color: #526075; margin-bottom: 18px; }
        .error-wrap pre { text-align: left; white-space: pre-wrap; word-break: break-word; font-size: 12px; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-top: 22px; }
    </style>
</head>
<body>
    <main class="error-wrap">
        <h1>Something went wrong</h1>
        <p>We could not load this page. Please try again in a few minutes. For an emergency, call the blood helpline: <strong>104 / 1910</strong>.</p>
        <a class="btn btn-red" href="index.php">Back to BloodLine</a>
        <?php if ($debugDetails !== ''): ?>
            <pre><?php echo htmlspecialchars($debugDetails, ENT_QUOTES, 'UTF-8'); ?></pre>
        <?php endif; ?>
    </main>
</body>
</html>
