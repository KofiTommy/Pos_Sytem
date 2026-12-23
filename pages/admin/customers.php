<?php
require '../../php/admin-auth.php';require_roles_page(['owner'],'../login.html');
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Customers - CediTill</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="../../css/style.css"><link rel="stylesheet" href="../../css/admin-workspace.css?v=20261223-2">
<script src="../../js/admin-workspace.js?v=20261223-2" defer></script><script src="../../js/api-client.js" defer></script><script src="../../js/admin-list.js?v=20261223-1" defer></script><script src="../../js/customer-directory.js?v=20261223-1" defer></script>
</head><body class="admin-shell"><?php require '../../php/admin-navigation.php'; ?>
<main id="workspaceContent" tabindex="-1" class="container py-4">
<h2 class="h4">Your customer directory</h2><p class="text-muted">Customers with a saved phone number or email appear here. Walk-in sales remain anonymous.</p>
<p id="customerDirectoryMessage" class="workspace-inline-message" role="status" aria-live="polite"></p>
<div class="card"><div class="card-body">
<form id="customerSearchForm" class="row g-2 align-items-end mb-3"><div class="col-12 col-md-7"><label for="directoryQuery" class="form-label">Find a customer</label><input id="directoryQuery" class="form-control" type="search" maxlength="200" placeholder="Name, phone, or email"></div><div class="col-12 col-md-5 d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Search</button><button class="btn btn-outline-secondary" id="clearDirectorySearch" type="button">Clear</button><button class="btn btn-outline-secondary" id="importOrderCustomers" type="button">Import from past orders</button></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>History</th></tr></thead><tbody id="customerDirectoryRows"></tbody></table></div><div id="customerDirectoryPager" data-label="Customer pages"></div>
</div></div>
<dialog id="customerHistoryDialog" class="workspace-dialog" aria-labelledby="customerHistoryTitle"><div class="d-flex justify-content-between align-items-start gap-3 mb-3"><div><h2 id="customerHistoryTitle" class="h4">Purchase history</h2><p id="customerHistoryContact" class="text-muted mb-0"></p></div><button type="button" id="closeCustomerHistory" class="btn btn-outline-secondary">Close</button></div><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Refunded</th><th>Status</th></tr></thead><tbody id="customerHistoryRows"></tbody></table></div><div id="customerHistoryPager"></div></dialog>
</main></body></html>
