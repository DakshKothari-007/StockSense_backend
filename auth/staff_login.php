<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);
    exit;
}

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . "/../config/db.php";

$pdo->exec("SET time_zone = '+05:30'");

const STAFF_LOCKOUT_SECONDS = 300; // 5 minutes
const STAFF_MAX_ATTEMPTS = 5;
const STAFF_UNKNOWN_IP_MAX_ATTEMPTS = 20;
const STAFF_UNKNOWN_IP_WINDOW_MINUTES = 15;

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Invalid JSON request."
    ]);
    exit;
}

$username = strtolower(trim((string)($data["username"] ?? "")));
$pin = isset($data["pin"]) ? (string)$data["pin"] : "";

if (!preg_match('/^[a-z0-9._]{3,20}$/', $username) || !preg_match('/^\d{6}$/', $pin)) {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Enter a valid username (3-20 chars) and 6-digit PIN."
    ]);
    exit;
}

try {
    $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    if (strpos($ipAddress, ',') !== false) {
        $parts = explode(',', $ipAddress);
        $ipAddress = trim($parts[0]);
    }

    // Enforce IP-based rate limit for failed staff login attempts
    $checkIpRateStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM rate_limits
         WHERE action = 'staff_login_failed'
           AND ip_address = ?
           AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)"
    );
    $checkIpRateStmt->execute([$ipAddress, STAFF_UNKNOWN_IP_WINDOW_MINUTES]);
    $ipFailedCount = (int)$checkIpRateStmt->fetchColumn();

    if ($ipFailedCount >= STAFF_UNKNOWN_IP_MAX_ATTEMPTS) {
        http_response_code(429);
        echo json_encode([
            "status" => false,
            "success" => false,
            "error_code" => "RATE_LIMIT_EXCEEDED",
            "message" => "Too many failed attempts from this IP address. Please try again after 15 minutes."
        ]);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT
            s.id,
            s.shop_owner_id,
            s.name,
            s.username,
            s.pin_hash,
            s.status,
            s.failed_attempts,
            s.locked_until,
            TIMESTAMPDIFF(SECOND, NOW(), s.locked_until) AS lock_remaining_seconds,
            o.shop_name,
            o.location,
            o.store_type,
            o.currency
        FROM staff_accounts s
        INNER JOIN owner_account o ON s.shop_owner_id = o.id
        WHERE s.username = ?
        LIMIT 1
    ");
    $stmt->execute([$username]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$staff) {
        $logIpStmt = $pdo->prepare(
            "INSERT INTO rate_limits (action, identifier, ip_address, attempted_at) VALUES ('staff_login_failed', ?, ?, NOW())"
        );
        $logIpStmt->execute([$username, $ipAddress]);

        http_response_code(401);
        echo json_encode([
            "status" => false,
            "success" => false,
            "error_code" => "INVALID_CREDENTIALS",
            "message" => "Invalid username or PIN."
        ]);
        exit;
    }

    // Check active lockout on this staff username
    $lockRemaining = (int)($staff["lock_remaining_seconds"] ?? 0);
    if ($staff["locked_until"] !== null && $lockRemaining > 0) {
        http_response_code(429);
        echo json_encode([
            "status" => false,
            "success" => false,
            "error_code" => "ACCOUNT_LOCKED",
            "message" => "Too many failed login attempts. Account locked for 5 minutes.",
            "retry_after_seconds" => $lockRemaining
        ]);
        exit;
    }

    // Verify PIN
    if (!password_verify($pin, $staff["pin_hash"])) {
        $logIpStmt = $pdo->prepare(
            "INSERT INTO rate_limits (action, identifier, ip_address, attempted_at) VALUES ('staff_login_failed', ?, ?, NOW())"
        );
        $logIpStmt->execute([$username, $ipAddress]);

        // If previous lockout already expired, restart counter from 1
        $currentAttempts = ($staff["locked_until"] !== null && $lockRemaining <= 0)
            ? 0
            : (int)$staff["failed_attempts"];
        $newAttempts = $currentAttempts + 1;

        if ($newAttempts >= STAFF_MAX_ATTEMPTS) {
            $lockStmt = $pdo->prepare("
                UPDATE staff_accounts
                SET failed_attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL ? SECOND)
                WHERE id = ?
            ");
            $lockStmt->execute([$newAttempts, STAFF_LOCKOUT_SECONDS, (int)$staff["id"]]);

            http_response_code(429);
            echo json_encode([
                "status" => false,
                "success" => false,
                "error_code" => "ACCOUNT_LOCKED",
                "message" => "Too many failed login attempts. Account locked for 5 minutes.",
                "retry_after_seconds" => STAFF_LOCKOUT_SECONDS
            ]);
            exit;
        }

        $incStmt = $pdo->prepare("
            UPDATE staff_accounts
            SET failed_attempts = ?, locked_until = NULL
            WHERE id = ?
        ");
        $incStmt->execute([$newAttempts, (int)$staff["id"]]);

        http_response_code(401);
        echo json_encode([
            "status" => false,
            "success" => false,
            "error_code" => "INVALID_CREDENTIALS",
            "message" => "Invalid username or PIN."
        ]);
        exit;
    }

    // Block disabled staff accounts
    if ($staff["status"] !== "active") {
        http_response_code(403);
        echo json_encode([
            "status" => false,
            "success" => false,
            "error_code" => "ACCOUNT_DISABLED",
            "message" => "This staff account is disabled. Contact your shop owner."
        ]);
        exit;
    }

    // Clear failed attempts and update last_login_at
    $resetStmt = $pdo->prepare("
        UPDATE staff_accounts
        SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW()
        WHERE id = ?
    ");
    $resetStmt->execute([(int)$staff["id"]]);

    // Shorter token expiry for staff: 12 hours
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+12 hours'));

    $tokenStmt = $pdo->prepare("
        INSERT INTO tokens (user_id, staff_id, role, token_hash, expires_at)
        VALUES (?, ?, 'staff', ?, ?)
    ");
    $tokenStmt->execute([
        (int)$staff["shop_owner_id"],
        (int)$staff["id"],
        $tokenHash,
        $expiresAt
    ]);

    http_response_code(200);
    echo json_encode([
        "success" => true,
        "status" => true,
        "message" => "Login successful.",
        "token" => $token,
        "expires_at" => $expiresAt,
        "role" => "staff",
        "staff_id" => (int)$staff["id"],
        "staff_name" => $staff["name"],
        "shop_name" => $staff["shop_name"],
        "user" => [
            "id" => (int)$staff["shop_owner_id"],
            "staff_id" => (int)$staff["id"],
            "full_name" => $staff["name"],
            "name" => $staff["name"],
            "username" => $staff["username"],
            "shop_name" => $staff["shop_name"],
            "store_id" => "GB-BLR-00" . $staff["shop_owner_id"],
            "location" => $staff["location"] ?? "",
            "store_type" => $staff["store_type"] ?? "",
            "currency" => $staff["currency"] ?? "INR",
            "role" => "staff"
        ]
    ]);
} catch (Throwable $e) {
    error_log("Staff login error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "success" => false,
        "message" => "Unable to process staff login."
    ]);
}
