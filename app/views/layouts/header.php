// FILE: /app/views/layouts/header.php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title ?? 'SplashMarketing', ENT_QUOTES, 'UTF-8'); ?> - SplashMarketing</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php if (isset($_SESSION['user_id'])): ?>
    <nav class="navbar">
        <div class="nav-brand">
            <a href="/dashboard">SplashMarketing</a>
        </div>
        <ul class="nav-menu">
            <li><a href="/dashboard">Dashboard</a></li>
            <?php if ($_SESSION['user_role'] !== 'platform_admin'): ?>
            <li><a href="/contacts">Contacts</a></li>
            <li><a href="/lists">Lists</a></li>
            <li><a href="/segments">Segments</a></li>
            <li><a href="/templates">Templates</a></li>
            <li><a href="/campaigns">Campaigns</a></li>
            <li><a href="/reports">Reports</a></li>
            <li><a href="/subscription">Subscription</a></li>
            <?php else: ?>
            <li><a href="/tenants">Tenants</a></li>
            <?php endif; ?>
        </ul>
        <div class="nav-user">
            <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User', ENT_QUOTES, 'UTF-8'); ?></span>
            <a href="/logout" class="btn btn-sm">Logout</a>
        </div>
    </nav>
    <?php endif; ?>

    <div class="container">
        <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?>
        </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
        </div>
        <?php endif; ?>
