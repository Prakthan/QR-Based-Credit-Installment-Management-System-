<?php
// php/sidebar.php  — included by every dashboard page
// $role and $active must be set before including

$user = currentUser();
$initial = strtoupper(substr($user['name'] ?? 'U', 0, 1));

$menus = [
    'admin' => [
        ['href' => SITE_URL.'/admin/dashboard.php',   'icon' => '🏠', 'label' => 'Dashboard'],
        ['href' => SITE_URL.'/admin/customers.php',   'icon' => '👤', 'label' => 'Customers'],
        ['href' => SITE_URL.'/admin/shops.php',       'icon' => '🏪', 'label' => 'Shops'],
        ['href' => SITE_URL.'/admin/payments.php',    'icon' => '💰', 'label' => 'Payments'],
    ],
    'customer' => [
        ['href' => SITE_URL.'/customer/dashboard.php',    'icon' => '🏠', 'label' => 'Dashboard'],
        ['href' => SITE_URL.'/customer/transactions.php', 'icon' => '📋', 'label' => 'Transactions'],
        ['href' => SITE_URL.'/customer/qr.php',           'icon' => '📱', 'label' => 'My QR Code'],
    ],
    'shop' => [
        ['href' => SITE_URL.'/shop/dashboard.php',      'icon' => '🏠', 'label' => 'Dashboard'],
        ['href' => SITE_URL.'/shop/scan.php',            'icon' => '📷', 'label' => 'Scan & Charge'],
        ['href' => SITE_URL.'/shop/transactions.php',    'icon' => '📋', 'label' => 'Transactions'],
    ],
];

$links = $menus[$role] ?? [];
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="icon">💳</div>
    <div>
      <span>CreditFlow</span>
      <small><?= ucfirst($role) ?> Panel</small>
    </div>
  </div>

  <nav>
    <div class="nav-label">Menu</div>
    <?php foreach ($links as $link): ?>
    <a href="<?= $link['href'] ?>" class="nav-link <?= $active === $link['label'] ? 'active' : '' ?>">
      <span class="ico"><?= $link['icon'] ?></span>
      <span><?= $link['label'] ?></span>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="user-badge">
      <div class="avatar"><?= $initial ?></div>
      <div class="info">
        <strong><?= htmlspecialchars($user['name']) ?></strong>
        <small><?= $role ?></small>
      </div>
    </div>
    <form action="<?= SITE_URL ?>/logout.php" method="POST">
      <button class="btn-logout" type="submit">⬅ Logout</button>
    </form>
  </div>
</aside>