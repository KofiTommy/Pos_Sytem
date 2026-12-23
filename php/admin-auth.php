<?php
include_once __DIR__ . '/session-bootstrap.php';
secure_session_start();
include_once __DIR__ . '/csrf.php';
include_once __DIR__ . '/redirect-allowlist.php';

function current_user_role() {
    $role = $_SESSION['role'] ?? '';
    if (!is_string($role)) {
        return '';
    }
    $role = strtolower(trim($role));
    if ($role === 'admin') {
        $role = 'owner';
    }
    return in_array($role, ['owner', 'sales'], true) ? $role : '';
}

function current_business_id() {
    return intval($_SESSION['business_id'] ?? 0);
}

function current_business_code() {
    $code = $_SESSION['business_code'] ?? '';
    return is_string($code) ? trim($code) : '';
}

function resolve_admin_api_method() {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method !== 'POST') {
        return $method;
    }

    $overrideRaw = $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? ($_POST['_method'] ?? '');
    $override = strtoupper(trim((string)$overrideRaw));
    if (!in_array($override, ['PUT', 'DELETE', 'PATCH'], true)) {
        return $method;
    }

    $_SERVER['REQUEST_METHOD'] = $override;
    return $override;
}

function is_admin_authenticated() {
    if (!isset($_SESSION['user_id']) || current_user_role() === '' || current_business_id() <= 0) return false;
    global $conn;
    if (!$conn instanceof mysqli) require __DIR__ . '/db-connection.php';
    $stmt = $conn->prepare("SELECT u.username, u.role FROM users u JOIN businesses b ON b.id = u.business_id WHERE u.id = ? AND u.business_id = ? AND b.status = 'active'");
    $userId = intval($_SESSION['user_id']);
    $businessId = current_business_id();
    $stmt->bind_param('ii', $userId, $businessId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $role = strtolower(trim((string)($user['role'] ?? '')));
    if ($role === 'admin') $role = 'owner';
    if (!$user || $role !== current_user_role()) {
        unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['username'], $_SESSION['email'], $_SESSION['is_admin']);
        return false;
    }
    $_SESSION['username'] = $user['username'];
    return true;
}

function admin_redirect_allowlist(): array {
    return [
        '../login.html',
        '../pages/login.html',
        'dashboard.php',
        'pos.php'
    ];
}

function require_admin_page($redirect_url = '../pages/login.html') {
    if (!is_admin_authenticated()) {
        $target = redirect_resolve_allowlisted((string)$redirect_url, admin_redirect_allowlist(), '../login.html');
        header('Location: ' . $target);
        exit();
    }
    csrf_issue_cookie();
}

function require_admin_api() {
    if (!is_admin_authenticated()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized'
        ]);
        exit();
    }

    $method = resolve_admin_api_method();
    csrf_issue_cookie();
    if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        $host = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
        $host = explode(':', $host)[0] ?? '';
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $fetchSite = strtolower(trim((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));

        $originHost = $origin !== '' ? strtolower((string)parse_url($origin, PHP_URL_HOST)) : '';
        $refererHost = $referer !== '' ? strtolower((string)parse_url($referer, PHP_URL_HOST)) : '';

        $sameOrigin = ($originHost !== '' && strcasecmp($originHost, $host) === 0)
            || ($refererHost !== '' && strcasecmp($refererHost, $host) === 0);

        $crossSiteFetch = $fetchSite !== '' && !in_array($fetchSite, ['same-origin', 'same-site', 'none'], true);
        if ($crossSiteFetch || !$sameOrigin) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Forbidden'
            ]);
            exit();
        }

        if (!csrf_validate_request_token()) {
            http_response_code(419);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'CSRF token mismatch'
            ]);
            exit();
        }
    }
}

function require_roles_page($roles, $redirect_url = '../pages/login.html') {
    require_admin_page($redirect_url);
    $allowed = is_array($roles) ? $roles : [];
    $role = current_user_role();
    if (!in_array($role, $allowed, true)) {
        $fallback = $role === 'sales' ? 'pos.php' : 'dashboard.php';
        $target = redirect_resolve_allowlisted($fallback, admin_redirect_allowlist(), 'dashboard.php');
        header('Location: ' . $target);
        exit();
    }
}

function require_roles_api($roles) {
    require_admin_api();
    $allowed = is_array($roles) ? $roles : [];
    $role = current_user_role();
    if (!in_array($role, $allowed, true)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Forbidden'
        ]);
        exit();
    }
}
?>
