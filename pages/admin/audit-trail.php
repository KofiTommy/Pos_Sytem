<?php
include '../../php/admin-auth.php';
require_roles_page(['owner'], '../login.html');
$currentRole = current_user_role();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Trail - CediTill POS</title>
    <link rel="icon" type="image/png" href="../../assets/images/ceditill-logo-favicon.png?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/style.css">
    <style>
        .audit-pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 16px; }
        .audit-pager nav { display: flex; flex-wrap: wrap; gap: 4px; }
        .audit-pager button { min-height: 40px; min-width: 40px; }
        @media (max-width: 575px) {
            .audit-pager nav { width: 100%; }
            .audit-mobile-table, .audit-mobile-table tbody { display: block; width: 100%; }
            .audit-mobile-table thead { display: none; }
            .audit-mobile-table tr { display: block; border: 1px solid #dce7e3; border-radius: 12px; margin-bottom: 12px; padding: 10px; }
            .audit-mobile-table td { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; border: 0; padding: 7px 0; overflow-wrap: anywhere; }
            .audit-mobile-table td[data-label]::before { content: attr(data-label); flex: 0 0 65px; color: #5f6b7a; font-size: 12px; font-weight: 600; }
            .audit-mobile-table td > * { min-width: 0; }
            #applyBtn, #resetBtn { min-height: 40px; }
        }
    </style>
    <link rel="stylesheet" href="../../css/admin-workspace.css?v=20261223-2">
    <script src="../../js/admin-workspace.js?v=20261223-2" defer></script>
    <script src="../../js/admin-notifications.js?v=20261223-1" defer></script>
</head>
<body class="admin-shell">
    <?php require __DIR__ . '/../../php/admin-navigation.php'; ?>

    <main id="workspaceContent" tabindex="-1" class="container py-4">
        <div id="alertHost"></div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Filters</div>
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label for="fromDate" class="form-label">From</label>
                        <input type="date" id="fromDate" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label for="toDate" class="form-label">To</label>
                        <input type="date" id="toDate" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label for="actionFilter" class="form-label">Action Contains</label>
                        <input type="text" id="actionFilter" class="form-control" maxlength="80" placeholder="e.g. order.update">
                    </div>
                    <div class="col-md-2">
                        <label for="entityTypeFilter" class="form-label">Entity Type</label>
                        <input type="text" id="entityTypeFilter" class="form-control" maxlength="60" placeholder="order/product">
                    </div>
                    <div class="col-md-3">
                        <label for="adjustmentTypeFilter" class="form-label">Adjustment Type Contains</label>
                        <input type="text" id="adjustmentTypeFilter" class="form-control" maxlength="60" placeholder="e.g. pos_sale">
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button id="applyBtn" class="btn btn-primary">Apply</button>
                        <button id="resetBtn" class="btn btn-outline-secondary">Reset</button>
                        <button id="exportEventsBtn" class="btn btn-outline-dark">Export Events CSV</button>
                        <button id="exportInventoryBtn" class="btn btn-outline-dark">Export Inventory CSV</button>
                        <button id="exportClosuresBtn" class="btn btn-outline-dark">Export Closures CSV</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Events</p>
                        <h4 class="mb-0" id="kpiEvents">0</h4>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Adjustments</p>
                        <h4 class="mb-0" id="kpiAdjustments">0</h4>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Stock In Units</p>
                        <h4 class="mb-0" id="kpiStockIn">0</h4>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Stock Out Units</p>
                        <h4 class="mb-0" id="kpiStockOut">0</h4>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Closures</p>
                        <h4 class="mb-0" id="kpiClosures">0</h4>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Variance Total</p>
                        <h4 class="mb-0" id="kpiVariance">GHS 0.00</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Business Audit Events</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Action</th>
                                <th>Entity</th>
                                <th>Actor</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody id="eventsRows">
                            <tr><td colspan="5" class="text-muted">No events loaded.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Inventory Adjustments</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Type</th>
                                <th>Product</th>
                                <th>Order</th>
                                <th>Delta</th>
                                <th>Before</th>
                                <th>After</th>
                                <th>Actor</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody id="inventoryRows">
                            <tr><td colspan="9" class="text-muted">No adjustments loaded.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Recent Cash Closures</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Shift</th>
                                <th>Expected</th>
                                <th>Counted</th>
                                <th>Variance</th>
                                <th>By</th>
                                <th>Updated</th>
                            </tr>
                        </thead>
                        <tbody id="closuresRows">
                            <tr><td colspan="7" class="text-muted">No closures loaded.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script src="../../js/api-client.js"></script>
    <script src="../../js/broadcast-notices.js?v=20260304-1"></script>
    <script>
        function asMoney(value) {
            return 'GHS ' + Number(value || 0).toFixed(2);
        }

        function escapeHtml(value) {
            return String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function showAlert(message, type = 'danger') {
            const host = document.getElementById('alertHost');
            if (!message) {
                host.innerHTML = '';
                return;
            }
            host.innerHTML = `<div class="alert alert-${type}">${escapeHtml(message)}</div>`;
        }

        function setDefaultRange() {
            const today = new Date();
            const from = new Date(today);
            from.setDate(today.getDate() - 13);
            document.getElementById('fromDate').value = from.toISOString().split('T')[0];
            document.getElementById('toDate').value = today.toISOString().split('T')[0];
            document.getElementById('actionFilter').value = '';
            document.getElementById('entityTypeFilter').value = '';
            document.getElementById('adjustmentTypeFilter').value = '';
        }

        function renderSummary(summary) {
            document.getElementById('kpiEvents').textContent = Number(summary.total_events || 0);
            document.getElementById('kpiAdjustments').textContent = Number(summary.total_adjustments || 0);
            document.getElementById('kpiStockIn').textContent = Number(summary.stock_in_units || 0);
            document.getElementById('kpiStockOut').textContent = Number(summary.stock_out_units || 0);
            document.getElementById('kpiClosures').textContent = Number(summary.closures_count || 0);
            document.getElementById('kpiVariance').textContent = asMoney(summary.variance_total || 0);
        }

        function renderEvents(events) {
            const rows = document.getElementById('eventsRows');
            if (!events || events.length === 0) {
                rows.innerHTML = '<tr><td colspan="5" class="text-muted">No events found for this range.</td></tr>';
                return;
            }

            rows.innerHTML = events.map((event) => {
                const entity = `${event.entity_type || '-'} #${Number(event.entity_id || 0)}`;
                return `
                    <tr>
                        <td>${escapeHtml(event.created_at || '-')}</td>
                        <td><span class="badge bg-light text-dark">${escapeHtml(event.action_key || '-')}</span></td>
                        <td>${escapeHtml(entity)}</td>
                        <td>${escapeHtml(event.actor_username || '-')}</td>
                        <td class="small">${escapeHtml(event.details_preview || '')}</td>
                    </tr>
                `;
            }).join('');
        }

        function renderInventory(rowsData) {
            const rows = document.getElementById('inventoryRows');
            if (!rowsData || rowsData.length === 0) {
                rows.innerHTML = '<tr><td colspan="9" class="text-muted">No inventory adjustments found for this range.</td></tr>';
                return;
            }

            rows.innerHTML = rowsData.map((row) => {
                const delta = Number(row.quantity_delta || 0);
                const deltaClass = delta < 0 ? 'text-danger' : (delta > 0 ? 'text-success' : '');
                return `
                    <tr>
                        <td>${escapeHtml(row.created_at || '-')}</td>
                        <td><span class="badge bg-light text-dark">${escapeHtml(row.adjustment_type || '-')}</span></td>
                        <td>${escapeHtml(row.product_name || '-')}</td>
                        <td>${Number(row.order_id || 0) > 0 ? ('#' + Number(row.order_id)) : '-'}</td>
                        <td class="${deltaClass}">${delta > 0 ? '+' : ''}${delta}</td>
                        <td>${Number(row.stock_before || 0)}</td>
                        <td>${Number(row.stock_after || 0)}</td>
                        <td>${escapeHtml(row.actor_username || '-')}</td>
                        <td>${escapeHtml(row.reason || '')}</td>
                    </tr>
                `;
            }).join('');
        }

        function renderClosures(closures, hasTable) {
            const rows = document.getElementById('closuresRows');
            if (!hasTable) {
                rows.innerHTML = '<tr><td colspan="7" class="text-muted">Cash closure table is not available.</td></tr>';
                return;
            }
            if (!closures || closures.length === 0) {
                rows.innerHTML = '<tr><td colspan="7" class="text-muted">No cash closures found for this range.</td></tr>';
                return;
            }

            rows.innerHTML = closures.map((closure) => {
                const variance = Number(closure.variance || 0);
                const varianceClass = variance < 0 ? 'text-danger' : (variance > 0 ? 'text-success' : '');
                return `
                    <tr>
                        <td>${escapeHtml(closure.closure_date || '-')}</td>
                        <td>${escapeHtml(closure.shift_label || '-')}</td>
                        <td>${asMoney(closure.expected_cash)}</td>
                        <td>${asMoney(closure.counted_cash)}</td>
                        <td class="${varianceClass}">${asMoney(closure.variance)}</td>
                        <td>${escapeHtml(closure.closed_by_username || '-')}</td>
                        <td>${escapeHtml(closure.updated_at || '-')}</td>
                    </tr>
                `;
            }).join('');
        }

        const auditPages = {
            events: { page: 1, limit: 25, body: 'eventsRows' },
            inventory: { page: 1, limit: 25, body: 'inventoryRows' },
            closures: { page: 1, limit: 25, body: 'closuresRows' }
        };
        let auditLoadSequence = 0;
        let auditFilterSignature = '';

        function renderAuditPagination(pagination) {
            Object.entries(auditPages).forEach(([key, state]) => {
                const meta = pagination[key];
                if (!meta) return;
                state.page = meta.page;
                state.limit = meta.per_page;
                const body = document.getElementById(state.body);
                const table = body.closest('table');
                table.classList.add('audit-mobile-table');
                const labels = Array.from(table.querySelectorAll('th')).map(th => th.textContent.trim());
                body.querySelectorAll('tr').forEach(row => Array.from(row.cells).forEach((cell, i) => { if (cell.colSpan === 1) cell.dataset.label = labels[i] || ''; }));
                let pager = document.getElementById(`${key}Pager`);
                if (!pager) {
                    pager = document.createElement('div');
                    pager.id = `${key}Pager`;
                    pager.className = 'audit-pager';
                    table.closest('.table-responsive').after(pager);
                }
                const start = meta.total ? (meta.page - 1) * meta.per_page + 1 : 0;
                const button = (page, label, disabled = false) => `<button type="button" class="btn btn-sm ${page === meta.page && typeof label === 'number' ? 'btn-primary' : 'btn-outline-secondary'}" data-audit-list="${key}" data-page="${page}" ${disabled ? 'disabled' : ''} ${page === meta.page && typeof label === 'number' ? 'aria-current="page"' : ''}>${label}</button>`;
                let buttons = button(meta.page - 1, 'Previous', meta.page <= 1);
                const pages = new Set([1, meta.total_pages]);
                for (let p = Math.max(1, meta.page - 1); p <= Math.min(meta.total_pages, meta.page + 1); p++) pages.add(p);
                let previous = 0;
                [...pages].sort((a, b) => a - b).forEach(p => {
                    if (previous && p - previous > 1) buttons += '<span class="align-self-center">...</span>';
                    buttons += button(p, p);
                    previous = p;
                });
                buttons += button(meta.page + 1, 'Next', meta.page >= meta.total_pages);
                pager.innerHTML = `<span class="small text-muted" role="status" aria-live="polite">Showing ${start}-${Math.min(meta.page * meta.per_page, meta.total)} of ${meta.total} | Page ${meta.page} of ${meta.total_pages}</span><label class="small d-flex gap-2 align-items-center">Per page<select class="form-select form-select-sm" data-audit-size="${key}">${[10,25,50,100].map(size => `<option value="${size}" ${size === meta.per_page ? 'selected' : ''}>${size}</option>`).join('')}</select></label><nav aria-label="${key} pages">${buttons}</nav>`;
            });
        }

        document.addEventListener('click', event => {
            const button = event.target.closest('button[data-audit-list]');
            if (!button || button.disabled) return;
            auditPages[button.dataset.auditList].page = Number(button.dataset.page);
            button.disabled = true;
            loadAuditTrail().finally(() => { button.disabled = false; });
        });
        document.addEventListener('change', event => {
            const key = event.target.dataset.auditSize;
            if (!key) return;
            auditPages[key].page = 1;
            auditPages[key].limit = Number(event.target.value);
            loadAuditTrail();
        });

        async function loadAuditTrail() {
            const sequence = ++auditLoadSequence;
            showAlert('');
            const from = document.getElementById('fromDate').value;
            const to = document.getElementById('toDate').value;
            const action = document.getElementById('actionFilter').value.trim();
            const entityType = document.getElementById('entityTypeFilter').value.trim();
            const adjustmentType = document.getElementById('adjustmentTypeFilter').value.trim();

            if (!from || !to) {
                showAlert('Choose both from and to dates.', 'warning');
                return;
            }
            if (from > to) {
                showAlert('From date cannot be after to date.', 'warning');
                return;
            }

            try {
                const signature = JSON.stringify([from, to, action, entityType, adjustmentType]);
                if (signature !== auditFilterSignature) {
                    Object.values(auditPages).forEach(state => { state.page = 1; });
                    auditFilterSignature = signature;
                }
                const params = new URLSearchParams({
                    from,
                    to,
                    action,
                    entity_type: entityType,
                    adjustment_type: adjustmentType,
                    limit_events: String(auditPages.events.limit),
                    limit_inventory: String(auditPages.inventory.limit),
                    limit_closures: String(auditPages.closures.limit),
                    events_page: String(auditPages.events.page),
                    inventory_page: String(auditPages.inventory.page),
                    closures_page: String(auditPages.closures.page)
                });
                const response = await fetch(`../../php/audit-trail.php?${params.toString()}`);
                const data = await response.json();
                if (sequence !== auditLoadSequence) return;
                if (!data.success) {
                    throw new Error(data.message || 'Failed to load audit trail.');
                }

                renderSummary(data.summary || {});
                renderEvents(data.events || []);
                renderInventory(data.inventory_adjustments || []);
                renderClosures(data.recent_cash_closures || [], Boolean(data.has_cash_closures_table));
                renderAuditPagination(data.pagination || {});
            } catch (error) {
                showAlert(error.message || 'Failed to load audit trail.');
            }
        }

        function buildExportUrl(dataset) {
            const from = document.getElementById('fromDate').value;
            const to = document.getElementById('toDate').value;
            const action = document.getElementById('actionFilter').value.trim();
            const entityType = document.getElementById('entityTypeFilter').value.trim();
            const adjustmentType = document.getElementById('adjustmentTypeFilter').value.trim();

            if (!from || !to) {
                showAlert('Choose both from and to dates before export.', 'warning');
                return '';
            }
            if (from > to) {
                showAlert('From date cannot be after to date.', 'warning');
                return '';
            }

            const params = new URLSearchParams({
                dataset: dataset,
                from: from,
                to: to,
                action: action,
                entity_type: entityType,
                adjustment_type: adjustmentType,
                limit: '20000'
            });
            return `../../php/audit-trail-export.php?${params.toString()}`;
        }

        function openExport(dataset) {
            showAlert('');
            const url = buildExportUrl(dataset);
            if (!url) return;
            window.open(url, '_blank');
        }

        document.getElementById('applyBtn').addEventListener('click', loadAuditTrail);
        document.getElementById('resetBtn').addEventListener('click', () => {
            setDefaultRange();
            loadAuditTrail();
        });
        document.getElementById('exportEventsBtn').addEventListener('click', () => openExport('events'));
        document.getElementById('exportInventoryBtn').addEventListener('click', () => openExport('inventory'));
        document.getElementById('exportClosuresBtn').addEventListener('click', () => openExport('closures'));

        setDefaultRange();
        loadAuditTrail();
    </script>
</body>
</html>
