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
        <?php if (in_array($page['section'] ?? '', ['dashboard', 'reports'], true)): ?>
            <link rel="stylesheet" href="assets/css/inventory.css">
            <link rel="stylesheet" href="assets/css/reports.css">
            <script src="assets/vendor/chartjs/chart.umd.min.js" defer></script>
            <script src="assets/js/dashboard.js" defer></script>
        <?php elseif (in_array($page['section'] ?? '', ['inventory', 'maintenance'], true)): ?>
            <link rel="stylesheet" href="assets/css/inventory.css">
            <script src="assets/js/inventory.js" defer></script>
        <?php elseif (($page['section'] ?? '') === 'loans'): ?>
            <link rel="stylesheet" href="assets/css/inventory.css">
            <link rel="stylesheet" href="assets/css/loans.css">
            <script src="assets/js/loans.js" defer></script>
        <?php elseif (($page['section'] ?? '') === 'users'): ?>
            <link rel="stylesheet" href="assets/css/users.css">
            <script src="assets/js/users.js" defer></script>
        <?php endif; ?>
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
                    <?php $notice = App\Core\Session::takeNotice(); ?>
                    <?php if ($notice !== null): ?>
                        <div class="alert <?= $notice['success'] ? 'alert-success' : 'alert-danger' ?>" role="<?= $notice['success'] ? 'status' : 'alert' ?>">
                            <?= e($notice['message']) ?>
                        </div>
                    <?php endif; ?>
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
