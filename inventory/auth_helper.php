<?php

require_once __DIR__ . "/../config/db.php";

/**
 * Authenticates the request using a secure Bearer token.
 *
 * Workflow:
 *  1. Extracts Bearer token from the Authorization header.
 *  2. Computes the SHA-256 hash of the token.
 *  3. Looks up a valid, non-expired entry in the `tokens` table.
 *  4. Returns the associated store owner account record.
 *
 * Rejects invalid tokens, expired tokens, raw user IDs, or email addresses with HTTP 401.
 *
 * @param PDO $pdo
 * @return array
 */
function authenticateShopOwner(PDO $pdo): array {
    $authHeader = '';

    // Check all possible header locations (Apache, Nginx, CLI, etc.)
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }

    if (empty($authHeader)) {
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
    }

    $token = null;
    if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
        $token = trim($matches[1]);
    }

    if (!$token) {
        http_response_code(401);
        echo json_encode([
            "status" => false,
            "message" => "Unauthorized: Authentication required. Provide a valid Bearer token.",
            "data" => (object)[]
        ]);
        exit;
    }

    try {
        // Hash the incoming token using SHA-256
        $tokenHash = hash('sha256', $token);
        $nowIst = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');

        // Find non-expired token matching this hash
        $stmt = $pdo->prepare("
            SELECT 
                o.id,
                o.full_name,
                o.shop_name,
                o.location,
                o.store_type,
                o.currency,
                o.gstin,
                o.avatar_style,
                o.avatar_seed,
                o.avatar_options,
                o.email,
                t.expires_at,
                COALESCE(t.role, 'owner') AS role,
                t.staff_id,
                s.name AS staff_name,
                s.username AS staff_username,
                s.status AS staff_status,
                s.shop_owner_id AS staff_shop_owner_id
            FROM tokens t
            INNER JOIN owner_account o ON t.user_id = o.id
            LEFT JOIN staff_accounts s ON t.staff_id = s.id
            WHERE t.token_hash = ? AND t.expires_at > ?
            LIMIT 1
        ");
        $stmt->execute([$tokenHash, $nowIst]);
        $owner = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$owner) {
            http_response_code(401);
            echo json_encode([
                "status" => false,
                "message" => "Unauthorized: Invalid or expired token.",
                "data" => (object)[]
            ]);
            exit;
        }

        if (($owner['role'] ?? 'owner') === 'staff') {
            if (
                empty($owner['staff_id']) ||
                ($owner['staff_status'] ?? '') !== 'active' ||
                (int)($owner['staff_shop_owner_id'] ?? 0) !== (int)$owner['id']
            ) {
                http_response_code(401);
                echo json_encode([
                    "status" => false,
                    "message" => "Unauthorized: Staff account is inactive or invalid.",
                    "data" => (object)[]
                ]);
                exit;
            }
            $owner['staff_id'] = (int)$owner['staff_id'];
        } else {
            $owner['role'] = 'owner';
            $owner['staff_id'] = null;
            $owner['staff_name'] = null;
            $owner['staff_username'] = null;
        }

        unset($owner['staff_status'], $owner['staff_shop_owner_id']);

        return $owner;

    } catch (Throwable $e) {
        error_log("Authentication verification failed: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            "status" => false,
            "message" => "Internal authentication error.",
            "data" => (object)[]
        ]);
        exit;
    }
}

/**
 * Rejects staff tokens with HTTP 403. Use on all owner-only endpoints.
 *
 * @param array $auth Return value of authenticateShopOwner($pdo)
 * @return void
 */
function requireOwner(array $auth): void {
    if (($auth['role'] ?? 'owner') === 'staff') {
        http_response_code(403);
        echo json_encode([
            "status" => false,
            "success" => false,
            "error_code" => "FORBIDDEN_STAFF",
            "message" => "Not allowed for staff",
            "data" => (object)[]
        ]);
        exit;
    }
}

/**
 * Returns true when the authenticated caller is a staff account.
 *
 * @param array $auth
 * @return bool
 */
function isStaffAuth(array $auth): bool {
    return ($auth['role'] ?? 'owner') === 'staff';
}
