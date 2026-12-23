# Checkout and payment reliability deployment

These changes cover payment recovery, confirmed-payment revenue, removed staff sessions, and checkout retries. Deploy the PHP and frontend changes together during a maintenance window; older checkout pages do not send request IDs.

## Files

Upload these new files:

- `js/checkout-request.js`
- `php/checkout-requests.php`
- `php/fulfill-order.php`
- `php/fulfillment-service.php`

Upload these updated files:

- `php/admin-auth.php`
- `php/db-connection.php` (preserve the live server's database configuration)
- `php/session-status.php`
- `php/pos-checkout.php`
- `php/process-order.php`
- `php/paystack-service.php`
- `php/paystack-verify.php`
- `php/pos-sales.php`
- `php/admin-notifications.php`
- `php/compliance-tracking.php`
- `php/dashboard-data.php`
- `php/hq-dashboard-data.php`
- `pages/admin/pos.php`
- `pages/admin/sales.php`
- `pages/admin/dashboard.php`
- `pages/hq/dashboard.php`
- `pages/cart.html`

Also deploy the preceding security fixes if they are not live yet: `.htaccess` and `php/checkout-items.php` (new).

## Database

Back up the live database, then import `sql/checkout_reliability_migration.sql` with phpMyAdmin. It creates the checkout request ledger without modifying existing order rows. Runtime code can also create this table, but importing first permits deployment with restricted database privileges.

Do not delete ledger rows while checkout retries are possible: they identify previously completed sales.

## Verification

1. Sign out and back in; hard-refresh the POS and customer checkout pages.
2. Make one test POS sale and confirm its receipt and inventory deduction.
3. Retry the same request with the same request ID; it must return the same order ID.
4. Check a removed staff session receives an unauthorised response.
5. Compare Paid Revenue with orders whose payment status is paid, excluding cancelled/refunded orders. HQ Order Value intentionally includes all order values; Paid Sales is separate.
6. Use Paystack test mode to exercise a normal payment and a stock-shortage payment. A shortage must create one paid order marked Needs Fulfilment, without deducting stock.
7. Restock, open the dashboard warning, and use Allocate Stock. A repeat allocation must not deduct stock again.
8. Confirm direct SQL exports return HTTP 403.

## Recovery limitations

Payments needing fulfilment are visible from the dashboard warning and `pages/admin/sales.php?attention=1`, across all dates. Allocation requires every product to exist and be in stock. Refunds are not sent automatically: the owner must arrange them through the gateway and follow up with the customer. Existing historical status conflicts are not rewritten automatically.

## Local regression checks

Run `php tests/checkout-items-test.php` and `php tests/reliability-test.php` from the project root. The reliability suite uses temporary tables to isolate its fixture writes from real orders and stock. It tests finalization with verified payment fixtures, not a live gateway charge. These test files do not need uploading to the live web root.
