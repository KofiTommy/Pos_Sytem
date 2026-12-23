<?php
$navRole = current_user_role();
$navOwner = $navRole === 'owner';
$navPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$navTitles = [
    'dashboard.php' => 'Overview', 'pos.php' => 'Point of Sale', 'sales.php' => 'Sales History',
    'manage-products.php' => 'Products', 'users.php' => 'Staff', 'business-settings.php' => 'Business Settings',
    'payment-settings.php' => 'Payment Settings', 'cash-closures.php' => 'Cash Closures',
    'audit-trail.php' => 'Audit Trail', 'operations-alerts.php' => 'Operations Alerts', 'support.php' => 'Support',
    'customers.php'=>'Customers','returns.php'=>'Returns & Refunds'
];
$navGroups = ['Sales' => [['pos.php', 'New sale', 'cash-register'], ['sales.php', 'Sales history', 'receipt']]];
if ($navOwner) {
    $navGroups = ['Workspace' => [['dashboard.php', 'Overview', 'chart-pie']]] + $navGroups;
    $navGroups['Products'] = [['manage-products.php', 'Product list', 'boxes-stacked'], ['dashboard.php#lowStockSection', 'Stock watchlist', 'triangle-exclamation']];
    $navGroups['Customers'] = [['dashboard.php#clientMessagesSection', 'Messages', 'envelope'], ['dashboard.php#productReviewsSection', 'Product reviews', 'star']];
    array_unshift($navGroups['Customers'],['customers.php','Customer directory','address-book']);
    $navGroups['Sales'][]=['returns.php','Returns & refunds','rotate-left'];
    $navGroups['Reports'] = [['dashboard.php#reportingSection', 'Sales insights', 'chart-line'], ['cash-closures.php', 'Cash closures', 'cash-register'], ['audit-trail.php', 'Audit trail', 'clipboard-list']];
    $navGroups['Settings'] = [['users.php', 'Staff & access', 'users'], ['business-settings.php', 'Business details', 'briefcase'], ['payment-settings.php', 'Payments', 'wallet'], ['operations-alerts.php', 'Operations alerts', 'bell']];
}
if ($navOwner) $navGroups['Help'] = [['support.php', 'Support', 'life-ring']];
$navBusiness = htmlspecialchars((string)($_SESSION['business_name'] ?? 'Your store'), ENT_QUOTES, 'UTF-8');
$navStoreUrl = '../../index.html?tenant=' . rawurlencode(current_business_code());
?>
<a href="#workspaceContent" class="workspace-skip">Skip to content</a>
<header class="workspace-topbar">
    <div class="workspace-heading">
        <button type="button" id="workspaceMenuButton" class="btn btn-outline-secondary workspace-menu-button" aria-expanded="false" aria-controls="workspaceSidebar" aria-label="Open navigation"><i class="fas fa-bars" aria-hidden="true"></i><span>Menu</span></button>
        <div><div class="workspace-store"><?php echo $navBusiness; ?></div><h1 class="workspace-page-title"><?php echo htmlspecialchars($navTitles[$navPage] ?? 'Workspace'); ?></h1></div>
    </div>
    <div class="workspace-top-actions">
        <?php if ($navPage !== 'pos.php'): ?><a href="pos.php" class="btn btn-primary btn-sm" aria-label="New sale"><i class="fas fa-plus" aria-hidden="true"></i><span>New sale</span></a><?php endif; ?>
        <a href="<?php echo $navOwner ? 'dashboard.php#clientMessagesSection' : 'sales.php'; ?>" class="btn btn-outline-secondary btn-sm position-relative" aria-label="View notifications"><i class="fas fa-bell" aria-hidden="true"></i><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" data-notif-total>0</span></a>
        <span class="workspace-role"><?php echo $navOwner ? 'Owner' : 'Sales staff'; ?></span>
    </div>
</header>
<button type="button" id="workspaceBackdrop" class="workspace-backdrop" aria-label="Close navigation" hidden></button>
<aside id="workspaceSidebar" class="workspace-sidebar" aria-label="Workspace navigation">
    <div class="workspace-brand"><a href="<?php echo $navOwner ? 'dashboard.php' : 'pos.php'; ?>"><img src="../../assets/images/CediTill.png" alt="CediTill" width="148" height="36"></a><button type="button" id="workspaceCloseButton" class="workspace-close" aria-label="Close navigation">&times;</button></div>
    <div class="workspace-sidebar-store"><?php echo $navBusiness; ?></div>
    <nav aria-label="Main navigation">
    <?php foreach ($navGroups as $label => $links): ?>
        <div class="workspace-nav-group"><p><?php echo htmlspecialchars($label); ?></p>
        <?php foreach ($links as [$href, $title, $icon]): $active = $href === $navPage; ?>
            <a href="<?php echo htmlspecialchars($href); ?>" class="workspace-nav-link<?php echo $active ? ' is-active' : ''; ?>" <?php echo $active ? 'aria-current="page"' : ''; ?>><i class="fas fa-<?php echo $icon; ?>" aria-hidden="true"></i><span><?php echo htmlspecialchars($title); ?></span></a>
        <?php endforeach; ?></div>
    <?php endforeach; ?>
    </nav>
    <div class="workspace-sidebar-footer"><a href="<?php echo htmlspecialchars($navStoreUrl); ?>" class="workspace-nav-link"><i class="fas fa-store" aria-hidden="true"></i>View storefront</a><a href="../../php/logout.php" class="workspace-nav-link"><i class="fas fa-right-from-bracket" aria-hidden="true"></i>Sign out</a></div>
</aside>
