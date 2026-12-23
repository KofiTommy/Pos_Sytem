<?php
include '../../php/admin-auth.php';
require_roles_page(['owner'], '../login.html');
$currentRole = current_user_role();
$currentBusinessCode = current_business_code();
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$appBasePath = preg_replace('#/pages/admin/.*$#', '', $scriptName);
$appBasePath = rtrim((string)$appBasePath, '/');
$appBaseUrl = $scheme . '://' . $host . $appBasePath;
$tenantStorefrontUrl = $appBaseUrl . '/index.html'
    . ($currentBusinessCode !== '' ? ('?tenant=' . rawurlencode($currentBusinessCode)) : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Analytics Dashboard - Mother Care POS</title>
    <link rel="icon" type="image/png" href="../../assets/images/ceditill-logo-favicon.png?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/style.css">
    <style>
        :root {
            --dash-bg-start: #f7fbff;
            --dash-bg-end: #edf3f8;
            --dash-primary: #145da0;
            --dash-accent: #2e8bc0;
            --dash-warn: #d9480f;
            --dash-card: #ffffff;
            --dash-text-muted: #5f6f82;
        }

        body {
            background: radial-gradient(circle at top right, var(--dash-bg-start), var(--dash-bg-end));
            color: #1f2a37;
        }

        .dashboard-shell {
            padding: 24px 0 40px;
        }

        .hero-card {
            border: 0;
            border-radius: 16px;
            background: linear-gradient(140deg, var(--dash-primary), var(--dash-accent));
            color: #fff;
            overflow: hidden;
        }

        .hero-card .btn-light {
            border-radius: 999px;
            font-weight: 600;
        }

        .kpi-card {
            border: 0;
            border-radius: 14px;
            background: var(--dash-card);
            box-shadow: 0 10px 25px rgba(10, 46, 79, 0.08);
        }

        .kpi-card .kpi-label {
            color: var(--dash-text-muted);
            font-size: 0.86rem;
            margin-bottom: 4px;
        }

        .kpi-card .kpi-value {
            font-size: 1.6rem;
            font-weight: 700;
            margin: 0;
        }

        .section-card {
            border: 0;
            border-radius: 14px;
            box-shadow: 0 10px 25px rgba(10, 46, 79, 0.08);
        }

        .section-card .card-header {
            background: #fff;
            border-bottom: 1px solid #e9eff5;
            font-weight: 600;
        }

        .mini-pill {
            border-radius: 999px;
            font-size: 0.8rem;
            padding: 0.3rem 0.7rem;
        }

        .stock-alert {
            border-left: 4px solid var(--dash-warn);
            background: #fff7f2;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }

        .dashboard-list-pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 16px; }
        .dashboard-list-pager .btn { min-width: 40px; min-height: 40px; }
        .dashboard-list-pager nav { display: flex; flex-wrap: wrap; gap: 4px; }
        @media (max-width: 575px) {
            .section-card > .card-header { flex-wrap: wrap; gap: 10px; }
            .dashboard-mobile-table, .dashboard-mobile-table tbody { display: block; width: 100%; }
            .dashboard-mobile-table thead { display: none; }
            .dashboard-mobile-table tr { display: block; border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px; margin-bottom: 12px; }
            .dashboard-mobile-table td { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 7px 0; border: 0; overflow-wrap: anywhere; }
            .dashboard-mobile-table td[data-label]::before { content: attr(data-label); flex: 0 0 72px; font-size: 12px; color: #5f6f82; font-weight: 600; }
            .dashboard-mobile-table td > * { min-width: 0; }
            .dashboard-list-pager nav { width: 100%; }
        }

        .owner-mobile-nav .offcanvas-header {
            border-bottom: 1px solid #e9eff5;
        }

        .owner-mobile-nav .list-group-item {
            border-radius: 10px;
            margin-bottom: 6px;
            border: 1px solid #e9eff5;
        }

        .owner-mobile-nav .list-group-item.active {
            background: var(--dash-primary);
            border-color: var(--dash-primary);
            color: #fff;
        }

        .owner-mobile-summary {
            background: #f5f9ff;
            border: 1px solid #dbe8f4;
            border-radius: 10px;
            padding: 0.7rem;
        }

        .owner-mobile-summary .badge {
            min-width: 32px;
        }

        .owner-desktop-nav {
            align-items: center;
            gap: 0.45rem;
            flex-wrap: wrap;
        }

        .owner-desktop-primary {
            display: flex;
            gap: 0.45rem;
            flex-wrap: wrap;
        }

        .owner-mobile-advanced summary {
            list-style: none;
            cursor: pointer;
            font-weight: 600;
            color: #30445c;
            background: #f7faff;
            border: 1px solid #dbe8f4;
            border-radius: 10px;
            padding: 0.55rem 0.7rem;
        }

        .owner-mobile-advanced summary::-webkit-details-marker {
            display: none;
        }

        .owner-mobile-advanced[open] summary {
            border-bottom-left-radius: 6px;
            border-bottom-right-radius: 6px;
        }

        @media (max-width: 992px) {
            .hero-card .btn {
                width: 100%;
                margin-right: 0 !important;
                margin-bottom: 0.5rem;
            }

            .dashboard-shell {
                padding-top: 16px;
            }
        }

        @media (max-width: 576px) {
            .kpi-card .kpi-value {
                font-size: 1.35rem;
            }

            .section-card .card-header {
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php">
                <img src="../../assets/images/CediTill.png" class="platform-logo" alt="CediTill">
                <i class="fas fa-chart-pie"></i> Admin Analytics
            </a>
            <button class="btn btn-outline-secondary btn-sm ms-auto position-relative d-lg-none" type="button"
                data-bs-toggle="offcanvas" data-bs-target="#ownerMobileNav" aria-controls="ownerMobileNav">
                <i class="fas fa-bars"></i> Menu
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" data-notif-total>0</span>
            </button>
            <div class="ms-auto d-none d-lg-flex owner-desktop-nav admin-actions">
                <div class="owner-desktop-primary">
                    <a href="pos.php" class="btn btn-primary btn-sm"><i class="fas fa-cash-register me-1"></i>New Sale</a>
                    <a href="sales.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-chart-line me-1"></i>Sales</a>
                    <a href="manage-products.php" class="btn btn-outline-success btn-sm"><i class="fas fa-boxes me-1"></i>Products</a>
                    <a href="#clientMessagesSection" class="btn btn-outline-info btn-sm"><i class="fas fa-envelope me-1"></i>Messages</a>
                </div>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        More
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                        <li><a class="dropdown-item" href="operations-alerts.php">Ops Alerts</a></li>
                        <li><a class="dropdown-item" href="support.php">CediTill Support</a></li>
                        <li><a class="dropdown-item" href="business-settings.php">Business Info</a></li>
                        <li><a class="dropdown-item" href="payment-settings.php">Payment Settings</a></li>
                        <li><a class="dropdown-item" href="users.php">Manage Staff</a></li>
                        <li><a class="dropdown-item" href="cash-closures.php">Cash Closures</a></li>
                        <li><a class="dropdown-item" href="audit-trail.php">Audit Trail</a></li>
                    </ul>
                </div>
                <a href="<?php echo htmlspecialchars($tenantStorefrontUrl); ?>" class="btn btn-outline-dark btn-sm"><i class="fas fa-store me-1"></i>Storefront</a>
                <span class="badge bg-warning text-dark align-self-center text-uppercase"><?php echo htmlspecialchars($currentRole); ?></span>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" data-notif-total>0</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header">Notifications</li>
                        <li>
                            <a class="dropdown-item d-flex justify-content-between align-items-center" href="sales.php">
                                Pending Orders
                                <span class="badge bg-warning text-dark" data-pending-orders>0</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex justify-content-between align-items-center" href="#clientMessagesSection">
                                New Messages
                                <span class="badge bg-primary" data-new-messages>0</span>
                            </a>
                        </li>
                    </ul>
                </div>
                <a href="../../php/logout.php" class="btn btn-danger btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="offcanvas offcanvas-end owner-mobile-nav" tabindex="-1" id="ownerMobileNav" aria-labelledby="ownerMobileNavLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="ownerMobileNavLabel"><i class="fas fa-compass me-1"></i> Owner Menu</h5>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge bg-warning text-dark text-uppercase"><?php echo htmlspecialchars($currentRole); ?></span>
                <span class="small text-muted">Quick navigation</span>
            </div>
            <div class="owner-mobile-summary mb-3">
                <a href="sales.php" class="d-flex justify-content-between align-items-center text-decoration-none text-reset mb-2">
                    <span class="small fw-semibold">Pending Orders</span>
                    <span class="badge bg-warning text-dark" data-pending-orders>0</span>
                </a>
                <a href="#clientMessagesSection" class="d-flex justify-content-between align-items-center text-decoration-none text-reset">
                    <span class="small fw-semibold">New Messages</span>
                    <span class="badge bg-primary" data-new-messages>0</span>
                </a>
            </div>

            <p class="small text-muted mb-2">Operations</p>
            <div class="list-group mb-3">
                <a href="dashboard.php" class="list-group-item list-group-item-action active">
                    <i class="fas fa-chart-pie me-2"></i>Dashboard
                </a>
                <a href="pos.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-cash-register me-2"></i>New Sale (POS)
                </a>
                <a href="sales.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-chart-line me-2"></i>Sales History
                </a>
                <a href="manage-products.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-boxes me-2"></i>Manage Products
                </a>
                <a href="#clientMessagesSection" class="list-group-item list-group-item-action">
                    <i class="fas fa-envelope me-2"></i>Client Messages
                </a>
            </div>

            <details class="owner-mobile-advanced mb-3">
                <summary><i class="fas fa-sliders me-2"></i>Advanced Tools</summary>
                <div class="list-group mt-2">
                    <a href="operations-alerts.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-triangle-exclamation me-2"></i>Ops Alerts
                    </a>
                    <a href="support.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-life-ring me-2"></i>CediTill Support
                    </a>
                    <a href="business-settings.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-briefcase me-2"></i>Business Info
                    </a>
                    <a href="payment-settings.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-shield-alt me-2"></i>Payment Settings
                    </a>
                    <a href="users.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-users-cog me-2"></i>Manage Staff
                    </a>
                    <a href="cash-closures.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-cash-register me-2"></i>Cash Closures
                    </a>
                    <a href="audit-trail.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-clipboard-list me-2"></i>Audit Trail
                    </a>
                </div>
            </details>

            <div class="d-grid gap-2">
                <a href="<?php echo htmlspecialchars($tenantStorefrontUrl); ?>" class="btn btn-outline-dark">
                    <i class="fas fa-store me-1"></i> View Storefront
                </a>
                <a href="../../php/logout.php" class="btn btn-danger">
                    <i class="fas fa-right-from-bracket me-1"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <main class="container dashboard-shell">
        <div class="card hero-card mb-4">
            <div class="card-body p-4 p-lg-5">
                <div class="row align-items-center g-3">
                    <div class="col-lg-8">
                        <p class="mb-2 opacity-75">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?></p>
                        <h1 class="h3 mb-2">Business Pulse Dashboard</h1>
                        <p class="mb-0 opacity-75">Track sales performance, product movement, and inventory risks in one view.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="pos.php" class="btn btn-light me-2 mb-2 mb-lg-0">
                            <i class="fas fa-cash-register"></i> Open POS
                        </a>
                        <a href="manage-products.php" class="btn btn-outline-light">
                            <i class="fas fa-boxes"></i> Products
                        </a>
                        <a href="business-settings.php" class="btn btn-light mt-2" title="Manage business details and delivery fee">
                            <i class="fas fa-gear" aria-hidden="true"></i> Business Settings
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="card section-card mb-4">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="fromDate" class="form-label">From</label>
                        <input type="date" class="form-control" id="fromDate">
                    </div>
                    <div class="col-md-3">
                        <label for="toDate" class="form-label">To</label>
                        <input type="date" class="form-control" id="toDate">
                    </div>
                    <div class="col-md-3">
                        <label for="lowStockThreshold" class="form-label">Low Stock Threshold</label>
                        <input type="number" class="form-control" id="lowStockThreshold" min="0" max="1000" value="5">
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button id="applyFilterBtn" class="btn btn-primary w-100">
                            <i class="fas fa-chart-line"></i> Refresh
                        </button>
                        <button id="resetFilterBtn" class="btn btn-outline-secondary">Reset</button>
                    </div>
                </div>
            </div>
        </div>
<div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Paid Revenue</p>
                        <h2 class="kpi-value" id="kpiGrossSales">GHS 0.00</h2>
                        <small class="text-muted">Selected range</small>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Orders</p>
                        <h2 class="kpi-value" id="kpiOrders">0</h2>
                        <small class="text-muted">Selected range</small>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Average Order Value</p>
                        <h2 class="kpi-value" id="kpiAov">GHS 0.00</h2>
                        <small class="text-muted">Selected range</small>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Sales Today</p>
                        <h2 class="kpi-value" id="kpiSalesToday">GHS 0.00</h2>
                        <small id="kpiOrdersToday" class="text-muted">0 orders today</small>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Site Visitors</p>
                        <h2 class="kpi-value" id="kpiVisitors">0</h2>
                        <small id="kpiVisitorsToday" class="text-muted">0 today • 0 page views</small>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Client Messages</p>
                        <h2 class="kpi-value" id="kpiMessages">0</h2>
                        <small id="kpiUnreadMessages" class="text-muted">0 new</small>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Product Reviews</p>
                        <h2 class="kpi-value" id="kpiReviews">0</h2>
                        <small id="kpiRating" class="text-muted">0.0 avg rating</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Products</p>
                        <h2 class="kpi-value" id="kpiProducts">0</h2>
                        <small class="text-muted">In catalog</small>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Units In Stock</p>
                        <h2 class="kpi-value" id="kpiUnits">0</h2>
                        <small class="text-muted">All products</small>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Low Stock Products</p>
                        <h2 class="kpi-value text-danger" id="kpiLowStock">0</h2>
                        <small class="text-muted">Needs attention</small>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi-card">
                    <div class="card-body">
                        <p class="kpi-label">Range</p>
                        <h2 class="kpi-value fs-6 mt-1" id="kpiRange">-</h2>
                        <small class="text-muted">Reporting period</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card section-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-wave-square me-2"></i>Sales Trend</span>
                        <span class="badge bg-light text-dark mini-pill">Daily Paid Revenue</span>
                    </div>
                    <div class="card-body">
                        <canvas id="salesTrendChart" height="110"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card section-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-chart-pie me-2"></i>Sales by Category</span>
                    </div>
                    <div class="card-body">
                        <canvas id="categoryChart" height="230"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card section-card h-100">
                    <div class="card-header">
                        <i class="fas fa-crown me-2"></i>Top Products
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Units</th>
                                        <th>Sales</th>
                                    </tr>
                                </thead>
                                <tbody id="topProductsRows">
                                    <tr><td colspan="3" class="text-muted">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card section-card h-100">
                    <div class="card-header">
                        <i class="fas fa-triangle-exclamation me-2"></i>Low Stock Watchlist
                    </div>
                    <div class="card-body">
                        <div id="lowStockSummary" class="small text-muted mb-3" aria-live="polite"></div>
                        <div class="row g-2 mb-3">
                            <div class="col-sm-7"><input id="lowStockSearch" type="search" class="form-control form-control-sm" placeholder="Search name or category..." aria-label="Search low stock products"></div>
                            <div class="col-sm-5"><select id="lowStockStatus" class="form-select form-select-sm" aria-label="Filter stock status"><option value="all">All low stock</option><option value="out">Out of stock</option><option value="low">Running low</option></select></div>
                        </div>
                        <div id="lowStockList"><p class="text-muted mb-0">Loading...</p></div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <span id="lowStockRange" class="small text-muted" aria-live="polite"></span>
                            <nav aria-label="Low stock watchlist pages"><div id="lowStockPages" class="d-flex flex-wrap gap-1"></div></nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card section-card mt-4" id="recentSalesSection">
            <div id="paymentAttentionNotice" class="alert alert-warning m-3 d-none" role="status"></div>
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-receipt me-2"></i>Recent Sales</span>
                <a href="sales.php" class="btn btn-sm btn-outline-primary">Open Sales History</a>
            </div>
            <div class="card-body">
                <form id="salesFilterForm" class="row g-2 align-items-end mb-3">
                    <div class="col-12 col-md-6"><label for="salesSearch" class="form-label small">Find a sale</label><input id="salesSearch" class="form-control" type="search" maxlength="200" placeholder="Customer, receipt #, or staff name"></div>
                    <div class="col-12 col-md-3"><label for="salesPaymentFilter" class="form-label small">Payment method</label><select id="salesPaymentFilter" class="form-select"><option value="">All methods</option></select></div>
                    <div class="col-12 col-md-3 d-flex gap-2"><button type="submit" class="btn btn-primary flex-fill">Search</button><button type="button" class="btn btn-outline-secondary" id="clearSalesFilter">Clear</button></div>
                    <div class="col-12 small text-muted">Searches all sales for this store. Dashboard summary figures stay unchanged.</div>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody id="recentSalesRows">
                            <tr><td colspan="6" class="text-muted">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card section-card mt-4" id="productReviewsSection">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-star me-2"></i>Latest Product Reviews</span>
                <span class="text-muted small" id="reviewsSummaryLabel">0.0 / 5 average rating</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Reviewer</th>
                                <th>Rating</th>
                                <th>Review</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody id="productReviewsRows">
                            <tr><td colspan="5" class="text-muted">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card section-card mt-4" id="clientMessagesSection">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-envelope-open-text me-2"></i>Client Messages</span>
                <button class="btn btn-sm btn-outline-primary" id="refreshMessagesBtn">Refresh Messages</button>
            </div>
            <div class="card-body">
                <form id="messagesFilterForm" class="row g-2 align-items-end mb-3">
                    <div class="col-12 col-md-6"><label for="messagesSearch" class="form-label small">Find a message</label><input id="messagesSearch" class="form-control" type="search" maxlength="200" placeholder="Name, email, or subject"></div>
                    <div class="col-12 col-md-3"><label for="messagesStatusFilter" class="form-label small">Status</label><select id="messagesStatusFilter" class="form-select"><option value="">All statuses</option><option value="new">Unread / New</option><option value="read">Read</option><option value="replied">Replied</option><option value="closed">Closed</option></select></div>
                    <div class="col-12 col-md-3 d-flex gap-2"><button type="submit" class="btn btn-primary flex-fill">Search</button><button type="button" class="btn btn-outline-secondary" id="clearMessagesFilter">Clear</button></div>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Received</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="contactMessagesRows">
                            <tr><td colspan="6" class="text-muted">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="contactMessageModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Client Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="messageId">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Name</label>
                            <input type="text" id="messageName" class="form-control" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="text" id="messageEmail" class="form-control" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Subject</label>
                            <input type="text" id="messageSubject" class="form-control" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Message</label>
                            <textarea id="messageBody" class="form-control" rows="5" readonly></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select id="messageStatus" class="form-select">
                                <option value="new">New</option>
                                <option value="read">Read</option>
                                <option value="replied">Replied</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Reply Notes</label>
                            <textarea id="messageReply" class="form-control" rows="4" placeholder="Write your response notes here..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a id="replyByEmailBtn" href="#" class="btn btn-outline-primary" target="_blank" rel="noopener">
                        <i class="fas fa-reply"></i> Reply by Email
                    </a>
                    <button type="button" class="btn btn-outline-secondary" id="markReadBtn">Mark as Read</button>
                    <button type="button" class="btn btn-outline-danger" id="deleteMessageBtn">Delete</button>
                    <button type="button" class="btn btn-primary" id="saveMessageBtn">Save</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="../../js/admin-notifications.js"></script>
    <script src="../../js/api-client.js"></script>
    <script src="../../js/broadcast-notices.js?v=20260304-1"></script>
    <script>
        let salesTrendChart;
        let categoryChart;
        let contactMessageModal;

        function formatMoney(value) {
            const amount = Number(value || 0);
            return 'GHS ' + amount.toFixed(2);
        }

        function esc(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatDateLabel(value) {
            const d = new Date(value + 'T00:00:00');
            return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
        }

        function defaultDateRange() {
            const end = new Date();
            const start = new Date();
            start.setDate(end.getDate() - 29);
            const toInput = (date) => date.toISOString().slice(0, 10);
            return { from: toInput(start), to: toInput(end) };
        }

        function renderKpis(payload) {
            const k = payload.kpis;
            document.getElementById('kpiGrossSales').textContent = formatMoney(k.gross_sales);
            document.getElementById('kpiOrders').textContent = String(k.orders_count || 0);
            document.getElementById('kpiAov').textContent = formatMoney(k.avg_order_value);
            document.getElementById('kpiSalesToday').textContent = formatMoney(k.sales_today);
            document.getElementById('kpiOrdersToday').textContent = `${k.orders_today || 0} orders today`;
            document.getElementById('kpiVisitors').textContent = String(k.unique_visitors || 0);
            document.getElementById('kpiVisitorsToday').textContent = `${k.visitors_today || 0} today • ${k.visits_count || 0} page views`;
            document.getElementById('kpiProducts').textContent = String(k.products_count || 0);
            document.getElementById('kpiUnits').textContent = String(k.units_in_stock || 0);
            document.getElementById('kpiLowStock').textContent = String(k.low_stock_count || 0);
            document.getElementById('kpiRange').textContent = `${payload.range.from} to ${payload.range.to}`;
            const newMessages = Number((payload.contact_counts || {}).new || 0);
            const totalMessages = ['new', 'read', 'replied', 'closed']
                .reduce((acc, key) => acc + Number((payload.contact_counts || {})[key] || 0), 0);
            document.getElementById('kpiMessages').textContent = String(totalMessages);
            document.getElementById('kpiUnreadMessages').textContent = `${newMessages} new`;
            document.getElementById('kpiReviews').textContent = String(k.reviews_count || 0);
            document.getElementById('kpiRating').textContent = `${Number(k.avg_rating || 0).toFixed(1)} avg rating`;
            document.getElementById('reviewsSummaryLabel').textContent = `${Number(k.avg_rating || 0).toFixed(1)} / 5 average rating`;
        }

        function renderSalesTrend(dailySales) {
            const labels = dailySales.map((row) => formatDateLabel(row.sales_date));
            const values = dailySales.map((row) => Number(row.gross_sales || 0));

            if (salesTrendChart) {
                salesTrendChart.destroy();
            }

            const ctx = document.getElementById('salesTrendChart').getContext('2d');
            salesTrendChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'Paid Revenue',
                        data: values,
                        fill: true,
                        tension: 0.35,
                        borderColor: '#145da0',
                        backgroundColor: 'rgba(46, 139, 192, 0.18)',
                        pointRadius: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            ticks: {
                                callback: (v) => 'GHS ' + Number(v).toFixed(0)
                            }
                        }
                    }
                }
            });
        }

        function renderCategoryChart(rows) {
            const labels = rows.map((row) => row.category || 'Uncategorized');
            const values = rows.map((row) => Number(row.gross_sales || 0));
            const palette = ['#145da0', '#2e8bc0', '#0c2d48', '#6aa9d6', '#87b8df', '#b5d5ef', '#d0e7f8'];

            if (categoryChart) {
                categoryChart.destroy();
            }

            const ctx = document.getElementById('categoryChart').getContext('2d');
            categoryChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: values,
                        backgroundColor: palette.slice(0, Math.max(values.length, 1))
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }

        function renderTopProducts(rows) {
            const body = document.getElementById('topProductsRows');
            if (!rows.length) {
                body.innerHTML = '<tr><td colspan="3" class="text-muted">No product sales in selected range.</td></tr>';
                return;
            }

            body.innerHTML = rows.map((row) => `
                <tr>
                    <td>
                        <strong>${esc(row.product_name || 'Unknown Product')}</strong><br>
                        <small class="text-muted">${esc(row.category || '-')}</small>
                    </td>
                    <td>${Number(row.units_sold || 0)}</td>
                    <td>${formatMoney(row.gross_sales)}</td>
                </tr>
            `).join('');
        }

        let lowStockRows = [];
        let lowStockPage = 1;

        function renderLowStock(rows) {
            lowStockRows = rows;
            lowStockPage = 1;
            const outOfStock = rows.filter(row => Number(row.stock) <= 0).length;
            document.getElementById('lowStockSummary').textContent = `${rows.length} products need attention | ${outOfStock} out of stock | ${rows.length - outOfStock} running low`;
            renderLowStockPage();
        }

        function renderLowStockPage() {
            const container = document.getElementById('lowStockList');
            const query = document.getElementById('lowStockSearch').value.trim().toLowerCase();
            const status = document.getElementById('lowStockStatus').value;
            const rows = lowStockRows.filter(row => {
                const matchesQuery = `${row.name || ''} ${row.category || ''}`.toLowerCase().includes(query);
                return matchesQuery && (status === 'all' || (status === 'out' ? Number(row.stock) <= 0 : Number(row.stock) > 0));
            });
            const pageSize = 10;
            const totalPages = Math.max(1, Math.ceil(rows.length / pageSize));
            lowStockPage = Math.max(1, Math.min(lowStockPage, totalPages));
            const offset = (lowStockPage - 1) * pageSize;
            container.innerHTML = rows.slice(offset, offset + pageSize).map((row) => `
                <div class="stock-alert" style="border-left-color:${Number(row.stock) <= 0 ? '#dc3545' : '#d97706'}">
                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <div style="min-width:0;overflow-wrap:anywhere">
                            <strong>${esc(row.name)}</strong><br>
                            <small class="text-muted">${esc(row.category || '-')}</small>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <span class="badge ${Number(row.stock) <= 0 ? 'bg-danger' : 'bg-warning text-dark'} rounded-pill">${Number(row.stock) <= 0 ? 'Out of stock' : Number(row.stock) + ' left'}</span>
                            <div class="small text-muted mt-1">${Number(row.stock) <= 0 ? 'Restock now' : 'Running low'}</div>
                        </div>
                    </div>
                </div>
            `).join('') || `<p class="${lowStockRows.length ? 'text-muted' : 'text-success'} mb-0">${lowStockRows.length ? 'No products match your filters.' : 'No low stock products for the selected threshold.'}</p>`;
            document.getElementById('lowStockRange').textContent = rows.length ? `Showing ${offset + 1}-${Math.min(offset + pageSize, rows.length)} of ${rows.length} | Page ${lowStockPage} of ${totalPages}` : '0 products';
            const button = (page, label, disabled = false) => `<button type="button" class="btn btn-sm ${page === lowStockPage && typeof label === 'number' ? 'btn-primary' : 'btn-outline-secondary'}" data-page="${page}" ${disabled ? 'disabled' : ''} ${page === lowStockPage && typeof label === 'number' ? 'aria-current="page"' : ''}>${label}</button>`;
            let html = button(lowStockPage - 1, 'Previous', lowStockPage <= 1);
            const pages = new Set([1, totalPages]);
            for (let page = Math.max(1, lowStockPage - 1); page <= Math.min(totalPages, lowStockPage + 1); page++) pages.add(page);
            let previous = 0;
            [...pages].sort((a, b) => a - b).forEach(page => {
                if (previous && page - previous > 1) html += '<span class="align-self-center">...</span>';
                html += button(page, page);
                previous = page;
            });
            document.getElementById('lowStockPages').innerHTML = rows.length ? html + button(lowStockPage + 1, 'Next', lowStockPage >= totalPages) : '';
        }

        document.getElementById('lowStockSearch').addEventListener('input', () => { lowStockPage = 1; renderLowStockPage(); });
        document.getElementById('lowStockStatus').addEventListener('change', () => { lowStockPage = 1; renderLowStockPage(); });
        document.getElementById('lowStockPages').addEventListener('click', event => {
            const button = event.target.closest('button[data-page]');
            if (!button || button.disabled) return;
            lowStockPage = Number(button.dataset.page);
            renderLowStockPage();
        });

        function renderRecentSales(rows) {
            const body = document.getElementById('recentSalesRows');
            if (!rows.length) {
                body.innerHTML = '<tr><td colspan="6" class="text-muted">No sales available.</td></tr>';
                return;
            }

            body.innerHTML = rows.map((row) => `
                <tr>
                    <td>#${row.id}</td>
                    <td><div>${esc(row.customer_name)}</div><small class="text-muted">Staff: ${esc(row.staff_username || 'Unassigned')}</small></td>
                    <td>${Number(row.item_count || 0)}</td>
                    <td><div>${formatMoney(row.total)}</div><small class="text-muted">${esc(row.payment_method || 'Unspecified')}</small></td>
                    <td><span class="badge ${row.status === 'paid' ? 'bg-success' : 'bg-secondary'}">${esc(row.status)}</span></td>
                    <td>${esc(row.created_at)}</td>
                </tr>
            `).join('');
        }

        function renderRatingStars(value) {
            const rating = Math.max(0, Math.min(5, Number(value || 0)));
            const fullStars = Math.round(rating);
            let stars = '';
            for (let i = 1; i <= 5; i += 1) {
                stars += i <= fullStars
                    ? '<i class="fas fa-star text-warning"></i>'
                    : '<i class="far fa-star text-warning"></i>';
            }
            return stars;
        }

        function renderProductReviews(payload) {
            const body = document.getElementById('productReviewsRows');
            if (!payload.has_product_reviews_table) {
                body.innerHTML = '<tr><td colspan="5" class="text-muted">Product reviews are not available yet.</td></tr>';
                return;
            }

            const rows = payload.recent_reviews || [];
            if (!rows.length) {
                body.innerHTML = '<tr><td colspan="5" class="text-muted">No product reviews yet.</td></tr>';
                return;
            }

            body.innerHTML = rows.map((row) => `
                <tr>
                    <td><strong>${esc(row.product_name || 'Unknown Product')}</strong></td>
                    <td>${esc(row.reviewer_name || 'Anonymous')}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span>${renderRatingStars(row.rating)}</span>
                            <small class="text-muted">${Number(row.rating || 0)}/5</small>
                        </div>
                    </td>
                    <td>${esc(row.review_text || '')}</td>
                    <td>${esc(row.created_at || '')}</td>
                </tr>
            `).join('');
        }

        function renderContactMessages(payload) {
            const body = document.getElementById('contactMessagesRows');
            if (!payload.has_contact_messages_table) {
                body.innerHTML = '<tr><td colspan="6" class="text-muted">No client messages yet.</td></tr>';
                return;
            }

            const rows = payload.contact_messages || [];
            if (!rows.length) {
                body.innerHTML = '<tr><td colspan="6" class="text-muted">No client messages available.</td></tr>';
                return;
            }

            body.innerHTML = rows.map((row) => `
                <tr>
                    <td>${esc(row.name)}</td>
                    <td>${esc(row.email)}</td>
                    <td>${esc(row.subject)}</td>
                    <td><span class="badge ${row.status === 'new' ? 'bg-warning text-dark' : row.status === 'replied' ? 'bg-success' : 'bg-secondary'}">${esc(row.status)}</span></td>
                    <td>${esc(row.created_at)}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <button class="btn btn-sm btn-outline-primary" onclick="openMessage(${Number(row.id || 0)})">View</button>
                            ${row.status !== 'read'
                                ? `<button class="btn btn-sm btn-outline-secondary" onclick="markMessageRead(${Number(row.id || 0)})">Read</button>`
                                : ''}
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteMessage(${Number(row.id || 0)})">Delete</button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        async function openMessage(messageId) {
            try {
                const response = await fetch(`../../php/contact-messages.php?id=${messageId}`);
                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Failed to load message');
                }

                const msg = data.message_item;
                document.getElementById('messageId').value = msg.id;
                document.getElementById('messageName').value = msg.name || '';
                document.getElementById('messageEmail').value = msg.email || '';
                document.getElementById('messageSubject').value = msg.subject || '';
                document.getElementById('messageBody').value = msg.message || '';
                document.getElementById('messageStatus').value = msg.status || 'new';
                document.getElementById('messageReply').value = msg.admin_reply || '';
                document.getElementById('replyByEmailBtn').href = `mailto:${encodeURIComponent(msg.email)}?subject=${encodeURIComponent('Re: ' + (msg.subject || 'Your message to Mother Care'))}`;

                contactMessageModal.show();
            } catch (error) {
                alert(error.message);
            }
        }

        async function saveMessage() {
            const id = Number(document.getElementById('messageId').value);
            const status = document.getElementById('messageStatus').value;
            const adminReply = document.getElementById('messageReply').value.trim();
            const saveBtn = document.getElementById('saveMessageBtn');
            const originalLabel = saveBtn.textContent;
            saveBtn.disabled = true;
            saveBtn.textContent = 'Saving...';

            try {
                const response = await fetch('../../php/contact-messages.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: id,
                        status: status,
                        admin_reply: adminReply
                    })
                });
                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Failed to update message');
                }

                contactMessageModal.hide();
                await loadDashboard();
            } catch (error) {
                alert(error.message);
            } finally {
                saveBtn.disabled = false;
                saveBtn.textContent = originalLabel;
            }
        }

        async function markMessageRead(messageId) {
            try {
                const response = await fetch('../../php/contact-messages.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: Number(messageId),
                        status: 'read'
                    })
                });
                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Failed to mark message as read');
                }
                await loadDashboard();
            } catch (error) {
                alert(error.message);
            }
        }

        async function deleteMessage(messageId) {
            const ok = confirm('Delete this message? This cannot be undone.');
            if (!ok) return;

            try {
                const response = await fetch('../../php/contact-messages.php', {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: Number(messageId)
                    })
                });
                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Failed to delete message');
                }

                const currentId = Number(document.getElementById('messageId').value || 0);
                if (currentId === Number(messageId)) {
                    contactMessageModal.hide();
                }
                await loadDashboard();
            } catch (error) {
                alert(error.message);
            }
        }

        const dashboardLists = {
            sales: { page: 1, limit: 5, body: 'recentSalesRows' },
            reviews: { page: 1, limit: 5, body: 'productReviewsRows' },
            messages: { page: 1, limit: 5, body: 'contactMessagesRows' }
        };
        let dashboardLoadSequence = 0;
        const dashboardFilters = { sales_q: '', sales_payment: '', messages_q: '', messages_status: '' };

        async function applyDashboardFilters(key, clear = false) {
            const previous = { ...dashboardFilters };
            const previousPage = dashboardLists[key].page;
            const searchId = key === 'sales' ? 'salesSearch' : 'messagesSearch';
            const selectId = key === 'sales' ? 'salesPaymentFilter' : 'messagesStatusFilter';
            if (clear) {
                document.getElementById(searchId).value = '';
                document.getElementById(selectId).value = '';
            }
            dashboardFilters[`${key}_q`] = document.getElementById(searchId).value.trim();
            dashboardFilters[key === 'sales' ? 'sales_payment' : 'messages_status'] = document.getElementById(selectId).value;
            dashboardLists[key].page = 1;
            try { await loadDashboard(); } catch (error) {
                Object.assign(dashboardFilters, previous);
                dashboardLists[key].page = previousPage;
                alert(error.message);
            }
        }
        ['sales', 'messages'].forEach(key => {
            document.getElementById(`${key}FilterForm`).addEventListener('submit', event => { event.preventDefault(); applyDashboardFilters(key); });
        });
        document.getElementById('salesPaymentFilter').addEventListener('change', () => applyDashboardFilters('sales'));
        document.getElementById('messagesStatusFilter').addEventListener('change', () => applyDashboardFilters('messages'));
        document.getElementById('clearSalesFilter').addEventListener('click', () => applyDashboardFilters('sales', true));
        document.getElementById('clearMessagesFilter').addEventListener('click', () => applyDashboardFilters('messages', true));

        function renderDashboardPagination(pagination) {
            Object.entries(dashboardLists).forEach(([key, state]) => {
                const meta = pagination[key];
                if (!meta) return;
                state.page = meta.page;
                state.limit = meta.per_page;
                const body = document.getElementById(state.body);
                const table = body.closest('table');
                table.classList.add('dashboard-mobile-table');
                const labels = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
                body.querySelectorAll('tr').forEach(row => {
                    Array.from(row.cells).forEach((cell, index) => {
                        if (cell.colSpan === 1) cell.dataset.label = labels[index] || '';
                    });
                });
                let pager = document.getElementById(`${key}ListPager`);
                if (!pager) {
                    pager = document.createElement('div');
                    pager.id = `${key}ListPager`;
                    pager.className = 'dashboard-list-pager';
                    table.closest('.table-responsive').after(pager);
                }
                const start = meta.total ? (meta.page - 1) * meta.per_page + 1 : 0;
                const end = Math.min(meta.page * meta.per_page, meta.total);
                const button = (page, label, disabled = false) => `<button type="button" class="btn btn-sm ${page === meta.page && typeof label === 'number' ? 'btn-primary' : 'btn-outline-secondary'}" data-list="${key}" data-list-page="${page}" ${disabled ? 'disabled' : ''} ${page === meta.page && typeof label === 'number' ? 'aria-current="page"' : ''}>${label}</button>`;
                let buttons = button(meta.page - 1, 'Previous', meta.page <= 1);
                const pages = new Set([1, meta.total_pages]);
                for (let page = Math.max(1, meta.page - 1); page <= Math.min(meta.total_pages, meta.page + 1); page++) pages.add(page);
                let previous = 0;
                [...pages].sort((a, b) => a - b).forEach(page => {
                    if (previous && page - previous > 1) buttons += '<span class="align-self-center">...</span>';
                    buttons += button(page, page);
                    previous = page;
                });
                buttons += button(meta.page + 1, 'Next', meta.page >= meta.total_pages);
                pager.innerHTML = `<span class="small text-muted" role="status" aria-live="polite">Showing ${start}-${end} of ${meta.total} | Page ${meta.page} of ${meta.total_pages}</span><label class="small d-flex align-items-center gap-2">Per page<select class="form-select form-select-sm" data-list-size="${key}">${[5, 10, 25].map(size => `<option value="${size}" ${size === meta.per_page ? 'selected' : ''}>${size}</option>`).join('')}</select></label><nav aria-label="${key === 'sales' ? 'Recent sales' : key === 'reviews' ? 'Product reviews' : 'Client messages'} pages">${buttons}</nav>`;
            });
        }

        document.addEventListener('click', async event => {
            const button = event.target.closest('button[data-list-page]');
            if (!button || button.disabled) return;
            const state = dashboardLists[button.dataset.list];
            const previous = state.page;
            state.page = Number(button.dataset.listPage);
            button.disabled = true;
            try { await loadDashboard(); } catch (error) { state.page = previous; button.disabled = false; alert(error.message); }
        });
        document.addEventListener('change', async event => {
            const key = event.target.dataset.listSize;
            if (!key) return;
            const previous = { ...dashboardLists[key] };
            dashboardLists[key].page = 1;
            dashboardLists[key].limit = Number(event.target.value);
            try { await loadDashboard(); } catch (error) { Object.assign(dashboardLists[key], previous); event.target.value = previous.limit; alert(error.message); }
        });

        async function loadDashboard() {
            const sequence = ++dashboardLoadSequence;
            const from = document.getElementById('fromDate').value;
            const to = document.getElementById('toDate').value;
            const lowStock = document.getElementById('lowStockThreshold').value;
            const listParams = Object.entries(dashboardLists).map(([key, state]) => `${key}_page=${state.page}&${key}_limit=${state.limit}`).join('&');
            const filterParams = new URLSearchParams(dashboardFilters).toString();
            const url = `../../php/dashboard-data.php?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}&low_stock=${encodeURIComponent(lowStock)}&${listParams}&${filterParams}`;

            const response = await fetch(url);
            const data = await response.json();
            if (sequence !== dashboardLoadSequence) return;
            if (!data.success) {
                throw new Error(data.message || 'Failed to load dashboard data');
            }

            renderKpis(data);
            const attentionNotice = document.getElementById('paymentAttentionNotice');
            const attentionCount = Number(data.payment_attention_count || 0);
            attentionNotice.classList.toggle('d-none', attentionCount === 0);
            attentionNotice.innerHTML = `${attentionCount} paid order(s) need stock allocation or refund follow-up. <a href="sales.php?attention=1" class="alert-link">Review paid orders needing fulfilment</a>`;
            const paymentSelect = document.getElementById('salesPaymentFilter');
            const selectedPayment = dashboardFilters.sales_payment;
            const methods = new Set(data.payment_method_options || []);
            if (selectedPayment) methods.add(selectedPayment);
            paymentSelect.innerHTML = '<option value="">All methods</option>' + [...methods].map(method => `<option value="${esc(method)}">${esc(method.replace(/_/g, ' '))}</option>`).join('');
            paymentSelect.value = selectedPayment;
            renderSalesTrend(data.daily_sales || []);
            renderCategoryChart(data.category_sales || []);
            renderTopProducts(data.top_products || []);
            renderLowStock(data.low_stock_products || []);
            renderRecentSales(data.recent_sales || []);
            renderProductReviews(data);
            renderContactMessages(data);
            renderDashboardPagination(data.list_pagination || {});
        }

        function setDefaultFilters() {
            const range = defaultDateRange();
            document.getElementById('fromDate').value = range.from;
            document.getElementById('toDate').value = range.to;
            document.getElementById('lowStockThreshold').value = 5;
        }

        function setupOwnerMobileNav() {
            const offcanvasEl = document.getElementById('ownerMobileNav');
            if (!offcanvasEl || typeof bootstrap === 'undefined' || !bootstrap.Offcanvas) {
                return;
            }

            const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl);
            offcanvasEl.querySelectorAll('a[href]').forEach((link) => {
                link.addEventListener('click', (event) => {
                    const href = String(link.getAttribute('href') || '').trim();
                    if (!href || href === '#') {
                        return;
                    }

                    if (href.startsWith('#')) {
                        const target = document.querySelector(href);
                        if (!target) {
                            return;
                        }
                        event.preventDefault();
                        offcanvas.hide();
                        setTimeout(() => {
                            try {
                                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            } catch (error) {
                                target.scrollIntoView();
                            }
                        }, 250);
                        return;
                    }

                    event.preventDefault();
                    offcanvas.hide();
                    setTimeout(() => {
                        window.location.href = href;
                    }, 180);
                });
            });
        }

        document.getElementById('applyFilterBtn').addEventListener('click', () => {
            loadDashboard().catch((error) => alert(error.message));
        });

        document.getElementById('resetFilterBtn').addEventListener('click', () => {
            setDefaultFilters();
            loadDashboard().catch((error) => alert(error.message));
        });
        document.getElementById('refreshMessagesBtn').addEventListener('click', () => {
            loadDashboard().catch((error) => alert(error.message));
        });
        document.getElementById('saveMessageBtn').addEventListener('click', () => {
            saveMessage().catch((error) => alert(error.message));
        });
        document.getElementById('markReadBtn').addEventListener('click', () => {
            const id = Number(document.getElementById('messageId').value || 0);
            if (!id) return;
            markMessageRead(id).catch((error) => alert(error.message));
        });
        document.getElementById('deleteMessageBtn').addEventListener('click', () => {
            const id = Number(document.getElementById('messageId').value || 0);
            if (!id) return;
            deleteMessage(id).catch((error) => alert(error.message));
        });

        contactMessageModal = new bootstrap.Modal(document.getElementById('contactMessageModal'));
        setupOwnerMobileNav();
        setDefaultFilters();
        loadDashboard().catch((error) => alert(error.message));
    </script>
</body>
</html>









