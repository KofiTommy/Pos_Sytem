<?php
header('Content-Type: application/json');
include 'admin-auth.php';
require_roles_api(['owner']);
include 'db-connection.php';
include 'tenant-context.php';
include_once __DIR__ . '/business-features.php';

function respond($success, $message = '', $extra = []) {
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit();
}

function dashboard_pagination(mysqli $conn, int $businessId, string $table, string $key, string $extraWhere = '', string $filterTypes = '', array $filterValues = []): array {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM {$table} WHERE business_id = ?{$extraWhere}");
    $params = array_merge([$businessId], $filterValues);
    $stmt->bind_param('i' . $filterTypes, ...$params);
    $stmt->execute();
    $total = intval($stmt->get_result()->fetch_assoc()['total']);
    $stmt->close();
    $limit = intval($_GET[$key . '_limit'] ?? 5);
    if (!in_array($limit, [5, 10, 25], true)) $limit = 5;
    $pages = max(1, intval(ceil($total / $limit)));
    $page = min($pages, max(1, intval($_GET[$key . '_page'] ?? 1)));
    return ['page' => $page, 'per_page' => $limit, 'total' => $total, 'total_pages' => $pages, 'offset' => ($page - 1) * $limit];
}

try {
    ensure_multitenant_schema($conn);
    ensure_business_features_schema($conn);
    $businessId = current_business_id();
    if ($businessId <= 0) {
        respond(false, 'Invalid business context. Please sign in again.');
    }

    $from = isset($_GET['from']) ? trim($_GET['from']) : '';
    $to = isset($_GET['to']) ? trim($_GET['to']) : '';
    $lowStockThreshold = isset($_GET['low_stock']) ? intval($_GET['low_stock']) : 5;

    if ($lowStockThreshold < 0) {
        $lowStockThreshold = 0;
    }
    if ($lowStockThreshold > 1000) {
        $lowStockThreshold = 1000;
    }

    $today = new DateTime('today');
    if ($from === '' || $to === '') {
        $fromDate = (clone $today)->modify('-29 days');
        $toDate = clone $today;
    } else {
        $fromDate = DateTime::createFromFormat('Y-m-d', $from);
        $toDate = DateTime::createFromFormat('Y-m-d', $to);
        if (!$fromDate || !$toDate) {
            respond(false, 'Invalid date format. Use YYYY-MM-DD');
        }
    }

    if ($fromDate > $toDate) {
        $temp = $fromDate;
        $fromDate = $toDate;
        $toDate = $temp;
    }

    $fromSql = $fromDate->format('Y-m-d');
    $toSql = $toDate->format('Y-m-d');
    $rangeStart = $fromSql . ' 00:00:00';
    $rangeEndExclusive = (clone $toDate)->modify('+1 day')->format('Y-m-d') . ' 00:00:00';

    $summaryStmt = $conn->prepare(
        "SELECT
            COUNT(*) AS orders_count,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' AND status NOT IN ('cancelled', 'refunded') THEN GREATEST(total - refunded_amount, 0) ELSE 0 END), 0) AS gross_sales,
            COALESCE(AVG(CASE WHEN payment_status = 'paid' AND status NOT IN ('cancelled', 'refunded') THEN GREATEST(total - refunded_amount, 0) END), 0) AS avg_order_value
         FROM orders
         WHERE business_id = ? AND created_at >= ? AND created_at < ?"
    );
    $summaryStmt->bind_param('iss', $businessId, $rangeStart, $rangeEndExclusive);
    $summaryStmt->execute();
    $summary = $summaryStmt->get_result()->fetch_assoc();
    $summaryStmt->close();

    $todaySql = $today->format('Y-m-d');
    $todayStart = $todaySql . ' 00:00:00';
    $todayEndExclusive = (clone $today)->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    $todayStmt = $conn->prepare(
        "SELECT
            COUNT(*) AS orders_today,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' AND status NOT IN ('cancelled', 'refunded') THEN GREATEST(total - refunded_amount, 0) ELSE 0 END), 0) AS sales_today
         FROM orders
         WHERE business_id = ? AND created_at >= ? AND created_at < ?"
    );
    $todayStmt->bind_param('iss', $businessId, $todayStart, $todayEndExclusive);
    $todayStmt->execute();
    $todaySummary = $todayStmt->get_result()->fetch_assoc();
    $todayStmt->close();

    // Storefront visitors (if table exists)
    $visitorSummary = ['unique_visitors' => 0, 'visits_count' => 0];
    $visitorToday = ['visitors_today' => 0];
    $hasVisitorsTable = false;
    $visitorTableCheck = $conn->query("SHOW TABLES LIKE 'store_visitors'");
    if ($visitorTableCheck && $visitorTableCheck->num_rows > 0) {
        $hasVisitorsTable = true;

        $visitorsStmt = $conn->prepare(
            "SELECT
                COUNT(DISTINCT visitor_key) AS unique_visitors,
                COALESCE(SUM(page_views), 0) AS visits_count
             FROM store_visitors
             WHERE business_id = ? AND visit_date >= ? AND visit_date <= ?"
        );
        $visitorsStmt->bind_param('iss', $businessId, $fromSql, $toSql);
        $visitorsStmt->execute();
        $visitorSummary = $visitorsStmt->get_result()->fetch_assoc() ?: $visitorSummary;
        $visitorsStmt->close();

        $visitorsTodayStmt = $conn->prepare(
            "SELECT COUNT(DISTINCT visitor_key) AS visitors_today
             FROM store_visitors
             WHERE business_id = ? AND visit_date = ?"
        );
        $visitorsTodayStmt->bind_param('is', $businessId, $todaySql);
        $visitorsTodayStmt->execute();
        $visitorToday = $visitorsTodayStmt->get_result()->fetch_assoc() ?: $visitorToday;
        $visitorsTodayStmt->close();
    }

    $productStmt = $conn->prepare(
        "SELECT
            COUNT(*) AS products_count,
            COALESCE(SUM(stock), 0) AS units_in_stock
         FROM products
         WHERE business_id = ?"
    );
    $productStmt->bind_param('i', $businessId);
    $productStmt->execute();
    $productSummary = $productStmt->get_result()->fetch_assoc();
    $productStmt->close();

    $lowStockStmt = $conn->prepare(
        "SELECT id, name, stock, category
         FROM products
         WHERE business_id = ? AND stock <= ?
         ORDER BY stock ASC, name ASC, id ASC"
    );
    $lowStockStmt->bind_param('ii', $businessId, $lowStockThreshold);
    $lowStockStmt->execute();
    $lowStockResult = $lowStockStmt->get_result();
    $lowStockProducts = [];
    while ($row = $lowStockResult->fetch_assoc()) {
        $lowStockProducts[] = $row;
    }
    $lowStockStmt->close();

    $dailyStmt = $conn->prepare(
        "SELECT
            DATE(created_at) AS sales_date,
            COUNT(*) AS orders_count,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' AND status NOT IN ('cancelled', 'refunded') THEN GREATEST(total - refunded_amount, 0) ELSE 0 END), 0) AS gross_sales
         FROM orders
         WHERE business_id = ? AND created_at >= ? AND created_at < ?
         GROUP BY DATE(created_at)
         ORDER BY sales_date ASC"
    );
    $dailyStmt->bind_param('iss', $businessId, $rangeStart, $rangeEndExclusive);
    $dailyStmt->execute();
    $dailyResult = $dailyStmt->get_result();
    $dailySales = [];
    while ($row = $dailyResult->fetch_assoc()) {
        $dailySales[] = $row;
    }
    $dailyStmt->close();

    $topProductsStmt = $conn->prepare(
        "SELECT
            oi.product_id,
            COALESCE(NULLIF(oi.product_name, ''), p.name) AS product_name,
            COALESCE(p.category, '-') AS category,
            SUM(GREATEST(oi.quantity - COALESCE(returned.quantity, 0), 0)) AS units_sold,
            SUM(GREATEST(oi.quantity - COALESCE(returned.quantity, 0), 0) * oi.price) AS gross_sales
         FROM order_items oi
         JOIN orders o ON o.id = oi.order_id AND o.business_id = oi.business_id
         LEFT JOIN products p ON p.id = oi.product_id AND p.business_id = oi.business_id
         LEFT JOIN (SELECT sr.business_id, ri.order_item_id, SUM(ri.quantity) AS quantity FROM sale_return_items ri JOIN sale_returns sr ON sr.id=ri.return_id WHERE sr.status='completed' GROUP BY sr.business_id, ri.order_item_id) returned ON returned.order_item_id=oi.id AND returned.business_id=oi.business_id
         WHERE o.business_id = ? AND o.created_at >= ? AND o.created_at < ? AND o.payment_status = 'paid' AND o.status NOT IN ('cancelled', 'refunded')
         GROUP BY oi.product_id, product_name, category
         ORDER BY units_sold DESC, gross_sales DESC
         LIMIT 10"
    );
    $topProductsStmt->bind_param('iss', $businessId, $rangeStart, $rangeEndExclusive);
    $topProductsStmt->execute();
    $topProductsResult = $topProductsStmt->get_result();
    $topProducts = [];
    while ($row = $topProductsResult->fetch_assoc()) {
        $topProducts[] = $row;
    }
    $topProductsStmt->close();

    $categoryStmt = $conn->prepare(
        "SELECT
            COALESCE(NULLIF(p.category, ''), 'Uncategorized') AS category,
            SUM(GREATEST(oi.quantity - COALESCE(returned.quantity, 0), 0)) AS units_sold,
            SUM(GREATEST(oi.quantity - COALESCE(returned.quantity, 0), 0) * oi.price) AS gross_sales
         FROM order_items oi
         JOIN orders o ON o.id = oi.order_id AND o.business_id = oi.business_id
         LEFT JOIN products p ON p.id = oi.product_id AND p.business_id = oi.business_id
         LEFT JOIN (SELECT sr.business_id, ri.order_item_id, SUM(ri.quantity) AS quantity FROM sale_return_items ri JOIN sale_returns sr ON sr.id=ri.return_id WHERE sr.status='completed' GROUP BY sr.business_id, ri.order_item_id) returned ON returned.order_item_id=oi.id AND returned.business_id=oi.business_id
         WHERE o.business_id = ? AND o.created_at >= ? AND o.created_at < ? AND o.payment_status = 'paid' AND o.status NOT IN ('cancelled', 'refunded')
         GROUP BY category
         ORDER BY gross_sales DESC"
    );
    $categoryStmt->bind_param('iss', $businessId, $rangeStart, $rangeEndExclusive);
    $categoryStmt->execute();
    $categoryResult = $categoryStmt->get_result();
    $categorySales = [];
    while ($row = $categoryResult->fetch_assoc()) {
        $categorySales[] = $row;
    }
    $categoryStmt->close();

    $salesQuery = substr(trim((string)($_GET['sales_q'] ?? '')), 0, 200);
    $paymentFilter = substr(trim((string)($_GET['sales_payment'] ?? '')), 0, 40);
    $salesWhere = '';
    $salesTypes = '';
    $salesValues = [];
    if ($salesQuery !== '') {
        $salesWhere .= ' AND (customer_name LIKE ? OR staff_username LIKE ? OR CAST(o.id AS CHAR) = ?)';
        $salesTypes .= 'sss';
        $salesValues = ['%' . $salesQuery . '%', '%' . $salesQuery . '%', ltrim($salesQuery, '#')];
    }
    if ($paymentFilter !== '') {
        $salesWhere .= ' AND payment_method = ?';
        $salesTypes .= 's';
        $salesValues[] = $paymentFilter;
    }
    $salesStatus = (string)($_GET['sales_status'] ?? '');
    if (in_array($salesStatus, ['pending', 'paid', 'processing', 'completed', 'cancelled', 'refunded', 'paid_attention'], true)) {
        $salesWhere .= ' AND o.status = ?';
        $salesTypes .= 's';
        $salesValues[] = $salesStatus;
    }
    $salesPagination = dashboard_pagination($conn, $businessId, 'orders o', 'sales', $salesWhere, $salesTypes, $salesValues);
    $paymentOptionsStmt = $conn->prepare("SELECT DISTINCT payment_method FROM orders WHERE business_id = ? AND payment_method IS NOT NULL AND payment_method <> '' ORDER BY payment_method");
    $paymentOptionsStmt->bind_param('i', $businessId);
    $paymentOptionsStmt->execute();
    $paymentOptions = array_column($paymentOptionsStmt->get_result()->fetch_all(MYSQLI_ASSOC), 'payment_method');
    $paymentOptionsStmt->close();
    $recentStmt = $conn->prepare(
        "SELECT
            o.id,
            o.customer_name,
            o.total,
            o.status,
            o.staff_username,
            o.payment_method,
            o.created_at,
            COUNT(oi.id) AS item_count
         FROM orders o
         LEFT JOIN order_items oi ON oi.order_id = o.id AND oi.business_id = o.business_id
         WHERE o.business_id = ?{$salesWhere}
         GROUP BY o.id, o.customer_name, o.total, o.status, o.staff_username, o.payment_method, o.created_at
         ORDER BY o.id DESC
         LIMIT ? OFFSET ?"
    );
    $salesParams = array_merge([$businessId], $salesValues, [$salesPagination['per_page'], $salesPagination['offset']]);
    $recentStmt->bind_param('i' . $salesTypes . 'ii', ...$salesParams);
    $recentStmt->execute();
    $recentResult = $recentStmt->get_result();
    $recentSales = [];
    while ($row = $recentResult->fetch_assoc()) {
        $recentSales[] = $row;
    }
    $recentStmt->close();

    // Contact messages (if table exists)
    $contactMessages = [];
    $contactCounts = ['new' => 0, 'read' => 0, 'replied' => 0, 'closed' => 0];
    $hasContactTable = false;
    $messagesPagination = ['page' => 1, 'per_page' => 5, 'total' => 0, 'total_pages' => 1];
    $tableCheck = $conn->query("SHOW TABLES LIKE 'contact_messages'");
    if ($tableCheck && $tableCheck->num_rows > 0) {
        $hasContactTable = true;
        $messagesQuery = substr(trim((string)($_GET['messages_q'] ?? '')), 0, 200);
        $messagesStatus = (string)($_GET['messages_status'] ?? '');
        $messagesWhere = '';
        $messagesTypes = '';
        $messagesValues = [];
        if ($messagesQuery !== '') {
            $messagesWhere .= ' AND (name LIKE ? OR email LIKE ? OR subject LIKE ?)';
            $messagesTypes .= 'sss';
            $messagesValues = array_fill(0, 3, '%' . $messagesQuery . '%');
        }
        if (in_array($messagesStatus, ['new', 'read', 'replied', 'closed'], true)) {
            $messagesWhere .= ' AND status = ?';
            $messagesTypes .= 's';
            $messagesValues[] = $messagesStatus;
        }
        $messagesPagination = dashboard_pagination($conn, $businessId, 'contact_messages', 'messages', $messagesWhere, $messagesTypes, $messagesValues);

        $messageStmt = $conn->prepare(
            "SELECT id, name, email, subject, status, created_at
             FROM contact_messages
             WHERE business_id = ?{$messagesWhere}
             ORDER BY created_at DESC, id DESC
             LIMIT ? OFFSET ?"
        );
        $messageParams = array_merge([$businessId], $messagesValues, [$messagesPagination['per_page'], $messagesPagination['offset']]);
        $messageStmt->bind_param('i' . $messagesTypes . 'ii', ...$messageParams);
        $messageStmt->execute();
        $messageResult = $messageStmt->get_result();
        while ($row = $messageResult->fetch_assoc()) {
            $contactMessages[] = $row;
        }
        $messageStmt->close();

        $countStmt = $conn->prepare("SELECT status, COUNT(*) AS total FROM contact_messages WHERE business_id = ? GROUP BY status");
        $countStmt->bind_param('i', $businessId);
        $countStmt->execute();
        $countResult = $countStmt->get_result();
        while ($row = $countResult->fetch_assoc()) {
            $key = strtolower($row['status']);
            if (isset($contactCounts[$key])) {
                $contactCounts[$key] = intval($row['total']);
            }
        }
        $countStmt->close();
    }

    // Product reviews (if table exists)
    $reviewsSummary = ['reviews_count' => 0, 'avg_rating' => 0];
    $recentReviews = [];
    $hasProductReviewsTable = false;
    $reviewsPagination = ['page' => 1, 'per_page' => 5, 'total' => 0, 'total_pages' => 1];
    $reviewTableCheck = $conn->query("SHOW TABLES LIKE 'product_reviews'");
    if ($reviewTableCheck && $reviewTableCheck->num_rows > 0) {
        $hasProductReviewsTable = true;
        $reviewsPagination = dashboard_pagination($conn, $businessId, 'product_reviews', 'reviews', " AND status = 'approved'");

        $reviewsKpiStmt = $conn->prepare(
            "SELECT COUNT(*) AS reviews_count, COALESCE(AVG(rating), 0) AS avg_rating
             FROM product_reviews
             WHERE business_id = ? AND status = 'approved'"
        );
        $reviewsKpiStmt->bind_param('i', $businessId);
        $reviewsKpiStmt->execute();
        $reviewsSummary = $reviewsKpiStmt->get_result()->fetch_assoc() ?: $reviewsSummary;
        $reviewsKpiStmt->close();

        $recentReviewsStmt = $conn->prepare(
            "SELECT
                pr.id,
                pr.product_id,
                COALESCE(NULLIF(p.name, ''), CONCAT('Product #', pr.product_id)) AS product_name,
                pr.reviewer_name,
                pr.rating,
                pr.review_text,
                pr.created_at
             FROM product_reviews pr
             LEFT JOIN products p ON p.id = pr.product_id AND p.business_id = pr.business_id
             WHERE pr.business_id = ? AND pr.status = 'approved'
             ORDER BY pr.created_at DESC, pr.id DESC
             LIMIT ? OFFSET ?"
        );
        $recentReviewsStmt->bind_param('iii', $businessId, $reviewsPagination['per_page'], $reviewsPagination['offset']);
        $recentReviewsStmt->execute();
        $recentReviewsResult = $recentReviewsStmt->get_result();
        while ($row = $recentReviewsResult->fetch_assoc()) {
            $recentReviews[] = $row;
        }
        $recentReviewsStmt->close();
    }

    $attentionStmt = $conn->prepare("SELECT COUNT(CASE WHEN status = 'paid_attention' AND payment_status = 'paid' THEN 1 END) AS total, COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending_orders FROM orders WHERE business_id = ?");
    $attentionStmt->bind_param('i', $businessId);
    $attentionStmt->execute();
    $attentionRow = $attentionStmt->get_result()->fetch_assoc();
    $attentionCount = intval($attentionRow['total'] ?? 0);
    $attentionStmt->close();
    respond(true, '', [
        'payment_attention_count' => $attentionCount,
        'pending_orders_count' => intval($attentionRow['pending_orders'] ?? 0),
        'range' => [
            'from' => $fromSql,
            'to' => $toSql
        ],
        'kpis' => [
            'orders_count' => intval($summary['orders_count'] ?? 0),
            'gross_sales' => floatval($summary['gross_sales'] ?? 0),
            'avg_order_value' => floatval($summary['avg_order_value'] ?? 0),
            'orders_today' => intval($todaySummary['orders_today'] ?? 0),
            'sales_today' => floatval($todaySummary['sales_today'] ?? 0),
            'unique_visitors' => intval($visitorSummary['unique_visitors'] ?? 0),
            'visits_count' => intval($visitorSummary['visits_count'] ?? 0),
            'visitors_today' => intval($visitorToday['visitors_today'] ?? 0),
            'products_count' => intval($productSummary['products_count'] ?? 0),
            'units_in_stock' => intval($productSummary['units_in_stock'] ?? 0),
            'low_stock_count' => count($lowStockProducts),
            'reviews_count' => intval($reviewsSummary['reviews_count'] ?? 0),
            'avg_rating' => round(floatval($reviewsSummary['avg_rating'] ?? 0), 2)
        ],
        'daily_sales' => $dailySales,
        'top_products' => $topProducts,
        'category_sales' => $categorySales,
        'low_stock_products' => $lowStockProducts,
        'recent_sales' => $recentSales,
        'payment_method_options' => $paymentOptions,
        'list_pagination' => ['sales' => $salesPagination, 'reviews' => $reviewsPagination, 'messages' => $messagesPagination],
        'recent_reviews' => $recentReviews,
        'contact_messages' => $contactMessages,
        'contact_counts' => $contactCounts,
        'has_contact_messages_table' => $hasContactTable,
        'has_store_visitors_table' => $hasVisitorsTable,
        'has_product_reviews_table' => $hasProductReviewsTable
    ]);
} catch (Exception $e) {
    http_response_code(500);
    error_log('dashboard-data.php: ' . $e->getMessage());
    respond(false, 'Unable to load dashboard data right now.');
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
?>
