# Admin navigation and dashboard update

Deploy these new files:

- `php/admin-navigation.php`
- `css/admin-workspace.css`
- `js/admin-workspace.js`

Deploy every PHP page in `pages/admin/` (11 updated pages), plus `php/dashboard-data.php`. The pages share the new navigation include, stylesheet, and script, so deploy them together. No database migration is required for this layout update.

The preceding audit pagination update also needs `php/audit-trail.php` if it has not been deployed yet.

The owner dashboard now starts with today's confirmed revenue, today's orders, and low stock. Attention cards open pending sales, unread messages, stock, or paid orders needing fulfilment. Reporting and detailed activity remain available in expandable sections and from navigation links.

Owner tools are shown only to owners. Staff retain POS, sales history, the storefront, and sign out; existing server-side permission checks remain in force. On mobile the sidebar becomes a drawer with Escape and focus handling.

After deployment, hard-refresh and check the owner dashboard, staff POS, product search, sales receipts, audit pagination, and mobile menu. Current metrics use the server's existing date/time rules. The layout does not create a customer-directory page or change payment/refund behaviour.
