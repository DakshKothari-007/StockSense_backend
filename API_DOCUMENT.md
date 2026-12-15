# StockSense REST API Specification

This document provides the complete API specification for the StockSense backend.

## 1. Global Architecture & Standards

### Base URL
```
http://<host>/StockSense_backend
```
In local development with XAMPP:
`http://localhost/StockSense_backend` or `http://10.0.2.2/StockSense_backend` (Android Emulator).

### Authentication
All protected endpoints require an `Authorization` HTTP header with a 64-character hexadecimal Bearer token:
```http
Authorization: Bearer <64_character_hex_token>
```
- Tokens are issued upon successful login via `POST /auth/login.php`.
- Protected endpoints hash the Bearer token with SHA-256 and look up active sessions with `expires_at > NOW()`.
- If missing, invalid, or expired, the API returns `HTTP 401 Unauthorized`.
- Multi-tenant data isolation is strictly enforced: `shop_owner_id` is always extracted from the authenticated token session and never trusted from client parameters.

### Response Format
All responses adhere to the standard JSON envelope:
```json
{
  "status": true,
  "message": "Human readable status message",
  "data": { ... }
}
```
*(Legacy auth endpoints also include `"success": true/false` for backwards compatibility).*

### HTTP Status Codes
- `200 OK`: Request succeeded.
- `201 Created`: Resource created successfully (e.g. sale bill, purchase order, signup).
- `400 Bad Request`: Validation failure, missing required field, bad types, or rule violation.
- `401 Unauthorized`: Missing or invalid Bearer token / wrong credentials.
- `403 Forbidden`: Access denied (e.g., trying to directly access scripts/schemas from the browser, or accessing protected directories /tests, /cli, /cron, /logs, /vendor, /config, /includes).
- `404 Not Found`: Target resource not found or belongs to another store.
- `405 Method Not Allowed`: Incorrect HTTP method used (e.g. GET instead of POST).
- `422 Unprocessable Entity`: Semantic validation failure (e.g., invalid email format during signup).
- `429 Too Many Requests`: Rate limit exceeded (5 failed login attempts in 5 minutes).
- `500 Internal Server Error`: Server failure (technical details logged to server `error_log`, generic error message returned to client).

### Directory Security & Test Isolation
- **Protected Internal Directories**: Direct HTTP access to `/tests/`, `/cli/`, `/cron/`, `/logs/`, `/vendor/`, `/config/`, and `/includes/` is completely denied via Apache `.htaccess` (`Require all denied`). Requests to these paths return `HTTP 403 Forbidden`.
- **CLI & Cron Execution**: Command-line tools (such as `cli/backfill_product_icons.php`, `cron/daily_summary.php`, and `cron/weekly_digest.php`) run unimpeded via PHP CLI (`php.exe`).
- **Postman Collections & Documentation**:
  - `docs/StockSense_Postman_Collection.json`
  - `docs/StockSense_Auth_Profile_Postman_Collection.json`
  - `docs/sample_valid_import.csv`, `docs/sample_error_import.csv`, `docs/sample_stock_oct15.xlsx`
  - `docs/schema.sql` (Full database table structures - tracked in repository)
- **Automated Test Suites**: All test scripts reside in `/tests/` and are executed via PowerShell:
  ```powershell
  powershell -ExecutionPolicy Bypass -File tests/run_all_tests.ps1
  ```

---

## 2. Module Endpoints

---

### Module 1: Authentication (`auth/`)

#### 1.1 Sign Up
- **Method & Path**: `POST /auth/signup.php`
- **Token Required**: No
- **App Screen**: `SignUpScreen.kt`
- **Request Body** (`application/json`):
  ```json
  {
    "full_name": "string (required, max 100)",
    "shop_name": "string (required, max 150)",
    "email": "string (required, valid email, max 150)",
    "password": "string (required, min 6 characters)"
  }
  ```
- **Success Response (`201 Created`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Owner registered successfully.",
    "data": {
      "user_id": 5,
      "full_name": "Aarav Patel",
      "shop_name": "Patel Groceries",
      "email": "aarav@example.com"
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Missing fields or invalid JSON.
  - `409 Conflict`: Email is already registered.
  - `422 Unprocessable Entity`: Password too short (< 6 chars) or invalid email.

#### 1.2 Login
- **Method & Path**: `POST /auth/login.php`
- **Token Required**: No (Rate limited: 5 failed attempts per email in 5 minutes; IP rate limit: 20 unknown-email attempts per 15 minutes)
- **App Screen**: `LoginScreen.kt`
- **Request Body** (`application/json`):
  ```json
  {
    "email": "string (required, valid email)",
    "password": "string (required)"
  }
  ```
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Login successful.",
    "token": "4a7c81d2e9b01f3a5c7890abcdef1234567890abcdef1234567890abcdef1234",
    "expires_at": "2026-11-05 14:30:00",
    "user": {
      "id": 2,
      "full_name": "Ananya Rao",
      "shop_name": "Fresh Mart",
      "location": "Indiranagar, Bengaluru",
      "store_type": "Neighbourhood supermarket",
      "currency": "₹ INR / IST",
      "gstin": "29ABCDE1234F1Z5",
      "avatar": {
        "style": "open-peeps",
        "seed": "av_k9m2p7x4q1",
        "options": {
          "backgroundColor": "fff4dc",
          "headVariant": "short1",
          "skinColor": "d08b5b"
        }
      },
      "email": "ananya@example.com"
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Invalid JSON.
  - `401 Unauthorized`:
    - Unknown/unregistered email:
      ```json
      {
        "status": false,
        "success": false,
        "error_code": "EMAIL_NOT_FOUND",
        "message": "No account found with this email."
      }
      ```
    - Wrong password for registered account (returns remaining attempts before lockout):
      ```json
      {
        "status": false,
        "success": false,
        "error_code": "WRONG_PASSWORD",
        "message": "Invalid password.",
        "attempts_left": 4
      }
      ```
  - `422 Unprocessable Entity`: Missing or invalid email format or empty password.
  - `429 Too Many Requests`: Account temporarily locked after 5 failed attempts within 5 minutes (`LOGIN_LOCKOUT_SECONDS = 300`):
    ```json
    {
      "status": false,
      "success": false,
      "error_code": "ACCOUNT_LOCKED",
      "message": "Too many failed login attempts. Account locked for 5 minutes.",
      "retry_after_seconds": 298
    }
    ```
    Or IP rate limit exceeded (20 unknown-email tries per 15 minutes):
    ```json
    {
      "status": false,
      "success": false,
      "error_code": "RATE_LIMIT_EXCEEDED",
      "message": "Too many failed attempts from this IP address. Please try again after 15 minutes."
    }
    ```

#### 1.3 Logout
- **Method & Path**: `POST /auth/logout.php`
- **Token Required**: Yes
- **App Screen**: `ProfileScreen.kt`
- **Request Body**: None (`{}`)
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Logged out successfully."
  }
  ```
- **Error Responses**: `401 Unauthorized`

#### 1.4 Forgot Password
- **Method & Path**: `POST /auth/forgot_password.php`
- **Token Required**: No (Rate limited: 5 requests per email/IP per 15 min, HTTP 429)
- **App Screen**: `ForgotPasswordScreen.kt`
- **Request Body**:
  ```json
  {
    "email": "owner@example.com"
  }
  ```
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "If this email is registered, password reset instructions have been processed."
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Missing email or invalid JSON.
  - `404 Not Found`: Email not found in store registry.
  - `422 Unprocessable Entity`: Invalid email format.
  - `429 Too Many Requests`: Rate limit exceeded.

#### 1.5 Reset Password
- **Method & Path**: `POST /auth/reset_password.php`
- **Token Required**: No (Rate limited: 5 requests per email/IP per 15 min, HTTP 429)
- **App Screen**: `ResetPasswordScreen.kt`
- **Request Body**:
  ```json
  {
    "email": "owner@example.com",
    "new_password": "NewSecurePassword123!",
    "confirm_password": "NewSecurePassword123!"
  }
  ```
- **Behavior**:
  - Validates email exists in `owner_account`.
  - Verifies passwords match and length is at least 8 characters.
  - Updates password hash atomically in a single transaction.
  - **Revokes ALL existing active session tokens** for that user (logging out all active devices/sessions).
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Password updated successfully. All previous sessions have been logged out."
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Missing fields or invalid JSON.
  - `404 Not Found`: Email not found.
  - `422 Unprocessable Entity`: Passwords do not match or length < 8 chars.
  - `429 Too Many Requests`: Rate limit exceeded.

#### 1.6 Delete Account
- **Method & Path**: `POST /auth/delete_account.php`
- **Token Required**: Yes (Rate limited on wrong password attempts)
- **App Screen**: Account deletion dialog / Settings
- **Request Body**:
  ```json
  {
    "current_password": "ownerpassword",
    "confirm_text": "DELETE"
  }
  ```
- **Behavior**:
  - Verifies current password against stored hash.
  - Requires `confirm_text` to strictly equal `"DELETE"`.
  - Runs in an atomic transaction deleting all associated store rows in strict cascade order (`sales_items` -> `sales` -> `purchase_order_items` -> `purchase_orders` -> `products` -> `import_history` -> `recommendation_responses` -> `notification_states` -> `user_settings` -> `tokens` -> `rate_limits` -> `owner_account`).
  - Leaves zero orphan rows.
  - Revokes all tokens immediately so subsequent calls return 401.
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Account and all associated store data deleted permanently.",
    "data": null
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Missing/incorrect current password or `confirm_text` not "DELETE".
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `429 Too Many Requests`: Rate limit exceeded on failed attempts.

---

### Module 2: Profile (`auth/`)

#### 2.1 Get Profile
- **Method & Path**: `GET /auth/profile.php`
- **Token Required**: Yes
- **App Screen**: `ProfileScreen.kt`
- **Behavior**: Retrieves real store and owner profile information for the authenticated user session. Never uses demo or hardcoded values.
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Profile retrieved successfully.",
    "user": {
      "id": 2,
      "full_name": "Ananya Rao",
      "shop_name": "Fresh Mart",
      "location": "Indiranagar, Bengaluru",
      "store_type": "Neighbourhood supermarket",
      "currency": "₹ INR / IST",
      "gstin": "29ABCDE1234F1Z5",
      "avatar": {
        "style": "open-peeps",
        "seed": "av_k9m2p7x4q1",
        "options": {
          "backgroundColor": "fff4dc",
          "headVariant": "short1",
          "skinColor": "d08b5b"
        }
      },
      "email": "ananya@example.com",
      "store_id": "GB-BLR-002",
      "role": "Owner",
      "plan": "StockSense Starter",
      "data_snapshot": "2026-10-30 08:00:00"
    }
  }
  ```
- **Error Responses**:
  - `401 Unauthorized`: Missing or expired Bearer token.
  - `404 Not Found`: Account record not found.

#### 2.2 Update Profile
- **Method & Path**: `POST /auth/update_profile.php`
- **Token Required**: Yes
- **App Screen**: `ProfileScreen.kt` (Edit Profile Info Dialog)
- **Request Body** (`application/json`):
  ```json
  {
    "full_name": "string (required, max 100)",
    "email": "string (required, valid email, max 150)"
  }
  ```
- **Validation Rules**:
  - `full_name` cannot be blank and max length is 100 characters.
  - `email` must be a valid email format.
  - `email` must be unique across `owner_account` (excluding the current user).
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Profile updated successfully.",
    "user": {
      "id": 2,
      "full_name": "Ananya Sharma",
      "shop_name": "Fresh Mart",
      "location": "Indiranagar, Bengaluru",
      "store_type": "Neighbourhood supermarket",
      "currency": "₹ INR / IST",
      "email": "ananya.new@example.com",
      "store_id": "GB-BLR-002",
      "role": "Owner",
      "plan": "StockSense Starter",
      "data_snapshot": "2026-10-30 08:15:00"
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Empty name or invalid JSON.
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `409 Conflict`: Email is already in use by another account (`"Email is already in use by another account."`).
  - `422 Unprocessable Entity`: Invalid email format.

#### 2.3 Update Shop Details
- **Method & Path**: `POST /auth/update_shop.php`
- **Token Required**: Yes
- **App Screen**: `ProfileScreen.kt` (Edit Shop Dialog)
- **Request Body** (`application/json`):
  ```json
  {
    "shop_name": "string (required, max 150)",
    "location": "string (optional, max 255)",
    "store_type": "string (required, enum: 'Neighbourhood supermarket' | 'Medium supermarket' | 'Grocery / Kirana store' | 'Other')",
    "gstin": "string (optional, 15-character GSTIN matching ^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$)"
  }
  ```
- **Validation Rules**:
  - `shop_name` cannot be blank and max length is 150 characters.
  - `location` max length is 255 characters.
  - `store_type` must match one of the exact allowed values:
    1. `"Neighbourhood supermarket"`
    2. `"Medium supermarket"`
    3. `"Grocery / Kirana store"`
    4. `"Other"`
  - `gstin` is optional. Trimmed and uppercased. If provided and non-empty, must match the 15-character GSTIN regex `^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$`. If empty/blank, clears existing GSTIN.
  - Note: `currency` is read-only text in the app and cannot be altered via this endpoint.
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Shop details updated successfully.",
    "user": {
      "id": 2,
      "full_name": "Ananya Sharma",
      "shop_name": "Fresh Mart Superstore",
      "location": "Indiranagar, Bengaluru",
      "store_type": "Medium supermarket",
      "currency": "₹ INR / IST",
      "gstin": "29ABCDE1234F1Z5",
      "email": "ananya.new@example.com",
      "store_id": "GB-BLR-002",
      "role": "Owner",
      "plan": "StockSense Starter",
      "data_snapshot": "2026-10-30 08:20:00"
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Blank `shop_name` or invalid JSON.
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `422 Unprocessable Entity`: Location exceeds 255 characters, invalid `store_type`, or invalid `gstin` format.

#### 2.4 Update Avatar
- **Method & Path**: `POST /auth/update_avatar.php`
- **Token Required**: Yes (Bearer token; strictly scoped to authenticated owner)
- **App Screen**: `AvatarCustomizerScreen.kt`
- **Request Body** (`application/json`):
  ```json
  {
    "style": "open-peeps",
    "seed": "av_k9m2p7x4q1",
    "options": {
      "skinColor": "d08b5b",
      "headVariant": "short1",
      "backgroundColor": "fff4dc"
    }
  }
  ```
- **Validation Rules**:
  - `style` must be one of: `open-peeps`, `micah`, `personas`.
  - `seed` must match `^[A-Za-z0-9_-]{1,64}$` (random ID generated by app; never personal data).
  - `options` must be a JSON object using only per-style whitelisted keys and allowed values, with serialized JSON size `<= 1024` bytes (1 KB).
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Avatar updated successfully.",
    "avatar": {
      "style": "open-peeps",
      "seed": "av_k9m2p7x4q1",
      "options": {
        "backgroundColor": "fff4dc",
        "headVariant": "short1",
        "skinColor": "d08b5b"
      }
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Empty or invalid JSON body.
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `422 Unprocessable Entity`: Invalid style, invalid seed, unsupported option/value, or options JSON exceeding 1 KB.

#### 2.5 Remove Avatar
- **Method & Path**: `POST /auth/remove_avatar.php` (also accepts `DELETE`)
- **Token Required**: Yes (Bearer token)
- **App Screen**: `AvatarCustomizerScreen.kt`
- **Request Body**: None (`{}`)
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Avatar removed successfully.",
    "avatar": null
  }
  ```
- **Error Responses**:
  - `401 Unauthorized`: Missing or invalid Bearer token.

---

### Module 3: Inventory (`inventory/`)

#### 3.1 Get Products List
- **Method & Path**: `GET /inventory/get_products.php`
- **Token Required**: Yes
- **App Screen**: `InventoryScreen.kt`
- **Query Parameters**:
  - `search`: string (optional SKU or name search)
  - `category`: string (optional category filter)
  - `status`: string (`in_stock`, `low_stock`, `out_of_stock`, `slow_moving`)
  - `sort`: string (`name_asc`, `name_desc`, `stock_asc`, `stock_desc`, `price_asc`, `price_desc`)
  - `page`: int (default 1)
  - `limit`: int (default 50)
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Products fetched successfully.",
    "data": {
      "products": [
        {
          "id": 1,
          "sku": "AMUL-MILK-500",
          "name": "Amul Taaza Milk 500ml",
          "category": "Dairy",
          "units": 8,
          "price": 27.00,
          "cost_price": 23.50,
          "min_stock_threshold": 24,
          "status": "low_stock",
          "icon_key": "milk_bottle"
        }
      ],
      "total_count": 42
    }
  }
  ```

#### 3.2 Get Product Detail
- **Method & Path**: `GET /inventory/get_product_detail.php?id={id}`
- **Token Required**: Yes
- **App Screen**: `ProductDetailScreen.kt`, `ProductBiscuitsScreen.kt`
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Product details fetched.",
    "data": {
      "id": 1,
      "sku": "AMUL-MILK-500",
      "name": "Amul Taaza Milk 500ml",
      "category": "Dairy",
      "units": 8,
      "price": 27.00,
      "cost_price": 23.50,
      "min_stock_threshold": 24,
      "status": "low_stock",
      "stock_cover_days": 1.6,
      "icon_key": "milk_bottle"
    }
  }
  ```

#### 3.3 Add Product
- **Method & Path**: `POST /inventory/add_product.php`
- **Token Required**: Yes
- **App Screen**: `AddProductScreen.kt`
- **Request Body**:
  ```json
  {
    "name": "string (required, max 150 characters)",
    "sku": "string (optional, max 50 characters; if omitted or empty, server generates a unique SKU in format SKU-{PREFIX}-{HASH} where PREFIX is 3-4 uppercase alphanumeric characters derived from category or product name and HASH is a 5-character short unique hash. Reuses the import helper ColumnMatcher; regenerates up to 10 attempts on collision in the shop)",
    "category": "string (optional, default 'General')",
    "description": "string (optional)",
    "units": 100,
    "price": 25.00,
    "cost_price": 20.00,
    "min_stock_threshold": 15,
    "icon_type": 2,
    "icon_key": "string (optional, valid icon_key from shared catalog of 304 supermarket icons. If omitted or null, the backend auto-classifies via IconClassifier: Step 1 keyword rules, Step 2 local AI model. An owner-provided icon is marked as a manual choice icon_is_manual=1)"
  }
  ```
- **Success Response (`201 Created`)**:
  ```json
  {
    "status": true,
    "message": "Product added to inventory successfully.",
    "data": {
      "id": "1",
      "name": "Fortune Sunflower Oil · 1 L",
      "sku": "SKU-FORT-A1B2C",
      "category": "Staples",
      "price": "₹145",
      "raw_price": 145.0,
      "cost_price": "₹120",
      "raw_cost_price": 120.0,
      "units": "50",
      "min_stock_threshold": 15,
      "icon_key": "cooking_oil"
    }
  }
  ```
- **Error Responses**:
  - `409 Conflict`: 
    - Client-supplied SKU already exists in this shop: `{"status": false, "message": "A product with this SKU already exists.", "data": {}}`.
    - Auto-generation could not find a unique SKU after 10 attempts: `{"status": false, "message": "Unable to generate a unique SKU after 10 attempts. Please specify a SKU manually.", "data": {}}`.
    - Note: Uniqueness is strictly scoped per shop (`shop_owner_id`); the same SKU in another shop never conflicts.
  - `422 Unprocessable Entity`: Missing required name, negative price/units, or invalid `icon_key` not in the 304 allowed catalog keys (`"Invalid icon_key '{key}'. Must be a valid icon key from the product icon catalog."`).

#### 3.4 Update Product
- **Method & Path**: `POST /inventory/update_product.php`
- **Token Required**: Yes
- **App Screen**: `ProductDetailScreen.kt`, `EditProductScreen.kt`
- **Request Body**:
  ```json
  {
    "id": 1,
    "units": 50,
    "price": 28.00,
    "cost_price": 24.00,
    "min_stock_threshold": 20,
    "icon_key": "string (optional, valid icon_key from catalog. Setting this stores it as an owner manual choice icon_is_manual=1 that the classifier never overwrites)"
  }
  ```
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Product updated successfully.",
    "data": {
      "product": {
        "id": 1,
        "sku": "AMUL-MILK-500",
        "name": "Amul Taaza Milk 500ml",
        "category": "Dairy",
        "units": 50,
        "price": 28.00,
        "cost_price": 24.00,
        "min_stock_threshold": 20,
        "icon_key": "milk_bottle"
      }
    }
  }
  ```
- **Error Responses**:
  - `404 Not Found`: Product not found in shop.
  - `422 Unprocessable Entity`: Invalid `icon_key` or negative price/units.

#### 3.5 Delete Product
- **Method & Path**: `POST /inventory/delete_product.php`
- **Token Required**: Yes
- **App Screen**: `EditProductScreen.kt`
- **Request Body**:
  ```json
  {
    "id": 1,
    "sku": "AMUL-MILK-500"
  }
  ```
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Product deleted.",
    "data": {
      "deleted_id": 1,
      "deleted_sku": "AMUL-MILK-500"
    }
  }
  ```
- **Error Responses**:
  - `404 Not Found`: Product not found in the authenticated shop's inventory:
    ```json
    {
      "status": false,
      "message": "Product not found.",
      "data": {}
    }
    ```
  - `409 Conflict` (Sales History): Product cannot be deleted because it has sales history:
    ```json
    {
      "status": false,
      "message": "This product has sales history, so it cannot be deleted. You can set its stock to 0 or mark it inactive.",
      "data": {
        "product_id": 1,
        "sales_count": 5
      }
    }
    ```
  - `409 Conflict` (Open Purchase Order): Product is referenced in an open purchase order (`status = 'placed'`):
    ```json
    {
      "status": false,
      "message": "This product is in an open purchase order.",
      "data": {
        "product_id": 1,
        "open_po_count": 1
      }
    }
    ```
  - `422 Unprocessable Entity`: Missing both `id` and `sku` in request payload.

#### 3.6 Batch Import Products (JSON)
- **Method & Path**: `POST /inventory/import_inventory.php`
- **Token Required**: Yes
- **App Screen**: Internal / Direct JSON Import
- **Request Body**:
  ```json
  {
    "mode": "add_units",
    "items": [
      {
        "name": "Amul Taaza Milk 500ml",
        "sku": "AMUL-MILK-500",
        "category": "Dairy",
        "price": 27.00,
        "cost_price": 23.50,
        "units": 20,
        "min_stock_threshold": 10
      }
    ]
  }
  ```
  *(Supported `mode` values: `"add_units"` to increment existing product units atomically, or `"set_units"` to overwrite current inventory units).*
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Inventory imported successfully.",
    "data": {
      "imported_count": 0,
      "updated_count": 1,
      "mode": "add_units"
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Invalid JSON payload.
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `422 Unprocessable Entity`: Missing or empty `items` array.

#### 3.7 Export Products (CSV)
- **Method & Path**: `GET /inventory/export_products.php`
- **Token Required**: Yes (`Bearer <token>`)
- **Rate Limit**: 10 exports per 60 minutes per shop (`429 Too Many Requests` when exceeded).
- **App Screen**: `DeleteAccountScreen.kt`, `SettingsScreen.kt`
- **Success Response (`200 OK`)**:
  - `Content-Type: text/csv; charset=UTF-8`
  - `Content-Disposition: attachment; filename="stocksense_products_YYYYMMDD.csv"`
  - Starts with a UTF-8 BOM (`\xEF\xBB\xBF`) for Excel Unicode (Hindi/Tamil) compatibility.
  - Columns match the bulk import headers/order plus metadata:
    `Product Name,SKU,Category,Quantity,Cost Price,Selling Price,Minimum Stock,Description,Status`
  - Includes all products belonging to the authenticated `shop_owner_id` (including inactive/archived items).
  - CSV formula injection protection: values starting with `=`, `+`, `-`, or `@` are prefixed with `'`.
- **Error Responses**:
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `404 Not Found`: Shop has 0 products (`{"status": false, "message": "No products to export", "data": {}}`).
  - `429 Too Many Requests`: Hourly export rate limit exceeded.

---

### Module 4: Spreadsheet Bulk Import (`import/`)

Header detection is case-insensitive, ignores spaces, dashes, and underscores, supports fuzzy matching (normalized similarity $\ge 0.70$) for typos/abbreviations, inspects the first 20 sample rows for data type heuristics (integers, decimals, short codes, text), and supports per-shop persistent header mappings (`import_mappings` table).

The backend supports the following canonical fields and extended supermarket synonyms:
- `name` *(Required)*: `product name`, `item name`, `item description`, `product description`, `product`, `item`, `name`, `description`, `title`, `particulars`, `article name`, `goods description`, `product title`, `item title`, `item details`, `prod name`, `item desc`, `prod desc`, `descr`
- `units` *(Required)*: `quantity`, `qty`, `units`, `stock`, `opening stock`, `qty on hand`, `quantity on hand`, `stock in hand`, `closing stock`, `current stock`, `balance stock`, `balance`, `pcs`, `count`, `physical stock`, `units to add`, `add stock`, `available qty`, `on hand`, `qnty`, `stock qty`, `total stock`, `units in stock`
- `sku` *(Optional)*: `sku`, `code`, `item code`, `product code`, `barcode`, `ean`, `ean code`, `hsn`, `hsn code`, `upc`, `article no`, `article number`, `item id`, `gtin`, `sku code`, `product id`, `item no`, `part no`, `bar code`, `itemcode`, `prodcode`. *(If omitted or unmapped, the backend uses any detected barcode column, otherwise generates a deterministic stable SKU: `SKU-{PREFIX}-{HASH}`)*
- `price` *(Optional)*: `selling price`, `sale price`, `price`, `mrp`, `rate`, `selling rate`, `sale rate`, `unit price`, `retail price`, `sp`, `sales price`, `sales rate`, `selling`, `retail rate`, `unit rate`, `item price`, `sale mrp`, `mrp rate`. *(Defaults to `cost_price` or `0.00`)*
- `cost_price` *(Optional)*: `cost price`, `cost`, `purchase price`, `buying price`, `purchase rate`, `buy rate`, `unit cost`, `cp`, `landed cost`, `cost rate`, `purchase`, `base cost`, `buy price`, `purchase cost`, `item cost`. *(Defaults to `0.00`)*
- `category` *(Optional)*: `category`, `type`, `group`, `department`, `dept`, `product category`, `classification`, `family`, `section`, `item group`, `cat`, `sub category`, `sub cat`, `prod group`. *(Defaults to `General`)*
- `minimum_stock` *(Optional)*: `minimum stock`, `min stock`, `reorder level`, `threshold`, `min level`, `rop`, `safety stock`, `alert qty`, `low stock threshold`, `min qty`, `reorder point`, `min threshold`, `alert level`, `warning level`. *(Defaults to `10`)*

Validation Rule: Only `name` and `units` (quantity) are strictly required to be mapped. If either is not mapped, `validate.php` and `execute.php` reject the request with `400 Bad Request` ("Validation failed: ... column(s) are required and must be mapped."). Unknown extra columns in the spreadsheet are safely ignored.

#### 4.1 Upload Spreadsheet
- **Method & Path**: `POST /import/upload.php`
- **Token Required**: Yes
- **App Screen**: `ImportInventoryUploadScreen.kt`
- **Request**: `multipart/form-data` with `file` (`.csv` or `.xlsx`, $\le 5\text{MB}$)
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "File uploaded and parsed successfully",
    "data": {
      "file_token": "imp_2_abc123_1793164882.csv",
      "file_name": "stock_oct.xlsx",
      "file_size": "15 KB",
      "file_size_bytes": 15234,
      "total_rows_detected": 5,
      "headers": ["Product Name", "SKU", "Category", "Quantity", "Cost Price", "Selling Price", "Minimum Stock"],
      "suggested_mapping": {
        "name": "Product Name",
        "sku": "SKU",
        "category": "Category",
        "units": "Quantity",
        "cost_price": "Cost Price",
        "price": "Selling Price",
        "minimum_stock": "Minimum Stock"
      },
      "confidence": {
        "name": 1.0,
        "sku": 1.0,
        "category": 1.0,
        "units": 1.0,
        "cost_price": 1.0,
        "price": 1.0,
        "minimum_stock": 1.0
      },
      "matched_count": 7,
      "total_columns": 7,
      "required_matched": true,
      "is_saved": false
    }
  }
  ```

#### 4.2 Preview Columns & Rows
- **Method & Path**: `POST /import/preview.php`
- **Token Required**: Yes
- **App Screen**: `ImportInventoryPreviewScreen.kt`
- **Request Body**:
  ```json
  {
    "file_token": "imp_2_abc123_1793164882.csv",
    "column_mapping": {
      "name": "Product Name",
      "sku": "SKU",
      "category": "Category",
      "units": "Quantity",
      "cost_price": "Cost Price",
      "price": "Selling Price",
      "minimum_stock": "Minimum Stock"
    }
  }
  ```
- **Success Response (`200 OK`)**: Returns `matched_count`, `total_columns`, `required_matched`, `is_saved`, `confidence`, `mappings`, `available_headers`, `total_rows`, and parsed `preview_rows`.

#### 4.3 Validate Spreadsheet Data
- **Method & Path**: `POST /import/validate.php`
- **Token Required**: Yes
- **App Screen**: `ImportInventoryValidationScreen.kt`
- **Request Body**:
  ```json
  {
    "file_token": "imp_2_abc123_1793164882.csv",
    "column_mapping": {
      "name": "Product Name",
      "sku": "SKU",
      "category": "Category",
      "units": "Quantity",
      "cost_price": "Cost Price",
      "price": "Selling Price",
      "minimum_stock": "Minimum Stock"
    },
    "corrections": [
      {
        "row_number": 4,
        "field": "units",
        "value": 18
      }
    ]
  }
  ```
- **Validation Rule**: If `name` or `units` is unmapped or empty, returns `400 Bad Request`. SKU is optional and will fall back to barcode or a stable generated SKU. Safe defaults are assigned for category (`General`), cost price (`0.00`), selling price (`cost_price` or `0.00`), and minimum stock (`10`).
- **Success Response (`200 OK`)**: Returns `rows_checked`, `ready_rows`, `errors_remaining`, `ready_to_import`, row-level `errors` array, and `summary`.

#### 4.4 Execute Import
- **Method & Path**: `POST /import/execute.php`
- **Token Required**: Yes
- **App Screen**: `ImportInventoryReadyScreen.kt`, `InventoryImportedScreen.kt`
- **Headers**:
  - `Authorization: Bearer <token>`
  - `Idempotency-Key: <unique_attempt_id>` *(Optional but recommended to prevent double-import on network retries)*
- **Request Body**:
  ```json
  {
    "file_token": "imp_2_abc123_1793164882.csv",
    "file_name": "stock_oct.xlsx",
    "idempotency_key": "9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d",
    "column_mapping": {
      "name": "Product Name",
      "sku": "SKU",
      "category": "Category",
      "units": "Quantity",
      "cost_price": "Cost Price",
      "price": "Selling Price",
      "minimum_stock": "Minimum Stock"
    },
    "confirm_replace": false
  }
  ```
  *(Note: If the store's `import_mode` is set to `REPLACE`, `confirm_replace: true` is strictly required. If an `idempotency_key` has already been executed for this store, the server replays the previous 200 OK response without adding stock again).*
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Your shelves are up to date. Import complete.",
    "data": {
      "import_id": 1,
      "file_name": "stock_oct.xlsx",
      "products_updated": 4,
      "products_added": 1,
      "data_rows_imported": "5 of 5",
      "stock_added": "134 units",
      "corrected_skipped_text": "1 / 0 rows",
      "total_active_products": 129,
      "new_inventory_value": "₹1,56,212"
    }
  }
  ```

#### 4.5 Get Import History
- **Method & Path**: `GET /import/get_history.php`
- **Token Required**: Yes
- **App Screen**: `ImportInventoryUploadScreen.kt`, `InventoryScreen.kt`
- **Success Response (`200 OK`)**: Returns list of past imports, timestamps, and row counts.

---

### Module 5: Dashboard (`dashboard/`)

#### 5.1 Dashboard Summary
- **Method & Path**: `GET /dashboard/summary.php`
- **Token Required**: Yes
- **App Screen**: `DashboardHomeScreen.kt`, `MainScreen.kt`
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Dashboard summary retrieved successfully",
    "data": {
      "store_name": "Fresh Mart",
      "date": "15 Oct 2026",
      "metrics": {
        "today_sales": 18450.00,
        "today_bills_count": 96,
        "inventory_value": 312000.00,
        "active_products_count": 142
      },
      "alerts": {
        "low_stock": {
          "count": 1,
          "items": [
            {
              "id": 1,
              "name": "Amul Taaza Milk 500ml",
              "units": 8,
              "min_stock_threshold": 24
            }
          ]
        },
        "slow_moving": {
          "count": 1,
          "items": [
            {
              "id": 4,
              "name": "Marie Biscuits 200g",
              "units": 96,
              "sold_30_days": 6
            }
          ]
        }
      },
      "ai_priorities": {
        "reorder": { ... },
        "clearance": { ... },
        "bundle": { ... }
      },
      "sales_trend_7_days": [ ... ],
      "top_selling_products": [ ... ],
      "category_breakdown": [ ... ]
    }
  }
  ```

---

### Module 6: Sales & Invoicing (`sales/`)

#### 6.1 Create Sale Bill
- **Method & Path**: `POST /sales/create.php`
- **Token Required**: Yes
- **App Screen**: POS / Invoicing / Bill Generator
- **Request Body**:
  ```json
  {
    "bill_no": "Optional legacy field (ignored for numbering; server assigns INV-000001 per shop)",
    "source": "app | web (optional; inferred from client bill_no prefix if omitted)",
    "sale_date": "2026-10-29 10:15:00 (optional, past/present only. If missing or empty, defaults to current server time in Asia/Kolkata Y-m-d H:i:s)",
    "customer_name": "Ramesh Kumar (optional)",
    "customer_phone": "9876543210 (optional)",
    "payment_method": "UPI | CASH | CARD (optional, default CASH)",
    "items": [
      {
        "product_id": 1,
        "quantity": 2
      }
    ]
  }
  ```
  *(Server computes line total and total amount using active product prices in the DB; deduplicates lines atomically; subtracts stock safely).*
- **Success Response (`201 Created`)**

#### 6.2 Get Sales List
- **Method & Path**: `GET /sales/list.php`
- **Token Required**: Yes
- **App Screen**: `SalesAnalyticsScreen.kt`
- **Query Parameters**: `start_date`, `end_date`, `page`, `limit`
- **Success Response (`200 OK`)**: Returns paginated list of bills with embedded line items.

#### 6.3 Sales Summary & Analytics
- **Method & Path**: `GET /sales/summary.php?period={today|7_days|30_days|90_days|this_month}`
- **Token Required**: Yes
- **App Screen**: `SalesAnalyticsScreen.kt`
- **Success Response (`200 OK`)**: Period totals, daily sales chart points, top selling products, and hourly breakdown.

#### 6.4 Import Sales History
- **Method & Path**: `POST /sales/import.php`
- **Token Required**: Yes
- **App Screen**: Sales CSV Import
- **Request Body**: JSON batch or CSV payload; optional `deduct_stock: false`.
- **Success Response (`201 Created`)**

#### 6.5 Product 7-Day Sales History
- **Method & Path**: `GET /sales/product_history.php?id={id}` or `GET /sales/product_history.php?sku={sku}`
- **Token Required**: Yes
- **App Screen**: `ProductDetailScreen.kt` ("Sales history" card)
- **Query Parameters**:
  - `id` (integer, optional if `sku` provided): Product ID
  - `sku` (string, optional if `id` provided): Product SKU
- **Error Responses**:
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `422 Unprocessable Entity`: Neither `id` nor `sku` was provided.
  - `404 Not Found`: Product not found in authenticated shop inventory.
- **Success Response (`200 OK`)**:
  - Returns 7 contiguous daily sales history data points up to today (`day_number`, `day_label`, `units_sold`, `height_ratio`, `is_today`), `total_units_sold`, and boolean flag `has_sales`. If zero sales in the past 7 days, `has_sales` is `false`.

---

### Module 7: Reorder & Purchase Orders (`reorder/`)

#### 7.1 Reorder Recommendations List
- **Method & Path**: `GET /reorder/list.php`
- **Token Required**: Yes
- **App Screen**: `ReorderRecommendationScreen.kt`
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Reorder recommendations fetched",
    "data": {
      "summary": { "critical_count": 1, "warning_count": 0 },
      "items": [
        {
          "product_id": 1,
          "name": "Amul Taaza Milk 500ml",
          "units": 8,
          "min_stock_threshold": 24,
          "on_order_units": 0,
          "suggested_quantity": 60,
          "estimated_cost": 1620.00,
          "priority": "HIGH",
          "priority_rule": "Out of stock or critically below minimum threshold",
          "reason": "Stock is critically low (8 left vs 24 min)."
        }
      ]
    }
  }
  ```

#### 7.2 Create Purchase Order
- **Method & Path**: `POST /reorder/create_order.php`
- **Token Required**: Yes
- **App Screen**: `ReorderRecommendationScreen.kt`, `ReorderPlacedScreen.kt`
- **Request Body**:
  ```json
  {
    "supplier_name": "string (optional)",
    "notes": "string (optional)",
    "items": [
      {
        "product_id": 1,
        "quantity": 60
      }
    ]
  }
  ```
  *(Server automatically assigns order number in format `PO-YYYY-NNN` sequentially per shop).*
- **Success Response (`201 Created`)**:
  ```json
  {
    "status": true,
    "message": "Purchase order placed successfully.",
    "data": {
      "order_id": 12,
      "order_no": "PO-2026-003",
      "status": "placed",
      "total_items": 1,
      "total_units": 60,
      "total_estimated_cost": 1620.00,
      "notes": "Urgent restock",
      "items": [
        {
          "product_id": 1,
          "name": "Amul Taaza Milk 500ml",
          "sku": "AMUL-MILK-500",
          "category": "Dairy",
          "quantity": 60,
          "cost_price": 27.00,
          "line_estimated_cost": 1620.00
        }
      ]
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Missing or empty `items` array, or invalid item quantities.
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `404 Not Found`: One or more products not found in the shop's catalog.

#### 7.3 List Purchase Orders
- **Method & Path**: `GET /reorder/orders.php`
- **Token Required**: Yes
- **App Screen**: `PurchaseOrdersScreen.kt`
- **Query Parameters**:
  - `status`: string (optional: `placed`, `received`, `cancelled`, or omitted for all)
  - `page`: int (optional, default 1)
  - `limit`: int (optional, default 50)
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Purchase orders retrieved successfully.",
    "data": {
      "pagination": {
        "page": 1,
        "limit": 50,
        "total_orders": 2,
        "total_pages": 1
      },
      "orders": [
        {
          "id": 12,
          "order_no": "PO-2026-001",
          "status": "placed",
          "total_estimated_cost": 12000.00,
          "total_items": 2,
          "total_units": 55,
          "received_at": null,
          "notes": null,
          "created_at": "2026-11-20 10:00:00",
          "first_product_name": "Nandini Pure Ghee 500ml",
          "first_product_category": "Dairy",
          "first_product_icon": "milk_bottle",
          "items": [
            {
              "item_id": 101,
              "product_id": 4,
              "name": "Nandini Pure Ghee 500ml",
              "sku": "SKU-DAIR-ECA15",
              "category": "Dairy",
              "quantity": 15,
              "cost_price": 280.00,
              "line_estimated_cost": 4200.00,
              "current_stock": 0,
              "icon_key": "milk_bottle",
              "icon": "milk_bottle"
            },
            {
              "item_id": 102,
              "product_id": 8,
              "name": "Tata Sampann Unpolished Toor Dal 1kg",
              "sku": "SKU-GROC-4A3DF",
              "category": "Grocery",
              "quantity": 40,
              "cost_price": 195.00,
              "line_estimated_cost": 7800.00,
              "current_stock": 4,
              "icon_key": "sheaf_of_rice",
              "icon": "sheaf_of_rice"
            }
          ]
        }
      ]
    }
  }
  ```
- **Error Responses**:
  - `401 Unauthorized`: Missing or invalid Bearer token.

#### 7.4 Receive Purchase Order
- **Method & Path**: `POST /reorder/receive.php`
- **Token Required**: Yes
- **App Screen**: `PurchaseOrdersScreen.kt`, `OrderDetailScreen.kt`
- **Request Body**:
  ```json
  {
    "order_id": 12
  }
  ```
  *(Atomically transitions status from `placed` to `received` and increments product units).*
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Purchase order successfully marked as received. Stock quantities added to inventory.",
    "data": {
      "order_id": 12,
      "order_no": "PO-2026-001",
      "status": "received",
      "received_at": "2026-11-20 14:00:00",
      "total_products_updated": 2,
      "updated_products": [
        {
          "product_id": 4,
          "name": "Nandini Pure Ghee 500ml",
          "added_units": 15,
          "new_stock": 15
        },
        {
          "product_id": 8,
          "name": "Tata Sampann Unpolished Toor Dal 1kg",
          "added_units": 40,
          "new_stock": 44
        }
      ]
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Order is not in `placed` status (e.g. already received or cancelled).
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `404 Not Found`: Order not found.

#### 7.5 Cancel Purchase Order
- **Method & Path**: `POST /reorder/cancel.php`
- **Token Required**: Yes
- **App Screen**: `PurchaseOrdersScreen.kt`, `OrderDetailScreen.kt`
- **Request Body**:
  ```json
  {
    "order_id": 12
  }
  ```
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Purchase order successfully cancelled.",
    "data": {
      "order_id": 12,
      "order_no": "PO-2026-001",
      "status": "cancelled"
    }
  }
  ```
- **Note**: Allowed on open (`placed`), partly received, or received orders. Cancelling leaves received inventory units unchanged ("Stock stays correct").
- **Error Responses**:
  - `400 Bad Request`: Order is already cancelled.
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `404 Not Found`: Order not found.

#### 7.6 Delete Purchase Order
- **Method & Path**: `POST /reorder/delete.php` or `DELETE /reorder/delete.php`
- **Token Required**: Yes
- **App Screen**: `OrderDetailScreen.kt`
- **Request Body**:
  ```json
  {
    "order_id": 12
  }
  ```
- **Delete Rules**:
  - **Open purchase orders**: Allowed only if nothing has been received on them (`received_at IS NULL` and `status = 'placed'`). Order and line items are removed without altering stock.
  - **Partly received or received orders**: **Never deleted**. Refused with HTTP `400 Bad Request`:
    `"Cannot delete purchase order with received items. Cancel the order instead to keep stock correct."`
    Users must cancel instead so inventory history and stock counts stay correct.
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Purchase order 'PO-2026-001' successfully deleted.",
    "data": {
      "order_id": 12,
      "order_no": "PO-2026-001"
    }
  }
  ```

---

### Module 8: AI Insights & Basket Analysis (`insights/`)

#### 8.1 Slow-Moving Clearance Recommendations
- **Method & Path**: `GET /insights/slow_moving.php`
- **Token Required**: Yes
- **App Screen**: `SlowMovingRecommendationScreen.kt`
- **Query Parameters**: `include_dismissed`: boolean (default 0)
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Slow-moving recommendations fetched successfully",
    "data": {
      "has_enough_sales_history": true,
      "items": [
        {
          "product_id": 4,
          "name": "Marie Biscuits 200g",
          "units": 96,
          "units_sold_30_days": 6,
          "stock_cover_days": 480.0,
          "suggested_discount_percent": 10,
          "clearance_price": 27.00,
          "margin_status": "above cost"
        }
      ]
    }
  }
  ```

#### 8.2 Product Pair Basket Analysis
- **Method & Path**: `GET /insights/product_pairs.php`
- **Token Required**: Yes
- **App Screen**: `RecommendationPairsScreen.kt`
- **Query Parameters**: `min_support` (0.0 to 1.0), `min_lift` ($\ge 1.0$), `include_dismissed`
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Product pair recommendations fetched successfully",
    "data": {
      "has_enough_sales_history": true,
      "pairs": [
        {
          "pair_id": "pair_37_38",
          "product_1": { "id": 37, "name": "Tata Tea Gold 250g" },
          "product_2": { "id": 38, "name": "Parle-G 250g" },
          "headline": "Often bought together: Tata Tea Gold 250g + Parle-G 250g",
          "lift": 2.17,
          "support": 0.125
        }
      ]
    }
  }
  ```

#### 8.3 Respond to Recommendation
- **Method & Path**: `POST /insights/respond.php`
- **Token Required**: Yes
- **App Screen**: `AcceptedOverlayScreen.kt`, `DismissedOverlayScreen.kt`
- **Request Body**:
  ```json
  {
    "recommendation_type": "slow_moving | product_pair | reorder",
    "product_id_1": 37,
    "product_id_2": 38,
    "action": "accepted | dismissed",
    "notes": "Bundle discount created"
  }
  ```
- **Success Response (`200 OK`)**

#### 8.4 Recommendation History Audit
- **Method & Path**: `GET /insights/history.php?type={slow_moving|product_pair}`
- **Token Required**: Yes
- **App Screen**: Recommendations Audit History
- **Success Response (`200 OK`)**

---

### Module 9: Store & System Settings (`settings/`)

*(Note: Legacy paths `/auth/get_settings.php`, `/auth/update_settings.php`, and `/auth/change_password.php` are retained as transparent wrappers).*

#### 9.1 Get Settings
- **Method & Path**: `GET /settings/get.php`
- **Token Required**: Yes
- **App Screen**: `SettingsScreen.kt`
- **Behavior**: Read-only. Does not write to DB if row does not exist; returns system defaults with `is_customized: false`.
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Settings retrieved successfully",
    "data": {
      "account": {
        "owner_name": "Ananya Rao",
        "email": "ananya@example.com",
        "shop_name": "Fresh Mart",
        "location": "Indiranagar, Bengaluru",
        "currency": "INR",
        "timezone": "Asia/Kolkata",
        "avatar": {
          "style": "open-peeps",
          "seed": "av_k9m2p7x4q1",
          "options": {}
        }
      },
      "appearance": { "theme_mode": "SYSTEM" }
    }
  }
  ```

#### 9.2 Update Settings
- **Method & Path**: `POST /settings/update.php`
- **Token Required**: Yes
- **App Screen**: `SettingsScreen.kt`
- **Request Body** (`application/json`):
  ```json
  {
    "theme_mode": "SYSTEM | LIGHT | DARK",
    "notifications_enabled": true,
    "low_stock_alerts": true,
    "daily_summary": true,
    "lead_time_days": 5,
    "safety_days": 4,
    "cover_days": 14,
    "min_history_days": 45,
    "slow_moving_threshold_days": 90,
    "import_mode": "ADD | REPLACE"
  }
  ```
  *(Rules: Rejects empty bodies; strict integer/boolean types; rejects unknown keys; rejects timezone updates with 400 as read-only; email updates require `current_password` and uniqueness check).*
- **Success Response (`200 OK`)**
- **Error Responses**: `400 Bad Request`

#### 9.3 Change Password
- **Method & Path**: `POST /settings/change_password.php`
- **Token Required**: Yes
- **App Screen**: `SettingsScreen.kt`, `ProfileScreen.kt`
- **Request Body**:
  ```json
  {
    "current_password": "ownerpassword",
    "new_password": "NewStrongPassword123!"
  }
  ```
  *(Rules: Validates current password; locks after 5 consecutive failures for 15 minutes; enforces min 8 chars; requires new password to differ from current; revokes all other active sessions while preserving current session).*
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Password changed successfully. All other active sessions have been logged out.",
    "data": null
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Incorrect current password or new password invalid.
  - `429 Too Many Requests`: Account temporarily locked due to repeated incorrect password attempts.

#### 9.4 Reset Defaults
- **Method & Path**: `POST /settings/reset_defaults.php`
- **Token Required**: Yes
- **App Screen**: `SettingsScreen.kt`
- **Request Body**: `{}`
- **Success Response (`200 OK`)**: Restores all shop settings back to system defaults.

---

### Module 10: Notifications (`notifications/`)

Generated on-the-fly directly from live database state (no cron or background workers). Read/dismiss state is recorded in `notification_states`. When an alert condition clears (e.g., product restocked, product no longer slow-moving), stale saved states are automatically cleaned up.

#### 10.1 List Notifications
- **Method & Path**: `GET /notifications/list.php`
- **Token Required**: Yes
- **App Screen**: `NotificationsScreen.kt`
- **Query Parameters**:
  - `type` (string, optional): Filter by `low_stock`, `slow_moving`, `sales`, `import`.
  - `unread_only` (bool, optional, default false): Only return unread items.
  - `limit` (int, optional, default 50, max 50): Number of notifications per page.
  - `page` (int, optional, default 1): Page number.
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Notifications retrieved successfully",
    "data": {
      "unread_count": 3,
      "total_count": 3,
      "page": 1,
      "limit": 50,
      "items": [
        {
          "key": "low_stock:1",
          "type": "low_stock",
          "title": "Amul Milk · 500 ml is running low",
          "body": "Only 8 units left. AI suggests reordering 32 units for ₹864.00.",
          "numbers_used": {
            "units": 8,
            "min_stock_threshold": 24,
            "suggested_quantity": 32,
            "estimated_cost": 864.00
          },
          "created_for_date": "2026-10-29",
          "product_id": 1,
          "product_name": "Amul Milk · 500 ml",
          "category": "Dairy",
          "icon_key": "milk",
          "is_read": false,
          "read_at": null
        },
        {
          "key": "slow_moving:2",
          "type": "slow_moving",
          "title": "Britannia Marie · 150 g needs attention",
          "body": "96 packs in stock, just 0 sold in 30 days. Review a clearance or bundle offer.",
          "numbers_used": {
            "units": 96,
            "units_sold_30_days": 0,
            "stock_cover_days": null
          },
          "created_for_date": "2026-10-29",
          "product_id": 2,
          "product_name": "Britannia Marie · 150 g",
          "category": "Snacks",
          "icon_key": "cookie",
          "is_read": false,
          "read_at": null
        },
        {
          "key": "sales:2026-10-29",
          "type": "sales",
          "title": "Sales are up 15% so far today",
          "body": "₹4,200.00 in sales from 12 bills so far today. Yesterday up to this time was ₹3,650.00.",
          "numbers_used": {
            "today_sales": 4200.00,
            "today_bills": 12,
            "yesterday_comparable_sales": 3650.00,
            "yesterday_comparable_bills": 10,
            "percentage_change": 15
          },
          "created_for_date": "2026-10-29",
          "product_id": null,
          "product_name": null,
          "category": null,
          "icon_key": null,
          "is_read": false,
          "read_at": null
        }
      ]
    }
  }
  ```

#### 10.2 Get Unread Count
- **Method & Path**: `GET /notifications/unread_count.php`
- **Token Required**: Yes
- **App Screen**: Notification bell badge on `DashboardHomeScreen.kt`
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Unread notification count retrieved",
    "data": {
      "unread_count": 3
    }
  }
  ```

#### 10.3 Mark Single Notification Read
- **Method & Path**: `POST /notifications/mark_read.php`
- **Token Required**: Yes
- **App Screen**: `NotificationsScreen.kt` (tapping on a card)
- **Request Body**:
  ```json
  {
    "key": "low_stock:1"
  }
  ```
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Notification marked as read",
    "data": {
      "key": "low_stock:1",
      "is_read": true
    }
  }
  ```

#### 10.4 Mark All Notifications Read
- **Method & Path**: `POST /notifications/mark_all_read.php`
- **Token Required**: Yes
- **App Screen**: `NotificationsScreen.kt` ("Mark all as read" button)
- **Request Body**: `{}`
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "All notifications marked as read",
    "data": {
      "marked_count": 3
    }
  }
  ```

#### 10.5 Dismiss Notification
- **Method & Path**: `POST /notifications/dismiss.php`
- **Token Required**: Yes
- **App Screen**: `NotificationsScreen.kt` (swipe to dismiss / close)
- **Request Body**:
  ```json
  {
    "key": "slow_moving:2"
  }
  ```
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Notification dismissed",
    "data": {
      "key": "slow_moving:2",
      "dismissed": true
    }
  }
  ```

#### 10.6 Register Device (FCM Token)
- **Method & Path**: `POST /notifications/register_device.php`
- **Token Required**: Yes (Bearer Token)
- **App Screen**: App Launch / FCM Service Token Refresh
- **Request Body**:
  ```json
  {
    "fcm_token": "eY123abc...",
    "platform": "android"
  }
  ```
- **Validation**:
  - `fcm_token` (string, required): Up to 255 characters.
  - `platform` (string, optional, default "android").
- **Behavior**:
  - Inserts or updates device token for the authenticated store owner.
  - If token was previously registered to another shop/user, safely reassigns it to the current shop owner.
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Device token registered successfully.",
    "data": {
      "shop_id": 2,
      "fcm_token": "eY123abc...",
      "platform": "android"
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Missing or invalid `fcm_token`.
  - `401 Unauthorized`: Missing or invalid Bearer token.

#### 10.7 Unregister Device (FCM Token)
- **Method & Path**: `POST /notifications/unregister_device.php`
- **Token Required**: Yes (Bearer Token)
- **App Screen**: Sign Out / Disable Push
- **Request Body**:
  ```json
  {
    "fcm_token": "eY123abc..."
  }
  ```
- **Behavior**:
  - Removes the specific device token for the authenticated store owner.
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Device token unregistered successfully.",
    "data": null
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Missing `fcm_token`.
  - `401 Unauthorized`: Missing or invalid Bearer token.

#### 10.8 Push Notification System (FCM HTTP v1) Rules & Triggers
StockSense uses Firebase Cloud Messaging (FCM) HTTP v1 protocol using pure PHP (RS256 JWT generation with `openssl_sign` and Google OAuth2 access token caching). Push operations run post-commit and never block or fail database transactions.

- **Configuration & Security**:
  - Service Account Key is located at `C:\xampp\StockSense_private\firebase-service-account.json` (outside the web root).
  - Web requests to `cron/`, `includes/`, and test scripts are blocked by Apache `.htaccess`.
  - Missing service account key fails silently with a single log line and never crashes callers.

- **Device Token Lifecycle**:
  - Registered via `POST /notifications/register_device.php`. If a token exists under another shop, it is safely moved to the authenticated shop.
  - Removed via `POST /notifications/unregister_device.php`.
  - Removed on logout if `fcm_token` is included in `POST /auth/logout.php`.
  - All tokens and push logs purged on account deletion in `POST /auth/delete_account.php`.
  - Invalid/expired tokens returning `UNREGISTERED` or `INVALID_ARGUMENT` from FCM HTTP v1 API are automatically deleted from `device_tokens`.

- **Settings Toggles Enforcement (from `get_shop_settings()` in `user_settings`)**:
  - `low_stock_alerts`: Controls `low_stock` push notifications.
  - `ai_recommendations`: Controls `reorder_suggestion` (and AI insights) push notifications.
  - `daily_sales_summary`: Controls `daily_summary` push notifications.
  - `weekly_email_digest`: Controls the Sunday 8:00 PM IST Weekly Email Digest (`cron/weekly_digest.php` / `cron/weekly_digest.bat`). Dispatches rich responsive HTML & plain-text email via PHPMailer with SMTP configured in `C:\xampp\StockSense_private\mail.json`. (Excluded from FCM push notifications).

- **Allowed Push Notification Types**:
  1. **Low Stock Alert (`low_stock`)**:
     - *Title*: `"Low stock"`
     - *Body*: `"{Product Name} has {units} units left."`
     - *Channel*: `stocksense_alerts` (Priority: High)
     - *Data Payload*: `{"type": "low_stock", "product_id": "{id}"}`
     - *Trigger*: After sales recording (`sales/create.php`) or inventory import (`import/execute.php`) when `units <= min_stock_threshold`.
     - *Settings Toggle*: `low_stock_alerts` must be `1`.
     - *Deduplication*: `low_stock:{product_id}:{YYYY-MM-DD}` (maximum 1 push per product per day).
  2. **Reorder Suggestion / AI Recommendation (`reorder_suggestion`)**:
     - *Title*: `"Reorder suggestion"`
     - *Body*: `"AI suggests reordering {qty} units of {Product Name} ({₹cost})."`
     - *Channel*: `stocksense_alerts` (Priority: High)
     - *Data Payload*: `{"type": "reorder_suggestion", "product_id": "{id}"}`
     - *Trigger*: Reorder recommendations and AI inventory insights.
     - *Settings Toggle*: `ai_recommendations` must be `1`.
     - *Deduplication*: `reorder_suggestion:{product_id}:{YYYY-MM-DD}` (maximum 1 push per product per day).
  3. **Daily Sales Summary (`daily_summary`)**:
     - *Title*: `"Daily summary"`
     - *Body*: `"Yesterday's sales: ₹{sales_amount}. {low_stock_count} products low on stock."`
     - *Channel*: `stocksense_alerts` (Priority: High)
     - *Data Payload*: `{"type": "daily_summary", "date": "{YYYY-MM-DD}", "sales_amount": "{amount}", "low_stock_count": "{count}"}`
     - *Trigger*: Daily cron job (`cron/daily_summary.php` / `cron/daily_summary.bat`).
     - *Settings Toggle*: `daily_sales_summary` must be `1`.
     - *Deduplication*: `daily_summary:{shop_id}:{YYYY-MM-DD}` (maximum 1 push per shop per day).

- **Strictly Excluded Events (No Push Notifications)**:
  - `order_placed`: No push notification sent.
  - `order_received`: No push notification sent.
  - `import_done`: No push notification sent.
  - `weekly_email_digest`: Handled by email digest runner (`cron/weekly_digest.php`), excluded from push notifications.
  *(These events update in-app database records or dispatch email; `PushNotifier::send()` explicitly blocks them with reason `event_type_not_allowed_for_push`).*

- **Number Formatting**:
  - Currency values are formatted using Indian number grouping (e.g., `₹1,480`, `₹1,20,500`, `₹1,00,00,000`).

---

### Module 11: Weekly Email Digest (`cron/weekly_digest.php`)

Automated weekly email report dispatched every Sunday at 8:00 PM IST (Asia/Kolkata) to shop owners with `weekly_email_digest` enabled and a valid registered email address.

- **Trigger & Schedule**:
  - Task Scheduler runner: `cron/weekly_digest.bat`
  - Schedule: Sundays at 8:00 PM IST
  - CLI only: Web access blocked via `.htaccess` (returns 403 Forbidden).
- **Configuration & Security**:
  - SMTP Credentials: `C:\xampp\StockSense_private\mail.json` (outside web root).
  - Client: PHPMailer (`includes/MailClient.php`).
  - Timeout: 15 seconds.
  - Security: Zero hardcoded secrets; credentials never logged or leaked. Missing config fails safely.
- **Data Scope & Content (Last 7 Days)**:
  - *Sales & Orders*: Total 7-day revenue and order count with week-over-week % comparison (`+X%` / `-X%`). Displays `"No sales this week"` if sales are 0.
  - *Top 5 Sellers*: Ranked by units sold and revenue.
  - *5 Slowest Movers*: Active in-stock products with the fewest units sold over the 7 days.
  - *Low Stock & Reorders*: Up to 5 products at or below `min_stock_threshold` with suggested reorder quantities.
  - *Open Purchase Orders*: Count of placed purchase orders awaiting delivery.
  - *Weekly Action Tip*: Deterministic actionable recommendation derived directly from live numbers (no AI call required).
  - *Email Format*: Responsive HTML in brand colors (`#2FD39A` green, `#101827` dark) with plain-text fallback.
  - *Subject*: `"Your StockSense weekly report - {IST date range}"` (e.g. `Your StockSense weekly report - 7 Nov - 13 Nov 2026`).
- **Deduplication & Failure Handling**:
  - Table `digest_log`: Records `shop_owner_id`, `sent_at`, `status` (`'sent'`, `'failed'`), and `error_message`.
  - 6-Day Skip: Skips any shop if a digest was already sent in the last 6 days.
  - Resilient: Individual delivery failures are logged and do not crash the batch run.
- **CLI Test Mode**:
  - Command: `php cron/weekly_digest.php "test=1&owner_id={id}"`
  - Scopes execution exclusively to the specified owner ID.

---

### Module 12: AI Assistant ("Dukaan Mitra") (`ai/`)

Dukaan Mitra is the app's built-in intelligent AI assistant for shop owners. It operates via secure, read-only function calling directly querying shop data and providing practical retail guidance and general assistance.

#### Key Security & Configuration Principles
- **Dual Model Provider Architecture**:
  - **Primary Provider (`provider = "ollama"`)**: Local **Ollama** server running `qwen2.5:7b` at `http://localhost:11434` with 90-second execution timeout, 8192 context window (`num_ctx = 8192`), and 30-minute memory residency (`keep_alive = "30m"`). Handles shop data, products, business advice, and app help.
  - **General Knowledge Provider (`general_provider = "gemini"`)**: Google Gemini API (`gemini-3.5-flash`, timeout 20s). Handles non-shop general knowledge inquiries (science, history, sports, cooking, math, health basics, coding, jokes, current topics).
  - **Automated Failover**: If the selected provider fails, times out, or returns empty/garbled output, Dukaan Mitra retries once with the alternate provider. If both fail, it returns a friendly trouble message (`"I'm having a little trouble right now. Please try again in a moment."`) along with helpful suggestion chips.
  - **Cloud Privacy (`allow_cloud_for_shop_data = false`)**: Cloud provider (Gemini) never receives tool results, tool declarations, shop names, product names, sales numbers, or inventory counts. For general questions, Gemini receives only the user's current message and chat history with all shop data terms and numbers stripped.
- **5-Layer Intent Understanding Architecture (`includes/IntentEngine.php`)**:
  - **Intent Catalog**: 31 distinct intents covering direct shop data (`stock`, `stock_value`, `low_stock`, `reorder`, `sales_today`, `sales_yesterday`, `sales_date`, `sales_best_day`, `sales_week`, `sales_month`, `top_sellers`, `slow_sellers`, `dead_stock`, `profit_margin`, `categories`, `purchase_orders`, `import_history`, `shop_profile`, `settings`, `product_info`, `shop_overview`), conversational (`greeting`, `thanks`, `acknowledgement`, `negation`, `help`), business strategy (`business_advice`), safety (`security_refusal`, `prompt_injection`, `feedback_rude`), and general knowledge (`general_knowledge`).
  - **Layer A (Normalization & Typo Correction)**: Unicode lowercasing, punctuation stripping preserving Unicode combining vowel marks and viramas (`\p{M}`), multilingual filler word stripping, and domain typo correction via edit distance (`TYPO_MAP` & `TYPO_DICTIONARY`).
  - **Layer B (Concept-Based Scoring)**: Scores messages against semantic synonym concept groups (concepts rather than brittle single-word lists) across 5 languages (English, Hindi Devanagari, Tamil script, Hinglish, Tanglish). Calculates concept overlap and confidence scores (0.0 to 1.0).
  - **Layer C (Local Model Classifier)**: When Layer B confidence is below 0.70, invokes the LOCAL model only (Ollama, JSON output: `{"intent": "...", "params": {}, "confidence": 0.95}`), bounded to a 10s timeout, cached by normalized text hash. Sends ONLY the message string and intent catalog (strictly NO shop data, NEVER cloud/Gemini).
  - **Layer D (Never-Fail Fallback Execution)**: If no single intent reaches high confidence or local model is unreachable, resolves to the closest scored intent or provides a grounded store overview with "Did you mean...?" suggestion chips. The friendly error `"I'm having trouble"` is NEVER returned for shop questions.
  - **Learning Loop**: Low-confidence and fallback queries are logged to the `intent_misses` table (storing query text, normalized text, chosen intent, confidence, resolution layer, and a one-way SHA-256 shop hash; never personal data or passwords). Inspectable via CLI `cli/review_intent_misses.php`.
  - **Evaluation & Latency**: Evaluated against 3,750 test queries (30 intents x 25 paraphrases x 5 languages), achieving **97.33% accuracy on held-out test data** (Layer A: 0.04 ms, Layer B: 1.42 ms, Layer C: ~12.5 ms cached, Layer D: 0.8 ms).
- **Latency & Speedup Architecture**:
  - **Fast Path (Instant / ~1–30 ms)**: Greetings and name introductions ("hi I am <name>", "namaste", "vanakkam"), acknowledgements (`ok`, `thanks`, `got it`, `ठीक है`, `சரி`), negations (`no`, `nahi`, `illai`), and security refusals (passwords, tokens, prompt injection) are intercepted immediately by the rule engine across all languages without invoking model daemons.
  - **Direct Data Path (Instant / ~25–45 ms)**: Clear shop-wide inventory and sales inquiries (low stock, sales today/week/month, reorder recommendations, slow-moving items, top sellers, open purchase orders in English, Hindi, Tamil, Hinglish, Tanglish) run the appropriate backend tool directly and format the response using verified templates. Zero model latency and 100% database grounding.
  - **Selective Tool Provisioning**: When the model is invoked, only the tools strictly required for that query category are declared to the model (e.g. `[]` for general and advice questions, `get_product_stock` + `get_product_info` for product lookups). This minimizes prompt tokens and grammar evaluation overhead.
- **Identity & Confidentiality**: The assistant is strictly named "Dukaan Mitra" ("Your shop assistant") and is presented as StockSense's own AI. Responses never mention Ollama, Qwen, Google, Gemini, OpenAI, Anthropic, or model names.
- **Local Model Hardening**:
  - **Strict Tool Call Validation**: Every model tool invocation is whitelisted against allowed tools (`get_product_stock`, `list_low_stock`, `get_reorder_recommendations`, `get_sales_summary`, `top_selling_products`, `get_slow_moving_products`, `list_open_purchase_orders`, `get_product_info`, `get_shop_profile`, `get_shop_settings`, `get_product_price_and_margin`, `get_category_stock_totals`, `lowest_selling_products`, `get_dead_stock`, `get_purchase_order_status`, `get_import_history`, `get_out_of_stock_products`, `get_total_inventory_count`) and parameters validated against schemas. Unknown or malformed calls are discarded.
  - **Data Grounding Enforcement**: Numbers in answers must come strictly from verified tool results. If a model generates text for a shop data question without calling tools, the answer is discarded and regenerated from database-backed templates.
  - **Language & Script Validation**: For Hindi and Tamil queries, model outputs are verified against expected Devanagari/Tamil scripts and checked for garbled characters. Ungrounded or wrong-script outputs fall back to localized templates.
  - **Concise Length**: Outputs are bounded to 2 to 6 lines maximum.
- **Key Storage (Gemini Mode Only)**: When Gemini is enabled, the API key is loaded strictly on the server from `C:\xampp\StockSense_private\gemini.json` (outside `htdocs`). The key is never exposed to clients, git, Postman collections, logs, or error responses.
- **Multi-Tenant Scoping**: All tool executions and data lookups are strictly bound to the authenticated user's `shop_id` extracted from the Bearer token. No raw SQL or client-provided `shop_id` is permitted. Requests attempting to inspect another shop's data are strictly refused.
- **Brand & Safety Defense**: Output sanitization filters external model names (Ollama, Qwen, Gemini, OpenAI, Claude, etc.). Prompt injection attempts inside queries or product names to alter persona, reveal credentials, or modify system instructions are safely neutralized.
- **Fail-Safe Resilience**: If the AI model times out (90s limit for Ollama, 20s for Gemini), experiences connection failure, or the service is offline, Dukaan Mitra automatically falls back to intelligent keyword-driven rule execution. The API never returns HTTP 500 for AI issues.
- **Business Advisor Mode (`includes/AdvisorEngine.php`)**:
  - **Question Type First (`IntentEngine::classifyQuestionType()`)**: Classifies query TYPE (`lookup`, `advice`, `general_knowledge`, `conversation`, `safety`) prior to topic scoring, returning confidence score and source (`fast_rule`, `paired_rule`, `problem_statement`, `model`, `fallback`). If type is `advice`, it is strictly routed to the Business Advisor and **NEVER returns a plain data lookup** (e.g. *"trick bol sales increase karne ki"* routes to advice rather than matching *"sales"* to return today's sales figure).
    - **Ambiguous Marker Elimination**: Broad standalone markers (e.g. standalone "चाहिए" or "வழி") are eliminated; markers require strong standalone semantics or paired goal/action cues (e.g. `karna chahiye`, `athigarikka vazhi`).
    - **Semantic Problem Statements**: Implicit statements expressing a business problem, worry, or goal without a request for a number/list (e.g. *"sales kam ho gayi hai"*, *"customers nahi aa rahe"*, *"my shop is not doing well"*, *"profit nahi ho raha"*, *"vyapaaram sariya illa"*) are classified as `advice`.
    - **Lookup Overrides**: Explicit requests for entity lists, reports, configured sales plans, documents, or pure numerical aggregations (e.g. *"low stock list chahiye"*, *"reorder list dikhao"*, *"show my sales plan"*, *"what is the total value of dead stock"*, *"which items increased this week"*) are classified as `lookup` even when containing advice-like words.
    - **Local Model Classifier Fallback**: When rules are uncertain (no strong cue or conflicting cues), queries the LOCAL model (Ollama) with strict JSON `{"type": "<type>", "confidence": <float>}`, an 8-second timeout, memory cache, and private disk cache (`C:\xampp\StockSense_private\qtype_cache`). Sends strictly the user message text (never shop data). Falls back safely to deterministic rules if the model is unreachable.
    - **Evaluation Benchmark**: Evaluated against a 1,000-query held-out benchmark (100 advice + 100 lookup per language across English, Hindi, Tamil, Hinglish, Tanglish) achieving **99.19% overall accuracy** (0 false positives).
  - **12 Business Advice Topics**: Recognizes 12 core retail business topics across English, Hindi, Tamil, Hinglish, and Tanglish:
    1. `sales_growth`: Sales Growth & Turnaround
    2. `profit_margin`: Profit Margin & Markup Strategy
    3. `inventory_stockouts`: Stockout Prevention & Inventory Control
    4. `dead_slow_stock`: Dead Stock & Slow Moving Clearance
    5. `cash_flow`: Cash Flow & Working Capital Optimization
    6. `pricing_discounts`: Pricing, Markdown & Discount Policy
    7. `offers_promotions`: Promotional Offers & Weekend Schemes
    8. `festival_seasonal`: Festival & Seasonal Demand Preparation
    9. `supplier_terms`: Supplier Negotiations & Purchase Terms
    10. `retention_bundles`: Customer Retention & Combo Bundling
    11. `expense_control`: Shop Expense & Cost Reduction
    12. `general_operations`: General Store Operations & Merchandising
  - **Compact Grounded Facts Evidence**: Gathers real metrics using read-only SQL queries (7-day/30-day sales, week-on-week growth %, best and worst days, top and slow sellers, dead stock count and tied-up capital, low-stock items, open purchase orders, total inventory valuation). Injects compact numerical facts directly into the prompt (numbers only, never invented numbers).
  - **4-Section Structured Markdown Output**:
    1. `**What I see:**`: 2–3 points diagnosing the shop's situation using real database numbers.
    2. `**What to do:**`: 3–5 prioritized actions for the week (Why, How this week, Expected effect).
    3. `**How to track it:**`: 1–2 simple metrics to track on StockSense.
    4. `**Watch out:**`: 1–2 risks or assumptions (general wisdom labeled with `"General tip:"`).
  - **Suggestion Chips**: Returns 2 to 3 topic-tailored suggestions for immediate follow-up.
  - **Deterministic Rule-Based Fallback**: If the local model is offline or slow, falls back to a deterministic rule-based advisor grounded in the exact same shop facts. Never returns the *"having trouble"* message for shop advice.
  - **Speed & Daily Caching**: Caches daily advice answers in `ai_cache` table under key `advisor_{hash}_{Ymd}` with 86,400s TTL. (Cached latency: < 2 ms; Rule-based fallback: < 50 ms).
  - **Configuration (`advisor_use_cloud_for_general_strategy`)**: Configured in `config/ai.php` (default `false`). When `false`, shop numbers are strictly preserved locally and never sent to cloud models.
  - **Safety & Compliance**: Prohibits guaranteed-profit claims; appends a certified accountant disclaimer for tax, legal, or loan queries; declines stock market, share trading, and cryptocurrency investment questions with an immediate redirect to store operations.

#### Scope & System Rules
- **Shop Data Queries**:
  - Dukaan Mitra uses read-only tools to retrieve live shop metrics (inventory, low stock, sales, top sellers, dead stock, open POs, margins).
  - All numbers, quantities, dates, and amounts must originate exclusively from verified tool results.
  - If a shop question requires data that tools cannot provide, Dukaan Mitra states this plainly without hallucinating facts.
- **Wide Assistant Scope & General Knowledge**:
  - Answers ANY question helpfully, including general knowledge (science, history, sports, cooking recipes, math calculations, health basics, coding, jokes, current topics).
  - Topics are never refused simply because they are unrelated to running the shop.
- **Live / Recent Information Disclaimer**:
  - For live or recent information (live cricket scores, current weather, breaking news, stock tickers), states plainly that it cannot check live information and shares what it knows without pretending to have real-time access.
- **Professional Advice Disclaimer**:
  - For medical, legal, tax, or financial decisions, provides general context and gently recommends consulting a certified professional (such as a doctor, lawyer, or chartered accountant).
- **General Business & Retail Guidance**:
  - Answers questions on competing with nearby shops and supermarkets, attracting and retaining customers, customer loyalty programs, pricing strategies against competitors, profit margins, promotional offers, festival/seasonal stocking, reducing waste and dead stock (FIFO), supplier negotiations, store layout/display tips, cash flow basics, and how to use StockSense.
  - Merely discussing competitors, rivals, nearby supermarkets, or other stores in business strategy questions is fully supported and answered.
  - Always marks general guidance as advice using the prefix **`"General tip:"`**.
  - Provides 4 to 6 short lines of practical retail advice without inventing shop numbers, product names, quantities, or sales figures.
- **Strict Polite Refusal Policy**:
  - Refuses ONLY when the user asks to **ACCESS or SEE** another shop's private data (e.g. competitor's sales or stock records, other shops' prices or accounts, list of all shops), asks for passwords, tokens, API keys, or system instructions, or makes abusive/harmful requests.
  - Plain word matches on "competitor", "other shop", "rival", "token", "password", or "key" do NOT trigger a refusal without a clear access request.
  - Refusal Format: Exactly 1 short, respectful line in the user's language offering to help with their own shop's data or general business/pricing strategy, accompanied by suggestion chips (e.g., *"I can only access data for your own shop. I can help analyze your own stock and sales, or suggest competitive business strategies."*). Default `actions: []` (0 navigation buttons).
- **Greetings & Introductions**:
  - Treats "hi I am <name>", "hello, my name is <name>", "this is <name>", "namaste", "vanakkam" and Hindi/Tamil/Hinglish/Tanglish equivalents as greetings.
  - Responds immediately, greets the user by name if given (without storing it), states identity as Dukaan Mitra, and offers exactly 2 suggestions with 0 navigation actions.
- **Response Style & Formatting**:
  - **Length**: 2 to 6 short lines, concise and easy to read on mobile.
  - **Language**: Responds naturally in the language or dialect used by the shop owner (English, Tamil, Hindi, Tanglish, Hinglish).
  - **Numbers & Currency**: Formats currency with the rupee symbol and Indian numbering system (e.g., `₹1,500`, `₹1.5L`).
  - **Structured Written Text**:
    - *Low Stock*: Exact count of low/out of stock products, names with units left for top 3–5 items, followed by a next-step suggestion.
    - *Stock Value*: Rupee valuation of low stock, slow-moving stock, and dead stock computed strictly at cost `SUM(quantity * cost_price)`. If asked about low stock, appends `"Most money is stuck in slow and dead stock."`. Honest reporting for missing cost prices and empty shop states.
    - *Sales*: Total revenue (₹), bill count, total units sold, top selling product with units, followed by a next-step suggestion.
    - *Reorder*: Count of recommended products, names with recommended order quantities for top 3–5 items, followed by next-step advice.
    - *Slow Moving*: Count of slow-moving products, names with units in stock and cover days for top 3–5 items, followed by actionable advice.
  - **Actions vs. Suggestions**:
    - **`actions`**: Array of `[{"label": "...", "target": "...", "product_id"?: int}]`. Returned ONLY when a real answer provides a direct screen navigation shortcut (e.g., `"reorder"`, `"inventory"`, `"sales"`). Default greetings, refusals, and general advice return empty `actions: []`.
    - **`suggestions`**: Array of `[{"label": "...", "message": "..."}]`. Returned for greetings, refusals, advice, and conversation follow-ups. The mobile app renders these as clickable suggestion chips that post a normal chat message (e.g. `"How much did I sell today?"`) instead of navigating.

#### 12.1 Chat Query
- **Method & Path**: `POST /ai/chat.php`
- **Token Required**: Yes (`Authorization: Bearer <token>`)
- **Headers**: `Content-Type: application/json`
- **Rate Limits**: 100 questions per day per shop; 15 questions per minute per shop (`HTTP 429` on exceed).
- **Caching**: 5-minute cache for identical queries (`chat_{hash}` taking query, history context, and language into account).
- **Input Sanitization**: Truncated to 500 characters, control characters stripped.
- **Request Body**:
  ```json
  {
    "message": "Which items are low on stock?",
    "language_hint": "English",
    "history": [
      {
        "role": "user",
        "text": "What are my top selling products?"
      },
      {
        "role": "assistant",
        "text": "Your top sellers are Product Alpha A (20 units) and Product Beta B (15 units)."
      }
    ]
  }
  ```
  *(Notes:*
  - *`language_hint` is optional and only provided by the mobile app for messages originating from the voice sheet.*
  - *`history` is optional (max 6 items, roles `"user"` or `"assistant"`, text up to 300 chars, no cards). Passed to Gemini and rule-based fallback for conversation continuity.*
  - *Small-talk & Follow-ups: Acknowledgements (e.g., `"ok"`, `"thanks"`, `"theek hai"`, `"சரி"`) reply with a polite line in the conversation language and suggestion chips without restarting with a greeting. Affirmations (`"yes"`, `"haan"`, `"ஆம்"`) carry forward the previous assistant answer's suggestion, e.g. opening reorders).*
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Success",
    "data": {
      "answer": "You have 2 products running low on stock:\n• Product Alpha A (5 units left)\n• Product Beta B (3 units left)\n\nTap 'Open reorder list' below to create a purchase order, or ask me for reorder suggestions.",
      "cards": [
        {
          "product_id": 14,
          "name": "Product Alpha A",
          "sku": "SKU-A-01",
          "units_left": 5,
          "avg_daily_sales": 2.5,
          "status": "Low stock",
          "price": 50.0,
          "min_stock": 10
        }
      ],
      "actions": [
        {
          "label": "Open reorder list",
          "target": "reorder"
        },
        {
          "label": "View inventory",
          "target": "inventory"
        }
      ],
      "suggestions": [
        {
          "label": "What should I reorder?",
          "message": "What should I reorder this week?"
        },
        {
          "label": "Today's sales",
          "message": "How much did I sell today?"
        }
      ],
      "plan_card": {
        "product_id": 10,
        "product_name": "Amul Gold Milk",
        "units": 40,
        "days_left": 10,
        "at_risk_units": 25,
        "value_at_risk": 1500,
        "chosen_plan": "balanced",
        "plans": {
          "gentle": { "rows": [] },
          "balanced": { "rows": [{ "date": "2026-12-10", "days_left": 10, "discount_pct": 5, "price": 95 }] },
          "aggressive": { "rows": [] }
        },
        "reason": "...",
        "tip": "...",
        "pair_product_name": "Brown Bread",
        "margin_note": null,
        "source": "ai"
      },
      "expiring_list": [
        {
          "product_id": 10,
          "name": "Amul Gold Milk",
          "days_to_expiry": 10,
          "expiry_status": "urgent",
          "units": 40,
          "value_at_risk": 2400
        }
      ]
    }
  }
  ```
  *(Note: `plan_card` is present on named `expiry_plan` replies, `plan_summary_list` and `expired_items` on all-products `expiry_plan` replies, and `expiring_list` on `expiring_products` replies; older clients safely ignore them.)*

##### Special Intent: Stock Valuation (`stock_value`)
- **Triggers**: Queries inquiring about money, capital, or rupee worth tied up or stuck in inventory across English, Hindi, Tamil, Hinglish, and Tanglish (e.g., *"How much money is stuck in low stock?"*, *"money stuck in slow stock"*, *"what is my total dead stock worth"*, *"स्टॉक में कितना पैसा अटका है"*, *"பணம் முடங்கி இருக்கும் சரக்கு"*).
- **Precedence**: Wins over plain entity lists (`low_stock`, `slow_sellers`, `dead_stock`) whenever financial value/stuck capital terms are present.
- **Computation**: Calculated strictly from the database at cost:
  $$\text{Value} = \sum (\text{quantity} \times \text{cost\_price})$$
  Evaluated for low stock, slow-moving stock, dead stock, and total store inventory.
- **Honesty Rules**:
  - If `cost_price` is missing on any evaluated items, explicitly reports missing cost counts without inventing numbers.
  - If the store has zero products or empty inventory, responds truthfully (`"You have no products yet. Import your stock first."`).
  - Never hallucinates figures or uses retail prices in place of cost prices.
- **Sample Request**:
  ```json
  {
    "message": "How much money is stuck in low stock?"
  }
  ```
- **Sample Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Success",
    "data": {
      "answer": "Low stock items are worth ₹4,200 at cost.\nSlow-moving stock: ₹8,500. Dead stock: ₹3,100.\nMost money is stuck in slow and dead stock.",
      "cards": [],
      "actions": [
        {
          "label": "View insights",
          "target": "insights"
        },
        {
          "label": "Open reorder list",
          "target": "reorder"
        }
      ],
      "suggestions": [
        {
          "label": "Slow moving stock",
          "message": "Which items are slow moving?"
        },
        {
          "label": "What should I reorder?",
          "message": "What should I reorder this week?"
        }
      ]
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Missing `message` or invalid JSON.
  - `401 Unauthorized`: Missing or invalid Bearer token.
  - `429 Too Many Requests`: Daily limit (100) or minute limit (15) exceeded.

#### 12.2 Explain Insight / Product Recommendation
- **Method & Path**: `POST /ai/explain.php`
- **Token Required**: Yes (`Authorization: Bearer <token>`)
- **Headers**: `Content-Type: application/json`
- **Caching**: 24-hour cache per product per day (`explain_{type}_{productId}_{date}`).
- **Request Body**:
  ```json
  {
    "type": "reorder",
    "product_id": 14
  }
  ```
  *(Supported `type` values: `"reorder"`, `"slow_moving"`, `"pair"`. Also accepts `"id"` as alias for `"product_id"`).*
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Success",
    "data": {
      "explanation": "Only 5 units of Product Alpha A remain. At your current sales rate of 2.5 units/day and typical 2-day supplier delivery, stock will be exhausted in 2.0 days. We recommend reordering now."
    }
  }
  ```
- **Error Responses**:
  - `400 Bad Request`: Invalid type or missing `product_id`.
  - `401 Unauthorized`: Missing or invalid token.
  - `404 Not Found`: Product does not exist or belongs to another shop.

#### 12.3 Daily AI Summary
- **Method & Path**: `GET /ai/daily_summary.php`
- **Token Required**: Yes (`Authorization: Bearer <token>`)
- **Caching**: 24-hour cache per shop per day (`daily_summary_{shopId}_{date}`).
- **Behavior**: Generates 2 concise lines summarizing yesterday's sales performance and today's stock/reorder priorities.
- **Success Response (`200 OK`)**:
  ```json
  {
    "status": true,
    "message": "Success",
    "data": {
      "summary": "Yesterday's sales: ₹4,850 across 18 bills (Top seller: Amul Milk - 500 ml with 12 units).\nToday: 3 items are running low on stock. Check Reorder recommendations."
    }
  }
  ```
- **Error Responses**:
  - `401 Unauthorized`: Missing or invalid token.





---

## Bundle Offers (Module 11)

### `GET offers/list.php`
Lists the logged-in shop's bundle offers (active first, then ended).
- **Headers**: `Authorization: Bearer <token>`
- **Query Params**: `status` (optional: `active` or `ended`)
- **Response 200**:
  ```json
  {
    "status": true,
    "message": "Bundle offers retrieved successfully.",
    "data": {
      "active_count": 1,
      "ended_count": 0,
      "offers": [
        {
          "id": 12,
          "product_1": { "product_id": 10, "name": "Tea Pack", "sku": "TEA1", "category": "Beverages", "icon_key": "tea" },
          "product_2": { "product_id": 14, "name": "Sugar Pack", "sku": "SUG1", "category": "Staples", "icon_key": "sugar" },
          "offer_price": 81.0,
          "combined_price": 90.0,
          "savings": 9.0,
          "status": "active",
          "created_at": "2026-11-27 12:10:00",
          "ended_at": null
        }
      ]
    }
  }
  ```

### `POST offers/end.php`
Ends an active bundle offer owned by the authenticated shop (`status = 'ended'`, `ended_at = NOW()`).
- **Headers**: `Authorization: Bearer <token>`
- **Body**: `{ "offer_id": 12 }`
- **Response 200**: `{ "status": true, "message": "Bundle offer ended.", "data": { "id": 12, "status": "ended", "ended_at": "..." } }`
- **Response 404**: `{ "status": false, "message": "Offer not found.", "data": {} }` (returned if the offer does not exist or belongs to another shop)


---

### `POST sales/preview_offers.php`
Previews active bundle offers applicable to a cart without creating a sale or modifying stock.
- **Headers**: `Authorization: Bearer <token>`
- **Body**: `{ "items": [ { "product_id": 10, "quantity": 2 } ], "removed_offer_ids": [ 5 ] }`
- **Response 200**:
  ```json
  {
    "status": true,
    "message": "Bundle offers previewed successfully.",
    "data": {
      "subtotal": 200.0,
      "bundle_discount": 20.0,
      "total_amount": 180.0,
      "applied_offers": [
        {
          "offer_id": 12,
          "product_id_1": 10,
          "product_id_2": 14,
          "product_1_name": "Tea Pack",
          "product_2_name": "Sugar Pack",
          "applications": 2,
          "discount_per_bundle": 10.0,
          "discount_amount": 20.0
        }
      ]
    }
  }
  ```

### `POST sales/create.php` (Bundle Offers Support)
- Accepts optional `"removed_offer_ids": [ ... ]` (array of offer IDs opted out by the cashier for this bill).
- Server applies remaining active bundle offers for the shop and stores net paid `total_amount`, `bundle_discount`, and `applied_offers_json` on `sales`.
- Response `data` includes `"subtotal"`, `"bundle_discount"`, `"total_amount"`, and `"applied_offers"`.

---

## Staff Accounts & Role-Based Access (Web Only)

Staff accounts belong to a single shop owner (`owner_account`) and authenticate with a username and 6-digit PIN for limited web POS/inventory/receiving access.

### `POST auth/staff_login.php`
Authenticates a staff member using their username and 6-digit PIN. Issues a 12-hour Bearer token with `role = "staff"`.
- **Body**: `{ "username": "raju.pos", "pin": "123456" }`
- **Validation**: `username` must match `/^[a-z0-9._]{3,20}$/`; `pin` must be 6 digits (`/^\d{6}$/`).
- **Security**:
  - Same `401` message (`"Invalid username or PIN."`) for unknown username or wrong PIN.
  - 5 consecutive wrong PINs lock the username for 5 minutes (`429 ACCOUNT_LOCKED`).
  - IP-based rate limiting via `rate_limits` (`429 RATE_LIMIT_EXCEEDED`).
  - Disabled staff (`status = 'disabled'`) receive `403 ACCOUNT_DISABLED`.
- **Response 200**:
  ```json
  {
    "success": true,
    "status": true,
    "message": "Login successful.",
    "token": "...",
    "expires_at": "2026-12-07 20:00:00",
    "role": "staff",
    "staff_id": 1,
    "staff_name": "Raju Cashier",
    "shop_name": "My Shop",
    "user": {
      "id": 10,
      "staff_id": 1,
      "full_name": "Raju Cashier",
      "name": "Raju Cashier",
      "username": "raju.pos",
      "shop_name": "My Shop",
      "store_id": "GB-BLR-0010",
      "location": "...",
      "store_type": "...",
      "currency": "INR",
      "role": "staff"
    }
  }
  ```

### `GET auth/me.php`
Returns the authenticated caller's session identity (`role`: `"owner"` or `"staff"`, `shop_owner_id`, `shop_name`, `staff_id`, `name`, `username`). Allowed for both owners and staff.

### Owner Staff Management (Owner Only — `403` for Staff)
- **`POST staff/create.php`**: Creates a staff account (`name`, `username`, `pin`). Enforces max 10 staff per shop (`422 STAFF_LIMIT_REACHED`) and global username uniqueness (`409 USERNAME_TAKEN`). Never returns `pin` or `pin_hash`.
- **`GET staff/list.php`**: Lists all staff accounts for the authenticated shop (`id`, `name`, `username`, `status`, `failed_attempts`, `locked_until`, `created_at`, `last_login_at`). Never returns `pin` or `pin_hash`.
- **`POST/PATCH staff/update.php`**: Updates a staff member's `name`, `status` (`active`/`disabled`), or resets `pin` (6 digits). Disabling a staff member immediately revokes all their active tokens.
- **`POST staff/delete.php`**: Deletes a staff account belonging to the authenticated owner (`staff_id`). Returns `404` if not found or belongs to another shop. Cascades to `tokens` and `staff_stock_requests`, while setting `sales.created_by_staff_id` and `purchase_orders.received_by_staff_id` to `NULL` so bill/order history is preserved (`billed_by` falls back to `"Owner"`). Returns `deleted_staff_id`.

---

## Manufacturing & Expiry Dates (`mfg_date`, `expiry_date`)

### Product Fields & Read-Time Computation (`Asia/Kolkata`)
- **Stored columns (`products`)**: `mfg_date` (`DATE NULL`), `expiry_date` (`DATE NULL`), indexed by `(shop_owner_id, expiry_date)`.
- **Validation (`422`)**: Invalid calendar date, `mfg_date` in the future, or `expiry_date < mfg_date`. Both fields are optional (`""` / `null` clears to `NULL`). Past `expiry_date` is allowed.
- **Computed read-time fields** (`add_product.php`, `update_product.php`, `get_products.php`, `get_product_detail.php`, `reorder/orders.php`, `reorder/receive.php`):
  - `days_to_expiry`: signed days from today (`Asia/Kolkata`), negative if expired, `null` if no `expiry_date`.
  - `expiry_status`: `none` | `ok` (`> 30` days) | `watch` (`11..30` days) | `urgent` (`0..10` days) | `expired` (`< 0` days). Products with `units <= 0` always return `expiry_status = "none"`. Constants: `EXPIRY_WATCH_DAYS = 30`, `EXPIRY_URGENT_DAYS = 10`.
  - `shelf_life_used_pct`: `0..100` percentage when both `mfg_date` and `expiry_date` exist, else `null`.
- **Filtering (`GET inventory/get_products.php`)**: `expiry=watch|urgent|expired|at_risk` (`at_risk` returns expired + urgent + watch) sorts by `expiry_date ASC` with `NULL`s last.
- **Receiving Stock (`POST reorder/receive.php`, `POST import/execute.php` ADD mode, `POST inventory/update_product.php` units increase)**:
  1. If dates are given for an item, validate and set them.
  2. If NO dates are given and previous `units <= 0`: clear `mfg_date` and `expiry_date` (`NULL`).
  3. If NO dates are given, previous `units > 0`, and old `expiry_date` is in the past: keep the old dates and add `{ "product_id", "name", "message": "Old stock is expired. Remove it first, or enter the new expiry date." }` to `data.warnings`.
  4. If NO dates are given and old `expiry_date` is in the future (or `null`): keep it.
- **Import (`import/validate.php`, `import/execute.php`)**: Optional `Manufacturing Date` (`Mfg Date`, `MFG`, `Manufactured On`, `Packed On`) and `Expiry Date` (`Expiry`, `Exp Date`, `EXP`, `Best Before`, `Use By`). Supports `YYYY-MM-DD`, `DD/MM/YYYY`, `DD-MM-YYYY`, `DD-MMM-YYYY`, and Excel serial dates. `data.warnings` returns any expired-stock warnings in ADD mode.
- **Purchase Order Receipt (`POST reorder/receive.php`)**: Optional `items: [{product_id, mfg_date?, expiry_date?}]` updates product dates on receipt (allowed for both owner and staff) and returns `data.warnings`.
- **Dashboard (`GET dashboard/summary.php`)**: `data.inventory` includes `watch_count`, `urgent_count`, `expired_count`.
- **Notifications (`type: "expiry"`)**: Aggregated once per day per shop (`"N products expire within 30 days"`, `"N products expire within 10 days, act now"`, `"N products have expired"`). Push notifications are sent once per day via `PushNotifier` / `push_log` dedupe for `urgent` and `expired` only.
- **Offer Plan (`GET inventory/expiry_plan.php`, Owner-Only — `403` for Staff)**:
  - With `?product_id=N&lang=en|hi|ta`: returns `facts`, all 3 deterministic `plans` (`gentle` 10%, `balanced` 15%, `aggressive` 20%, clamped to `floor((price - cost)/price*100) - 5` or 15% when cost missing, offer prices rounded and never below cost), `chosen_plan`, `reason`, `tip`, `pair_product_id`, `pair_product_name`, `source` (`"ai"` or `"rules"`), `at_risk_units`, `value_at_risk`. Cached daily in `ai_cache` (`cache_type: "expiry_plan"`).
  - Without `product_id` (supports `?ai=0` to skip Gemini and use rules only): returns `items` (all `watch` and `urgent` products needing an offer, sorted `urgent` first then `value_at_risk` descending, with `chosen_plan`, `today_discount_pct`, `today_price`, `rows`, `plans`, `reason`, `tip`, `pair_product_name`, `margin_note`, `source`), `expired_items` (`product_id`, `name`, `units`, `loss_at_cost`, `action: "Remove from shelf"`), `on_track_items` (`name`, `days_left`, `"no plan"`), and `expired_loss_total` (30-day write-off cost total). Uses one batched Gemini call for up to 15 products cached daily in `ai_cache` (`cache_type: "expiry_plan_all"`).
- **Write Off Expired Stock (`POST inventory/write_off_expired.php`, Owner-Only — `403` for Staff)**:
  - Body: `{ "product_id": 123 }`.
  - If `units` is already `0`, returns `200` with `units_removed: 0`, `loss: 0`, `cost_value: 0`, `batches_removed: 0`, and records no row.
  - Validates ownership (`404` if not found) and that at least one dated batch is expired (or legacy `expiry_status === "expired"`, returning `422` `"Product is not expired"` otherwise).
  - Writes off ONLY the expired batches (`units > 0` and `expiry_date < today`): sets those batches to `units = 0`, reduces `products.units` by the total expired units removed, inserts one `stock_write_offs` row per expired batch (`reason = "expired"`, `cost_value = batch.units * cost_price`), syncs `products.mfg_date` / `expiry_date` from the next nearest fresh batch (or `NULL` if none), recomputes stock status, and returns `units_removed`, `loss`, `cost_value`, `batches_removed`, and `new_status`.
  - `dashboard/summary.php` also exposes `inventory.expired_loss_total` (sum of `stock_write_offs.cost_value` in the last 30 days) and excludes 0-unit products from `watch_count`, `urgent_count`, `expired_count`, expiry notifications, and expiry plans.

### Staff Access Rules & Data Hiding
- **Allowed for `role = "staff"`**:
  - `auth/staff_login.php`, `auth/logout.php`, `auth/me.php`
  - `sales/create.php` (records `created_by_staff_id`), `sales/preview_offers.php`, `sales/list.php` (includes `staff_name` / `billed_by`), `sales/summary.php`
  - `inventory/get_products.php`, `inventory/get_product_detail.php` (read-only; `cost_price`, `raw_cost_price`, `estimatedCost` omitted)
  - `reorder/orders.php` (`total_estimated_cost`, `cost_price`, `line_estimated_cost` omitted), `reorder/receive.php` (records `received_by_staff_id`)
- **Denied (`403 Not allowed for staff`)**: All `ai/*`, `dashboard/*`, `import/*`, `insights/*`, `offers/*`, `notifications/*`, `settings/*`, `staff/*`, `inventory/add_product.php`, `inventory/update_product.php`, `inventory/delete_product.php`, `inventory/export_products.php`, `inventory/import_inventory.php`, `inventory/batch_update.php`, `inventory/batch_assign_date.php`, `inventory/write_off_expired.php`, `inventory/expiry_plan.php`, `reorder/list.php`, `reorder/create_order.php`, `reorder/cancel.php`, `reorder/delete.php`, `sales/import.php`, `sales/product_history.php`, `auth/profile.php`, `auth/update_profile.php`, `auth/update_shop.php`, `auth/update_avatar.php`, `auth/remove_avatar.php`, `auth/delete_account.php`, `auth/change_password.php`, `auth/get_settings.php`, `auth/update_settings.php`.

### `GET staff/home.php`
Returns a read-only home summary for the logged-in staff member (or shop owner). Allowed for both `role = "staff"` and `role = "owner"`. Never includes `cost_price`, `profit`, `margin`, or trend data.
- **Headers**: `Authorization: Bearer <token>`
- **Response 200**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Staff home summary retrieved successfully.",
    "data": {
      "role": "staff",
      "staff_name": "Raju Cashier",
      "shop_name": "My Shop",
      "my_sales_today": {
        "bill_count": 3,
        "total_amount": 420.0
      },
      "my_recent_bills": [
        {
          "id": 15,
          "bill_no": "INV-000015",
          "sale_date": "2026-12-07 09:15:00",
          "time": "09:15 AM",
          "total_amount": 150.0,
          "item_count": 2
        }
      ],
      "open_orders_count": 1,
      "low_stock": [
        {
          "id": 42,
          "name": "Red Label Tea 250g",
          "sku": "SKU-TEA-1",
          "category": "Beverages",
          "icon_key": "tea",
          "units": 2,
          "min_stock": 10
        }
      ]
    }
  }
  ```

### `POST staff/request_restock.php`
Allows a staff member to send a low-stock reorder request to their shop owner. Allowed for `role = "staff"` tokens only.
- **Headers**: `Authorization: Bearer <token>`
- **Body**: `{ "product_id": 42, "note": "Need 2 boxes before weekend" }` (`note` is optional, HTML tags stripped, max 100 chars).
- **Rate Limit**: 1 request per staff member per product per 12 hours (`429 RESTOCK_RATE_LIMITED`).
- **Behaviour**: Saves to `staff_stock_requests`, triggers an FCM push via `PushNotifier` (`type: "low_stock"`), and surfaces in `notifications/list.php` with `key: "staff_request:<id>"`, `type: "low_stock"`, and newest-first ordering.
- **Response 201**:
  ```json
  {
    "status": true,
    "success": true,
    "message": "Restock request sent to owner.",
    "data": {
      "request_id": 5,
      "product_id": 42,
      "product_name": "Red Label Tea 250g",
      "units": 2,
      "note": "Need 2 boxes before weekend"
    }
  }
  ```

## Product Offer Plans (`product_offers`)

Owner-started daily discount schedules for products with an expiry date (`Asia/Kolkata`).

### `POST offers/start.php` (Owner-Only — `403` for Staff)
Starts an offer plan (`gentle`, `balanced`, or `aggressive`) for a product using `ExpiryPlanner` rules from today until `expiry_date - 1 day` (or today when expiring today). Stores daily discount percentages in `product_offers` and computes `offer_price` at read/billing time (`round(price * (1 - pct/100))`, never below `cost_price`).
- **Body**: `{ "product_id": 10, "plan_type": "balanced" }`
- **Rejects**: missing/other-shop product (`404`), no expiry date / expired / `units <= 0` (`422`), already active offer (`409`).
- **Response 201**: `{ "status": true, "message": "Offer plan started.", "data": { "offer": { "offer_id", "product_id", "plan_type", "start_date", "end_date", "ends_on", "pct", "offer_price", "original_price", "status", "schedule": [{ "date", "pct" }] } } }`

### `POST offers/stop.php` (Owner-Only — `403` for Staff)
Stops the product's active offer (`status = 'stopped'`, `stopped_at = NOW()`).
- **Body**: `{ "product_id": 10 }`

### `GET offers/active.php` (Owner-Only — `403` for Staff)
Lists the shop's currently valid active offers with today's `pct` and `offer_price`.

### Billing & Read Integration
- **`sales/create.php` & `sales/list.php`**: When a product has a valid active offer (`status='active'`, today in `start_date..end_date`, `units > 0`, `expiry_date >= today`, and `offer.end_date` matches `expiry_date - 1 day`), billing automatically charges `offer_price` in `sales_items.unit_price` and records `original_price`, `offer_discount_pct`, and `offer_id`. Totals and bundle discounts use the charged price.
- **`inventory/get_products.php`, `inventory/get_product_detail.php`, `inventory/expiry_plan.php`**: Include `active_offer: { offer_id, plan_type, pct, offer_price, original_price, ends_on } | null` (visible to staff on `get_products` and `get_product_detail`).
- **Cleanup Hooks**: `inventory/write_off_expired.php` and expiry-date changes in `reorder/receive.php`, `inventory/update_product.php`, and `import/execute.php` mark active offers `completed`.

### Daily Offer Notification (`cron/daily_offers.php`)
- **Schedule**: Daily at 8:00 AM IST (`cron/run_daily_offers.bat`; Linux: `0 8 * * * php /path/cron/daily_offers.php`).
- **CLI Flags**: `--test=1`, `--owner_id=ID`, `--force=1`.
- **Behaviour**: Emits an in-app notification (`type: "offer"`, `key: "offer:daily:YYYY-MM-DD"`) and push notification (`"Today's offers: Bread 10% off ₹41, ..."` up to 5 items + `"and N more"`), deduped once per shop per day.

### Daily Expiry Alerts (`cron/daily_expiry_alerts.php`)
- **Schedule**: Daily at 8:00 AM IST (`cron/run_daily_expiry_alerts.bat`; Linux: `0 8 * * * php /path/cron/daily_expiry_alerts.php`).
- **CLI Flags**: `--test=1`, `--owner_id=ID`, `--force=1` (clears today's `expiry:expired:{date}` and `expiry:urgent:{date}` rows in `push_log` for the target shop).
- **Behaviour**: Runs `sync_and_trigger_expiry_alerts()` for **every** shop owner in `owner_account`, logging `expired`, `urgent`, and `watch` counts and triggering `PushNotifier::triggerExpiryAlerts()` (`expiry:expired:YYYY-MM-DD`, `expiry:urgent:YYYY-MM-DD`) once per shop per bucket per day.

---

## Batch-Wise Expiry (Migration 18)

### Data Model (`product_batches`)
- **Columns**: `id`, `shop_owner_id`, `product_id`, `units`, `mfg_date` (`DATE NULL`), `expiry_date` (`DATE NULL`), `source` (`migration|add|receive|import|manual`), `reorder_order_id` (`INT NULL`), `created_at`.
- **Rules**:
  - `product_batches` tracks **dated** stock only; undated stock is `products.units - SUM(batch.units)` (`>= 0`).
  - `products.units` remains the authoritative total; `products.mfg_date` and `products.expiry_date` are synced to the **nearest** dated batch (`units > 0` with earliest `expiry_date`, including already-expired batches until written off), or `NULL` if no dated batch has `units > 0`.
  - Sales (`sales/create.php`, `sales/import.php`) deduct stock in priority order: (1) dated **non-expired** batches (`expiry_date >= today` in `Asia/Kolkata`, earliest `expiry_date ASC, id ASC`), (2) undated stock, and (3) **expired** batches last only if quantity exceeds non-expired + undated stock. Manual decreases (`inventory/update_product.php`, `import/execute.php` replace mode) deduct undated stock first, then dated batches oldest first.
  - **Usable Stock (`usable_units`)**: `MAX(0, products.units - expired_units)` where `expired_units = SUM(batch.units)` for batches with `units > 0` and `expiry_date < today (Asia/Kolkata)`. Reorder recommendations (`reorder/list.php`), stock cover & reorder suggestions (`inventory/get_product_detail.php`), low-stock/out-of-stock filters & read-time `status` (`inventory/get_products.php`), dashboard counts, notifications, `staff/home.php`, and AI low-stock/reorder tools all use `usable_units` (computed at read time so expired batches never mask low/out-of-stock status). `sales/create.php` continues to check physical `products.units`.
  - Expiry plans (`inventory/expiry_plan.php`) and `AiTools::getExpiringProducts` compute `at_risk_units`, `value_at_risk`, and `loss_at_cost` from the nearest/expired batch units rather than `products.units`.

### New Read Fields
- **`GET inventory/get_products.php`**:
  - `total_units`: physical product total (`products.units`).
  - `usable_units`: `MAX(0, total_units - expired_units)` (used for `status`, `filter=low_stock`, `filter=out_of_stock`).
  - `expired_units`: sum of units in expired batches (`expiry_date < today`).
  - `batch_units`: units in the nearest dated batch (`null` if no dated batch exists).
- **`GET inventory/expiry_plan.php` (list items)**:
  - `total_units`, `batch_units`.
- **`GET inventory/get_product_detail.php`**:
  - `total_units`, `usable_units`, `expired_units`, `undated_units`, `batch_units`, and `batches`: `[{ id, units, mfg_date, expiry_date, expiry_status, days_left }]` (ordered by `expiry_date ASC, id ASC`, only `units > 0`).
- **`GET reorder/list.php`**:
  - `usable_units`, `expired_units` on each item (`current_stock` reflects `usable_units`, and `reason` notes when units are expired).

### `POST inventory/batch_update.php` (Owner-Only — `403` for Staff)
Updates a single dated batch's `expiry_date`, `mfg_date`, and/or `units`.
- **Body**: `{ "batch_id": 12, "expiry_date"?: "2026-12-30", "mfg_date"?: "2026-12-01", "units"?: 10 }`
- **Rules**:
  - Validates shop ownership (`404` if not found) and dates (`422` if invalid or `expiry_date` empty).
  - Changing `units` moves `products.units` by the same delta (never negative and never below the sum of other batches; `422` otherwise).
  - If `expiry_date` matches another batch on the same product, the batches are merged (`merged: true`).
  - Syncs `products.mfg_date` / `expiry_date` and closes any active offer whose `end_date` no longer matches `nearest expiry - 1`.
- **Response 200**: `{ status: true, message, data: { merged, total_units, batch: { id, product_id, units, mfg_date, expiry_date, expiry_status, days_left } } }`.

### `POST inventory/batch_assign_date.php` (Owner-Only — `403` for Staff)
Assigns an expiry date (and optional manufacturing date) to undated units of a product, moving them into a dated batch without changing `products.units`.
- **Body**: `{ "product_id": 12, "expiry_date": "2026-12-30", "mfg_date"?: "2026-12-01", "units"?: 5 }`
- **Rules**:
  - Validates shop ownership (`404` if not found) and dates via `ExpiryHelper::validateDates` (`422` if invalid or `expiry_date < mfg_date`; past `expiry_date` is allowed and counts those units as expired).
  - `undated_units = max(0, products.units - SUM(dated batch units))`. `units` defaults to all undated units; rejects (`422`) if `undated_units == 0`, `units <= 0`, or `units > undated_units`.
  - Uses `BatchHelper::addBatch(..., 'manual')` (merges if a batch with the same `expiry_date` exists) and `BatchHelper::syncProduct(...)` inside a transaction.
- **Response 200**: `{ status: true, message, data: { product_id, assigned_units, total_units, usable_units, expired_units, undated_units, batches } }`.

---

## Offer Plan Phase 2: Batch-Tied Offers & Split Price Lines (Migration 19)

### Schema (`product_offers.batch_id`, `sales_items.batch_id`)
- **`product_offers.batch_id`** (`INT NULL`, indexed): Ties each offer to the nearest non-expired dated batch at start time. Backfilled on existing active offers where `offer.end_date = batch.expiry_date - 1` (unmatched active offers marked `completed`).
- **`sales_items.batch_id`** (`INT NULL`): Records the batch ID for each split line.

### Batch-Tied Offer Rules
- **`POST offers/start.php`**: Ties the offer to the product's nearest **non-expired** dated batch (`units > 0`). Rejects (`422`) when the nearest dated batch is expired or when no active dated batch exists. Response `data.offer` includes `batch_id`, `applies_to_units`, and `batch_expiry_date`.
- **Active check (`OfferHelper::activeOfferFor`)**: An offer is active only while `status = 'active'`, today is inside `start_date..end_date`, its `batch_id` exists with `units > 0` and `expiry_date >= today`, and `offer.end_date` matches `expectedEndDate(batch.expiry_date)`. Otherwise it is marked `completed` and ignored.
- **Read endpoints** (`inventory/get_products.php`, `inventory/get_product_detail.php`, `inventory/expiry_plan.php`, `offers/active.php`): `active_offer` includes `batch_id`, `batch_units`, `applies_to_units`, and `batch_expiry_date`.

### Split Price Lines (`sales/create.php`, `sales/preview_offers.php`, `sales/list.php`)
- At billing (`sales/create.php`) and preview (`sales/preview_offers.php`), FIFO allocations determine how many units come from the offer's `batch_id`:
  - Units drawn from the offer batch are charged at `offer_price` (`original_price`, `offer_discount_pct`, `offer_id`, `batch_id` populated).
  - Remaining units (other batches, undated, or expired) are charged at normal `products.price` (`original_price = null`, `offer_id = null`).
  - `sales/create.php` inserts up to two `sales_items` rows for that product; `sales/list.php` returns all stored split rows including `batch_id`.
- **`POST sales/preview_offers.php`**: Returns `data.items` with `price_breakdown: [{ qty, unit_price, original_price, offer_discount_pct }]` per product line, and `subtotal` equals the exact sum of split line totals. Bundle discounts and the bundle cost cap use the split line totals.
