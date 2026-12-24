<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in - SlotMe</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
<main class="login-card">
    <div class="brand-mark">S</div>
    <p class="eyebrow">STUDENT CONSULTATION BOOKING</p>
    <h1>Welcome to SlotMe</h1>
    <p class="muted">Sign in to manage consultation slots and requests.</p>
    <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($flash): ?><div class="notice <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <form method="post" class="stack">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="login">
        <label>Email address<input type="email" name="email" autocomplete="username" required maxlength="150"></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="button primary wide" type="submit">Log in</button>
    </form>
    <p class="hint">Accounts are created by a system administrator. Contact your administrator if you need access.</p>
</main>
</body>
</html>
