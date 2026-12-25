<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#122345">
    <title><?= e($page['title']) ?> | Thiết bị Tân Trào</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <?php if (($page['layout'] ?? '') === 'dashboard'): ?>
        <script src="assets/vendor/bootstrap/bootstrap.bundle.min.js" defer></script>
        <script src="assets/vendor/chartjs/chart.umd.min.js" defer></script>
        <script src="assets/js/dashboard.js" defer></script>
    <?php elseif (($page['layout'] ?? '') === 'login'): ?>
        <script src="assets/js/login.js" defer></script>
    <?php endif; ?>
</head>
<body>
    <a class="skip-link" href="#noi-dung">Đến nội dung chính</a>
    <?php if (($page['layout'] ?? '') === 'dashboard'): ?>
        <div class="app-shell">
            <?php require $views . '/partials/sidebar.php'; ?>
            <div class="app-workspace">
                <?php require $views . '/partials/header.php'; ?>
                <main class="app-main" id="noi-dung">
                    <?php require $viewFile; ?>
                </main>
                <?php require $views . '/partials/footer.php'; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="simple-shell">
            <main class="simple-main" id="noi-dung">
                <?php require $viewFile; ?>
            </main>
            <?php require $views . '/partials/footer.php'; ?>
        </div>
    <?php endif; ?>
</body>
</html>
