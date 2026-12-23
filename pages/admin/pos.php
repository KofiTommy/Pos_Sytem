<?php
include '../../php/admin-auth.php';
require_roles_page(['owner', 'sales'], '../login.html');
$currentRole = current_user_role();
$isOwner = $currentRole === 'owner';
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
    <title>POS Terminal - Mother Care</title>
    <link rel="icon" type="image/png" href="../../assets/images/ceditill-logo-favicon.png?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/style.css">
    <style>
        .pos-mobile-nav .offcanvas-header {
            border-bottom: 1px solid #e9eff5;
        }

        .pos-mobile-nav .list-group-item {
            border-radius: 10px;
            margin-bottom: 6px;
            border: 1px solid #e9eff5;
        }

        .pos-mobile-summary {
            background: #f5f9ff;
            border: 1px solid #dbe8f4;
            border-radius: 10px;
            padding: 0.7rem;
        }

        .pos-cart-actions .btn {
            min-width: 38px;
        }

        @media (max-width: 576px) {
            #checkoutBtn,
            #clearBtn,
            #searchBtn,
            #refreshBtn {
                min-height: 44px;
            }

            .pos-cart-actions .btn {
                min-width: 42px;
                min-height: 38px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?php echo $isOwner ? 'dashboard.php' : 'pos.php'; ?>"><img src="../../assets/images/CediTill.png" class="platform-logo" alt="CediTill"><i class="fas fa-cash-register"></i> POS Terminal</a>
            <button class="btn btn-outline-secondary btn-sm ms-auto position-relative d-lg-none" type="button"
                data-bs-toggle="offcanvas" data-bs-target="#posMobileNav" aria-controls="posMobileNav">
                <i class="fas fa-bars"></i> Menu
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" data-notif-total>0</span>
            </button>
            <div class="ms-auto d-none d-lg-flex gap-2 admin-actions">
                <?php if ($isOwner): ?>
                <a href="dashboard.php" class="btn btn-outline-info btn-sm">Dashboard</a>
                <a href="manage-products.php" class="btn btn-outline-success btn-sm">Manage Products</a>
                <a href="business-settings.php" class="btn btn-outline-primary btn-sm">Business Info</a>
                <a href="payment-settings.php" class="btn btn-outline-secondary btn-sm">Payment Settings</a>
                <a href="users.php" class="btn btn-outline-warning btn-sm">Manage Staff</a>
                <a href="cash-closures.php" class="btn btn-outline-dark btn-sm">Cash Closures</a>
                <a href="audit-trail.php" class="btn btn-outline-dark btn-sm">Audit Trail</a>
                <a href="operations-alerts.php" class="btn btn-outline-danger btn-sm">Ops Alerts</a>
                <a href="support.php" class="btn btn-outline-info btn-sm">CediTill Support</a>
                <?php endif; ?>
                <a href="sales.php" class="btn btn-outline-primary btn-sm">Sales History</a>
                <a href="<?php echo htmlspecialchars($tenantStorefrontUrl); ?>" class="btn btn-outline-dark btn-sm">View Storefront</a>
                <span class="badge bg-<?php echo $isOwner ? 'warning text-dark' : 'primary'; ?> align-self-center text-uppercase"><?php echo htmlspecialchars($currentRole); ?></span>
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
                            <a class="dropdown-item d-flex justify-content-between align-items-center" href="dashboard.php#clientMessagesSection">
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

    <div class="offcanvas offcanvas-end pos-mobile-nav" tabindex="-1" id="posMobileNav" aria-labelledby="posMobileNavLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="posMobileNavLabel"><i class="fas fa-cash-register me-1"></i> POS Menu</h5>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <div class="pos-mobile-summary mb-3">
                <a href="sales.php" class="d-flex justify-content-between align-items-center text-decoration-none text-reset mb-2">
                    <span class="small fw-semibold">Pending Orders</span>
                    <span class="badge bg-warning text-dark" data-pending-orders>0</span>
                </a>
                <a href="<?php echo $isOwner ? 'dashboard.php#clientMessagesSection' : 'sales.php'; ?>" class="d-flex justify-content-between align-items-center text-decoration-none text-reset">
                    <span class="small fw-semibold">New Messages</span>
                    <span class="badge bg-primary" data-new-messages>0</span>
                </a>
            </div>

            <p class="small text-muted mb-2">Quick Actions</p>
            <div class="list-group mb-3">
                <?php if ($isOwner): ?>
                <a href="dashboard.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-chart-pie me-2"></i>Dashboard
                </a>
                <?php endif; ?>
                <a href="sales.php" class="list-group-item list-group-item-action">
                    <i class="fas fa-chart-line me-2"></i>Sales History
                </a>
                <a href="<?php echo htmlspecialchars($tenantStorefrontUrl); ?>" class="list-group-item list-group-item-action">
                    <i class="fas fa-store me-2"></i>View Storefront
                </a>
            </div>

            <?php if ($isOwner): ?>
            <details class="mb-3">
                <summary class="btn btn-outline-secondary btn-sm w-100 text-start">
                    <i class="fas fa-sliders me-2"></i>Owner Tools
                </summary>
                <div class="list-group mt-2">
                    <a href="manage-products.php" class="list-group-item list-group-item-action"><i class="fas fa-boxes me-2"></i>Manage Products</a>
                    <a href="business-settings.php" class="list-group-item list-group-item-action"><i class="fas fa-briefcase me-2"></i>Business Info</a>
                    <a href="payment-settings.php" class="list-group-item list-group-item-action"><i class="fas fa-shield-alt me-2"></i>Payment Settings</a>
                    <a href="users.php" class="list-group-item list-group-item-action"><i class="fas fa-users-cog me-2"></i>Manage Staff</a>
                    <a href="cash-closures.php" class="list-group-item list-group-item-action"><i class="fas fa-cash-register me-2"></i>Cash Closures</a>
                    <a href="audit-trail.php" class="list-group-item list-group-item-action"><i class="fas fa-clipboard-list me-2"></i>Audit Trail</a>
                    <a href="operations-alerts.php" class="list-group-item list-group-item-action"><i class="fas fa-triangle-exclamation me-2"></i>Ops Alerts</a>
                    <a href="support.php" class="list-group-item list-group-item-action"><i class="fas fa-life-ring me-2"></i>CediTill Support</a>
                </div>
            </details>
            <?php endif; ?>

            <div class="d-grid">
                <a href="../../php/logout.php" class="btn btn-danger"><i class="fas fa-right-from-bracket me-1"></i> Logout</a>
            </div>
        </div>
    </div>

    <main class="container py-4">
        <div class="alert alert-info d-flex flex-column flex-md-row gap-2 justify-content-between align-items-md-center">
            <div class="small">
                <strong>Business code:</strong> <code><?php echo htmlspecialchars($currentBusinessCode); ?></code>
            </div>
            <div class="input-group input-group-sm" style="max-width: 620px;">
                <input id="shopShareUrl" class="form-control" readonly value="<?php echo htmlspecialchars($tenantStorefrontUrl); ?>">
                <button id="copyShopShareUrl" class="btn btn-outline-primary" type="button">Copy Shop URL</button>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                            <input id="productSearch" class="form-control pos-search-input" placeholder="Search products...">
                            <button id="searchBtn" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                            <button id="refreshBtn" class="btn btn-outline-secondary">Refresh</button>
                        </div>
                        <div id="productsGrid" class="row g-3"></div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <span id="posProductCount" class="small text-muted" role="status" aria-live="polite"></span>
                            <label class="small">Per page <select id="posPageSize" class="form-select form-select-sm"><option>12</option><option>24</option><option>48</option></select></label>
                        </div>
                        <nav aria-label="POS product pages" class="mt-2"><div id="posPagination" class="d-flex flex-wrap gap-1"></div></nav>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm sticky-top mobile-sticky-reset" style="top: 90px;">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Current Sale</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-2">
                            <label class="form-label">Customer Name</label>
                            <input id="customerName" class="form-control" value="Walk-in Customer">
                        </div>
                        <div class="mb-2">
                            <label for="customerPhone" class="form-label">Customer WhatsApp Number (optional)</label>
                            <input id="customerPhone" class="form-control" type="tel" inputmode="tel" autocomplete="tel" maxlength="40" placeholder="0241234567 or +233241234567" aria-describedby="customerPhoneHelp">
                            <div id="customerPhoneHelp" class="form-text">Use a country code for numbers outside Ghana. Ask the customer before sending a receipt.</div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Payment Method</label>
                            <select id="paymentMethod" class="form-select">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="mobile">Mobile Money</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Cash Received (optional)</label>
                            <input id="cashReceived" class="form-control" type="number" min="0" step="0.01" value="0">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Tax Rate (%)</label>
                                <input id="taxRate" class="form-control" type="number" min="0" max="100" step="0.01" value="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Discount</label>
                                <input id="discountAmount" class="form-control" type="number" min="0" step="0.01" value="0">
                            </div>
                        </div>

                        <div id="cartItems" class="mb-3 small"></div>
                        <hr>
                        <div class="d-flex justify-content-between"><span>Subtotal</span><strong id="subtotal">GHS 0.00</strong></div>
                        <div class="d-flex justify-content-between"><span>Discount</span><strong id="discount">GHS 0.00</strong></div>
                        <div class="d-flex justify-content-between"><span id="taxLabel">Tax (0%)</span><strong id="tax">GHS 0.00</strong></div>
                        <div class="d-flex justify-content-between mb-2"><span>Total</span><strong id="total">GHS 0.00</strong></div>
                        <div class="d-flex justify-content-between mb-3"><span>Change</span><strong id="changeDue">GHS 0.00</strong></div>
                        <button id="checkoutBtn" class="btn btn-success w-100 mb-2">
                            <i class="fas fa-check-circle"></i> Complete Sale
                        </button>
                        <button id="clearBtn" class="btn btn-outline-danger w-100">Clear Cart</button>
                        <button id="printReceiptBtn" type="button" class="btn btn-outline-primary w-100 mt-2" disabled>Print Last Receipt</button>
                    </div>
                </div>
            </div>
        </div>

        <div id="saleResult" class="mt-4"></div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../js/business-info.js?v=20260308-1"></script>
    <script src="../../js/admin-notifications.js"></script>
    <script src="../../js/api-client.js"></script>
    <script src="../../js/checkout-request.js?v=20261223-1"></script>
    <script src="../../js/broadcast-notices.js?v=20260304-1"></script>
    <script>
        const cart = new Map();
        let products = [];
        const productCache = new Map();
        let posPage = 1;
        let posQuery = '';
        let posLoadSequence = 0;
        let lastReceiptData = null;
        let checkoutInFlight = false;
        const checkoutScope = <?php echo json_encode('pos:' . $currentBusinessCode . ':' . intval($_SESSION['user_id'])); ?>;
        const defaultBusinessInfo = {
            business_name: 'Mother Care',
            business_email: 'info@mothercare.com',
            contact_number: '+233 000 000 000',
            logo_filename: ''
        };

        function asMoney(value) {
            return 'GHS ' + Number(value || 0).toFixed(2);
        }

        function asPercent(value) {
            return Number(value || 0).toFixed(2);
        }

        function escapeHtml(value) {
            return String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function sanitizeFilename(value) {
            return String(value || '').replace(/\\/g, '/').split(/[?#]/)[0].split('/').pop().replace(/[\x00-\x1F\x7F]/g, '');
        }

        function elementMatches(el, selector) {
            if (!el) return false;
            const matcher = el.matches || el.msMatchesSelector || el.webkitMatchesSelector;
            if (!matcher) return false;
            return matcher.call(el, selector);
        }

        function closestFromTarget(target, selector) {
            let node = null;
            if (target && target.nodeType === 1) {
                node = target;
            } else if (target && target.parentElement) {
                node = target.parentElement;
            }

            while (node) {
                if (elementMatches(node, selector)) {
                    return node;
                }
                node = node.parentElement;
            }
            return null;
        }

        function getBusinessInfo() {
            return Object.assign({}, defaultBusinessInfo, window.businessInfo || {});
        }

        function getTotals() {
            let subtotal = 0;
            cart.forEach((item) => {
                subtotal += item.price * item.quantity;
            });
            const taxRate = Number(document.getElementById('taxRate').value || 0);
            const discountInput = Number(document.getElementById('discountAmount').value || 0);
            const discount = Math.min(Math.max(discountInput, 0), subtotal);
            const taxableSubtotal = Math.max(subtotal - discount, 0);
            const tax = taxableSubtotal * (Math.min(Math.max(taxRate, 0), 100) / 100);
            const total = taxableSubtotal + tax;
            const cash = Number(document.getElementById('cashReceived').value || 0);
            const change = cash > 0 ? cash - total : 0;
            return { subtotal, discount, taxableSubtotal, tax, total, change, taxRate };
        }

        function renderCart() {
            const cartDiv = document.getElementById('cartItems');
            if (cart.size === 0) {
                cartDiv.innerHTML = '<p class="text-muted mb-0">No items in cart.</p>';
            } else {
                let html = '<div class="list-group">';
                cart.forEach((item) => {
                    html += `
                        <div class="list-group-item py-2">
                            <div class="d-flex justify-content-between">
                                <strong>${escapeHtml(item.name)}</strong>
                                <span>${asMoney(item.price * item.quantity)}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <span class="text-muted">Qty: ${item.quantity}</span>
                                <div class="btn-group btn-group-sm pos-cart-actions">
                                    <button type="button" class="btn btn-outline-secondary" data-cart-action="decrease" data-product-id="${item.id}" aria-label="Decrease quantity">-</button>
                                    <button type="button" class="btn btn-outline-secondary" data-cart-action="increase" data-product-id="${item.id}" aria-label="Increase quantity">+</button>
                                    <button type="button" class="btn btn-outline-danger" data-cart-action="remove" data-product-id="${item.id}" aria-label="Remove item">x</button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                cartDiv.innerHTML = html;
            }

            const totals = getTotals();
            document.getElementById('subtotal').textContent = asMoney(totals.subtotal);
            document.getElementById('discount').textContent = asMoney(totals.discount);
            document.getElementById('taxLabel').textContent = `Tax (${asPercent(totals.taxRate)}%)`;
            document.getElementById('tax').textContent = asMoney(totals.tax);
            document.getElementById('total').textContent = asMoney(totals.total);
            document.getElementById('changeDue').textContent = asMoney(totals.change > 0 ? totals.change : 0);
        }

        function renderProducts() {
            const grid = document.getElementById('productsGrid');
            if (products.length === 0) {
                grid.innerHTML = '<p class="text-muted">No products found.</p>';
                return;
            }

            grid.innerHTML = products.map((product) => {
                const productId = Number(product.id || 0);
                const safeName = escapeHtml(product.name || '');
                const safeCategory = escapeHtml(product.category || '');
                const safeImage = sanitizeFilename(product.image || '');
                const stock = Number(product.stock || 0);
                const stockClass = stock > 0 ? 'bg-success' : 'bg-danger';
                const clickableClass = stock > 0 ? 'product-card-clickable' : '';
                const clickableAttrs = stock > 0
                    ? `role="button" tabindex="0" aria-label="Add ${safeName} to sale"`
                    : '';

                return `
                    <div class="col-md-6 col-xl-4">
                        <div class="card h-100 product-card ${clickableClass}" data-product-id="${productId}" ${clickableAttrs}>
                            <img src="../../php/product-image.php?name=${encodeURIComponent(safeImage)}" class="card-img-top" alt="${safeName}" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='../../assets/images/pexels-jonathan-nenemann-12114822.jpg'">
                            <div class="card-body">
                                <h6 class="card-title mb-1">${safeName}</h6>
                                <p class="small text-muted mb-1">${safeCategory}</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold">${asMoney(product.price)}</span>
                                    <span class="badge ${stockClass}">${stock} in stock</span>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm w-100 mt-3" data-pos-add="${productId}" ${stock <= 0 ? 'disabled' : ''}>
                                    Add to Sale
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        async function loadProducts(page = posPage) {
            const sequence = ++posLoadSequence;
            const query = document.getElementById('productSearch').value.trim();
            if (query !== posQuery) page = 1;
            posQuery = query;
            const limit = document.getElementById('posPageSize').value;
            const response = await fetch(`../../php/pos-products.php?q=${encodeURIComponent(query)}&page=${page}&limit=${limit}`, { cache: 'no-store' });
            const data = await response.json();
            if (sequence !== posLoadSequence) return;
            if (!data.success) {
                throw new Error(data.message || 'Failed to load products');
            }
            products = data.products.map((p) => ({
                id: Number(p.id),
                name: p.name,
                price: Number(p.price),
                stock: Number(p.stock),
                category: p.category,
                image: p.image
            }));
            products.forEach(product => productCache.set(product.id, product));
            const pagination = data.pagination;
            posPage = pagination.page;
            const start = pagination.total ? (posPage - 1) * pagination.per_page + 1 : 0;
            document.getElementById('posProductCount').textContent = `Showing ${start}-${Math.min(posPage * pagination.per_page, pagination.total)} of ${pagination.total} products | Page ${posPage} of ${pagination.total_pages}`;
            const button = (page, label, disabled = false) => `<button type="button" class="btn btn-sm ${page === posPage && typeof label === 'number' ? 'btn-primary' : 'btn-outline-secondary'}" data-page="${page}" ${disabled ? 'disabled' : ''} ${page === posPage && typeof label === 'number' ? 'aria-current="page"' : ''}>${label}</button>`;
            let html = button(posPage - 1, 'Previous', posPage === 1);
            const pages = new Set([1, pagination.total_pages]);
            for (let p = Math.max(1, posPage - 2); p <= Math.min(pagination.total_pages, posPage + 2); p++) pages.add(p);
            let previous = 0;
            [...pages].sort((a, b) => a - b).forEach(p => {
                if (previous && p - previous > 1) html += '<span class="align-self-center">...</span>';
                html += button(p, p);
                previous = p;
            });
            document.getElementById('posPagination').innerHTML = html + button(posPage + 1, 'Next', posPage >= pagination.total_pages);
            renderProducts();
        }

        function addToCart(productId) {
            const product = productCache.get(Number(productId));
            if (!product || product.stock <= 0) return;
            const existing = cart.get(product.id);
            const currentQty = existing ? existing.quantity : 0;
            if (currentQty + 1 > product.stock) return;

            cart.set(product.id, {
                id: product.id,
                name: product.name,
                price: product.price,
                quantity: currentQty + 1
            });
            renderCart();
        }

        function changeQty(productId, delta) {
            const item = cart.get(Number(productId));
            if (!item) return;

            const product = productCache.get(Number(productId));
            const nextQty = item.quantity + delta;
            if (nextQty <= 0) {
                cart.delete(Number(productId));
            } else if (product && nextQty <= product.stock) {
                item.quantity = nextQty;
                cart.set(Number(productId), item);
            }
            renderCart();
        }

        function removeItem(productId) {
            cart.delete(Number(productId));
            renderCart();
        }

        document.getElementById('productsGrid').addEventListener('click', (event) => {
            const addBtn = closestFromTarget(event.target, 'button[data-pos-add]');
            if (addBtn) {
                event.preventDefault();
                const productId = Number(addBtn.getAttribute('data-pos-add'));
                if (Number.isFinite(productId)) {
                    addToCart(productId);
                }
                return;
            }
            const card = closestFromTarget(event.target, '.product-card[data-product-id]');
            if (!card) return;
            const productId = Number(card.getAttribute('data-product-id'));
            if (!Number.isFinite(productId)) return;
            addToCart(productId);
        });

        document.getElementById('cartItems').addEventListener('click', (event) => {
            const button = closestFromTarget(event.target, 'button[data-cart-action]');
            if (!button) return;

            const action = String(button.getAttribute('data-cart-action') || '');
            const productId = Number(button.getAttribute('data-product-id') || 0);
            if (!Number.isFinite(productId) || productId <= 0) return;

            if (action === 'decrease') {
                changeQty(productId, -1);
                return;
            }
            if (action === 'increase') {
                changeQty(productId, 1);
                return;
            }
            if (action === 'remove') {
                removeItem(productId);
            }
        });

        document.getElementById('productsGrid').addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            const card = closestFromTarget(event.target, '.product-card[data-product-id]');
            if (!card) return;
            event.preventDefault();
            const productId = Number(card.getAttribute('data-product-id'));
            if (!Number.isFinite(productId)) return;
            addToCart(productId);
        });

        function clearCart(clearResult = true) {
            cart.clear();
            renderCart();
            if (clearResult) {
                document.getElementById('saleResult').innerHTML = '';
            }
        }

        async function checkout() {
            if (checkoutInFlight) {
                return;
            }
            if (cart.size === 0) {
                alert('Cart is empty');
                return;
            }

            const checkoutBtn = document.getElementById('checkoutBtn');
            const clearBtn = document.getElementById('clearBtn');
            const originalCheckoutLabel = checkoutBtn.innerHTML;
            checkoutInFlight = true;
            checkoutBtn.disabled = true;
            clearBtn.disabled = true;
            checkoutBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Processing...';

            try {
                const payload = {
                    customer_name: document.getElementById('customerName').value.trim(),
                    customer_phone: document.getElementById('customerPhone').value.trim(),
                    payment_method: document.getElementById('paymentMethod').value,
                    cash_received: Number(document.getElementById('cashReceived').value || 0),
                    tax_rate: Number(document.getElementById('taxRate').value || 0),
                    discount_amount: Number(document.getElementById('discountAmount').value || 0),
                    items: Array.from(cart.values()).map((i) => ({ id: i.id, quantity: i.quantity }))
                };

                payload.request_id = checkoutRequest(checkoutScope, payload);
                const response = await fetch('../../php/pos-checkout.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Checkout failed');
                }

                const summary = data.summary;
                clearCheckoutRequest(checkoutScope);
                lastReceiptData = { orderId: data.order_id, summary: summary };
                document.getElementById('printReceiptBtn').disabled = false;
                document.getElementById('saleResult').innerHTML = `
                    <div class="alert alert-success border-0 shadow-sm">
                        <h5 class="mb-2">Sale Completed (Order #${data.order_id})</h5>
                        <p class="mb-1">Customer: ${escapeHtml(summary.customer_name)}</p>
                        <p class="mb-1">Payment: ${escapeHtml(summary.payment_method)}</p>
                        <p class="mb-1">Subtotal: ${asMoney(summary.subtotal)}</p>
                        <p class="mb-1">Discount: ${asMoney(summary.discount)}</p>
                        <p class="mb-1">Tax (${asPercent(summary.tax_rate)}%): ${asMoney(summary.tax)}</p>
                        <p class="mb-1"><strong>Total: ${asMoney(summary.total)}</strong></p>
                        <p class="mb-3">Change: ${asMoney(summary.change_due)}</p>
                        <button class="btn btn-sm btn-outline-success" onclick="printLatestReceipt()">Print Receipt</button>
                        <a class="btn btn-sm btn-success ms-2" href="../../php/whatsapp-receipt.php?order_id=${Number(data.order_id)}" target="_blank" rel="noopener noreferrer"><i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp Receipt</a>
                        <p class="small mt-2 mb-0">${summary.customer_phone ? 'WhatsApp receipt addressed to +' + escapeHtml(summary.customer_phone) + '. Review it, then press Send.' : 'No customer number provided. Choose the customer in WhatsApp, review the receipt, then press Send.'}</p>
                        <a class="btn btn-sm btn-outline-primary ms-2" href="sales.php">View in Sales History</a>
                    </div>
                `;

                clearCart(false);
                document.getElementById('customerPhone').value = '';
                document.getElementById('customerName').value = 'Walk-in Customer';
                document.getElementById('saleResult').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                await loadProducts();
            } finally {
                checkoutInFlight = false;
                checkoutBtn.disabled = false;
                clearBtn.disabled = false;
                checkoutBtn.innerHTML = originalCheckoutLabel;
            }
        }

        function printLatestReceipt() {
            if (!lastReceiptData) {
                alert('No completed sale found to print.');
                return;
            }
            printReceipt(lastReceiptData.orderId, lastReceiptData.summary);
        }

        function printReceipt(orderId, summary) {
            const now = new Date();
            const businessInfo = getBusinessInfo();
            const safeLogo = sanitizeFilename(businessInfo.logo_filename || '');
            const logoUrl = safeLogo ? new URL(`../../php/product-image.php?name=${encodeURIComponent(safeLogo)}`, window.location.href).href : '';
            const logoBlock = logoUrl
                ? `<p style="margin-bottom:6px;"><img src="${escapeHtml(logoUrl)}" alt="Logo" style="max-height:48px; max-width:180px;"></p>`
                : '';
            const rows = (summary.items || []).map((item) => `
                <tr>
                    <td>${escapeHtml(item.name)}</td>
                    <td style="text-align:right;">${item.quantity}</td>
                    <td style="text-align:right;">${asMoney(item.price)}</td>
                    <td style="text-align:right;">${asMoney(item.line_total)}</td>
                </tr>
            `).join('');

            const receiptHtml = `
                <!doctype html>
                <html>
                <head>
                    <meta charset="utf-8">
                    <title>Receipt #${orderId}</title>
                    <style>
                        body { font-family: 'Courier New', monospace; margin: 0; padding: 16px; color: #111; }
                        .receipt { max-width: 360px; margin: 0 auto; border: 1px dashed #999; padding: 14px; }
                        h2, p { margin: 0; }
                        .center { text-align: center; }
                        .muted { color: #555; font-size: 12px; }
                        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
                        th, td { font-size: 12px; padding: 4px 0; border-bottom: 1px dotted #ddd; }
                        .totals div { display: flex; justify-content: space-between; font-size: 13px; margin: 2px 0; }
                        .total { font-weight: 700; font-size: 16px; border-top: 1px solid #111; padding-top: 6px; margin-top: 6px; }
                        .thanks { margin-top: 10px; text-align: center; font-size: 12px; }
                        @media print { body { padding: 0; } .receipt { border: none; width: 100%; max-width: none; } }
                    </style>
                </head>
                <body>
                    <div class="receipt">
                        <div class="center">
                            ${logoBlock}
                            <h2>${escapeHtml(businessInfo.business_name)}</h2>
                            <p class="muted">POS Customer Receipt</p>
                            <p class="muted">${escapeHtml(businessInfo.contact_number)} | ${escapeHtml(businessInfo.business_email)}</p>
                            <p class="muted">Order #${orderId}</p>
                            <p class="muted">${now.toLocaleString()}</p>
                        </div>
                        <hr>
                        <p><strong>Customer:</strong> ${escapeHtml(summary.customer_name)}</p>
                        <p><strong>Payment:</strong> ${escapeHtml(summary.payment_method)}</p>
                        <table>
                            <thead>
                                <tr><th>Item</th><th style="text-align:right;">Qty</th><th style="text-align:right;">Price</th><th style="text-align:right;">Amt</th></tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                        <div class="totals">
                            <div><span>Subtotal</span><span>${asMoney(summary.subtotal)}</span></div>
                            <div><span>Discount</span><span>${asMoney(summary.discount)}</span></div>
                            <div><span>Tax (${asPercent(summary.tax_rate)}%)</span><span>${asMoney(summary.tax)}</span></div>
                            <div class="total"><span>Total</span><span>${asMoney(summary.total)}</span></div>
                            <div><span>Cash</span><span>${asMoney(summary.cash_received)}</span></div>
                            <div><span>Change</span><span>${asMoney(summary.change_due)}</span></div>
                        </div>
                        <p class="thanks">Thank you for shopping with us.</p>
                    </div>
                </body>
                </html>
            `;

            let printFrame = document.getElementById('receiptPrintFrame');
            if (!printFrame) {
                printFrame = document.createElement('iframe');
                printFrame.id = 'receiptPrintFrame';
                printFrame.style.position = 'fixed';
                printFrame.style.right = '0';
                printFrame.style.bottom = '0';
                printFrame.style.width = '0';
                printFrame.style.height = '0';
                printFrame.style.border = '0';
                document.body.appendChild(printFrame);
            }

            printFrame.onload = async function () {
                printFrame.onload = null;
                const frameDoc = printFrame.contentDocument;
                await Promise.all(Array.from(frameDoc.images).map(img => img.complete ? Promise.resolve() : new Promise(resolve => {
                    img.onload = resolve;
                    img.onerror = resolve;
                    setTimeout(resolve, 3000);
                })));
                try {
                    printFrame.contentWindow.focus();
                    printFrame.contentWindow.print();
                } catch (error) {
                    console.error('Receipt print failed:', error);
                    alert('Unable to open printing. Please try Print Last Receipt again.');
                }
            };
            printFrame.srcdoc = receiptHtml;
        }

        document.getElementById('printReceiptBtn').addEventListener('click', printLatestReceipt);
        document.getElementById('posPagination').addEventListener('click', event => {
            const button = event.target.closest('button[data-page]');
            if (!button || button.disabled) return;
            loadProducts(Number(button.dataset.page)).catch(error => alert(error.message));
        });
        document.getElementById('posPageSize').addEventListener('change', () => {
            loadProducts(1).catch(error => alert(error.message));
        });

        document.getElementById('searchBtn').addEventListener('click', async () => {
            try {
                await loadProducts();
            } catch (error) {
                alert(error.message);
            }
        });

        document.getElementById('refreshBtn').addEventListener('click', async () => {
            document.getElementById('productSearch').value = '';
            try {
                await loadProducts();
            } catch (error) {
                alert(error.message);
            }
        });

        document.getElementById('clearBtn').addEventListener('click', () => clearCart());
        document.getElementById('checkoutBtn').addEventListener('click', async () => {
            try {
                await checkout();
            } catch (error) {
                alert(error.message);
            }
        });
        document.getElementById('cashReceived').addEventListener('input', renderCart);
        document.getElementById('taxRate').addEventListener('input', renderCart);
        document.getElementById('discountAmount').addEventListener('input', renderCart);
        document.getElementById('productSearch').addEventListener('keydown', async (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                try {
                    await loadProducts();
                } catch (error) {
                    alert(error.message);
                }
            }
        });

        document.getElementById('copyShopShareUrl').addEventListener('click', async () => {
            const input = document.getElementById('shopShareUrl');
            const text = String(input.value || '').trim();
            if (!text) return;

            try {
                await navigator.clipboard.writeText(text);
            } catch (error) {
                input.focus();
                input.select();
                alert('Copy failed. On mobile, tap and hold the URL field to copy.');
            }
        });

        function setupPosMobileNav() {
            const offcanvasEl = document.getElementById('posMobileNav');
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
                    event.preventDefault();
                    offcanvas.hide();
                    setTimeout(() => {
                        window.location.href = href;
                    }, 180);
                });
            });
        }

        setupPosMobileNav();
        loadProducts().then(renderCart).catch((error) => alert(error.message));
    </script>
</body>
</html>





