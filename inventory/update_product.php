<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-User-Id, X-User-Email");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "message" => "Only POST requests are allowed.",
        "data" => (object)[]
    ]);
    exit;
}

require_once __DIR__ . "/auth_helper.php";
require_once __DIR__ . "/../includes/IconClassifier.php";
require_once __DIR__ . "/../includes/StockStatusHelper.php";
require_once __DIR__ . "/../includes/ExpiryHelper.php";
require_once __DIR__ . "/../includes/OfferHelper.php";
require_once __DIR__ . "/../includes/BatchHelper.php";
$owner = authenticateShopOwner($pdo);
requireOwner($owner);
$shopOwnerId = (int)$owner["id"];

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Invalid JSON payload.",
        "data" => (object)[]
    ]);
    exit;
}

$productId = (int)($data["id"] ?? 0);
$lookupSku = trim($data["sku"] ?? "");

if ($productId <= 0 && $lookupSku === "") {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "Product ID or current SKU is required to identify the item.",
        "data" => (object)[]
    ]);
    exit;
}

try {
    // 1. Verify existence and ownership
    if ($productId > 0) {
        $checkStmt = $pdo->prepare("SELECT id, sku, name, category, units, min_stock_threshold, mfg_date, expiry_date, status, icon_key, icon_is_manual FROM products WHERE id = ? AND shop_owner_id = ? LIMIT 1");
        $checkStmt->execute([$productId, $shopOwnerId]);
    } else {
        $checkStmt = $pdo->prepare("SELECT id, sku, name, category, units, min_stock_threshold, mfg_date, expiry_date, status, icon_key, icon_is_manual FROM products WHERE sku = ? AND shop_owner_id = ? LIMIT 1");
        $checkStmt->execute([$lookupSku, $shopOwnerId]);
    }

    $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        http_response_code(404);
        echo json_encode([
            "status" => false,
            "message" => "Product not found in your inventory.",
            "data" => (object)[]
        ]);
        exit;
    }

    $targetId = (int)$existing["id"];

    // 2. Build dynamic update
    $fields = [];
    $params = [];

    $nameChanged = false;
    $categoryChanged = false;
    $effectiveName = (string)($existing["name"] ?? "");
    $effectiveCategory = $existing["category"] ?? null;

    if (isset($data["name"]) && trim($data["name"]) !== "") {
        $trimmedName = trim($data["name"]);
        $nameChanged = ($trimmedName !== $effectiveName);
        $effectiveName = $trimmedName;
        $fields[] = "name = ?";
        $params[] = $trimmedName;
    }

    if (isset($data["new_sku"]) && trim($data["new_sku"]) !== "") {
        $newSku = strtoupper(trim($data["new_sku"]));
        // Ensure not in use by another product of this shop
        $skuCheck = $pdo->prepare("SELECT id FROM products WHERE sku = ? AND shop_owner_id = ? AND id != ? LIMIT 1");
        $skuCheck->execute([$newSku, $shopOwnerId, $targetId]);
        if ($skuCheck->fetch()) {
            http_response_code(409);
            echo json_encode([
                "status" => false,
                "message" => "SKU '{$newSku}' is already assigned to another product in your shop.",
                "data" => (object)[]
            ]);
            exit;
        }
        $fields[] = "sku = ?";
        $params[] = $newSku;
    }

    if (isset($data["category"])) {
        $trimmedCategory = trim($data["category"]);
        $categoryChanged = ($trimmedCategory !== (string)($effectiveCategory ?? ""));
        $effectiveCategory = $trimmedCategory;
        $fields[] = "category = ?";
        $params[] = $trimmedCategory;
    }

    if (isset($data["description"])) {
        $fields[] = "description = ?";
        $params[] = trim($data["description"]);
    }

    if (isset($data["price"]) && is_numeric($data["price"])) {
        $fields[] = "price = ?";
        $params[] = (float)$data["price"];
    }

    if (isset($data["cost_price"]) && is_numeric($data["cost_price"])) {
        $fields[] = "cost_price = ?";
        $params[] = (float)$data["cost_price"];
    }

    $unitsChanged = false;
    $thresholdChanged = false;
    $effectiveUnits = (int)($existing["units"] ?? 0);
    $effectiveThreshold = (int)($existing["min_stock_threshold"] ?? 10);

    if (isset($data["units"]) && is_numeric($data["units"])) {
        $effectiveUnits = (int)$data["units"];
        $unitsChanged = true;
        $fields[] = "units = ?";
        $params[] = $effectiveUnits;
    }

    if (isset($data["min_stock_threshold"]) && is_numeric($data["min_stock_threshold"])) {
        $effectiveThreshold = (int)$data["min_stock_threshold"];
        $thresholdChanged = true;
        $fields[] = "min_stock_threshold = ?";
        $params[] = $effectiveThreshold;
    }

    if (array_key_exists("status", $data)) {
        $fields[] = "status = ?";
        $params[] = $data["status"] !== null ? trim($data["status"]) : null;
    } elseif ($unitsChanged || $thresholdChanged) {
        $fields[] = "status = ?";
        $params[] = StockStatusHelper::computeStatus($effectiveUnits, $effectiveThreshold, $existing["status"] ?? null);
    }

    if (isset($data["icon_type"]) && is_numeric($data["icon_type"])) {
        $fields[] = "icon_type = ?";
        $params[] = (int)$data["icon_type"];
    }

    $hasManualIconKey = false;
    $explicitAuto = isset($data["icon_auto"]) && filter_var($data["icon_auto"], FILTER_VALIDATE_BOOLEAN);

    if (array_key_exists("icon_key", $data)) {
        $rawIconKey = $data["icon_key"] !== null ? trim((string)$data["icon_key"]) : "";
        if ($rawIconKey !== "" && !$explicitAuto) {
            if (!IconClassifier::isValidKey($rawIconKey)) {
                http_response_code(422);
                echo json_encode([
                    "status" => false,
                    "message" => "Invalid icon_key '{$rawIconKey}'. Must be a valid catalog key.",
                    "data" => (object)[]
                ]);
                exit;
            }
            $hasManualIconKey = true;
            $fields[] = "icon_key = ?";
            $params[] = strtolower($rawIconKey);
            $fields[] = "icon_is_manual = ?";
            $params[] = 1; // Stored as owner's manual choice that classifier never overwrites
        } else {
            // Empty/null icon_key (legacy app auto mode) or explicit icon_auto
            $explicitAuto = true;
        }
    }

    if ($explicitAuto && !$hasManualIconKey) {
        $classifiedKey = IconClassifier::classify($effectiveName, $effectiveCategory);
        $fields[] = "icon_key = ?";
        $params[] = $classifiedKey;
        $fields[] = "icon_is_manual = ?";
        $params[] = 0;
    } elseif (!$hasManualIconKey && ($nameChanged || $categoryChanged) && (int)($existing["icon_is_manual"] ?? 0) === 0) {
        // Re-run classifier when name or category changes on an auto-icon product
        $classifiedKey = IconClassifier::classify($effectiveName, $effectiveCategory);
        $fields[] = "icon_key = ?";
        $params[] = $classifiedKey;
        $fields[] = "icon_is_manual = ?";
        $params[] = 0;
    }

    $hasMfgDate = array_key_exists("mfg_date", $data);
    $hasExpiryDate = array_key_exists("expiry_date", $data);
    $warnings = [];
    $prevUnits = (int)($existing["units"] ?? 0);
    $delta = $effectiveUnits - $prevUnits;
    $dateValidation = null;

    if ($hasMfgDate || $hasExpiryDate) {
        $isAddingBatchWithDates = ($unitsChanged && $delta > 0);
        $dateValidation = ExpiryHelper::validateDates(
            $data["mfg_date"] ?? null,
            $data["expiry_date"] ?? null,
            $isAddingBatchWithDates ? null : ($existing["mfg_date"] ?? null),
            $isAddingBatchWithDates ? null : ($existing["expiry_date"] ?? null),
            $hasMfgDate,
            $hasExpiryDate
        );
        if (!$dateValidation["ok"]) {
            http_response_code(422);
            echo json_encode([
                "status" => false,
                "message" => $dateValidation["error"],
                "data" => (object)[]
            ]);
            exit;
        }
        if (!$isAddingBatchWithDates) {
            if ($hasMfgDate) {
                $fields[] = "mfg_date = ?";
                $params[] = $dateValidation["mfg_date"];
            }
            if ($hasExpiryDate) {
                $fields[] = "expiry_date = ?";
                $params[] = $dateValidation["expiry_date"];
            }
        }
    } elseif ($unitsChanged && $delta > 0) {
        if ($prevUnits <= 0) {
            $fields[] = "mfg_date = NULL";
            $fields[] = "expiry_date = NULL";
        } else {
            $expiredBatches = BatchHelper::expiredBatches($pdo, $shopOwnerId, $targetId);
            $oldExpMeta = ExpiryHelper::compute($existing["mfg_date"] ?? null, $existing["expiry_date"] ?? null);
            if (!empty($expiredBatches) || $oldExpMeta["expiry_status"] === "expired") {
                $warnings[] = [
                    "product_id" => $targetId,
                    "name" => $data["name"] ?? $existing["name"],
                    "message" => "Old stock is expired. Remove it first, or enter the new expiry date."
                ];
            }
        }
    }

    if (empty($fields)) {
        http_response_code(422);
        echo json_encode([
            "status" => false,
            "message" => "No valid fields provided to update.",
            "data" => (object)[]
        ]);
        exit;
    }

    $params[] = $targetId;
    $params[] = $shopOwnerId;

    $pdo->beginTransaction();

    $sql = "UPDATE products SET " . implode(", ", $fields) . " WHERE id = ? AND shop_owner_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    if ($unitsChanged && $delta < 0) {
        BatchHelper::reduceManual($pdo, $shopOwnerId, $targetId, abs($delta), $effectiveUnits);
    } elseif ($unitsChanged && $delta > 0) {
        if (($hasMfgDate || $hasExpiryDate) && $dateValidation !== null && $dateValidation["expiry_date"] !== null) {
            BatchHelper::addBatch($pdo, $shopOwnerId, $targetId, $delta, $dateValidation["mfg_date"], $dateValidation["expiry_date"], "manual", null);
        } else {
            BatchHelper::syncProduct($pdo, $shopOwnerId, $targetId);
        }
    } elseif (!$unitsChanged && ($hasMfgDate || $hasExpiryDate) && $dateValidation !== null) {
        $nearest = BatchHelper::nearestBatch($pdo, $shopOwnerId, $targetId);
        if ($nearest !== null) {
            $newMfg = $hasMfgDate ? $dateValidation["mfg_date"] : ($nearest["mfg_date"] ?? null);
            $newExp = $hasExpiryDate ? $dateValidation["expiry_date"] : ($nearest["expiry_date"] ?? null);
            if ($newExp === null) {
                $clrStmt = $pdo->prepare("UPDATE product_batches SET mfg_date = NULL, expiry_date = NULL WHERE id = ? AND shop_owner_id = ?");
                $clrStmt->execute([(int)$nearest["id"], $shopOwnerId]);
            } elseif ($newExp !== $nearest["expiry_date"]) {
                $dupStmt = $pdo->prepare("SELECT id FROM product_batches WHERE shop_owner_id = ? AND product_id = ? AND expiry_date = ? AND id <> ? LIMIT 1 FOR UPDATE");
                $dupStmt->execute([$shopOwnerId, $targetId, $newExp, (int)$nearest["id"]]);
                $dup = $dupStmt->fetch(PDO::FETCH_ASSOC);
                if ($dup) {
                    $pdo->prepare("UPDATE product_batches SET units = units + ?, mfg_date = COALESCE(?, mfg_date) WHERE id = ? AND shop_owner_id = ?")
                        ->execute([(int)$nearest["units"], $newMfg, (int)$dup["id"], $shopOwnerId]);
                    $pdo->prepare("UPDATE product_batches SET units = 0 WHERE id = ? AND shop_owner_id = ?")
                        ->execute([(int)$nearest["id"], $shopOwnerId]);
                } else {
                    $pdo->prepare("UPDATE product_batches SET mfg_date = ?, expiry_date = ? WHERE id = ? AND shop_owner_id = ?")
                        ->execute([$newMfg, $newExp, (int)$nearest["id"], $shopOwnerId]);
                }
            } else {
                $pdo->prepare("UPDATE product_batches SET mfg_date = ? WHERE id = ? AND shop_owner_id = ?")
                    ->execute([$newMfg, (int)$nearest["id"], $shopOwnerId]);
            }
            BatchHelper::syncProduct($pdo, $shopOwnerId, $targetId);
        } elseif ($effectiveUnits > 0 && $dateValidation["expiry_date"] !== null) {
            BatchHelper::addBatch($pdo, $shopOwnerId, $targetId, $effectiveUnits, $dateValidation["mfg_date"], $dateValidation["expiry_date"], "manual", null);
        }
    }

    $pdo->commit();

    // Fetch updated record
    $fetchStmt = $pdo->prepare("SELECT id, name, sku, category, description, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status, icon_type, icon_key, updated_at FROM products WHERE id = ?");
    $fetchStmt->execute([$targetId]);
    $updated = $fetchStmt->fetch(PDO::FETCH_ASSOC);
    if (($updated["expiry_date"] ?? null) !== ($existing["expiry_date"] ?? null)) {
        OfferHelper::completeActiveOffersForProduct($pdo, $shopOwnerId, $targetId);
    }
    $expiryMeta = ExpiryHelper::compute($updated["mfg_date"] ?? null, $updated["expiry_date"] ?? null, null, (int)$updated["units"]);

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Product updated successfully.",
        "data" => [
            "warnings" => $warnings,
            "product" => array_merge([
                "id" => (string)$updated["id"],
                "name" => $updated["name"],
                "sku" => $updated["sku"],
                "category" => $updated["category"],
                "description" => $updated["description"] ?? "",
                "price" => "₹" . rtrim(rtrim(number_format((float)$updated["price"], 2), '0'), '.'),
                "raw_price" => (float)$updated["price"],
                "cost_price" => "₹" . rtrim(rtrim(number_format((float)$updated["cost_price"], 2), '0'), '.'),
                "raw_cost_price" => (float)$updated["cost_price"],
                "units" => (string)$updated["units"],
                "raw_units" => (int)$updated["units"],
                "min_stock_threshold" => (int)$updated["min_stock_threshold"],
                "status" => $updated["status"],
                "iconType" => (int)$updated["icon_type"],
                "icon_key" => $updated["icon_key"],
                "updated_at" => $updated["updated_at"]
            ], $expiryMeta)
        ]
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Failed to update product: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Unable to update product.",
        "data" => (object)[]
    ]);
}
?>
