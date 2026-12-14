<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-User-Id, X-User-Email, Idempotency-Key");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Global exception handler ensuring raw 500 HTML is never leaked to the client
set_exception_handler(function(Throwable $e) use (&$pdo) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Unhandled error in execute.php: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header("Content-Type: application/json; charset=UTF-8");
    }
    echo json_encode([
        "status" => false,
        "message" => "An internal server error occurred during import execution.",
        "data" => (object)[]
    ]);
    exit;
});

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../inventory/auth_helper.php";
require_once __DIR__ . "/SpreadsheetReader.php";
require_once __DIR__ . "/ColumnMatcher.php";
require_once __DIR__ . "/../settings/settings_helper.php";
require_once __DIR__ . "/../includes/IconClassifier.php";
require_once __DIR__ . "/../includes/StockStatusHelper.php";
require_once __DIR__ . "/../includes/OfferHelper.php";
require_once __DIR__ . "/../includes/ExpiryHelper.php";
require_once __DIR__ . "/../includes/BatchHelper.php";

$owner = authenticateShopOwner($pdo);
requireOwner($owner);
$ownerId = (int)$owner['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "message" => "Method Not Allowed. Use POST to execute import.",
        "data" => (object)[]
    ]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true) ?? $_POST;
$idempotencyKey = trim($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? ($input['idempotency_key'] ?? ''));

// Idempotency guard: ignore repeated execute calls with identical key and return existing result
if (!empty($idempotencyKey)) {
    $idemStmt = $pdo->prepare("
        SELECT id, file_name, total_rows, success_count, failed_count, status, details, created_at
        FROM import_history
        WHERE shop_owner_id = ? AND idempotency_key = ? AND status IN ('completed', 'partial')
        ORDER BY id DESC
        LIMIT 1
    ");
    $idemStmt->execute([$ownerId, $idempotencyKey]);
    $cached = $idemStmt->fetch(PDO::FETCH_ASSOC);

    if ($cached) {
        $details = json_decode($cached['details'] ?? '{}', true) ?: [];
        $totalRows = (int)$cached['total_rows'];
        $successCount = (int)$cached['success_count'];
        $failedCount = (int)$cached['failed_count'];
        $productsUpdated = (int)($details['products_updated'] ?? 0);
        $productsAdded = (int)($details['products_added'] ?? 0);
        $stockAdded = (int)($details['stock_added'] ?? 0);
        $correctedRowsCount = (int)($details['corrected_rows'] ?? 0);
        $totalActiveProducts = (int)($details['total_active_products'] ?? 0);
        $newInventoryValue = (float)($details['new_inventory_value'] ?? 0.0);

        if ($totalActiveProducts === 0 && $newInventoryValue === 0.0) {
            $statsStmt = $pdo->prepare("SELECT COUNT(*) AS total_count, COALESCE(SUM(units * price), 0) AS total_val FROM products WHERE shop_owner_id = ?");
            $statsStmt->execute([$ownerId]);
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
            $totalActiveProducts = (int)($stats['total_count'] ?? 0);
            $newInventoryValue = (float)($stats['total_val'] ?? 0.0);
        }

        $outOfStockCreated = $details['out_of_stock_products'] ?? [];
        $outOfStockCount = (int)($details['out_of_stock_count'] ?? count($outOfStockCreated));

        http_response_code(200);
        echo json_encode([
            "status" => true,
            "message" => "Your shelves are up to date. Import complete.",
            "data" => [
                "import_id" => (int)$cached['id'],
                "file_name" => $cached['file_name'],
                "products_updated" => $productsUpdated,
                "products_added" => $productsAdded,
                "data_rows_imported" => "{$successCount} of {$totalRows}",
                "data_rows_imported_count" => $successCount,
                "stock_added" => "{$stockAdded} units",
                "stock_added_count" => $stockAdded,
                "corrected_rows" => $correctedRowsCount,
                "skipped_rows" => $failedCount,
                "skipped_count" => $failedCount,
                "corrected_skipped_text" => "{$correctedRowsCount} / {$failedCount} rows",
                "total_active_products" => $totalActiveProducts,
                "new_inventory_value" => "₹" . number_format($newInventoryValue, 0),
                "new_inventory_value_raw" => round($newInventoryValue, 2),
                "out_of_stock_products" => $outOfStockCreated,
                "out_of_stock_count" => $outOfStockCount
            ]
        ]);
        exit;
    }
}

// Rule 2: Check shop import_mode setting
$shopSettings = get_shop_settings($pdo, $ownerId);
$shopImportMode = $shopSettings['import_mode'] ?? 'ADD';

if ($shopImportMode === 'REPLACE') {
    $confirmReplace = !empty($input['confirm_replace']) && ($input['confirm_replace'] === true || $input['confirm_replace'] === 'true' || $input['confirm_replace'] === 1 || $input['confirm_replace'] === '1');
    if (!$confirmReplace) {
        http_response_code(400);
        echo json_encode([
            "status" => false,
            "message" => "Shop import mode is set to REPLACE (overwrite existing inventory stock). Overwriting stock requires explicit 'confirm_replace: true' in request.",
            "data" => (object)[]
        ]);
        exit;
    }
}

$fileToken = trim($input['file_token'] ?? '');
if (empty($fileToken)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Validation failed: 'file_token' parameter is required.",
        "data" => (object)[]
    ]);
    exit;
}

if (!preg_match('/^imp_' . $ownerId . '_[a-zA-Z0-9_]+\.(csv|xlsx)$/', $fileToken)) {
    http_response_code(403);
    echo json_encode([
        "status" => false,
        "message" => "Forbidden: You do not have permission to access this upload token.",
        "data" => (object)[]
    ]);
    exit;
}

$filePath = __DIR__ . "/../uploads/temp/" . $fileToken;
if (!file_exists($filePath)) {
    http_response_code(404);
    echo json_encode([
        "status" => false,
        "message" => "Uploaded file session not found or has expired. Please re-upload.",
        "data" => (object)[]
    ]);
    exit;
}

$fileSize = filesize($filePath);
$origFileName = trim($input['file_name'] ?? basename($filePath));

try {
    $allRows = SpreadsheetReader::read($filePath);
    $extracted = SpreadsheetReader::extractHeaderAndRows($allRows);
    $headerRow = $extracted['headers'];
    $rows = $extracted['rows'];
} catch (Throwable $e) {
    error_log("Import execute spreadsheet parse error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Unable to read spreadsheet. Please check the file format.",
        "data" => (object)[]
    ]);
    exit;
}

if (count($headerRow) < 1 || count($rows) < 1) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Spreadsheet contains no data rows.",
        "data" => (object)[]
    ]);
    exit;
}

$headerMap = [];
foreach ($headerRow as $idx => $name) {
    $headerMap[trim($name)] = $idx;
    $headerMap[strtolower(trim($name))] = $idx;
}

$userMapping = $input['column_mapping'] ?? null;
$hasUserMapping = ($userMapping !== null && is_array($userMapping) && !empty($userMapping));

$colNameIdx = ColumnMatcher::resolveColumnIndex('name', $userMapping['name'] ?? null, $headerRow, !$hasUserMapping);
$colSkuIdx = ColumnMatcher::resolveColumnIndex('sku', $userMapping['sku'] ?? null, $headerRow, !$hasUserMapping);
$colUnitsIdx = ColumnMatcher::resolveColumnIndex('units', $userMapping['units'] ?? null, $headerRow, !$hasUserMapping);
$colCostIdx = ColumnMatcher::resolveColumnIndex('cost_price', $userMapping['cost_price'] ?? null, $headerRow, !$hasUserMapping);
$colPriceIdx = ColumnMatcher::resolveColumnIndex('price', $userMapping['price'] ?? null, $headerRow, !$hasUserMapping);
$colCategoryIdx = ColumnMatcher::resolveColumnIndex('category', $userMapping['category'] ?? null, $headerRow, !$hasUserMapping);
$colMinStockIdx = ColumnMatcher::resolveColumnIndex('minimum_stock', $userMapping['minimum_stock'] ?? null, $headerRow, !$hasUserMapping);
$colMfgIdx = ColumnMatcher::resolveColumnIndex('mfg_date', $userMapping['mfg_date'] ?? null, $headerRow, !$hasUserMapping);
$colExpiryIdx = ColumnMatcher::resolveColumnIndex('expiry_date', $userMapping['expiry_date'] ?? null, $headerRow, !$hasUserMapping);

// Check required mappings: only name and units are strictly required
$missingRequired = [];
if ($colNameIdx === null) $missingRequired[] = "Product Name (name)";
if ($colUnitsIdx === null) $missingRequired[] = "Quantity (units)";

if (!empty($missingRequired)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Import execution failed: " . implode(", ", $missingRequired) . " column(s) are required and must be mapped.",
        "data" => (object)[]
    ]);
    exit;
}

// If SKU is not mapped, check if a barcode column is present in headers
$colBarcodeIdx = null;
if ($colSkuIdx === null) {
    $colBarcodeIdx = ColumnMatcher::resolveColumnIndex('sku', null, $headerRow, true);
}

// Parse corrections
$correctionsMap = [];
if (!empty($input['corrections']) && is_array($input['corrections'])) {
    foreach ($input['corrections'] as $corr) {
        $rowNum = (int)($corr['row_number'] ?? ($corr['row_index'] !== null ? (int)$corr['row_index'] + 2 : 0));
        $field = trim($corr['field'] ?? '');
        $val = $corr['value'] ?? null;
        if ($rowNum > 0 && $field !== '' && $val !== null) {
            $correctionsMap[$rowNum][$field] = $val;
        }
    }
}

$allowPartial = !empty($input['allow_partial']);
$skipInvalidRows = !empty($input['skip_invalid_rows']) || $allowPartial;
$totalRows = count($rows);
$errors = [];
$skippedRows = [];
$validRowsToInsert = [];
$correctedRowsCount = count($correctionsMap);

// Fetch existing products for shop to identify new vs existing products
$skuStmt = $pdo->prepare("SELECT sku, name, units, mfg_date, expiry_date FROM products WHERE shop_owner_id = ?");
$skuStmt->execute([$ownerId]);
$existingProductsMap = [];
$existingProductsByNameMap = [];
while ($p = $skuStmt->fetch(PDO::FETCH_ASSOC)) {
    $existingProductsMap[strtoupper(trim($p['sku']))] = $p;
    $existingProductsByNameMap[strtolower(trim($p['name']))] = $p;
}

foreach ($rows as $index => $row) {
    $rowNumber = $index + 2;

    $rawSku = ($colSkuIdx !== null && isset($row[$colSkuIdx])) ? trim($row[$colSkuIdx]) : '';
    if ($rawSku === '' && $colBarcodeIdx !== null && isset($row[$colBarcodeIdx])) {
        $rawSku = trim($row[$colBarcodeIdx]);
    }
    if (isset($correctionsMap[$rowNumber]['sku'])) {
        $rawSku = trim((string)$correctionsMap[$rowNumber]['sku']);
    }

    $rawName = ($colNameIdx !== null && isset($row[$colNameIdx])) ? trim($row[$colNameIdx]) : '';
    if (isset($correctionsMap[$rowNumber]['name'])) {
        $rawName = trim((string)$correctionsMap[$rowNumber]['name']);
    }

    // Generate stable SKU if missing and name is present
    if ($rawSku === '' && $rawName !== '') {
        $rawSku = ColumnMatcher::generateStableSku($ownerId, $rawName);
    }

    // Check if row is explicitly marked to be skipped via corrections
    $isSkippedRow = false;
    if (isset($correctionsMap[$rowNumber]['action']) && $correctionsMap[$rowNumber]['action'] === 'skip') {
        $isSkippedRow = true;
    } elseif (isset($correctionsMap[$rowNumber]['units']) && $correctionsMap[$rowNumber]['units'] === 'skip') {
        $isSkippedRow = true;
    }
    if ($isSkippedRow) {
        $skippedRows[] = [
            'row_number' => $rowNumber,
            'name' => $rawName,
            'sku' => $rawSku,
            'reason' => 'Skipped by user'
        ];
        continue;
    }

    $skuUpper = strtoupper($rawSku);
    $nameLower = strtolower($rawName);
    $isExisting = isset($existingProductsMap[$skuUpper]) || isset($existingProductsByNameMap[$nameLower]);

    $rawUnits = ($colUnitsIdx !== null && isset($row[$colUnitsIdx])) ? trim($row[$colUnitsIdx]) : '';
    $forceSetZero = false;
    if (isset($correctionsMap[$rowNumber]['units'])) {
        $corrUnits = $correctionsMap[$rowNumber]['units'];
        if ($corrUnits === 0 || $corrUnits === '0' || $corrUnits === 'set_zero') {
            $forceSetZero = true;
            $rawUnits = '0';
        } else {
            $rawUnits = trim((string)$corrUnits);
        }
    }

    $rawCost = ($colCostIdx !== null && isset($row[$colCostIdx])) ? trim($row[$colCostIdx]) : '0';
    if (isset($correctionsMap[$rowNumber]['cost_price'])) {
        $rawCost = trim((string)$correctionsMap[$rowNumber]['cost_price']);
    }

    $rawPrice = ($colPriceIdx !== null && isset($row[$colPriceIdx])) ? trim($row[$colPriceIdx]) : '0';
    if (isset($correctionsMap[$rowNumber]['price'])) {
        $rawPrice = trim((string)$correctionsMap[$rowNumber]['price']);
    }

    // Validation
    $hasRowError = false;
    if ($rawSku === '' || strlen($rawSku) > 50) {
        $hasRowError = true;
        $errors[] = ["row_number" => $rowNumber, "field" => "sku", "reason" => "Invalid SKU", "product_name" => $rawName];
    }

    if ($rawName === '' || strlen($rawName) > 150) {
        $hasRowError = true;
        $errors[] = ["row_number" => $rowNumber, "field" => "name", "reason" => "Invalid product name", "product_name" => $rawName];
    }

    if (!is_numeric($rawUnits) || (float)$rawUnits != (int)(float)$rawUnits) {
        $hasRowError = true;
        $errors[] = ["row_number" => $rowNumber, "field" => "units", "reason" => "Invalid quantity: '{$rawUnits}'", "product_name" => $rawName];
    } else {
        $intUnits = (int)(float)$rawUnits;
        if ($intUnits < 0) {
            $hasRowError = true;
            $errors[] = ["row_number" => $rowNumber, "field" => "units", "reason" => "Quantity cannot be negative", "product_name" => $rawName];
        } elseif ($intUnits === 0) {
            if ($isExisting && $shopImportMode === 'ADD' && !$forceSetZero) {
                $hasRowError = true;
                $errors[] = [
                    "row_number" => $rowNumber,
                    "field" => "units",
                    "reason" => "Quantity to add must be more than 0 for existing products",
                    "product_name" => $rawName
                ];
            }
        }
    }

    $cleanCost = preg_replace('/[^0-9.]/', '', $rawCost);
    $costVal = is_numeric($cleanCost) ? (float)$cleanCost : 0.0;

    $cleanPrice = preg_replace('/[^0-9.]/', '', $rawPrice);
    $priceVal = is_numeric($cleanPrice) ? (float)$cleanPrice : 0.0;
    if ($priceVal <= 0.0 && $costVal > 0.0) {
        $priceVal = $costVal;
    }

    if ($costVal < 0 || $priceVal < 0) {
        $hasRowError = true;
        $errors[] = ["row_number" => $rowNumber, "field" => "price", "reason" => "Cost and price cannot be negative", "product_name" => $rawName];
    }

    $rawCategory = ($colCategoryIdx !== null && isset($row[$colCategoryIdx])) ? trim($row[$colCategoryIdx]) : '';
    if (isset($correctionsMap[$rowNumber]['category'])) {
        $rawCategory = trim((string)$correctionsMap[$rowNumber]['category']);
    }

    $rawMinStock = ($colMinStockIdx !== null && isset($row[$colMinStockIdx])) ? trim($row[$colMinStockIdx]) : '';
    if (isset($correctionsMap[$rowNumber]['minimum_stock'])) {
        $rawMinStock = trim((string)$correctionsMap[$rowNumber]['minimum_stock']);
    }
    $minStockVal = is_numeric($rawMinStock) ? max(0, (int)$rawMinStock) : 10;
    $categoryVal = ($rawCategory !== '') ? $rawCategory : 'General';

    $rawMfg = ($colMfgIdx !== null && isset($row[$colMfgIdx])) ? trim((string)$row[$colMfgIdx]) : '';
    if (isset($correctionsMap[$rowNumber]['mfg_date'])) {
        $rawMfg = trim((string)$correctionsMap[$rowNumber]['mfg_date']);
    }
    $rawExpiry = ($colExpiryIdx !== null && isset($row[$colExpiryIdx])) ? trim((string)$row[$colExpiryIdx]) : '';
    if (isset($correctionsMap[$rowNumber]['expiry_date'])) {
        $rawExpiry = trim((string)$correctionsMap[$rowNumber]['expiry_date']);
    }
    $parsedMfg = null;
    $parsedExpiry = null;
    if ($rawMfg !== '' || $rawExpiry !== '') {
        $existingProd = $existingProductsMap[$skuUpper] ?? ($existingProductsByNameMap[$nameLower] ?? null);
        $dateVal = ExpiryHelper::validateDates(
            $rawMfg,
            $rawExpiry,
            $existingProd['mfg_date'] ?? null,
            $existingProd['expiry_date'] ?? null,
            $rawMfg !== '',
            $rawExpiry !== ''
        );
        if (!$dateVal['ok']) {
            $hasRowError = true;
            $errField = (stripos($dateVal['error'] ?? '', 'manufacturing date cannot') !== false || stripos($dateVal['error'] ?? '', 'invalid manufacturing') !== false)
                ? 'mfg_date'
                : 'expiry_date';
            $errors[] = [
                'row_number' => $rowNumber,
                'field' => $errField,
                'reason' => $dateVal['error']
            ];
        } else {
            if ($rawMfg !== '') $parsedMfg = $dateVal['mfg_date'];
            if ($rawExpiry !== '') $parsedExpiry = $dateVal['expiry_date'];
        }
    }

    if ($hasRowError) {
        if ($skipInvalidRows) {
            $skippedRows[] = [
                'row_number' => $rowNumber,
                'name' => $rawName,
                'sku' => $rawSku,
                'reason' => $errors[count($errors) - 1]['reason'] ?? 'Invalid row'
            ];
        }
    } else {
        $validRowsToInsert[] = [
            'row_number' => $rowNumber,
            'sku' => $rawSku,
            'name' => $rawName,
            'category' => $categoryVal,
            'min_stock_threshold' => $minStockVal,
            'units' => $intUnits,
            'force_set_zero' => $forceSetZero,
            'cost_price' => $costVal,
            'price' => $priceVal,
            'mfg_date' => $parsedMfg,
            'expiry_date' => $parsedExpiry
        ];
    }
}

// Atomicity check: If any errors exist and skipping invalid rows / partial import is not explicitly allowed, abort immediately!
if (!empty($errors) && !$skipInvalidRows) {
    // Record failed import in history
    try {
        $histStmt = $pdo->prepare("
            INSERT INTO import_history (shop_owner_id, file_name, file_size, total_rows, success_count, failed_count, status, details, idempotency_key)
            VALUES (?, ?, ?, ?, ?, ?, 'failed', ?, ?)
        ");
        $histStmt->execute([
            $ownerId,
            $origFileName,
            $fileSize,
            $totalRows,
            0,
            count($errors),
            json_encode(["errors" => $errors]),
            !empty($idempotencyKey) ? $idempotencyKey : null
        ]);
    } catch (Throwable $e) {
        error_log("Failed to log failed import: " . $e->getMessage());
    }

    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "Import aborted: invalid rows found. Valid rows are held until all rows are ready.",
        "data" => [
            "total_rows" => $totalRows,
            "ready_rows" => count($validRowsToInsert),
            "errors_remaining" => count($errors),
            "errors" => $errors
        ]
    ]);
    exit;
}

if (empty($validRowsToInsert)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "No valid rows available to import.",
        "data" => (object)[]
    ]);
    exit;
}

// Execute database operations inside a strict PDO transaction
try {
    $pdo->beginTransaction();

    $productsUpdated = 0;
    $productsAdded = 0;
    $stockAdded = 0;

    // Pre-classify product icons (Step 1 keywords, batch up to 20 unmatched to AI)
    $skuToIconKey = [];
    $unmatchedForAi = [];

    $warnings = [];

    foreach ($validRowsToInsert as $item) {
        $sku = $item['sku'];
        $name = $item['name'] ?? '';
        $cat = $item['category'] ?? 'General';

        $kwMatch = IconClassifier::matchByKeywords($name, $cat);
        if ($kwMatch !== null && !empty($kwMatch['icon_key'])) {
            $skuToIconKey[$sku] = $kwMatch['icon_key'];
        } else {
            $unmatchedForAi[] = [
                'sku' => $sku,
                'name' => $name,
                'category' => $cat
            ];
        }
    }

    if (!empty($unmatchedForAi)) {
        try {
            $aiBatch = array_slice($unmatchedForAi, 0, 20);
            $aiResults = IconClassifier::batchClassifyWithAi($aiBatch);
            foreach ($aiResults as $sku => $iconKey) {
                if (!empty($iconKey) && IconClassifier::isValidKey($iconKey)) {
                    $skuToIconKey[$sku] = $iconKey;
                }
            }
        } catch (Throwable $e) {
            error_log("Icon classification AI error during import: " . $e->getMessage());
            // Never block the import; on failure, leave empty
        }
    }

    $checkStmt = $pdo->prepare("SELECT id, name, category, units, cost_price, price, min_stock_threshold, mfg_date, expiry_date, icon_key, icon_is_manual FROM products WHERE shop_owner_id = ? AND sku = ? LIMIT 1 FOR UPDATE");
    $updateStmtAdd = $pdo->prepare("
        UPDATE products
        SET units = units + :units,
            cost_price = :cost_price,
            price = :price,
            name = :name,
            category = :category,
            min_stock_threshold = :min_stock_threshold,
            mfg_date = :mfg_date,
            expiry_date = :expiry_date,
            icon_key = :icon_key,
            updated_at = CURRENT_TIMESTAMP
        WHERE shop_owner_id = :shop_owner_id AND sku = :sku
    ");
    $updateStmtSet = $pdo->prepare("
        UPDATE products
        SET units = :units,
            cost_price = :cost_price,
            price = :price,
            name = :name,
            category = :category,
            min_stock_threshold = :min_stock_threshold,
            mfg_date = :mfg_date,
            expiry_date = :expiry_date,
            icon_key = :icon_key,
            updated_at = CURRENT_TIMESTAMP
        WHERE shop_owner_id = :shop_owner_id AND sku = :sku
    ");
    $insertStmt = $pdo->prepare("
        INSERT INTO products (shop_owner_id, name, sku, category, description, price, cost_price, units, min_stock_threshold, mfg_date, expiry_date, status, icon_type, icon_key, icon_is_manual)
        VALUES (:shop_owner_id, :name, :sku, :category, 'Imported product', :price, :cost_price, :units, :min_stock_threshold, :mfg_date, :expiry_date, NULL, 0, :icon_key, 0)
    ");

    $outOfStockCreated = [];
    $affectedProductIds = [];

    $warnings = [];

    foreach ($validRowsToInsert as $item) {
        $checkStmt->execute([$ownerId, $item['sku']]);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $updateCost = ($colCostIdx !== null && $item['cost_price'] > 0) ? $item['cost_price'] : (float)$existing['cost_price'];
            $updatePrice = ($colPriceIdx !== null && $item['price'] > 0) ? $item['price'] : (float)$existing['price'];
            $updateName = (!empty($item['name'])) ? $item['name'] : $existing['name'];
            $updateCategory = (!empty($item['category'])) ? $item['category'] : (!empty($existing['category']) ? $existing['category'] : 'General');
            $updateMinStock = ($colMinStockIdx !== null && $item['min_stock_threshold'] > 0) ? $item['min_stock_threshold'] : (int)($existing['min_stock_threshold'] ?? 10);
            $isSetStock = ($item['force_set_zero'] || $shopImportMode === 'REPLACE');
            $prevUnits = (int)$existing['units'];
            $hasGivenDates = ($item['mfg_date'] !== null || $item['expiry_date'] !== null);

            if ($hasGivenDates) {
                $updateMfg = ($item['mfg_date'] !== null) ? $item['mfg_date'] : ($existing['mfg_date'] ?? null);
                $updateExpiry = ($item['expiry_date'] !== null) ? $item['expiry_date'] : ($existing['expiry_date'] ?? null);
            } elseif (!$isSetStock) {
                if ($prevUnits <= 0) {
                    $updateMfg = null;
                    $updateExpiry = null;
                } else {
                    $oldExpMeta = ExpiryHelper::compute($existing['mfg_date'] ?? null, $existing['expiry_date'] ?? null);
                    if ($oldExpMeta['expiry_status'] === 'expired') {
                        $warnings[] = [
                            'product_id' => (int)$existing['id'],
                            'name' => $updateName,
                            'message' => 'Old stock is expired. Remove it first, or enter the new expiry date.'
                        ];
                    }
                    $updateMfg = $existing['mfg_date'] ?? null;
                    $updateExpiry = $existing['expiry_date'] ?? null;
                }
            } else {
                $updateMfg = $existing['mfg_date'] ?? null;
                $updateExpiry = $existing['expiry_date'] ?? null;
            }

            // Never overwrite owner's manual choice or existing icon
            $finalIconKey = $existing['icon_key'];
            if ((empty($existing['icon_key']) || $existing['icon_key'] === null) && (int)($existing['icon_is_manual'] ?? 0) === 0) {
                if (isset($skuToIconKey[$item['sku']])) {
                    $finalIconKey = $skuToIconKey[$item['sku']];
                }
            }

            $stmtToUse = $isSetStock ? $updateStmtSet : $updateStmtAdd;

            $stmtToUse->execute([
                ':units' => $item['units'],
                ':cost_price' => $updateCost,
                ':price' => $updatePrice,
                ':name' => $updateName,
                ':category' => $updateCategory,
                ':min_stock_threshold' => $updateMinStock,
                ':mfg_date' => $updateMfg,
                ':expiry_date' => $updateExpiry,
                ':icon_key' => $finalIconKey,
                ':shop_owner_id' => $ownerId,
                ':sku' => $item['sku']
            ]);
            $productsUpdated++;
            $pidExisting = (int)$existing['id'];
            $affectedProductIds[] = $pidExisting;

            if (!$isSetStock) {
                if ($item['expiry_date'] !== null && (int)$item['units'] > 0) {
                    BatchHelper::addBatch($pdo, $ownerId, $pidExisting, (int)$item['units'], $item['mfg_date'], $item['expiry_date'], 'import', null);
                } else {
                    if ($prevUnits > 0 && empty($warnings) && !empty(BatchHelper::expiredBatches($pdo, $ownerId, $pidExisting))) {
                        $warnings[] = [
                            'product_id' => $pidExisting,
                            'name' => $updateName,
                            'message' => 'Old stock is expired. Remove it first, or enter the new expiry date.'
                        ];
                    }
                    BatchHelper::syncProduct($pdo, $ownerId, $pidExisting);
                }
            } else {
                $newUnits = (int)$item['units'];
                $delta = $newUnits - $prevUnits;
                if ($delta < 0) {
                    BatchHelper::reduceManual($pdo, $ownerId, $pidExisting, abs($delta), $newUnits);
                } elseif ($delta > 0) {
                    if ($item['expiry_date'] !== null) {
                        BatchHelper::addBatch($pdo, $ownerId, $pidExisting, $delta, $item['mfg_date'], $item['expiry_date'], 'import', null);
                    } else {
                        BatchHelper::syncProduct($pdo, $ownerId, $pidExisting);
                    }
                } else {
                    BatchHelper::syncProduct($pdo, $ownerId, $pidExisting);
                }
            }
        } else {
            $finalIconKey = $skuToIconKey[$item['sku']] ?? null;
            $insertStmt->execute([
                ':shop_owner_id' => $ownerId,
                ':name' => $item['name'],
                ':sku' => $item['sku'],
                ':category' => $item['category'] ?? 'General',
                ':price' => $item['price'],
                ':cost_price' => $item['cost_price'],
                ':units' => $item['units'],
                ':min_stock_threshold' => $item['min_stock_threshold'] ?? 10,
                ':mfg_date' => $item['mfg_date'],
                ':expiry_date' => $item['expiry_date'],
                ':icon_key' => $finalIconKey
            ]);
            $productsAdded++;
            $newProdId = (int)$pdo->lastInsertId();
            $affectedProductIds[] = $newProdId;
            if ($item['expiry_date'] !== null && (int)$item['units'] > 0) {
                BatchHelper::addBatch($pdo, $ownerId, $newProdId, (int)$item['units'], $item['mfg_date'], $item['expiry_date'], 'import', null);
            }

            if ($item['units'] === 0) {
                $outOfStockCreated[] = [
                    'name' => $item['name'],
                    'sku' => $item['sku'],
                    'category' => $item['category'] ?? 'General',
                    'units' => 0
                ];
            }
        }

        $stockAdded += $item['units'];
    }

    StockStatusHelper::syncProductStatuses($pdo, $affectedProductIds);

    // Query updated active products and total inventory value
    $statsStmt = $pdo->prepare("SELECT COUNT(*) AS total_count, COALESCE(SUM(units * price), 0) AS total_val FROM products WHERE shop_owner_id = ?");
    $statsStmt->execute([$ownerId]);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    $totalActiveProducts = (int)($stats['total_count'] ?? 0);
    $newInventoryValue = (float)($stats['total_val'] ?? 0.0);

    $successCount = count($validRowsToInsert);
    $failedCount = count($skippedRows);
    if (!$skipInvalidRows && !empty($errors)) {
        $failedCount = count($errors);
    }
    $importStatus = ($failedCount === 0) ? 'completed' : 'partial';

    $detailsPayload = json_encode([
        "products_updated" => $productsUpdated,
        "products_added" => $productsAdded,
        "stock_added" => $stockAdded,
        "corrected_rows" => $correctedRowsCount,
        "skipped_rows" => $failedCount,
        "out_of_stock_products" => $outOfStockCreated,
        "out_of_stock_count" => count($outOfStockCreated),
        "total_active_products" => $totalActiveProducts,
        "new_inventory_value" => $newInventoryValue
    ]);

    // Save import history
    $histStmt = $pdo->prepare("
        INSERT INTO import_history (shop_owner_id, file_name, file_size, total_rows, success_count, failed_count, status, details, idempotency_key)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $histStmt->execute([
        $ownerId,
        $origFileName,
        $fileSize,
        $totalRows,
        $successCount,
        $failedCount,
        $importStatus,
        $detailsPayload,
        !empty($idempotencyKey) ? $idempotencyKey : null
    ]);
    $importId = (int)$pdo->lastInsertId();

    $pdo->commit();

    // Post-commit low stock push notifications if any imported products are at or below minimum stock
    try {
        require_once __DIR__ . "/../includes/PushNotifier.php";
        require_once __DIR__ . "/../includes/StockStatusHelper.php";
        $todayStrPush = ExpiryHelper::todayInKolkata()->format('Y-m-d');
        $usableExprPush = StockStatusHelper::usableUnitsSqlExpr('products');
        $stmtLowImp = $pdo->prepare("
            SELECT id, name, ({$usableExprPush}) AS units, min_stock_threshold 
            FROM products 
            WHERE shop_owner_id = ? 
              AND min_stock_threshold IS NOT NULL 
              AND ({$usableExprPush}) <= min_stock_threshold
        ");
        $stmtLowImp->execute([$todayStrPush, $ownerId, $todayStrPush]);
        $lowProducts = $stmtLowImp->fetchAll(PDO::FETCH_ASSOC);
        foreach ($lowProducts as $prodRow) {
            PushNotifier::triggerLowStock($pdo, $ownerId, $prodRow);
        }
    } catch (Throwable $pushEx) {
        error_log("Import execute push notification error: " . $pushEx->getMessage());
    }

    // Persist final column mapping for this shop owner so identical sheets are auto-mapped
    $resolvedMapping = [
        'name' => ($colNameIdx !== null && isset($headerRow[$colNameIdx])) ? $headerRow[$colNameIdx] : null,
        'sku' => ($colSkuIdx !== null && isset($headerRow[$colSkuIdx])) ? $headerRow[$colSkuIdx] : null,
        'units' => ($colUnitsIdx !== null && isset($headerRow[$colUnitsIdx])) ? $headerRow[$colUnitsIdx] : null,
        'cost_price' => ($colCostIdx !== null && isset($headerRow[$colCostIdx])) ? $headerRow[$colCostIdx] : null,
        'price' => ($colPriceIdx !== null && isset($headerRow[$colPriceIdx])) ? $headerRow[$colPriceIdx] : null,
        'category' => ($colCategoryIdx !== null && isset($headerRow[$colCategoryIdx])) ? $headerRow[$colCategoryIdx] : null,
        'minimum_stock' => ($colMinStockIdx !== null && isset($headerRow[$colMinStockIdx])) ? $headerRow[$colMinStockIdx] : null
    ];
    $mappingToSave = !empty($userMapping) ? $userMapping : array_filter($resolvedMapping);
    ColumnMatcher::saveMapping($pdo, $ownerId, $headerRow, $mappingToSave);

    // Clean up temporary file
    @unlink($filePath);

    http_response_code(200);
    echo json_encode([
        "status" => true,
        "message" => "Your shelves are up to date. Import complete.",
        "data" => [
            "import_id" => $importId,
            "file_name" => $origFileName,
            "products_updated" => $productsUpdated,
            "products_added" => $productsAdded,
            "data_rows_imported" => "{$successCount} of {$totalRows}",
            "data_rows_imported_count" => $successCount,
            "stock_added" => "{$stockAdded} units",
            "stock_added_count" => $stockAdded,
            "corrected_rows" => $correctedRowsCount,
            "skipped_rows" => $failedCount,
            "skipped_count" => $failedCount,
            "skipped_rows_list" => $skippedRows,
            "corrected_skipped_text" => "{$correctedRowsCount} / {$failedCount} rows",
            "total_active_products" => $totalActiveProducts,
            "new_inventory_value" => "₹" . number_format($newInventoryValue, 0),
            "new_inventory_value_raw" => round($newInventoryValue, 2),
            "out_of_stock_products" => $outOfStockCreated,
            "out_of_stock_count" => count($outOfStockCreated),
            "warnings" => $warnings
        ]
    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Import execution transaction error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header("Content-Type: application/json; charset=UTF-8");
    }
    echo json_encode([
        "status" => false,
        "message" => "An internal database error occurred while executing import.",
        "data" => (object)[]
    ]);
    exit;
}
