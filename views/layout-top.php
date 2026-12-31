<?php
$navigation = match ($role) {
    'STUDENT' => [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => 'index.php?page=dashboard'],
        ['id' => 'slots', 'label' => 'Find a slot', 'href' => 'index.php?page=slots'],
        ['id' => 'consultations', 'label' => 'My consultations', 'href' => 'index.php?page=consultations'],
    ],
    'LECTURER' => [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => 'index.php?page=dashboard'],
        ['id' => 'create-slot', 'label' => 'Publish availability', 'href' => 'index.php?page=create-slot'],
        ['id' => 'requests', 'label' => 'Student requests', 'href' => 'index.php?page=requests'],
        ['id' => 'my-slots', 'label' => 'My slots', 'href' => 'index.php?page=my-slots'],
    ],
    default => [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'href' => 'index.php?page=dashboard'],
        ['id' => 'create-account', 'label' => 'Add an account', 'href' => 'index.php?page=create-account'],
        ['id' => 'accounts', 'label' => 'Account directory', 'href' => 'index.php?page=accounts'],
        ['id' => 'activity-log', 'label' => 'Slot activity log', 'href' => 'index.php?page=activity-log'],
    ],
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - SlotMe</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="workspace-body">
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="index.php" aria-label="SlotMe home">
            <span class="brand-symbol">s.</span>
            <span class="brand-name">slotme<span class="brand-period">.</span></span>
        </a>
        <p class="sidebar-caption">YOUR WORKSPACE</p>
        <nav class="side-nav" aria-label="Workspace navigation">
            <?php foreach ($navigation as $item): ?>
                <a class="nav-link <?= $currentPage === $item['id'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
                    <span class="nav-indicator"></span><?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="profile-mark"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></div>
            <div class="profile-copy"><strong><?= e($user['name']) ?></strong><span><?= e(ucfirst(strtolower($role))) ?></span></div>
        </div>
    </aside>

    <div class="main-column">
        <header class="app-header">
            <div class="header-title">
                <p class="breadcrumb">SLOTME <span>/</span> <?= e(strtoupper($role)) ?></p>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="header-actions">
                <details class="inbox">
                    <summary>Inbox<?php if ($unreadCount): ?><span class="inbox-count"><?= $unreadCount ?></span><?php endif; ?></summary>
                    <div class="inbox-panel">
                        <div class="inbox-heading"><strong>Recent updates</strong><span><?= $unreadCount ?> unread</span></div>
                        <?php if ($notifications): ?>
                            <ul><?php foreach ($notifications as $notification): ?>
                                <li class="<?= (bool)$notification['is_read'] ? '' : 'unread' ?>">
                                    <span class="notification-dot"></span>
                                    <div><p><?= e($notification['message']) ?></p><time><?= e(date('M j · g:i a', strtotime($notification['sent_at']))) ?></time></div>
                                </li>
                            <?php endforeach; ?></ul>
                            <?php if ($unreadCount): ?>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="action" value="read_notifications">
                                    <input type="hidden" name="page" value="<?= e($currentPage) ?>">
                                    <button class="text-button" type="submit">Mark all as read</button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?><p class="inbox-empty">Nothing new here.</p><?php endif; ?>
                    </div>
                </details>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="logout">
                    <input type="hidden" name="page" value="<?= e($currentPage) ?>">
                    <button type="submit" class="logout-button">Log out <span aria-hidden="true">↗</span></button>
                </form>
            </div>
        </header>
        <main class="container">
            <?php if ($error): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <?php if ($flash): ?><div class="notice <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif; ?>
