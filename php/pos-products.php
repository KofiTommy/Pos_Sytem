<?php
header('Content-Type: application/json');
header('Cache-Control: private, no-store');
include 'admin-auth.php';
require_roles_api(['owner', 'sales']);
include 'db-connection.php';
include 'tenant-context.php';

function safe_text($value, $maxLength = 255) {
    $text = trim((string)$value);
    if ($maxLength > 0) {
        $text = mb_substr($text, 0, $maxLength);
    }
    return $text;
}

function safe_image_name($value) {
    $raw = str_replace('\\', '/', trim((string)$value));
    $raw = explode('?', explode('#', $raw, 2)[0], 2)[0];
    return preg_replace('/[\x00-\x1F\x7F]/', '', basename($raw));
}

try {
    ensure_multitenant_schema($conn);
    $businessId = current_business_id();
    if ($businessId <= 0) {
        throw new Exception('Invalid business context. Please sign in again.');
    }

    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
    if ($limit <= 0) {
        $limit = 50;
    }
    if ($limit > 200) {
        $limit = 200;
    }

    $like = '%' . $q . '%';
    if ($q === '') {
        $countStmt = $conn->prepare('SELECT COUNT(*) AS total FROM products WHERE business_id = ?');
        $countStmt->bind_param('i', $businessId);
    } else {
        $countStmt = $conn->prepare('SELECT COUNT(*) AS total FROM products WHERE business_id = ? AND (name LIKE ? OR category LIKE ? OR description LIKE ?)');
        $countStmt->bind_param('isss', $businessId, $like, $like, $like);
    }
    $countStmt->execute();
    $total = intval($countStmt->get_result()->fetch_assoc()['total']);
    $countStmt->close();
    $totalPages = max(1, intval(ceil($total / $limit)));
    $page = min($totalPages, max(1, intval($_GET['page'] ?? 1)));
    $offset = ($page - 1) * $limit;

    if ($q !== '') {
        $like = '%' . $q . '%';
        $sql = "SELECT id, name, price, stock, category, image
                FROM products
                WHERE business_id = ? AND (name LIKE ? OR category LIKE ? OR description LIKE ?)
                ORDER BY name ASC, id ASC
                LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('isssii', $businessId, $like, $like, $like, $limit, $offset);
    } else {
        $sql = "SELECT id, name, price, stock, category, image
                FROM products
                WHERE business_id = ?
                ORDER BY name ASC, id ASC
                LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iii', $businessId, $limit, $offset);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $products = [];
    $imageMap = [
        'bottle.jpg' => 'pexels-jonathan-nenemann-12114822.jpg',
        'diapers.jpg' => 'pexels-shvetsa-3845457.jpg',
        'clothing.jpg' => 'pexels-nappy-2480948.jpg',
        'monitor.jpg' => 'pexels-rdne-6849259.jpg',
        'teething.jpg' => 'pexels-public-domain-pictures-41222.jpg',
        'bathtub.jpg' => 'pexels-shvetsa-3845420.jpg',
        'nursing-pillow.jpg' => 'pexels-polina-tankilevitch-3875080.jpg',
        'wipes.jpg' => 'pexels-ismaelabdalnabystudio-20387764.jpg',
        'stroller.jpg' => 'pexels-fotios-photos-5435599.jpg',
        'sheets.jpg' => 'pexels-nerosable-19015553.jpg'
    ];

    while ($row = $result->fetch_assoc()) {
        $imageName = $row['image'] ?? '';

        if ($imageName !== '' && isset($imageMap[$imageName])) {
            $imageName = $imageMap[$imageName];
        }

        $row['id'] = intval($row['id'] ?? 0);
        $row['name'] = safe_text($row['name'] ?? '', 200);
        $row['category'] = safe_text($row['category'] ?? '', 100);
        $row['image'] = safe_image_name($imageName);
        $row['price'] = round(floatval($row['price'] ?? 0), 2);
        $row['stock'] = intval($row['stock'] ?? 0);

        $products[] = $row;
    }

    echo json_encode([
        'success' => true,
        'products' => $products,
        'pagination' => ['page' => $page, 'per_page' => $limit, 'total' => $total, 'total_pages' => $totalPages]
    ]);
} catch (Exception $e) {
    error_log('pos-products.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to load products right now.'
    ]);
}

$conn->close();
?>
