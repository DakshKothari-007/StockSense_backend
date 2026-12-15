-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 15, 2026 at 04:29 AM
-- Server version: 10.4.24-MariaDB
-- PHP Version: 8.1.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `stocksense`
--

-- --------------------------------------------------------

--
-- Table structure for table `ai_cache`
--

CREATE TABLE `ai_cache` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_id` int(10) UNSIGNED NOT NULL,
  `cache_key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cache_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'chat',
  `response_json` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_cache`
--

INSERT INTO `ai_cache` (`id`, `shop_id`, `cache_key`, `cache_type`, `response_json`, `created_at`, `expires_at`) VALUES
(31777, 465, 'daily_summary_20261204_b2', 'daily_summary', '{\"summary\":\"Yesterday\'s sales: \\u20b91,885 across 2 bills (Top seller: Modern White Sandwich Bread 400g with 2 units).\\nToday: 4 items are running low on stock. Check Reorder recommendations.\"}', '2026-12-04 09:07:37', '2026-12-04 15:37:15'),
(31791, 465, 'daily_summary_20261205_b4', 'daily_summary', '{\"summary\":\"Yesterday\'s sales: \\u20b91,985 across 4 bills (Top seller: Maggi 2-Minute Masala Noodles 280g with 5 units).\\nToday: 4 items are running low on stock. Check Reorder recommendations.\"}', '2026-12-05 08:20:53', '2026-12-05 15:36:17'),
(31799, 465, 'rate_min_202612050811', 'rate_limit', '1', '2026-12-05 12:41:06', '2026-12-05 12:42:36'),
(31801, 465, 'rate_min_202612050822', 'rate_limit', '2', '2026-12-05 12:52:21', '2026-12-05 12:53:55'),
(31805, 465, 'rate_min_202612050854', 'rate_limit', '1', '2026-12-05 13:24:19', '2026-12-05 13:25:49'),
(31807, 465, 'rate_min_202612050855', 'rate_limit', '1', '2026-12-05 13:25:49', '2026-12-05 13:27:19'),
(31809, 465, 'rate_min_202612050904', 'rate_limit', '2', '2026-12-05 13:34:31', '2026-12-05 13:36:27'),
(31813, 465, 'rate_min_202612050909', 'rate_limit', '1', '2026-12-05 13:39:17', '2026-12-05 13:40:47'),
(31815, 465, 'rate_min_202612050915', 'rate_limit', '4', '2026-12-05 13:45:33', '2026-12-05 13:47:21'),
(31823, 465, 'rate_min_202612050916', 'rate_limit', '1', '2026-12-05 13:46:00', '2026-12-05 13:47:30'),
(31825, 465, 'advisor_55f53d79c33eb17896c733691413c0b0', 'advisor', '{\"answer\":\"**What I see:**\\n- Last 7 days sales recorded ₹19,542.50 across 21 bills (Week-over-week: -2.1%).\\n- Inventory turnover is active with 938 total units in stock.\\n- 4 products are below reorder threshold (0 fully out of stock), risking lost customer sales.\\n\\n**What to do:**\\n1. Clearance Bundling: Pair your 0 dead stock products with fast-moving goods at a 5-10% combo discount to recover ₹0.00 in trapped cash this week.\\n2. FIFO & Pause Restocking: General tip: Follow the FIFO (First-In, First-Out) method and halt new purchase orders for slow-moving categories until shelf stock drops below 10 units.\\n3. Weekend Flash Sale: Display clearance items right at the checkout billing counter with a \'Special Price\' sign to capture impulse buys.\\n\\n**How to track it:**\\n- Track daily turnover and bill count on StockSense\'s Daily Summary screen every evening.\\n- Monitor the Low Stock Alert count on the Home screen to keep out-of-stock items under 2 products.\\n\\n**Watch out:**\\n- General tip: Do not discount fast-moving staples where margins are already narrow; target clearance promotions strictly to stagnant inventory.\\n- Always verify supplier delivery dates before promising promotional bundle availability to customers.\",\"cards\":[],\"actions\":[],\"suggestions\":[{\"label\":\"Show dead stock\",\"message\":\"Which products are dead stock?\"},{\"label\":\"Slow moving items\",\"message\":\"Which products are slow moving?\"},{\"label\":\"Discount advice\",\"message\":\"Should I give a discount on slow moving stock?\"}]}', '2026-12-05 13:47:30', '2026-12-06 13:47:30'),
(31826, 465, 'rate_min_202612050917', 'rate_limit', '2', '2026-12-05 13:47:30', '2026-12-05 13:49:09'),
(31830, 465, 'rate_min_202612050919', 'rate_limit', '4', '2026-12-05 13:49:37', '2026-12-05 13:51:22'),
(31838, 465, 'rate_min_202612050921', 'rate_limit', '1', '2026-12-05 13:51:01', '2026-12-05 13:52:31'),
(31840, 465, 'rate_min_202612050922', 'rate_limit', '1', '2026-12-05 13:52:23', '2026-12-05 13:53:53'),
(31842, 465, 'rate_min_202612050923', 'rate_limit', '1', '2026-12-05 13:53:25', '2026-12-05 13:54:55'),
(31845, 465, 'daily_summary_20261207_b0', 'daily_summary', '{\"summary\":\"Yesterday\'s sales: \\u20b90 across 0 bills.\\nToday: 3 items are running low on stock. Check Reorder recommendations.\"}', '2026-12-07 08:33:10', '2026-12-07 14:29:59'),
(31846, 465, 'explain_reorder_5739_20261207', 'explain', '{\"explanation\":\"Fresh Hybrid Tomatoes 1kg has 9 units on hand with an estimated 11.3 days of stock remaining based on recent sales velocity.\"}', '2026-12-07 09:08:45', '2026-12-08 09:08:45'),
(31849, 465, 'explain_reorder_5736_20261207', 'explain', '{\"explanation\":\"Britannia Good Day Cashew Cookies 200g has 8 units on hand with an estimated 11.4 days of stock remaining based on recent sales velocity.\"}', '2026-12-07 10:33:19', '2026-12-08 10:33:19'),
(31850, 465, 'rate_min_202612070606', 'rate_limit', '2', '2026-12-07 10:36:34', '2026-12-07 10:38:22'),
(31854, 465, 'rate_min_202612070607', 'rate_limit', '1', '2026-12-07 10:37:31', '2026-12-07 10:39:01'),
(31858, 465, 'daily_summary_20261208_b7', 'daily_summary', '{\"summary\":\"Yesterday\'s sales: \\u20b92,199 across 7 bills (Top seller: Aashirvaad Shudh Chakki Atta 5kg with 4 units).\\nToday: 3 items are running low on stock. Check Reorder recommendations.\"}', '2026-12-08 08:16:51', '2026-12-08 15:46:11'),
(31859, 465, 'explain_slow_moving_5740_20261208', 'explain', '{\"explanation\":\"Colin Glass Cleaner Spray 500ml has 24 units in stock with very low sales (0.1 units\\/day), tying up \\u20b92,112 of your capital. At this rate it will take over 240 days to sell out. Consider offering a 10% discount or placing it prominently.\"}', '2026-12-08 08:18:21', '2026-12-09 08:18:21'),
(31864, 465, 'advisor_5fc4f3bd61d9aa9f058fd7fa5822b6e7', 'advisor', '{\"answer\":\"**What I see:**\\n- Last 7 days sales recorded ₹14,239.50 across 22 bills (Week-over-week: -27.4%).\\n- Inventory turnover is active with 901 total units in stock.\\n- 3 products are below reorder threshold (0 fully out of stock), risking lost customer sales.\\n\\n**What to do:**\\n1. Premium Margin Mix: Review high-margin categories (like packaged snacks & confectionery) and position them at eye level to lift your average basket margin by 2-3%.\\n2. Protect Staple Margins: General tip: Never discount high-turnover essential staples (flour, oil, milk); preserve base pricing and apply promotions only to discretionary goods.\\n3. Bulk Supplier Discounts: Negotiate with distributors for an additional 2-3% cash discount on volume orders for your top sellers.\\n\\n**How to track it:**\\n- Track daily turnover and bill count on StockSense\'s Daily Summary screen every evening.\\n- Monitor the Low Stock Alert count on the Home screen to keep out-of-stock items under 2 products.\\n\\n**Watch out:**\\n- General tip: Do not discount fast-moving staples where margins are already narrow; target clearance promotions strictly to stagnant inventory.\\n- Always verify supplier delivery dates before promising promotional bundle availability to customers.\",\"cards\":[],\"actions\":[],\"suggestions\":[{\"label\":\"Category margins\",\"message\":\"Show inventory by category\"},{\"label\":\"Top sellers\",\"message\":\"What are my top selling products?\"},{\"label\":\"Pricing strategy\",\"message\":\"What profit margin should I set for grocery products?\"}]}', '2026-12-08 14:41:25', '2026-12-09 14:42:47'),
(31865, 465, 'rate_min_202612081011', 'rate_limit', '1', '2026-12-08 14:41:25', '2026-12-08 14:42:55'),
(31868, 465, 'rate_min_202612081012', 'rate_limit', '1', '2026-12-08 14:42:47', '2026-12-08 14:44:17'),
(31870, 465, 'rate_min_202612081013', 'rate_limit', '4', '2026-12-08 14:43:40', '2026-12-08 14:45:13'),
(31878, 465, 'rate_min_202612081016', 'rate_limit', '2', '2026-12-08 14:46:06', '2026-12-08 14:47:37'),
(31880, 465, 'advisor_ac05afa5851ff50e2db9dd2ae4b19260', 'advisor', '{\"answer\":\"**What I see:**\\n- Last 7 days sales recorded ₹14,239.50 across 22 bills (Week-over-week: -27.4%).\\n- Inventory turnover is active with 901 total units in stock.\\n- 3 products are below reorder threshold (0 fully out of stock), risking lost customer sales.\\n\\n**What to do:**\\n1. Double Down on Top Sellers: Ensure 100% shelf availability for your high-velocity items so high-demand lines never run dry.\\n2. Create Popular Combos: Group frequently co-purchased items (like tea + sugar or biscuits + milk) into a single quick-pick bundle.\\n3. Customer Loyalty Incentive: General tip: Offer a simple \'spend ₹500 get ₹25 off on next visit\' slip to encourage return visits within 7 days.\\n\\n**How to track it:**\\n- Track daily turnover and bill count on StockSense\'s Daily Summary screen every evening.\\n- Monitor the Low Stock Alert count on the Home screen to keep out-of-stock items under 2 products.\\n\\n**Watch out:**\\n- General tip: Do not discount fast-moving staples where margins are already narrow; target clearance promotions strictly to stagnant inventory.\\n- Always verify supplier delivery dates before promising promotional bundle availability to customers.\",\"cards\":[],\"actions\":[],\"suggestions\":[{\"label\":\"Top selling products\",\"message\":\"What are my top selling products?\"},{\"label\":\"Today\'s sales\",\"message\":\"How much did I sell today?\"},{\"label\":\"Reduce dead stock\",\"message\":\"How can I reduce dead stock?\"}]}', '2026-12-08 14:46:07', '2026-12-09 14:46:07'),
(31892, 465, 'daily_summary_20261209_b2', 'daily_summary', '{\"summary\":\"Yesterday\'s sales: \\u20b93,279 across 2 bills (Top seller: Mother Dairy Cow Milk 1L with 2 units).\\nToday: 3 items are running low on stock. Check Reorder recommendations.\"}', '2026-12-09 08:32:09', '2026-12-09 13:00:28'),
(31893, 465, 'rate_min_202612090402', 'rate_limit', '3', '2026-12-09 08:32:19', '2026-12-09 08:33:53'),
(31899, 465, 'advisor_f5fe024185526040cccc67784be31ebb', 'advisor', '{\"answer\":\"**What I see:**\\n- Last 7 days sales recorded ₹12,836.50 across 20 bills (Week-over-week: -32.5%).\\n- Inventory turnover is active with 901 total units in stock.\\n- 3 products are below reorder threshold (0 fully out of stock), risking lost customer sales.\\n\\n**What to do:**\\n1. Premium Margin Mix: Review high-margin categories (like packaged snacks & confectionery) and position them at eye level to lift your average basket margin by 2-3%.\\n2. Protect Staple Margins: General tip: Never discount high-turnover essential staples (flour, oil, milk); preserve base pricing and apply promotions only to discretionary goods.\\n3. Bulk Supplier Discounts: Negotiate with distributors for an additional 2-3% cash discount on volume orders for your top sellers.\\n\\n**How to track it:**\\n- Track daily turnover and bill count on StockSense\'s Daily Summary screen every evening.\\n- Monitor the Low Stock Alert count on the Home screen to keep out-of-stock items under 2 products.\\n\\n**Watch out:**\\n- General tip: Do not discount fast-moving staples where margins are already narrow; target clearance promotions strictly to stagnant inventory.\\n- Always verify supplier delivery dates before promising promotional bundle availability to customers.\",\"cards\":[],\"actions\":[],\"suggestions\":[{\"label\":\"Category margins\",\"message\":\"Show inventory by category\"},{\"label\":\"Top sellers\",\"message\":\"What are my top selling products?\"},{\"label\":\"Pricing strategy\",\"message\":\"What profit margin should I set for grocery products?\"}]}', '2026-12-09 08:36:01', '2026-12-10 08:36:01'),
(31900, 465, 'rate_min_202612090406', 'rate_limit', '1', '2026-12-09 08:36:01', '2026-12-09 08:37:31'),
(31902, 465, 'rate_min_202612090419', 'rate_limit', '1', '2026-12-09 08:49:57', '2026-12-09 08:51:27'),
(31904, 465, 'rate_min_202612090420', 'rate_limit', '1', '2026-12-09 08:50:18', '2026-12-09 08:51:48'),
(31914, 465, 'rate_min_202612090508', 'rate_limit', '1', '2026-12-09 09:38:45', '2026-12-09 09:40:15'),
(31916, 465, 'rate_min_202612090509', 'rate_limit', '1', '2026-12-09 09:39:01', '2026-12-09 09:40:31'),
(31928, 465, 'rate_min_202612090514', 'rate_limit', '2', '2026-12-09 09:44:53', '2026-12-09 09:46:25'),
(31935, 465, 'daily_summary_20261210_b5', 'daily_summary', '{\"summary\":\"Yesterday\'s sales: \\u20b92,214 across 5 bills (Top seller: India Gate Basmati Rice Feast Rozzana 1kg with 5 units).\\nToday: 2 items are running low on stock. Check Reorder recommendations.\"}', '2026-12-10 08:57:19', '2026-12-10 15:43:00'),
(31936, 465, 'rate_min_202612100516', 'rate_limit', '1', '2026-12-10 09:46:56', '2026-12-10 09:48:26'),
(31938, 465, 'rate_min_202612100947', 'rate_limit', '3', '2026-12-10 09:47:14', '2026-12-10 09:48:59'),
(31941, 465, 'expiry_plan:465:5732:2026-12-10:39:45.00:en', 'expiry_plan', '{\"chosen_plan\":\"aggressive\",\"reason\":\"With only one day until expiry and high inventory at risk, an immediate maximum markdown is necessary to sell out before spoilage.\",\"tip\":\"Display near the checkout counter and bundle with the suggested accompaniment.\",\"pair_product_id\":5749,\"pair_product_name\":\"Britannia Rusk Toast 300g\",\"source\":\"ai\"}', '2026-12-10 09:47:29', '2026-12-11 09:47:29'),
(31944, 465, 'rate_min_202612100948', 'rate_limit', '1', '2026-12-10 09:48:18', '2026-12-10 09:49:48'),
(31946, 465, 'rate_min_202612100954', 'rate_limit', '1', '2026-12-10 09:54:20', '2026-12-10 09:55:50'),
(31948, 465, 'rate_min_202612101008', 'rate_limit', '3', '2026-12-10 10:08:28', '2026-12-10 10:10:02'),
(31951, 465, 'expiry_plan_all:465:2026-12-10:en:ef9ca76c4164b7c01942c06ca1411c35', 'expiry_plan_all', '{\"advice_by_id\":{\"5732\":{\"chosen_plan\":\"aggressive\",\"reason\":\"Very high urgency with only one day remaining requires the fastest possible inventory turnover.\",\"tip\":\"Sell it with Britannia Rusk Toast 300g. Display near bread pairing items at the checkout counter.\",\"pair_product_id\":5749,\"pair_product_name\":\"Britannia Rusk Toast 300g\",\"source\":\"ai\"},\"5733\":{\"chosen_plan\":\"balanced\",\"reason\":\"High urgency and moderate days left allow a steady clearance pace without deep markdowns.\",\"tip\":\"Sell it with Fortune Sunlite Refined Sunflower Oil 1L. Bundle with cooking oils to speed up movement.\",\"pair_product_id\":5723,\"pair_product_name\":\"Fortune Sunlite Refined Sunflower Oil 1L\",\"source\":\"ai\"},\"5734\":{\"chosen_plan\":\"balanced\",\"reason\":\"Significant at-risk stock and high urgency call for a balanced approach to clear stock on time.\",\"tip\":\"Sell it with Aashirvaad Shudh Chakki Atta 5kg. Display prominently near staple grains.\",\"pair_product_id\":5722,\"pair_product_name\":\"Aashirvaad Shudh Chakki Atta 5kg\",\"source\":\"ai\"},\"5745\":{\"chosen_plan\":\"gentle\",\"reason\":\"Low urgency and minimal at-risk units mean a slow, standard clearance schedule is sufficient.\",\"tip\":\"Sell it with Modern White Sandwich Bread 400g. Feature alongside baking essentials.\",\"pair_product_id\":5732,\"pair_product_name\":\"Modern White Sandwich Bread 400g\",\"source\":\"ai\"},\"5746\":{\"chosen_plan\":\"gentle\",\"reason\":\"Low urgency and ample days left support a gentle clearance strategy to protect margin.\",\"tip\":\"Sell it with Maggi 2-Minute Masala Noodles 280g. Keep stocked in the primary dairy cooler.\",\"pair_product_id\":5726,\"pair_product_name\":\"Maggi 2-Minute Masala Noodles 280g\",\"source\":\"ai\"}},\"source\":\"ai\"}', '2026-12-10 10:08:31', '2026-12-11 10:08:31'),
(31958, 465, 'explain_reorder_5721_20261210', 'explain', '{\"explanation\":\"Mother Dairy Cow Milk 1L is completely out of stock. With customer demand averaging 1.2 units\\/day, place a purchase order immediately to avoid losing daily sales.\"}', '2026-12-10 13:49:47', '2026-12-11 13:49:47'),
(31960, 465, 'daily_summary_20261211_b2', 'daily_summary', '{\"summary\":\"Yesterday\'s sales: \\u20b9523 across 2 bills (Top seller: Parle-G Original Gluco Biscuits 250g with 2 units).\\nToday: 2 items are running low on stock. Check Reorder recommendations.\"}', '2026-12-11 08:18:55', '2026-12-11 15:32:22'),
(31961, 465, 'rate_min_202612110819', 'rate_limit', '1', '2026-12-11 08:19:32', '2026-12-11 08:21:02'),
(31962, 465, 'expiry_plan_all:465:2026-12-11:en:ef9ca76c4164b7c01942c06ca1411c35', 'expiry_plan_all', '{\"advice_by_id\":{\"5732\":{\"chosen_plan\":\"aggressive\",\"reason\":\"Zero days left and all units at risk require an aggressive plan to clear inventory immediately.\",\"tip\":\"Sell it with Britannia Rusk Toast 300g. Display near bakery checkout.\",\"pair_product_id\":5749,\"pair_product_name\":\"Britannia Rusk Toast 300g\",\"source\":\"ai\"},\"5733\":{\"chosen_plan\":\"balanced\",\"reason\":\"High urgency and high risk with few days remaining require a balanced plan to clear stock quickly.\",\"tip\":\"Sell it with New Crop Washed Potatoes 1kg. Feature fresh produce near entrance.\",\"pair_product_id\":5734,\"pair_product_name\":\"New Crop Washed Potatoes 1kg\",\"source\":\"ai\"},\"5734\":{\"chosen_plan\":\"balanced\",\"reason\":\"Moderate days left with significant at-risk units justify a balanced plan to accelerate movement safely.\",\"tip\":\"Sell it with Aashirvaad Shudh Chakki Atta 5kg. Offer together with cooking staples.\",\"pair_product_id\":5722,\"pair_product_name\":\"Aashirvaad Shudh Chakki Atta 5kg\",\"source\":\"ai\"},\"5745\":{\"chosen_plan\":\"gentle\",\"reason\":\"Low urgency and sufficient days left allow a gentle approach to maintain margin while clearing stock steadily.\",\"tip\":\"Sell it with Mother Dairy Cow Milk 1L. Bundle with daily dairy essentials.\",\"pair_product_id\":5721,\"pair_product_name\":\"Mother Dairy Cow Milk 1L\",\"source\":\"ai\"},\"5746\":{\"chosen_plan\":\"gentle\",\"reason\":\"Ample time remaining and low urgency make a gentle plan ideal to protect margins over a longer period.\",\"tip\":\"Sell it with Maggi 2-Minute Masala Noodles 280g. Cross-merchandise with snack items.\",\"pair_product_id\":5726,\"pair_product_name\":\"Maggi 2-Minute Masala Noodles 280g\",\"source\":\"ai\"}},\"source\":\"ai\"}', '2026-12-11 08:19:32', '2026-12-12 08:19:32'),
(31966, 465, 'rate_min_202612111323', 'rate_limit', '1', '2026-12-11 13:23:47', '2026-12-11 13:25:17'),
(31967, 465, 'expiry_plan_all:465:2026-12-11:en:5d04907860ab898256a9a2d669359904', 'expiry_plan_all', '{\"advice_by_id\":{\"5732\":{\"chosen_plan\":\"aggressive\",\"reason\":\"Immediate expiration requires an urgent and swift clearance strategy to sell all remaining units today.\",\"tip\":\"Sell it with Mother Dairy Cow Milk 1L. Move to the checkout counter.\",\"pair_product_id\":5721,\"pair_product_name\":\"Mother Dairy Cow Milk 1L\",\"source\":\"ai\"},\"5733\":{\"chosen_plan\":\"balanced\",\"reason\":\"Short shelf life and high risk demand a balanced approach to clear stock quickly before expiration.\",\"tip\":\"Sell it with Fortune Sunlite Refined Sunflower Oil 1L. Bundle with daily essentials.\",\"pair_product_id\":5723,\"pair_product_name\":\"Fortune Sunlite Refined Sunflower Oil 1L\",\"source\":\"ai\"},\"5734\":{\"chosen_plan\":\"balanced\",\"reason\":\"Moderate time remaining with significant stock at risk makes a balanced plan ideal for steady movement.\",\"tip\":\"Sell it with Aashirvaad Shudh Chakki Atta 5kg. Stack prominently in produce aisle.\",\"pair_product_id\":5722,\"pair_product_name\":\"Aashirvaad Shudh Chakki Atta 5kg\",\"source\":\"ai\"},\"5745\":{\"chosen_plan\":\"gentle\",\"reason\":\"This item has low urgency and sufficient remaining time, allowing a steady clearance pace without deep markdowns.\",\"tip\":\"Sell it with Mother Dairy Cow Milk 1L. Display near dairy items.\",\"pair_product_id\":5721,\"pair_product_name\":\"Mother Dairy Cow Milk 1L\",\"source\":\"ai\"},\"5746\":{\"chosen_plan\":\"gentle\",\"reason\":\"Extensive remaining days and very low risk allow a calm, gentle clearance rate.\",\"tip\":\"Sell it with Maggi 2-Minute Masala Noodles 280g. Keep in the refrigerated dairy zone.\",\"pair_product_id\":5726,\"pair_product_name\":\"Maggi 2-Minute Masala Noodles 280g\",\"source\":\"ai\"}},\"source\":\"ai\"}', '2026-12-11 13:23:47', '2026-12-12 13:23:47'),
(31969, 465, 'rate_min_202612111436', 'rate_limit', '1', '2026-12-11 14:36:14', '2026-12-11 14:37:44'),
(31970, 465, 'expiry_plan_all:465:2026-12-11:en:af0f624024f7a46365ef6bbe5cdbacc2', 'expiry_plan_all', '{\"advice_by_id\":{\"5732\":{\"chosen_plan\":\"aggressive\",\"reason\":\"Immediate expiration requires an aggressive plan to move all remaining units today.\",\"tip\":\"Sell it with Mother Dairy Cow Milk 1L. Display near checkout counters.\",\"pair_product_id\":5721,\"pair_product_name\":\"Mother Dairy Cow Milk 1L\",\"source\":\"ai\"},\"5733\":{\"chosen_plan\":\"balanced\",\"reason\":\"High urgency and significant risk within a short timeframe call for a balanced approach.\",\"tip\":\"Sell it with Tata Salt Vacuum Evaporated 1kg. Feature alongside cooking staples.\",\"pair_product_id\":5724,\"pair_product_name\":\"Tata Salt Vacuum Evaporated 1kg\",\"source\":\"ai\"},\"5734\":{\"chosen_plan\":\"balanced\",\"reason\":\"Moderate days left with notable at-risk units suit a balanced clearance plan.\",\"tip\":\"Sell it with Aashirvaad Shudh Chakki Atta 5kg. Offer multi-pack display options.\",\"pair_product_id\":5722,\"pair_product_name\":\"Aashirvaad Shudh Chakki Atta 5kg\",\"source\":\"ai\"},\"5745\":{\"chosen_plan\":\"gentle\",\"reason\":\"Low urgency and steady movement allow a gentle plan to clear the stock without losing margin.\",\"tip\":\"Sell it with Mother Dairy Cow Milk 1L. Bundle with daily dairy essentials.\",\"pair_product_id\":5721,\"pair_product_name\":\"Mother Dairy Cow Milk 1L\",\"source\":\"ai\"},\"5746\":{\"chosen_plan\":\"gentle\",\"reason\":\"Very low urgency and ample days left make a gentle plan ideal for steady sales.\",\"tip\":\"Sell it with Parle-G Original Gluco Biscuits 250g. Cross-promote with snack items.\",\"pair_product_id\":5727,\"pair_product_name\":\"Parle-G Original Gluco Biscuits 250g\",\"source\":\"ai\"}},\"source\":\"ai\"}', '2026-12-11 14:36:14', '2026-12-12 14:36:14'),
(31971, 465, 'daily_summary_20261214_b0', 'daily_summary', '{\"summary\":\"Yesterday\'s sales: \\u20b90 across 0 bills.\\nToday: 3 items are running low on stock. Check Reorder recommendations.\"}', '2026-12-14 12:20:40', '2026-12-14 14:25:37'),
(31972, 465, 'rate_min_202612141236', 'rate_limit', '1', '2026-12-14 12:36:26', '2026-12-14 12:37:56'),
(31973, 465, 'expiry_plan_all:465:2026-12-14:en:666c55fdb3f9f4048af46c2f7e2d3861', 'expiry_plan_all', '{\"advice_by_id\":{\"5733\":{\"chosen_plan\":\"aggressive\",\"reason\":\"The extreme urgency and high risk require an immediate, swift reduction to clear stock before expiration.\",\"tip\":\"Sell it with New Crop Washed Potatoes 1kg. Bundle with cooking essentials.\",\"pair_product_id\":5734,\"pair_product_name\":\"New Crop Washed Potatoes 1kg\",\"source\":\"ai\"},\"5734\":{\"chosen_plan\":\"aggressive\",\"reason\":\"High urgency and significant at-risk units necessitate a strong clearance pace to ensure complete sell-through.\",\"tip\":\"Sell it with Aashirvaad Shudh Chakki Atta 5kg. Feature prominently at store entrance.\",\"pair_product_id\":5722,\"pair_product_name\":\"Aashirvaad Shudh Chakki Atta 5kg\",\"source\":\"ai\"},\"5745\":{\"chosen_plan\":\"gentle\",\"reason\":\"This plan suits the steady sales pace and manageable urgency, allowing a controlled reduction over the remaining timeframe.\",\"tip\":\"Sell it with Mother Dairy Cow Milk 1L. Display near dairy items.\",\"pair_product_id\":5721,\"pair_product_name\":\"Mother Dairy Cow Milk 1L\",\"source\":\"ai\"},\"5746\":{\"chosen_plan\":\"gentle\",\"reason\":\"Low urgency and a small number of at-risk units make a cautious reduction ideal for maintaining margin.\",\"tip\":\"Sell it with Maggi 2-Minute Masala Noodles 280g. Place near snack displays.\",\"pair_product_id\":5726,\"pair_product_name\":\"Maggi 2-Minute Masala Noodles 280g\",\"source\":\"ai\"}},\"source\":\"ai\"}', '2026-12-14 12:36:26', '2026-12-15 12:36:26'),
(31974, 465, 'explain_reorder_5746_20261214', 'explain', '{\"explanation\":\"Amul Salted Butter 100g is completely out of stock. With customer demand averaging 0.7 units\\/day, place a purchase order immediately to avoid losing daily sales.\"}', '2026-12-14 13:06:26', '2026-12-15 13:06:26'),
(31976, 465, 'rate_min_202612141352', 'rate_limit', '1', '2026-12-14 13:52:45', '2026-12-14 13:54:15'),
(31977, 465, 'expiry_plan_all:465:2026-12-14:en:cbb98647ea7a33f0059034f9f2615f99', 'expiry_plan_all', '{\"advice_by_id\":{\"5733\":{\"chosen_plan\":\"aggressive\",\"reason\":\"Extreme urgency with only one day remaining requires an aggressive plan to clear the high risk units quickly.\",\"tip\":\"Sell it with New Crop Washed Potatoes 1kg. Move to front entrance.\",\"pair_product_id\":5734,\"pair_product_name\":\"New Crop Washed Potatoes 1kg\",\"source\":\"ai\"},\"5734\":{\"chosen_plan\":\"balanced\",\"reason\":\"High urgency and short timeframe require a balanced plan to accelerate sales speed and clear high risk units efficiently.\",\"tip\":\"Sell it with Fortune Sunlite Refined Sunflower Oil 1L. Bundle with cooking staples.\",\"pair_product_id\":5723,\"pair_product_name\":\"Fortune Sunlite Refined Sunflower Oil 1L\",\"source\":\"ai\"},\"5745\":{\"chosen_plan\":\"gentle\",\"reason\":\"Low urgency and steady sales pace allow a gentle approach to clear remaining stock safely over the available timeframe.\",\"tip\":\"Sell it with Mother Dairy Cow Milk 1L. Display near dairy items.\",\"pair_product_id\":5721,\"pair_product_name\":\"Mother Dairy Cow Milk 1L\",\"source\":\"ai\"}},\"source\":\"ai\"}', '2026-12-14 13:52:45', '2026-12-15 13:52:45'),
(31978, 465, 'rate_min_202612141354', 'rate_limit', '1', '2026-12-14 13:54:59', '2026-12-14 13:56:29'),
(31980, 465, 'rate_min_202612140925', 'rate_limit', '2', '2026-12-14 13:55:18', '2026-12-14 13:57:07'),
(31984, 465, 'rate_min_202612140934', 'rate_limit', '1', '2026-12-14 14:04:44', '2026-12-14 14:06:14'),
(31986, 465, 'rate_min_202612140935', 'rate_limit', '1', '2026-12-14 14:05:36', '2026-12-14 14:07:06'),
(31988, 465, 'rate_min_202612141421', 'rate_limit', '3', '2026-12-14 14:21:45', '2026-12-14 14:23:21'),
(31990, 465, 'rate_min_202612140951', 'rate_limit', '1', '2026-12-14 14:21:47', '2026-12-14 14:23:17'),
(31996, 465, 'daily_summary_20261215_b2', 'daily_summary', '{\"summary\":\"Yesterday\'s sales: \\u20b9236 across 2 bills (Top seller: Fresh Hybrid Tomatoes 1kg with 3 units).\\nToday: 3 items are running low on stock. Check Reorder recommendations.\"}', '2026-12-15 08:13:02', '2026-12-15 09:13:02'),
(31997, 465, 'rate_min_202612150816', 'rate_limit', '2', '2026-12-15 08:16:12', '2026-12-15 08:17:43'),
(32001, 465, 'rate_min_202612150346', 'rate_limit', '2', '2026-12-15 08:16:20', '2026-12-15 08:18:12'),
(32005, 465, 'rate_min_202612150347', 'rate_limit', '2', '2026-12-15 08:17:14', '2026-12-15 08:19:23'),
(32009, 465, 'rate_min_202612150349', 'rate_limit', '1', '2026-12-15 08:19:04', '2026-12-15 08:20:34'),
(32011, 465, 'rate_min_202612150832', 'rate_limit', '1', '2026-12-15 08:32:45', '2026-12-15 08:34:15'),
(32012, 465, 'expiry_plan_all:465:2026-12-15:en:cbb98647ea7a33f0059034f9f2615f99', 'expiry_plan_all', '{\"advice_by_id\":{\"5733\":{\"chosen_plan\":\"aggressive\",\"reason\":\"Zero days left and total inventory at risk require an aggressive clearance plan immediately.\",\"tip\":\"Sell it with New Crop Washed Potatoes 1kg. Place near store entrance for rapid clearance.\",\"pair_product_id\":5734,\"pair_product_name\":\"New Crop Washed Potatoes 1kg\",\"source\":\"ai\"},\"5734\":{\"chosen_plan\":\"aggressive\",\"reason\":\"Very few days remaining with high stock at risk demand an aggressive strategy to clear before expiration.\",\"tip\":\"Sell it with Fortune Sunlite Refined Sunflower Oil 1L. Display alongside cooking oil and staples.\",\"pair_product_id\":5723,\"pair_product_name\":\"Fortune Sunlite Refined Sunflower Oil 1L\",\"source\":\"ai\"},\"5745\":{\"chosen_plan\":\"balanced\",\"reason\":\"Moderate sales speed and ample remaining days allow a balanced approach to clear stock steadily without rushing.\",\"tip\":\"Sell it with Mother Dairy Cow Milk 1L. Bundle with dairy items to encourage multi-item purchases.\",\"pair_product_id\":5721,\"pair_product_name\":\"Mother Dairy Cow Milk 1L\",\"source\":\"ai\"}},\"source\":\"ai\"}', '2026-12-15 08:32:45', '2026-12-16 08:32:45');

-- --------------------------------------------------------

--
-- Table structure for table `ai_usage`
--

CREATE TABLE `ai_usage` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_id` int(10) UNSIGNED NOT NULL,
  `usage_date` date NOT NULL,
  `request_count` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `last_request_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_usage`
--

INSERT INTO `ai_usage` (`id`, `shop_id`, `usage_date`, `request_count`, `last_request_at`) VALUES
(14776, 465, '2026-12-05', 22, '2026-12-05 08:23:25'),
(14798, 465, '2026-12-07', 3, '2026-12-07 05:07:31'),
(14801, 465, '2026-12-08', 8, '2026-12-08 09:16:07'),
(14812, 465, '2026-12-09', 10, '2026-12-09 04:14:55'),
(14831, 465, '2026-12-10', 9, '2026-12-10 04:38:31'),
(14840, 465, '2026-12-11', 3, '2026-12-11 09:06:14'),
(14843, 465, '2026-12-14', 11, '2026-12-14 08:51:51'),
(14854, 465, '2026-12-15', 8, '2026-12-15 03:02:45');

-- --------------------------------------------------------

--
-- Table structure for table `bill_counters`
--

CREATE TABLE `bill_counters` (
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `last_number` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `bill_counters`
--

INSERT INTO `bill_counters` (`shop_owner_id`, `last_number`, `updated_at`) VALUES
(465, 25, '2026-12-15 03:04:03');

-- --------------------------------------------------------

--
-- Table structure for table `bundle_offers`
--

CREATE TABLE `bundle_offers` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `product_id_1` int(10) UNSIGNED NOT NULL,
  `product_id_2` int(10) UNSIGNED NOT NULL,
  `offer_price` decimal(10,2) NOT NULL,
  `combined_price` decimal(10,2) NOT NULL,
  `status` enum('active','ended') NOT NULL DEFAULT 'active',
  `active_lock` tinyint(1) GENERATED ALWAYS AS (if(`status` = 'active',1,NULL)) VIRTUAL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ended_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `bundle_offers`
--

INSERT INTO `bundle_offers` (`id`, `shop_owner_id`, `product_id_1`, `product_id_2`, `offer_price`, `combined_price`, `status`, `created_at`, `ended_at`) VALUES
(13, 465, 5722, 5734, '247.50', '275.00', 'ended', '2026-12-04 08:47:19', '2026-12-10 05:09:12'),
(16, 465, 5728, 5736, '58.50', '65.00', 'active', '2026-12-07 05:04:46', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `device_tokens`
--

CREATE TABLE `device_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `fcm_token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `platform` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'android',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_seen_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `device_tokens`
--

INSERT INTO `device_tokens` (`id`, `shop_id`, `user_id`, `fcm_token`, `platform`, `created_at`, `updated_at`, `last_seen_at`) VALUES
(419, 465, 465, 'ffF6QKH8TOCvuzt-jxhgSe:APA91bECi5woWP-pYFkpzlPt6-Y2XoGs8JoU_pAemnk3YFljheFb3GPpqOGKJD7fT55X495Z0382AO68AuAo9-wm3k5c9GpFLbxrKUddFA-ZrD39WThidIo', 'android', '2026-12-10 05:15:46', '2026-12-14 07:46:26', '2026-12-14 07:46:26');

-- --------------------------------------------------------

--
-- Table structure for table `digest_log`
--

CREATE TABLE `digest_log` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(11) NOT NULL,
  `sent_at` datetime NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sent',
  `error_message` text COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `import_history`
--

CREATE TABLE `import_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `idempotency_key` varchar(64) DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_rows` int(11) NOT NULL DEFAULT 0,
  `success_count` int(11) NOT NULL DEFAULT 0,
  `failed_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('completed','failed','partial') NOT NULL DEFAULT 'completed',
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `import_mappings`
--

CREATE TABLE `import_mappings` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `headers_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `raw_headers` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `mapping` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`mapping`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `import_mappings`
--

INSERT INTO `import_mappings` (`id`, `shop_owner_id`, `headers_hash`, `raw_headers`, `mapping`, `created_at`, `updated_at`) VALUES
(1, 9999, '27aaf2ca407382abbfe5957f7863e3b6000dbcac3b2c45b38dad0b5ffdb7cfef', '[\"Col A\",\"Col B\",\"Col C\"]', '{\"name\":\"Col A\",\"units\":\"Col B\",\"price\":\"Col C\"}', '2026-10-31 07:45:58', '2026-12-10 03:33:16'),
(2, 23, '4cfa104043a96e0b99ad97643797343e5b5aaebfb1c2e2e9611e69490d6c0100', '[\"Item Name\",\"Qty\",\"MRP\",\"Purchase Rate\"]', '{\"name\":\"Item Name\",\"units\":\"Qty\",\"cost_price\":\"Purchase Rate\",\"price\":\"MRP\"}', '2026-10-31 08:28:53', '2026-10-31 08:28:53'),
(3, 23, 'b0392d6e689fdc89450b465d5290f2b4a65e739aaa9ba28888fd8f882c4f04af', '[\"Product Name\",\"SKU\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-10-31 08:32:06', '2026-11-18 03:44:46'),
(4, 23, '5c90a6f112aca2438aaca1c31a90b41faaa7d7305678421574cd476f0280faff', '[\"Description\",\"Barcode\",\"Qty On Hand\",\"Rate\"]', '{\"name\":\"Description\",\"sku\":\"Barcode\",\"units\":\"Qty On Hand\",\"price\":\"Rate\"}', '2026-10-31 08:33:28', '2026-10-31 08:33:28'),
(5, 23, '3fd0c5767f7e8f2917e40a9d4ab1f66b6fff9c39b0ab7450ba2c5d8ceb236b44', '[\"Product\",\"Article No\",\"Units\",\"Unit Cost\",\"Selling Price\",\"Group\",\"Supplier\",\"Tax %\",\"Shelf Location\",\"Expiry Date\"]', '{\"name\":\"Product\",\"sku\":\"Article No\",\"units\":\"Units\",\"cost_price\":\"Unit Cost\",\"price\":\"Selling Price\",\"category\":\"Group\"}', '2026-10-31 08:35:18', '2026-10-31 08:35:18'),
(6, 23, '7aab39e561a9c2eef76e39bac75fec6a20da90016bc0203541d9ba7fdb24b667', '[\"Product Name\",\"Description\",\"Qty\",\"Selling Price\",\"Cost Price\"]', '{\"name\":\"Product Name\",\"units\":\"Qty\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-10-31 08:37:42', '2026-10-31 08:37:42'),
(8, 2, 'efaa4beee3ce838e5ab75a7b2afd13a760aee18df9fac90813057ec20fd53c6a', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Category\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"category\":\"Category\"}', '2026-10-31 09:02:38', '2026-11-26 08:50:53'),
(11, 2, 'b0392d6e689fdc89450b465d5290f2b4a65e739aaa9ba28888fd8f882c4f04af', '[\"Product Name\",\"SKU\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-02 03:28:52', '2026-11-26 08:50:44'),
(59, 2, 'c3f55442a35de3b61cf021d941c3933771cf92d1a6fc634bfe500113bfb2f144', '[\"Product Name\",\"SKU\",\"Category\",\"Price\",\"Cost Price\",\"Stock\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Stock\",\"cost_price\":\"Cost Price\",\"price\":\"Price\",\"category\":\"Category\",\"minimum_stock\":null}', '2026-11-16 03:23:05', '2026-11-26 08:50:35'),
(109, 280, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-19 05:04:38', '2026-11-19 05:04:38'),
(110, 281, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-19 05:04:38', '2026-11-19 05:04:38'),
(111, 282, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-19 05:04:46', '2026-11-19 05:04:46'),
(112, 283, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-19 05:04:47', '2026-11-19 05:04:47'),
(113, 284, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-19 05:04:47', '2026-11-19 05:04:47'),
(119, 288, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-19 05:05:49', '2026-11-19 05:05:49'),
(120, 289, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-19 05:05:50', '2026-11-19 05:05:50'),
(121, 290, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-19 05:05:58', '2026-11-19 05:05:58'),
(122, 291, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-19 05:05:59', '2026-11-19 05:05:59'),
(123, 292, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-19 05:05:59', '2026-11-19 05:05:59'),
(130, 299, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 03:50:23', '2026-11-20 03:50:23'),
(131, 300, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-20 03:50:23', '2026-11-20 03:50:23'),
(132, 301, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 03:50:31', '2026-11-20 03:50:31'),
(133, 302, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 03:50:32', '2026-11-20 03:50:32'),
(134, 303, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 03:50:32', '2026-11-20 03:50:32'),
(140, 310, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 08:59:07', '2026-11-20 08:59:07'),
(141, 311, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-20 08:59:08', '2026-11-20 08:59:08'),
(142, 312, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 08:59:16', '2026-11-20 08:59:16'),
(143, 313, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 08:59:16', '2026-11-20 08:59:16'),
(144, 314, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 08:59:17', '2026-11-20 08:59:17'),
(150, 320, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 09:18:42', '2026-11-20 09:18:42'),
(151, 321, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-20 09:18:42', '2026-11-20 09:18:42'),
(152, 322, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 09:18:51', '2026-11-20 09:18:51'),
(153, 323, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 09:18:51', '2026-11-20 09:18:51'),
(154, 324, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-20 09:18:52', '2026-11-20 09:18:52'),
(160, 330, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-21 05:16:03', '2026-11-21 05:16:03'),
(161, 331, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-21 05:16:04', '2026-11-21 05:16:04'),
(162, 332, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-21 05:16:12', '2026-11-21 05:16:12'),
(163, 333, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-21 05:16:12', '2026-11-21 05:16:12'),
(164, 334, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-21 05:16:13', '2026-11-21 05:16:13'),
(170, 342, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-24 08:04:33', '2026-11-24 08:04:33'),
(171, 343, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-24 08:04:33', '2026-11-24 08:04:33'),
(172, 344, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-24 08:04:41', '2026-11-24 08:04:41'),
(173, 345, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-24 08:04:42', '2026-11-24 08:04:42'),
(174, 346, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-24 08:04:43', '2026-11-24 08:04:43'),
(181, 357, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 07:57:04', '2026-11-25 07:57:04'),
(182, 358, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-25 07:57:04', '2026-11-25 07:57:04'),
(183, 359, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 07:57:13', '2026-11-25 07:57:13'),
(184, 360, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 07:57:13', '2026-11-25 07:57:13'),
(185, 361, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 07:57:14', '2026-11-25 07:57:14'),
(191, 370, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 08:07:03', '2026-11-25 08:07:03'),
(192, 371, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-25 08:07:03', '2026-11-25 08:07:03'),
(193, 372, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 08:07:11', '2026-11-25 08:07:11'),
(194, 373, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 08:07:12', '2026-11-25 08:07:12'),
(195, 374, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 08:07:12', '2026-11-25 08:07:12'),
(201, 383, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 08:24:47', '2026-11-25 08:24:47'),
(202, 384, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-25 08:24:48', '2026-11-25 08:24:48'),
(203, 385, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 08:24:56', '2026-11-25 08:24:56'),
(204, 386, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 08:24:57', '2026-11-25 08:24:57'),
(205, 387, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-25 08:24:57', '2026-11-25 08:24:57'),
(211, 397, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 02:56:22', '2026-11-26 02:56:22'),
(212, 398, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-26 02:56:22', '2026-11-26 02:56:22'),
(213, 399, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 02:56:30', '2026-11-26 02:56:30'),
(214, 400, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 02:56:31', '2026-11-26 02:56:31'),
(215, 401, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 02:56:32', '2026-11-26 02:56:32'),
(221, 417, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 04:09:59', '2026-11-26 04:09:59'),
(222, 418, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-26 04:09:59', '2026-11-26 04:09:59'),
(223, 419, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 04:10:07', '2026-11-26 04:10:07'),
(224, 420, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 04:10:08', '2026-11-26 04:10:08'),
(225, 421, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 04:10:08', '2026-11-26 04:10:08'),
(231, 437, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 08:50:53', '2026-11-26 08:50:53'),
(232, 438, '0c3590b8a7ba0399a689576e079591c064132a3df4002d8220b91df390a11650', '[\"Product Name\",\"SKU\",\"Quantity\",\"Cost Price\",\"Selling Price\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\"}', '2026-11-26 08:50:53', '2026-11-26 08:50:53'),
(233, 439, '802b658c87b81812afe0fe379cebbe8dcd66447aad64b23e18e9965f550d9d16', '[\"Product Name\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 08:51:02', '2026-11-26 08:51:02'),
(234, 440, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 08:51:02', '2026-11-26 08:51:02'),
(235, 441, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-11-26 08:51:03', '2026-11-26 08:51:03'),
(237, 476, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"sku\":null,\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-12-05 07:00:21', '2026-12-05 07:00:21'),
(238, 477, 'f4d70ebd770544521726d79d09a040d3c67c277bb21365033686b16920d8a7ab', '[\"Product Name\",\"Category\",\"Selling Price\",\"Purchase Cost\",\"Stock\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"units\":\"Stock\",\"cost_price\":\"Purchase Cost\",\"price\":\"Selling Price\",\"category\":\"Category\",\"minimum_stock\":\"Minimum Stock\"}', '2026-12-07 05:01:34', '2026-12-07 05:01:34'),
(241, 465, 'b0392d6e689fdc89450b465d5290f2b4a65e739aaa9ba28888fd8f882c4f04af', '[\"Product Name\",\"SKU\",\"Category\",\"Quantity\",\"Cost Price\",\"Selling Price\",\"Minimum Stock\"]', '{\"name\":\"Product Name\",\"sku\":\"SKU\",\"category\":\"Category\",\"units\":\"Quantity\",\"cost_price\":\"Cost Price\",\"price\":\"Selling Price\",\"minimum_stock\":\"Minimum Stock\"}', '2026-12-10 03:33:25', '2026-12-10 03:33:25');

-- --------------------------------------------------------

--
-- Table structure for table `intent_misses`
--

CREATE TABLE `intent_misses` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message_text` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `normalized_text` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `chosen_intent` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `confidence` decimal(4,3) NOT NULL,
  `layer_resolved` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'layer_b',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `intent_misses`
--

INSERT INTO `intent_misses` (`id`, `shop_hash`, `message_text`, `normalized_text`, `chosen_intent`, `confidence`, `layer_resolved`, `created_at`) VALUES
(1, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'How much Product Alpha do I have?', 'product alpha', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:17'),
(2, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'What is the capital of France?', 'capital france', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:17'),
(3, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'What is the capital of France?', 'capital france', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:17'),
(4, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'What is 15 * 8?', '15', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:17'),
(5, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'How much Product Alpha do I have?', 'product alpha', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:18'),
(6, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'Who is the Prime Minister of France?', 'who price minister france', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:18'),
(7, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:18'),
(8, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:18'),
(9, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:18'),
(10, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'How much Product Alpha do I have?', 'product alpha', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:19'),
(11, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'உள தல ஆர டர கள எவ', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:23'),
(12, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'உள தல ஆர டர கள எவ', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:23'),
(13, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'உள தல ஆர டர கள எவ', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:23'),
(14, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'What are the main insights for my business?', 'main insights business', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:24'),
(15, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'सेल कैसे रिकॉर्ड करें ऐप में?', 'कर ऐप', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:24'),
(16, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'லாபத்தை அதிகரிக்க என்ன செய்ய வேண்டும்?', 'பத அத கர என', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:25'),
(17, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'What is the capital of France?', 'capital france', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:25'),
(18, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'What is 25 times 14?', '25 times 14', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:25'),
(19, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'Who wrote Hamlet?', 'who wrote hamlet', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:25'),
(20, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'What is today weather in Mumbai?', 'today weather in mumbai', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:26'),
(21, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'ஒரு நல்ல நகைச்சுவை சொல்', 'ஒர நல நக', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:26'),
(22, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'இன்றைய வானிலை என்ன?', 'இன என', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:26'),
(23, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'Biryani recipe batao', 'biryani recipe', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:26'),
(24, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'How are you doing today?', 'doing today', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:26'),
(25, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'Who are you and what can you do?', 'who and', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:26'),
(26, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'sles', 'sles', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:27'),
(27, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'h', '', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:27'),
(28, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', '?', '', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:27'),
(29, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'Can I see all products in my store?', 'all products in store', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:14:28'),
(30, '4d95923f6315f0c6ab93aeb052349ee99d2f2bac39074676524d0449421a342f', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:16:21'),
(31, '4d95923f6315f0c6ab93aeb052349ee99d2f2bac39074676524d0449421a342f', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'உள தல ஆர டர கள எவ', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:16:26'),
(32, '0dd2dbcd124c47ef6faae1ba96aef7080b95ab69e498d0e417dd67c017398d2d', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:20:09'),
(33, '0784e11c3fcbe511b00377a585c0ca121cbd3bdd0950e999c0b3b4077d2fd4fe', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:22:06'),
(34, '0784e11c3fcbe511b00377a585c0ca121cbd3bdd0950e999c0b3b4077d2fd4fe', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'உள தல ஆர டர கள எவ', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:22:11'),
(35, '14cb2b582f2131f09abd72f0dda6244b79c8b0da7b226f30e2987db8d0bc66e9', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'உள தல ஆர டர கள எவ', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:22:37'),
(36, '3720faf075578bf2b9dd70365cbd7323138fe39be8bbccc66affe2e7e8766ef0', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'உள தல ஆர டர கள எவ', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:27:10'),
(37, '60b50987ad1a4b9c5493ad423a00330ded1a2d1849099dc77dc7817b40d7224c', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:49:10'),
(38, '60b50987ad1a4b9c5493ad423a00330ded1a2d1849099dc77dc7817b40d7224c', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:49:15'),
(39, 'd8cf8fdcae1ee8a42d26c323e6368abc63f43171ea023252305fa536b8db937d', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 12:49:54'),
(40, '3e1522728e2d8bb620fd1b05e8940d021a4d3ab2ff342b095cad20683600d889', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 13:12:57'),
(41, '3e1522728e2d8bb620fd1b05e8940d021a4d3ab2ff342b095cad20683600d889', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 13:13:02'),
(42, '377d7d83e1dcbd3ff8e8d7d1cb83352719e3ab7f4add53c05291a967976c15a4', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 13:29:52'),
(43, '377d7d83e1dcbd3ff8e8d7d1cb83352719e3ab7f4add53c05291a967976c15a4', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 13:29:57'),
(44, 'f391283cc463fb0ca32f44986809d4ea1477925caead0c5289a157ee9f870aa6', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 13:59:10'),
(45, 'f391283cc463fb0ca32f44986809d4ea1477925caead0c5289a157ee9f870aa6', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 13:59:15'),
(46, 'c54c15d1867afd3b01e8d24a2c7773db619a069afd43655d2fa2fa5c417a6bb3', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 14:01:49'),
(47, 'c54c15d1867afd3b01e8d24a2c7773db619a069afd43655d2fa2fa5c417a6bb3', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 14:01:54'),
(48, 'ece412f94c8130c381b1448193268b110aafa7af4c759e17f1ff895d6e598767', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 14:02:12'),
(49, 'd57bbf3f21a7a728167351f10984c8d41c7aac5bdddbc75fa50743637bcd6ccd', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 14:14:19'),
(50, 'd57bbf3f21a7a728167351f10984c8d41c7aac5bdddbc75fa50743637bcd6ccd', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 14:14:23'),
(51, '6865bf280dddb998f53f0becdec5e14b056f74df019a9ee3853dcb0893dc86c3', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-16 14:23:31'),
(52, '6865bf280dddb998f53f0becdec5e14b056f74df019a9ee3853dcb0893dc86c3', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 14:23:36'),
(53, '39fa40ca60f0eb64c940561d7e9199e1a863d70055b08d3b5121056a34e37665', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-16 14:24:23'),
(54, '9230f4457c62cbbdb14e60db709b2193844799158afca16b292607d04ed9f4b2', 'தேங்கியுள்ள சரக்கை விற்க என்ன திட்டம்', 'தேங்கியுள்ள சரக்கை விற்க திட்டம்', 'shop_overview', '0.400', 'layer_d', '2026-11-17 08:18:45'),
(55, '44520c5f94485d24755db7eae5a667bc61a237e63a5d1a8ffbbd2716fdac015e', 'தேங்கியுள்ள சரக்கை விற்க என்ன திட்டம்', 'தேங்கியுள்ள சரக்கை விற்க திட்டம்', 'shop_overview', '0.400', 'layer_d', '2026-11-17 08:19:52'),
(56, '3fdbd25f437d84e5ebaecb4940b4a9f7cd7803216de4578891fa703846a9c045', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-17 08:20:34'),
(57, '3fdbd25f437d84e5ebaecb4940b4a9f7cd7803216de4578891fa703846a9c045', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-17 08:21:03'),
(58, '3d8cc5abe7461cc6708f376a2282745abc436633015d81c795d31a92cc983375', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-17 08:21:21'),
(59, 'c234081ac6ff99906eeb867b94f163d26be305f4a612bed5493715f4a6e8a34d', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-17 08:44:50'),
(60, 'c234081ac6ff99906eeb867b94f163d26be305f4a612bed5493715f4a6e8a34d', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-17 08:44:59'),
(61, '3fd737ca9bb0a078d885ac0f1b524756887911a737c4e5b6b8ccd6fb85a3f21a', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-17 08:46:46'),
(62, '7435a0f7a6f4ac6e2e274cd0f47d2f4147a2c521acf84475e720ab0ad2280ca9', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-18 12:56:38'),
(63, '7435a0f7a6f4ac6e2e274cd0f47d2f4147a2c521acf84475e720ab0ad2280ca9', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-18 12:56:43'),
(64, '49c6bfc0615caca19c416361c62d911a417f658790606da66246f251f6d35fb4', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-18 14:35:51'),
(65, '49c6bfc0615caca19c416361c62d911a417f658790606da66246f251f6d35fb4', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-18 14:35:56'),
(66, '3795083c76a7cdfe38cbc50c6d2483cff4bd858c45d6698988b9b6dcf9defef1', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-18 14:39:59'),
(67, '3795083c76a7cdfe38cbc50c6d2483cff4bd858c45d6698988b9b6dcf9defef1', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-18 14:40:03'),
(68, '8bbaacadd9d63467500d0e819231c8cb66a68e3aa4f81567dfdeff88c0d89c12', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-19 09:49:05'),
(69, '8bbaacadd9d63467500d0e819231c8cb66a68e3aa4f81567dfdeff88c0d89c12', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-19 09:49:10'),
(70, 'ea435cd4b928013a6ae53c545bb24c3e0bf82f34a05ae5d2393b96a2ff498ddf', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-19 10:14:16'),
(71, 'ea435cd4b928013a6ae53c545bb24c3e0bf82f34a05ae5d2393b96a2ff498ddf', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-19 10:14:21'),
(72, '71718f6bd1daf113c089a1eddb639b97282c88e628745d55ea25d477554d4406', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-19 10:36:01'),
(73, '71718f6bd1daf113c089a1eddb639b97282c88e628745d55ea25d477554d4406', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-19 10:36:06'),
(74, 'd3015083c8f4b03ec6932d1708b3929247ceda4b7d43c84d4871c4c8db972d87', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-20 09:20:34'),
(75, 'd3015083c8f4b03ec6932d1708b3929247ceda4b7d43c84d4871c4c8db972d87', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-20 09:20:39'),
(76, 'c5e8dbad2725b2b3ba67e22c21ad174fbc94fb50392c66f7c7e493a9e5d8983d', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-20 14:29:19'),
(77, 'c5e8dbad2725b2b3ba67e22c21ad174fbc94fb50392c66f7c7e493a9e5d8983d', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-20 14:29:24'),
(78, 'e88ef256747571205539f8283e620ba4d9b4168fe2f578b1f48880d38a74b8d3', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-20 14:48:54'),
(79, 'e88ef256747571205539f8283e620ba4d9b4168fe2f578b1f48880d38a74b8d3', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-20 14:48:59'),
(80, '44656a3d0db824db7e817f0a628592e3a12b37f0b828ab9987886534b14f3110', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-21 10:46:15'),
(81, '44656a3d0db824db7e817f0a628592e3a12b37f0b828ab9987886534b14f3110', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-21 10:46:20'),
(82, '17384c20832679a82c3a2122d32f4a027e8b80ab0b6398b4868acd14423db20f', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-24 13:34:45'),
(83, '17384c20832679a82c3a2122d32f4a027e8b80ab0b6398b4868acd14423db20f', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-24 13:34:50'),
(84, '59c59b9619a22034b34464180e08ae927f52ffab143228578e06d5aa50d6874a', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-25 13:27:16'),
(85, '59c59b9619a22034b34464180e08ae927f52ffab143228578e06d5aa50d6874a', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-25 13:27:21'),
(86, 'a06412ef42dd1f9b74122d75f05f09c4406f4750fb4fb953ed039c2346be37b8', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-25 13:37:15'),
(87, 'a06412ef42dd1f9b74122d75f05f09c4406f4750fb4fb953ed039c2346be37b8', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-25 13:37:21'),
(88, '51b961b2c4b1b1a089836b4b6d0866b055d9e7d0186d7e9f1d3ad658284c5302', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-25 13:54:59'),
(89, '51b961b2c4b1b1a089836b4b6d0866b055d9e7d0186d7e9f1d3ad658284c5302', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-25 13:55:04'),
(90, 'aaf762f9c6d0468b39ae2f561581bb2133ada91ee3dfede70947c533db266a0f', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-26 08:26:34'),
(91, 'aaf762f9c6d0468b39ae2f561581bb2133ada91ee3dfede70947c533db266a0f', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-26 08:26:39'),
(92, 'cf0a7e893cf2c1d66c723f7de437476caae9109755670e14f87404bd88824b7d', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-26 09:40:11'),
(93, 'cf0a7e893cf2c1d66c723f7de437476caae9109755670e14f87404bd88824b7d', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-26 09:40:16'),
(94, '1ddfe7e4fd919fabb7d23753ca2455bfb2a595ffed755b764c94f431d182f3bc', 'gibberish query 987654', 'gibberish query 987654', 'shop_overview', '0.400', 'layer_d', '2026-11-26 14:21:05'),
(95, '1ddfe7e4fd919fabb7d23753ca2455bfb2a595ffed755b764c94f431d182f3bc', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை?', 'நிலுவையில் உள்ள கொள்முதல் ஆர்டர்கள் எவை', 'shop_overview', '0.400', 'layer_d', '2026-11-26 14:21:10'),
(96, '90aedacf102828a61e7fa7d55873086a59f0f9673eb4e0b25ebbb02273aaafa9', 'offcourse', 'offcourse', 'shop_overview', '0.400', 'layer_d', '2026-12-05 13:53:25');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `identifier` varchar(191) NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `attempted_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `notification_states`
--

CREATE TABLE `notification_states` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `notification_key` varchar(100) NOT NULL,
  `read_at` datetime DEFAULT NULL,
  `dismissed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `notification_states`
--

INSERT INTO `notification_states` (`id`, `shop_owner_id`, `notification_key`, `read_at`, `dismissed_at`, `created_at`) VALUES
(718, 465, 'low_stock:5738', '2026-12-05 09:04:02', NULL, '2026-12-05 09:04:02'),
(720, 465, 'slow_moving:5740', '2026-12-05 09:04:02', NULL, '2026-12-05 09:04:02'),
(721, 465, 'slow_moving:5741', '2026-12-05 09:04:02', NULL, '2026-12-05 09:04:02'),
(722, 465, 'slow_moving:5742', '2026-12-05 09:04:02', NULL, '2026-12-05 09:04:02'),
(723, 465, 'slow_moving:5743', '2026-12-05 09:04:02', NULL, '2026-12-05 09:04:02'),
(724, 465, 'slow_moving:5744', '2026-12-05 09:04:02', NULL, '2026-12-05 09:04:02'),
(725, 465, 'sales:2026-12-05', '2026-12-05 09:09:33', NULL, '2026-12-05 09:09:33'),
(726, 465, 'sales:2026-12-07', '2026-12-07 08:40:04', NULL, '2026-12-07 08:40:04'),
(727, 465, 'staff_request:1', '2026-12-07 09:02:56', NULL, '2026-12-07 09:02:56'),
(728, 465, 'expiry:expired:2026-12-10', '2026-12-10 09:23:16', NULL, '2026-12-10 09:23:16'),
(729, 465, 'expiry:urgent:2026-12-10', '2026-12-10 09:23:17', NULL, '2026-12-10 09:23:17'),
(730, 465, 'expiry:watch:2026-12-10', '2026-12-10 09:23:18', NULL, '2026-12-10 09:23:18'),
(731, 465, 'slow_moving:5824', '2026-12-10 09:23:19', NULL, '2026-12-10 09:23:19');

-- --------------------------------------------------------

--
-- Table structure for table `owner_account`
--

CREATE TABLE `owner_account` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `shop_name` varchar(150) NOT NULL,
  `gstin` varchar(15) DEFAULT NULL,
  `avatar_style` varchar(20) DEFAULT NULL,
  `avatar_seed` varchar(64) DEFAULT NULL,
  `avatar_options` text DEFAULT NULL,
  `location` varchar(255) NOT NULL DEFAULT 'Indiranagar, Bengaluru',
  `store_type` varchar(100) NOT NULL DEFAULT 'Neighbourhood supermarket',
  `currency` varchar(50) NOT NULL DEFAULT '₹ INR / IST',
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `owner_account`
--

INSERT INTO `owner_account` (`id`, `full_name`, `shop_name`, `gstin`, `avatar_style`, `avatar_seed`, `avatar_options`, `location`, `store_type`, `currency`, `email`, `password`, `created_at`, `updated_at`) VALUES
(465, 'Daksh Sharma', 'Daksh Supermarket', '29AABCU9355J1ZQ', 'micah', 'mc_a8w6t3z2', '{\"baseColor\":\"f9c9b6\",\"eyebrowsVariant\":\"eyelashesUp\",\"eyesVariant\":\"round\",\"glassesProbability\":\"0\",\"mouthVariant\":\"pucker\",\"shirtColor\":\"000000\"}', 'Mevalurkuppam, Chennai', 'Neighbourhood supermarket', '₹ INR / IST', 'daksh14001@gmail.com', '$2y$10$lEPEnUFgWnGI65uXUnT2JORERf01D3RXS.L2xoM.PER0p8OUeC4wC', '2026-12-04 03:35:52', '2026-12-07 08:57:47');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'General',
  `description` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `units` int(11) NOT NULL DEFAULT 0,
  `min_stock_threshold` int(11) NOT NULL DEFAULT 10,
  `mfg_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `status` varchar(100) DEFAULT NULL,
  `icon_type` tinyint(4) NOT NULL DEFAULT 0,
  `icon_key` varchar(100) DEFAULT NULL,
  `icon_is_manual` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `shop_owner_id`, `name`, `sku`, `category`, `description`, `price`, `cost_price`, `units`, `min_stock_threshold`, `mfg_date`, `expiry_date`, `status`, `icon_type`, `icon_key`, `icon_is_manual`, `created_at`, `updated_at`) VALUES
(5720, 465, 'Amul Taaza Fresh Toned Milk 500ml', '8901000000019', 'Dairy', 'Authentic Amul Taaza Fresh Toned Milk 500ml for neighbourhood retail customers.', '27.00', '24.00', 0, 20, NULL, NULL, 'Out of stock', 0, 'milk_bottle', 1, '2026-12-04 03:35:52', '2026-12-14 07:13:26'),
(5721, 465, 'Mother Dairy Cow Milk 1L', '8901000000026', 'Dairy', 'Authentic Mother Dairy Cow Milk 1L for neighbourhood retail customers.', '56.00', '50.00', 19, 15, '2026-12-10', '2027-01-31', 'In stock', 0, 'milk_bottle', 1, '2026-12-04 03:35:52', '2026-12-11 09:05:41'),
(5722, 465, 'Aashirvaad Shudh Chakki Atta 5kg', '8901000000033', 'Grocery', 'Authentic Aashirvaad Shudh Chakki Atta 5kg for neighbourhood retail customers.', '245.00', '215.00', 19, 15, NULL, NULL, 'In stock', 0, 'bowl_flour', 1, '2026-12-04 03:35:52', '2026-12-11 09:05:41'),
(5723, 465, 'Fortune Sunlite Refined Sunflower Oil 1L', '8901000000040', 'Grocery', 'Authentic Fortune Sunlite Refined Sunflower Oil 1L for neighbourhood retail customers.', '135.00', '118.00', 22, 15, NULL, NULL, 'In stock', 0, 'oil_drop', 1, '2026-12-04 03:35:52', '2026-12-10 05:17:01'),
(5724, 465, 'Tata Salt Vacuum Evaporated 1kg', '8901000000057', 'Grocery', 'Authentic Tata Salt Vacuum Evaporated 1kg for neighbourhood retail customers.', '28.00', '24.00', 47, 20, NULL, NULL, 'In stock', 0, 'salt', 1, '2026-12-04 03:35:52', '2026-12-10 05:17:01'),
(5725, 465, 'India Gate Basmati Rice Feast Rozzana 1kg', '8901000000064', 'Grocery', 'Authentic India Gate Basmati Rice Feast Rozzana 1kg for neighbourhood retail customers.', '95.00', '80.00', 26, 15, NULL, NULL, 'In stock', 0, 'sheaf_of_rice', 1, '2026-12-04 03:35:52', '2026-12-09 06:45:18'),
(5726, 465, 'Maggi 2-Minute Masala Noodles 280g', '8901000000071', 'Snacks', 'Authentic Maggi 2-Minute Masala Noodles 280g for neighbourhood retail customers.', '55.00', '46.00', 55, 25, NULL, NULL, 'In stock', 0, 'noodles', 1, '2026-12-04 03:35:52', '2026-12-10 05:01:18'),
(5727, 465, 'Parle-G Original Gluco Biscuits 250g', '8901000000088', 'Snacks', 'Authentic Parle-G Original Gluco Biscuits 250g for neighbourhood retail customers.', '30.00', '25.00', 62, 30, NULL, NULL, 'In stock', 0, 'cookie', 1, '2026-12-04 03:35:52', '2026-12-10 05:17:01'),
(5728, 465, 'Lay\'s India\'s Magic Masala Potato Chips 50g', 'SKU-SNAC-C45FC', 'Snacks', 'Authentic Lay\'s India\'s Magic Masala Potato Chips 50g for neighbourhood retail customers.', '20.00', '16.00', 52, 25, NULL, NULL, 'In stock', 0, 'potato_chips', 0, '2026-12-04 03:35:52', '2026-12-11 09:05:41'),
(5729, 465, 'Tata Tea Premium Leaf Tea 500g', '8901000000095', 'Beverages', 'Authentic Tata Tea Premium Leaf Tea 500g for neighbourhood retail customers.', '260.00', '225.00', 25, 15, NULL, NULL, 'In stock', 0, 'tea_cup', 1, '2026-12-04 03:35:52', '2026-12-11 09:05:41'),
(5730, 465, 'Surf Excel Easy Wash Detergent Powder 1kg', 'SKU-HOUS-83179', 'Household', 'Authentic Surf Excel Easy Wash Detergent Powder 1kg for neighbourhood retail customers.', '145.00', '125.00', 29, 15, NULL, NULL, 'In stock', 0, 'soap_bar', 0, '2026-12-04 03:35:52', '2026-12-08 04:41:28'),
(5731, 465, 'Vim Dishwash Liquid Gel Lemon 500ml', 'SKU-HOUS-0D37F', 'Household', 'Authentic Vim Dishwash Liquid Gel Lemon 500ml for neighbourhood retail customers.', '115.00', '98.00', 33, 15, NULL, NULL, 'In stock', 0, 'lotion_bottle', 0, '2026-12-04 03:35:52', '2026-12-11 09:12:40'),
(5732, 465, 'Modern White Sandwich Bread 400g', 'SKU-BAKE-1626B', 'Bakery', 'Authentic Modern White Sandwich Bread 400g for neighbourhood retail customers.', '45.00', '38.00', 38, 20, '2026-12-04', '2026-12-11', 'In stock', 0, 'bread', 0, '2026-12-04 03:35:52', '2026-12-11 09:12:40'),
(5733, 465, 'Farm Fresh Red Onions 1kg', 'SKU-VEGE-8091F', 'Vegetables', 'Authentic Farm Fresh Red Onions 1kg for neighbourhood retail customers.', '35.00', '28.00', 48, 25, '2026-12-05', '2026-12-15', 'In stock', 0, 'onion', 0, '2026-12-04 03:35:52', '2026-12-10 03:22:36'),
(5734, 465, 'New Crop Washed Potatoes 1kg', 'SKU-VEGE-E3671', 'Vegetables', 'Authentic New Crop Washed Potatoes 1kg for neighbourhood retail customers.', '30.00', '24.00', 44, 25, '2026-12-09', '2026-12-19', 'In stock', 0, 'potato', 0, '2026-12-04 03:35:52', '2026-12-15 03:04:03'),
(5735, 465, 'Tata Sampann Unpolished Toor Dal 1kg', '8901000000101', 'Grocery', 'Authentic Tata Sampann Unpolished Toor Dal 1kg for neighbourhood retail customers.', '175.00', '150.00', 30, 20, NULL, NULL, 'In stock', 0, 'sheaf_of_rice', 1, '2026-12-04 03:35:52', '2026-12-08 04:41:28'),
(5736, 465, 'Britannia Good Day Cashew Cookies 200g', 'SKU-SNAC-7EBFB', 'Snacks', 'Authentic Britannia Good Day Cashew Cookies 200g for neighbourhood retail customers.', '45.00', '38.00', 26, 25, NULL, NULL, 'In stock', 0, 'cookie', 0, '2026-12-04 03:35:52', '2026-12-08 04:41:28'),
(5737, 465, 'Brooke Bond Red Label Tea 250g', 'SKU-BEVE-91186', 'Beverages', 'Authentic Brooke Bond Red Label Tea 250g for neighbourhood retail customers.', '130.00', '112.00', 23, 20, NULL, NULL, 'In stock', 0, 'tea_cup', 0, '2026-12-04 03:35:52', '2026-12-09 06:44:17'),
(5738, 465, 'Colgate Strong Teeth Dental Toothpaste 200g', 'SKU-PERS-33B0B', 'Personal Care', 'Authentic Colgate Strong Teeth Dental Toothpaste 200g for neighbourhood retail customers.', '125.00', '105.00', 5, 20, NULL, NULL, 'Low stock · Minimum 20', 0, 'toothbrush', 0, '2026-12-04 03:35:52', '2026-12-08 04:41:28'),
(5739, 465, 'Fresh Hybrid Tomatoes 1kg', '8901000000118', 'Vegetables', 'Authentic Fresh Hybrid Tomatoes 1kg for neighbourhood retail customers.', '40.00', '32.00', 37, 25, '2026-12-03', '2026-12-05', 'In stock', 0, 'tomato', 1, '2026-12-04 03:35:52', '2026-12-14 07:50:27'),
(5740, 465, 'Colin Glass Cleaner Spray 500ml', 'SKU-HOUS-EC2FD', 'Household', 'Authentic Colin Glass Cleaner Spray 500ml for Cleaning the glass', '94.50', '88.00', 23, 5, NULL, NULL, 'In stock', 0, 'lotion_bottle', 0, '2026-12-04 03:35:52', '2026-12-08 04:41:28'),
(5741, 465, 'Head & Shoulders Anti-Dandruff Shampoo 180ml', 'SKU-PERS-EA3C2', 'Personal Care', 'Authentic Head & Shoulders Anti-Dandruff Shampoo 180ml for neighbourhood retail customers.', '185.00', '155.00', 19, 5, NULL, NULL, 'In stock', 0, 'lotion_bottle', 0, '2026-12-04 03:35:52', '2026-12-08 04:41:28'),
(5742, 465, 'Real Fruit Power Mixed Fruit Juice 1L', '8901000000125', 'Beverages', 'Authentic Real Fruit Power Mixed Fruit Juice 1L for neighbourhood retail customers.', '120.00', '100.00', 20, 5, NULL, NULL, 'In stock', 0, 'cup_with_straw', 1, '2026-12-04 03:35:52', '2026-12-09 05:26:48'),
(5743, 465, 'Nescafe Classic Instant Coffee 50g', 'SKU-BEVE-D1A4F', 'Beverages', 'Authentic Nescafe Classic Instant Coffee 50g for neighbourhood retail customers.', '170.00', '145.00', 15, 5, NULL, NULL, 'In stock', 0, 'tea_cup', 0, '2026-12-04 03:35:52', '2026-12-09 04:15:47'),
(5744, 465, 'Dettol Original Liquid Handwash 200ml', 'SKU-PERS-3FDB2', 'Personal Care', 'Authentic Dettol Original Liquid Handwash 200ml for neighbourhood retail customers.', '99.00', '82.00', 21, 5, NULL, NULL, 'In stock', 0, 'bath_soap', 0, '2026-12-04 03:35:52', '2026-12-11 09:11:02'),
(5745, 465, 'Nandini Pure Ghee 500ml', 'SKU-DAIR-C12BE', 'Dairy', 'Authentic Nandini Pure Ghee 500ml for neighbourhood retail customers.', '310.00', '275.00', 27, 15, '2026-12-03', '2026-12-31', 'In stock', 0, 'butter', 1, '2026-12-04 03:35:52', '2026-12-10 03:22:36'),
(5746, 465, 'Amul Salted Butter 100g', 'SKU-DAIR-4556D', 'Dairy', 'Authentic Amul Salted Butter 100g for neighbourhood retail customers.', '58.00', '52.00', 41, 10, '2026-12-03', '2026-12-05', 'In stock', 0, 'butter', 0, '2026-12-04 03:35:52', '2026-12-14 07:44:22'),
(5747, 465, 'Haldiram\'s Nagpur Bhujia Sev 400g', 'SKU-SNAC-3D233', 'Snacks', 'Authentic Haldiram\'s Nagpur Bhujia Sev 400g for neighbourhood retail customers.', '110.00', '92.00', 25, 10, NULL, NULL, 'In stock', 0, 'sev_bhujia', 0, '2026-12-04 03:35:52', '2026-12-09 06:44:31'),
(5748, 465, 'Dove Cream Beauty Bathing Soap 100g', 'SKU-PERS-92C9F', 'Personal Care', 'Authentic Dove Cream Beauty Bathing Soap 100g for neighbourhood retail customers.', '62.00', '52.00', 27, 12, NULL, NULL, 'In stock', 0, 'soap_bar', 0, '2026-12-04 03:35:52', '2026-12-11 09:11:02'),
(5749, 465, 'Britannia Rusk Toast 300g', 'SKU-BAKE-711B5', 'Bakery', 'Authentic Britannia Rusk Toast 300g for neighbourhood retail customers.', '50.00', '42.00', 31, 12, '2026-12-03', '2027-01-24', 'In stock', 0, 'cookie', 0, '2026-12-04 03:35:52', '2026-12-10 03:22:36'),
(5824, 465, 'Amul Milk - 500 ml', 'DAI-001', 'General', NULL, '30.00', '27.00', 49, 10, NULL, NULL, 'In stock', 0, 'milk_bottle', 0, '2026-12-10 03:33:17', '2026-12-11 09:05:41');

-- --------------------------------------------------------

--
-- Table structure for table `product_batches`
--

CREATE TABLE `product_batches` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(11) NOT NULL,
  `units` int(11) NOT NULL DEFAULT 0,
  `mfg_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `source` enum('migration','add','receive','import','manual') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `reorder_order_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_batches`
--

INSERT INTO `product_batches` (`id`, `shop_owner_id`, `product_id`, `units`, `mfg_date`, `expiry_date`, `source`, `reorder_order_id`, `created_at`) VALUES
(1, 465, 5720, 0, '2026-11-22', '2026-12-06', 'migration', NULL, '2026-12-14 12:16:03'),
(2, 465, 5721, 19, '2026-12-10', '2027-01-31', 'migration', NULL, '2026-12-14 12:16:03'),
(3, 465, 5732, 38, '2026-12-04', '2026-12-11', 'migration', NULL, '2026-12-14 12:16:03'),
(4, 465, 5733, 48, '2026-12-05', '2026-12-15', 'migration', NULL, '2026-12-14 12:16:03'),
(5, 465, 5734, 44, '2026-12-09', '2026-12-19', 'migration', NULL, '2026-12-14 12:16:03'),
(6, 465, 5739, 7, '2026-12-03', '2026-12-05', 'migration', NULL, '2026-12-14 12:16:03'),
(7, 465, 5745, 27, '2026-12-03', '2026-12-31', 'migration', NULL, '2026-12-14 12:16:03'),
(8, 465, 5746, 20, '2026-12-03', '2026-12-05', 'migration', NULL, '2026-12-14 12:16:03'),
(9, 465, 5749, 31, '2026-12-03', '2027-01-24', 'migration', NULL, '2026-12-14 12:16:03'),
(16, 465, 5746, 21, '2026-12-15', '2027-01-15', 'manual', NULL, '2026-12-14 13:14:03'),
(17, 465, 5739, 30, NULL, '2027-01-03', 'receive', 511, '2026-12-14 13:19:10');

-- --------------------------------------------------------

--
-- Table structure for table `product_offers`
--

CREATE TABLE `product_offers` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(11) NOT NULL,
  `batch_id` int(11) DEFAULT NULL,
  `plan_type` enum('gentle','balanced','aggressive') COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `schedule_json` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','stopped','completed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `stopped_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_offers`
--

INSERT INTO `product_offers` (`id`, `shop_owner_id`, `product_id`, `batch_id`, `plan_type`, `start_date`, `end_date`, `schedule_json`, `status`, `created_at`, `stopped_at`) VALUES
(1, 465, 5746, NULL, 'gentle', '2026-12-11', '2027-01-06', '[{\"date\":\"2026-12-11\",\"pct\":5},{\"date\":\"2026-12-12\",\"pct\":5},{\"date\":\"2026-12-13\",\"pct\":5},{\"date\":\"2026-12-14\",\"pct\":5},{\"date\":\"2026-12-15\",\"pct\":5},{\"date\":\"2026-12-16\",\"pct\":5},{\"date\":\"2026-12-17\",\"pct\":5},{\"date\":\"2026-12-18\",\"pct\":5},{\"date\":\"2026-12-19\",\"pct\":5},{\"date\":\"2026-12-20\",\"pct\":5},{\"date\":\"2026-12-21\",\"pct\":5},{\"date\":\"2026-12-22\",\"pct\":5},{\"date\":\"2026-12-23\",\"pct\":5},{\"date\":\"2026-12-24\",\"pct\":5},{\"date\":\"2026-12-25\",\"pct\":5},{\"date\":\"2026-12-26\",\"pct\":5},{\"date\":\"2026-12-27\",\"pct\":5},{\"date\":\"2026-12-28\",\"pct\":5},{\"date\":\"2026-12-29\",\"pct\":5},{\"date\":\"2026-12-30\",\"pct\":5},{\"date\":\"2026-12-31\",\"pct\":5},{\"date\":\"2027-01-01\",\"pct\":5},{\"date\":\"2027-01-02\",\"pct\":5},{\"date\":\"2027-01-03\",\"pct\":5},{\"date\":\"2027-01-04\",\"pct\":5},{\"date\":\"2027-01-05\",\"pct\":5},{\"date\":\"2027-01-06\",\"pct\":5}]', 'stopped', '2026-12-11 12:49:29', '2026-12-11 13:25:52'),
(2, 465, 5746, NULL, 'gentle', '2026-12-11', '2027-01-06', '[{\"date\":\"2026-12-11\",\"pct\":5},{\"date\":\"2026-12-12\",\"pct\":5},{\"date\":\"2026-12-13\",\"pct\":5},{\"date\":\"2026-12-14\",\"pct\":5},{\"date\":\"2026-12-15\",\"pct\":5},{\"date\":\"2026-12-16\",\"pct\":5},{\"date\":\"2026-12-17\",\"pct\":5},{\"date\":\"2026-12-18\",\"pct\":5},{\"date\":\"2026-12-19\",\"pct\":5},{\"date\":\"2026-12-20\",\"pct\":5},{\"date\":\"2026-12-21\",\"pct\":5},{\"date\":\"2026-12-22\",\"pct\":5},{\"date\":\"2026-12-23\",\"pct\":5},{\"date\":\"2026-12-24\",\"pct\":5},{\"date\":\"2026-12-25\",\"pct\":5},{\"date\":\"2026-12-26\",\"pct\":5},{\"date\":\"2026-12-27\",\"pct\":5},{\"date\":\"2026-12-28\",\"pct\":5},{\"date\":\"2026-12-29\",\"pct\":5},{\"date\":\"2026-12-30\",\"pct\":5},{\"date\":\"2026-12-31\",\"pct\":5},{\"date\":\"2027-01-01\",\"pct\":5},{\"date\":\"2027-01-02\",\"pct\":5},{\"date\":\"2027-01-03\",\"pct\":5},{\"date\":\"2027-01-04\",\"pct\":5},{\"date\":\"2027-01-05\",\"pct\":5},{\"date\":\"2027-01-06\",\"pct\":5}]', 'stopped', '2026-12-11 14:33:36', '2026-12-11 14:36:20'),
(3, 465, 5746, NULL, 'gentle', '2026-12-11', '2027-01-06', '[{\"date\":\"2026-12-11\",\"pct\":5},{\"date\":\"2026-12-12\",\"pct\":5},{\"date\":\"2026-12-13\",\"pct\":5},{\"date\":\"2026-12-14\",\"pct\":5},{\"date\":\"2026-12-15\",\"pct\":5},{\"date\":\"2026-12-16\",\"pct\":5},{\"date\":\"2026-12-17\",\"pct\":5},{\"date\":\"2026-12-18\",\"pct\":5},{\"date\":\"2026-12-19\",\"pct\":5},{\"date\":\"2026-12-20\",\"pct\":5},{\"date\":\"2026-12-21\",\"pct\":5},{\"date\":\"2026-12-22\",\"pct\":5},{\"date\":\"2026-12-23\",\"pct\":5},{\"date\":\"2026-12-24\",\"pct\":5},{\"date\":\"2026-12-25\",\"pct\":5},{\"date\":\"2026-12-26\",\"pct\":5},{\"date\":\"2026-12-27\",\"pct\":5},{\"date\":\"2026-12-28\",\"pct\":5},{\"date\":\"2026-12-29\",\"pct\":5},{\"date\":\"2026-12-30\",\"pct\":5},{\"date\":\"2026-12-31\",\"pct\":5},{\"date\":\"2027-01-01\",\"pct\":5},{\"date\":\"2027-01-02\",\"pct\":5},{\"date\":\"2027-01-03\",\"pct\":5},{\"date\":\"2027-01-04\",\"pct\":5},{\"date\":\"2027-01-05\",\"pct\":5},{\"date\":\"2027-01-06\",\"pct\":5}]', 'completed', '2026-12-11 14:36:23', NULL),
(4, 465, 5734, 5, 'aggressive', '2026-12-15', '2026-12-18', '[{\"date\":\"2026-12-15\",\"pct\":5},{\"date\":\"2026-12-16\",\"pct\":8},{\"date\":\"2026-12-17\",\"pct\":12},{\"date\":\"2026-12-18\",\"pct\":15}]', 'active', '2026-12-15 08:33:33', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `order_no` varchar(50) NOT NULL,
  `status` enum('placed','received','cancelled') NOT NULL DEFAULT 'placed',
  `total_estimated_cost` decimal(10,2) DEFAULT NULL,
  `total_items` int(11) NOT NULL DEFAULT 0,
  `total_units` int(11) NOT NULL DEFAULT 0,
  `received_at` datetime DEFAULT NULL,
  `received_by_staff_id` int(10) UNSIGNED DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `shop_owner_id`, `order_no`, `status`, `total_estimated_cost`, `total_items`, `total_units`, `received_at`, `received_by_staff_id`, `notes`, `created_at`, `updated_at`) VALUES
(502, 465, 'PO-2026-001', 'received', '12000.00', 2, 55, '2026-12-04 09:51:43', NULL, 'Urgent replenishment order for low and out-of-stock items', '2026-12-02 08:30:00', '2026-12-04 04:21:43'),
(503, 465, 'PO-2026-002', 'received', '7380.00', 3, 70, '2026-11-26 16:30:00', NULL, 'Monthly inventory restock from Metro Cash & Carry', '2026-11-24 05:30:00', '2026-12-04 03:35:52'),
(504, 465, 'PO-2026-003', 'cancelled', '4888.00', 4, 75, NULL, NULL, NULL, '2026-12-07 03:33:20', '2026-12-07 03:35:08'),
(505, 465, 'PO-2026-004', 'received', '2128.00', 1, 19, '2026-12-09 12:14:17', 2, NULL, '2026-12-07 03:35:58', '2026-12-09 06:44:17'),
(506, 465, 'PO-2026-005', 'received', '64.00', 1, 2, '2026-12-09 12:14:15', 2, NULL, '2026-12-07 03:38:54', '2026-12-09 06:44:15'),
(507, 465, 'PO-2026-006', 'received', '760.00', 1, 20, '2026-12-07 10:33:41', NULL, NULL, '2026-12-07 05:03:34', '2026-12-07 05:03:41'),
(508, 465, 'PO-2026-007', 'received', '1000.00', 1, 20, '2026-12-10 14:03:15', NULL, NULL, '2026-12-10 08:19:52', '2026-12-10 08:33:15'),
(510, 465, 'PO-2026-008', 'received', '676.00', 1, 13, '2026-12-14 13:08:55', NULL, NULL, '2026-12-14 07:38:30', '2026-12-14 07:38:55'),
(511, 465, 'PO-2026-009', 'received', '1056.00', 1, 33, '2026-12-14 13:19:10', NULL, NULL, '2026-12-14 07:48:47', '2026-12-14 07:49:10');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_items`
--

CREATE TABLE `purchase_order_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `purchase_order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL,
  `cost_price` decimal(10,2) DEFAULT NULL,
  `line_estimated_cost` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `purchase_order_items`
--

INSERT INTO `purchase_order_items` (`id`, `purchase_order_id`, `product_id`, `quantity`, `cost_price`, `line_estimated_cost`) VALUES
(459, 502, 5745, 30, '275.00', '8250.00'),
(460, 502, 5735, 25, '150.00', '3750.00'),
(461, 503, 5722, 20, '215.00', '4300.00'),
(462, 503, 5723, 20, '118.00', '2360.00'),
(463, 503, 5724, 30, '24.00', '720.00'),
(464, 504, 5737, 15, '112.00', '1680.00'),
(465, 504, 5739, 24, '32.00', '768.00'),
(466, 504, 5736, 20, '38.00', '760.00'),
(467, 504, 5738, 16, '105.00', '1680.00'),
(468, 505, 5737, 19, '112.00', '2128.00'),
(469, 506, 5739, 2, '32.00', '64.00'),
(470, 507, 5736, 20, '38.00', '760.00'),
(471, 508, 5721, 20, '50.00', '1000.00'),
(473, 510, 5746, 13, '52.00', '676.00'),
(474, 511, 5739, 33, '32.00', '1056.00');

-- --------------------------------------------------------

--
-- Table structure for table `push_log`
--

CREATE TABLE `push_log` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_id` int(10) UNSIGNED NOT NULL,
  `dedupe_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `push_log`
--

INSERT INTO `push_log` (`id`, `shop_id`, `dedupe_key`, `sent_at`) VALUES
(1058, 465, 'staff_request:1', '2026-12-07 03:32:47'),
(1059, 465, 'low_stock:5738:2026-12-07', '2026-12-07 04:29:07'),
(1060, 465, 'low_stock:5739:2026-12-07', '2026-12-07 04:29:07'),
(1067, 465, 'low_stock:5739:2026-12-08', '2026-12-08 04:41:28'),
(1068, 465, 'low_stock:5738:2026-12-08', '2026-12-08 04:41:28'),
(1069, 465, 'low_stock:5737:2026-12-08', '2026-12-08 04:41:28'),
(1070, 465, 'low_stock:5739:2026-12-09', '2026-12-09 05:26:48'),
(1072, 465, 'expiry:expired:2026-12-10', '2026-12-10 03:27:19'),
(1073, 465, 'expiry:urgent:2026-12-10', '2026-12-10 03:27:19'),
(1086, 465, 'low_stock:5738:2026-12-10', '2026-12-10 03:33:25'),
(1087, 465, 'low_stock:5739:2026-12-10', '2026-12-10 03:33:25'),
(1564, 465, 'expiry:expired:2026-12-11', '2026-12-11 02:48:55'),
(1565, 465, 'expiry:urgent:2026-12-11', '2026-12-11 02:48:56'),
(1798, 465, 'expiry:expired:2026-12-14', '2026-12-14 06:50:39'),
(1799, 465, 'expiry:urgent:2026-12-14', '2026-12-14 06:50:40'),
(1916, 465, 'low_stock:5739:2026-12-14', '2026-12-14 07:49:52'),
(2023, 465, 'expiry:expired:2026-12-15', '2026-12-15 02:43:02'),
(2024, 465, 'expiry:urgent:2026-12-15', '2026-12-15 02:43:02');

-- --------------------------------------------------------

--
-- Table structure for table `rate_limits`
--

CREATE TABLE `rate_limits` (
  `id` int(10) UNSIGNED NOT NULL,
  `action` varchar(50) NOT NULL,
  `identifier` varchar(191) NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `attempted_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `rate_limits`
--

INSERT INTO `rate_limits` (`id`, `action`, `identifier`, `ip_address`, `attempted_at`) VALUES
(438, 'unknown_email', 'ananya@example.com', '::1', '2026-12-10 08:56:20'),
(439, 'unknown_email', 'ananya@example.com', '::1', '2026-12-10 09:03:17'),
(440, 'staff_login_failed', 'mvn', '180.235.121.242', '2026-12-10 10:46:18'),
(441, 'unknown_email', 'ananya@example.com', '::1', '2026-12-11 08:47:47'),
(442, 'unknown_email', 'daksh@example.com', '::1', '2026-12-11 08:47:47');

-- --------------------------------------------------------

--
-- Table structure for table `recommendation_responses`
--

CREATE TABLE `recommendation_responses` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `recommendation_type` enum('slow_moving','product_pair','reorder') NOT NULL,
  `product_id_1` int(10) UNSIGNED NOT NULL,
  `product_id_2` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `action` enum('accepted','dismissed') NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `recommendation_responses`
--

INSERT INTO `recommendation_responses` (`id`, `shop_owner_id`, `recommendation_type`, `product_id_1`, `product_id_2`, `action`, `notes`, `created_at`, `updated_at`) VALUES
(198, 465, 'product_pair', 5722, 5734, 'accepted', NULL, '2026-12-04 08:47:19', '2026-12-04 08:47:19'),
(199, 465, 'product_pair', 5728, 5736, 'accepted', NULL, '2026-12-07 05:04:46', '2026-12-07 05:04:46'),
(200, 465, 'slow_moving', 5740, 0, 'accepted', NULL, '2026-12-08 02:49:19', '2026-12-08 02:49:19');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `bill_no` varchar(50) NOT NULL,
  `source` varchar(20) NOT NULL DEFAULT 'app',
  `created_by_staff_id` int(10) UNSIGNED DEFAULT NULL,
  `sale_date` datetime NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `bundle_discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `applied_offers_json` text DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `shop_owner_id`, `bill_no`, `source`, `created_by_staff_id`, `sale_date`, `total_amount`, `bundle_discount`, `applied_offers_json`, `notes`, `created_at`) VALUES
(8367, 465, 'DEMO-20261103-001', 'demo', NULL, '2026-11-03 13:27:15', '1009.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8368, 465, 'DEMO-20261103-002', 'demo', NULL, '2026-11-03 15:44:15', '704.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8369, 465, 'DEMO-20261104-001', 'demo', NULL, '2026-11-04 12:27:15', '1246.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8370, 465, 'DEMO-20261104-002', 'demo', NULL, '2026-11-04 16:44:15', '1376.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8371, 465, 'DEMO-20261105-001', 'demo', NULL, '2026-11-05 13:27:15', '1382.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8372, 465, 'DEMO-20261105-002', 'demo', NULL, '2026-11-05 15:44:15', '813.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8373, 465, 'DEMO-20261106-001', 'demo', NULL, '2026-11-06 12:27:15', '1185.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8374, 465, 'DEMO-20261106-002', 'demo', NULL, '2026-11-06 16:44:15', '947.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8375, 465, 'DEMO-20261107-001', 'demo', NULL, '2026-11-07 13:27:15', '1747.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8376, 465, 'DEMO-20261107-002', 'demo', NULL, '2026-11-07 15:44:15', '1396.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8377, 465, 'DEMO-20261107-003', 'demo', NULL, '2026-11-07 19:21:15', '1484.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8378, 465, 'DEMO-20261108-001', 'demo', NULL, '2026-11-08 13:27:15', '2406.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8379, 465, 'DEMO-20261108-002', 'demo', NULL, '2026-11-08 15:44:15', '1291.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8380, 465, 'DEMO-20261108-003', 'demo', NULL, '2026-11-08 19:21:15', '959.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8381, 465, 'DEMO-20261109-001', 'demo', NULL, '2026-11-09 12:27:15', '875.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8382, 465, 'DEMO-20261109-002', 'demo', NULL, '2026-11-09 16:44:15', '947.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8383, 465, 'DEMO-20261110-001', 'demo', NULL, '2026-11-10 13:27:15', '1424.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8384, 465, 'DEMO-20261110-002', 'demo', NULL, '2026-11-10 15:44:15', '704.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8385, 465, 'DEMO-20261111-001', 'demo', NULL, '2026-11-11 12:27:15', '936.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8386, 465, 'DEMO-20261111-002', 'demo', NULL, '2026-11-11 16:44:15', '1376.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8387, 465, 'DEMO-20261112-001', 'demo', NULL, '2026-11-12 13:27:15', '1692.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8388, 465, 'DEMO-20261112-002', 'demo', NULL, '2026-11-12 15:44:15', '813.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8389, 465, 'DEMO-20261113-001', 'demo', NULL, '2026-11-13 12:27:15', '875.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8390, 465, 'DEMO-20261113-002', 'demo', NULL, '2026-11-13 16:44:15', '947.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8391, 465, 'DEMO-20261114-001', 'demo', NULL, '2026-11-14 13:27:15', '2122.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8392, 465, 'DEMO-20261114-002', 'demo', NULL, '2026-11-14 15:44:15', '1396.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8393, 465, 'DEMO-20261114-003', 'demo', NULL, '2026-11-14 19:21:15', '1484.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8394, 465, 'DEMO-20261115-001', 'demo', NULL, '2026-11-15 13:27:15', '2096.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8395, 465, 'DEMO-20261115-002', 'demo', NULL, '2026-11-15 15:44:15', '1291.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8396, 465, 'DEMO-20261115-003', 'demo', NULL, '2026-11-15 19:21:15', '959.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8397, 465, 'DEMO-20261116-001', 'demo', NULL, '2026-11-16 12:27:15', '1305.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8398, 465, 'DEMO-20261116-002', 'demo', NULL, '2026-11-16 16:44:15', '947.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8399, 465, 'DEMO-20261117-001', 'demo', NULL, '2026-11-17 13:27:15', '1009.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8400, 465, 'DEMO-20261117-002', 'demo', NULL, '2026-11-17 15:44:15', '704.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8401, 465, 'DEMO-20261118-001', 'demo', NULL, '2026-11-18 12:27:15', '1246.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8402, 465, 'DEMO-20261118-002', 'demo', NULL, '2026-11-18 16:44:15', '1376.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8403, 465, 'DEMO-20261119-001', 'demo', NULL, '2026-11-19 13:27:15', '1487.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8404, 465, 'DEMO-20261119-002', 'demo', NULL, '2026-11-19 15:44:15', '813.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8405, 465, 'DEMO-20261120-001', 'demo', NULL, '2026-11-20 12:27:15', '1185.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8406, 465, 'DEMO-20261120-002', 'demo', NULL, '2026-11-20 16:44:15', '947.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8407, 465, 'DEMO-20261121-001', 'demo', NULL, '2026-11-21 13:27:15', '1627.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8408, 465, 'DEMO-20261121-002', 'demo', NULL, '2026-11-21 15:44:15', '1396.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8409, 465, 'DEMO-20261121-003', 'demo', NULL, '2026-11-21 19:21:15', '1484.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8410, 465, 'DEMO-20261122-001', 'demo', NULL, '2026-11-22 13:27:15', '2406.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8411, 465, 'DEMO-20261122-002', 'demo', NULL, '2026-11-22 15:44:15', '1291.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8412, 465, 'DEMO-20261122-003', 'demo', NULL, '2026-11-22 19:21:15', '959.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8413, 465, 'DEMO-20261123-001', 'demo', NULL, '2026-11-23 12:27:15', '995.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8414, 465, 'DEMO-20261123-002', 'demo', NULL, '2026-11-23 16:44:15', '947.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8415, 465, 'DEMO-20261124-001', 'demo', NULL, '2026-11-24 13:27:15', '1319.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8416, 465, 'DEMO-20261124-002', 'demo', NULL, '2026-11-24 15:44:15', '704.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8417, 465, 'DEMO-20261125-001', 'demo', NULL, '2026-11-25 12:27:15', '936.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8418, 465, 'DEMO-20261125-002', 'demo', NULL, '2026-11-25 16:44:15', '1376.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8419, 465, 'DEMO-20261126-001', 'demo', NULL, '2026-11-26 13:27:15', '1692.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8420, 465, 'DEMO-20261126-002', 'demo', NULL, '2026-11-26 15:44:15', '813.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8421, 465, 'DEMO-20261127-001', 'demo', NULL, '2026-11-27 12:27:15', '1060.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8422, 465, 'DEMO-20261127-002', 'demo', NULL, '2026-11-27 16:44:15', '947.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8423, 465, 'DEMO-20261128-001', 'demo', NULL, '2026-11-28 13:27:15', '1937.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8424, 465, 'DEMO-20261128-002', 'demo', NULL, '2026-11-28 15:44:15', '1396.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8425, 465, 'DEMO-20261128-003', 'demo', NULL, '2026-11-28 19:21:15', '1484.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8426, 465, 'DEMO-20261129-001', 'demo', NULL, '2026-11-29 13:27:15', '2096.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8427, 465, 'DEMO-20261129-002', 'demo', NULL, '2026-11-29 15:44:15', '1291.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8428, 465, 'DEMO-20261129-003', 'demo', NULL, '2026-11-29 19:21:15', '959.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8429, 465, 'DEMO-20261130-001', 'demo', NULL, '2026-11-30 12:27:15', '670.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8430, 465, 'DEMO-20261130-002', 'demo', NULL, '2026-11-30 16:44:15', '947.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8431, 465, 'DEMO-20261201-001', 'demo', NULL, '2026-12-01 13:27:15', '699.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8432, 465, 'DEMO-20261201-002', 'demo', NULL, '2026-12-01 15:44:15', '704.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8433, 465, 'DEMO-20261202-001', 'demo', NULL, '2026-12-02 12:27:15', '746.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8434, 465, 'DEMO-20261202-002', 'demo', NULL, '2026-12-02 16:44:15', '1376.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8435, 465, 'DEMO-20261203-001', 'demo', NULL, '2026-12-03 13:27:15', '1072.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8436, 465, 'DEMO-20261203-002', 'demo', NULL, '2026-12-03 15:44:15', '813.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8437, 465, 'DEMO-20261204-001', 'demo', NULL, '2026-12-04 09:15:10', '565.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8438, 465, 'DEMO-20261204-002', 'demo', NULL, '2026-12-04 10:25:10', '947.00', '0.00', NULL, 'Point of Sale transaction', '2026-12-04 03:35:52'),
(8442, 465, 'APP-20261204-133529-9QKA', 'app', NULL, '2026-12-04 13:38:59', '165.00', '0.00', NULL, NULL, '2026-12-04 08:08:59'),
(8443, 465, 'WEB-20261204-141711-MGQZ', 'web', NULL, '2026-12-04 14:18:00', '307.50', '27.50', '[{\"offer_id\":13,\"product_id_1\":5722,\"product_id_2\":5734,\"product_1_name\":\"Aashirvaad Shudh Chakki Atta 5kg\",\"product_2_name\":\"New Crop Washed Potatoes 1kg\",\"applications\":1,\"discount_per_bundle\":27.5,\"discount_amount\":27.5}]', NULL, '2026-12-04 08:48:00'),
(8444, 465, 'APP-20261205-090539-2R2P', 'app', NULL, '2026-12-05 09:05:07', '407.00', '0.00', NULL, NULL, '2026-12-05 03:35:07'),
(8462, 465, 'INV-000001', 'web', NULL, '2026-12-05 10:38:32', '272.00', '0.00', NULL, NULL, '2026-12-05 05:08:32'),
(8463, 465, 'INV-000002', 'app', NULL, '2026-12-05 12:52:55', '689.00', '0.00', NULL, NULL, '2026-12-05 07:22:55'),
(8464, 465, 'INV-000003', 'web', 1, '2026-12-07 08:39:17', '328.00', '0.00', NULL, NULL, '2026-12-07 03:09:17'),
(8465, 465, 'INV-000004', 'web', 1, '2026-12-07 08:47:57', '409.50', '27.50', '[{\"offer_id\":13,\"product_id_1\":5722,\"product_id_2\":5734,\"product_1_name\":\"Aashirvaad Shudh Chakki Atta 5kg\",\"product_2_name\":\"New Crop Washed Potatoes 1kg\",\"applications\":1,\"discount_per_bundle\":27.5,\"discount_amount\":27.5}]', NULL, '2026-12-07 03:17:57'),
(8466, 465, 'INV-000005', 'web', 1, '2026-12-07 08:48:32', '328.00', '0.00', NULL, NULL, '2026-12-07 03:18:32'),
(8467, 465, 'INV-000006', 'web', 1, '2026-12-07 08:52:31', '56.00', '0.00', NULL, NULL, '2026-12-07 03:22:31'),
(8468, 465, 'INV-000007', 'web', NULL, '2026-12-07 09:55:42', '625.50', '27.50', '[{\"offer_id\":13,\"product_id_1\":5722,\"product_id_2\":5734,\"product_1_name\":\"Aashirvaad Shudh Chakki Atta 5kg\",\"product_2_name\":\"New Crop Washed Potatoes 1kg\",\"applications\":1,\"discount_per_bundle\":27.5,\"discount_amount\":27.5}]', NULL, '2026-12-07 04:25:42'),
(8469, 465, 'INV-000008', 'app', NULL, '2026-12-07 09:59:07', '393.00', '0.00', NULL, NULL, '2026-12-07 04:29:07'),
(8470, 465, 'INV-000009', 'app', NULL, '2026-12-07 10:35:23', '58.50', '6.50', '[{\"offer_id\":16,\"product_id_1\":5728,\"product_id_2\":5736,\"product_1_name\":\"Lay\'s India\'s Magic Masala Potato Chips 50g\",\"product_2_name\":\"Britannia Good Day Cashew Cookies 200g\",\"applications\":1,\"discount_per_bundle\":6.5,\"discount_amount\":6.5}]', NULL, '2026-12-07 05:05:23'),
(8471, 465, 'INV-000010', 'web', 1, '2026-12-08 10:11:28', '3060.50', '34.00', '[{\"offer_id\":13,\"product_id_1\":5722,\"product_id_2\":5734,\"product_1_name\":\"Aashirvaad Shudh Chakki Atta 5kg\",\"product_2_name\":\"New Crop Washed Potatoes 1kg\",\"applications\":1,\"discount_per_bundle\":27.5,\"discount_amount\":27.5},{\"offer_id\":16,\"product_id_1\":5728,\"product_id_2\":5736,\"product_1_name\":\"Lay\'s India\'s Magic Masala Potato Chips 50g\",\"product_2_name\":\"Britannia Good Day Cashew Cookies 200g\",\"applications\":1,\"discount_per_bundle\":6.5,\"discount_amount\":6.5}]', NULL, '2026-12-08 04:41:28'),
(8472, 465, 'INV-000011', 'app', NULL, '2026-12-08 12:23:09', '218.00', '0.00', NULL, NULL, '2026-12-08 06:53:09'),
(8473, 465, 'INV-000012', 'web', NULL, '2026-12-09 09:45:47', '422.00', '0.00', NULL, NULL, '2026-12-09 04:15:47'),
(8474, 465, 'INV-000013', 'web', 1, '2026-12-09 10:56:48', '447.00', '0.00', NULL, NULL, '2026-12-09 05:26:48'),
(8475, 465, 'INV-000014', 'web', 2, '2026-12-09 12:14:31', '460.00', '0.00', NULL, NULL, '2026-12-09 06:44:31'),
(8476, 465, 'INV-000015', 'web', 2, '2026-12-09 12:15:18', '380.00', '0.00', NULL, NULL, '2026-12-09 06:45:18'),
(8477, 465, 'INV-000016', 'web', 2, '2026-12-09 12:24:11', '505.00', '0.00', NULL, NULL, '2026-12-09 06:54:11'),
(8478, 465, 'INV-000017', 'web', NULL, '2026-12-10 10:31:18', '85.00', '0.00', NULL, NULL, '2026-12-10 05:01:18'),
(8479, 465, 'INV-000018', 'web', 1, '2026-12-10 10:47:01', '438.00', '0.00', NULL, NULL, '2026-12-10 05:17:01'),
(8504, 465, 'INV-000019', 'app', NULL, '2026-12-11 12:49:52', '55.00', '0.00', NULL, NULL, '2026-12-11 07:19:52'),
(8505, 465, 'INV-000020', 'web', NULL, '2026-12-11 14:35:41', '666.00', '0.00', NULL, NULL, '2026-12-11 09:05:41'),
(8506, 465, 'INV-000021', 'web', NULL, '2026-12-11 14:41:02', '246.00', '0.00', NULL, NULL, '2026-12-11 09:11:02'),
(8507, 465, 'INV-000022', 'app', NULL, '2026-12-11 14:42:40', '160.00', '0.00', NULL, NULL, '2026-12-11 09:12:40'),
(8516, 465, 'INV-000023', 'web', NULL, '2026-12-14 13:14:22', '116.00', '0.00', NULL, NULL, '2026-12-14 07:44:22'),
(8517, 465, 'INV-000024', 'app', NULL, '2026-12-14 13:19:52', '120.00', '0.00', NULL, NULL, '2026-12-14 07:49:52'),
(8526, 465, 'INV-000025', 'web', NULL, '2026-12-15 08:34:03', '87.00', '0.00', NULL, NULL, '2026-12-15 03:04:03');

-- --------------------------------------------------------

--
-- Table structure for table `sales_items`
--

CREATE TABLE `sales_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `sale_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `original_price` decimal(10,2) DEFAULT NULL,
  `offer_discount_pct` decimal(5,2) DEFAULT NULL,
  `offer_id` int(10) UNSIGNED DEFAULT NULL,
  `batch_id` int(11) DEFAULT NULL,
  `line_total` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `sales_items`
--

INSERT INTO `sales_items` (`id`, `sale_id`, `product_id`, `quantity`, `unit_price`, `original_price`, `offer_discount_pct`, `offer_id`, `batch_id`, `line_total`) VALUES
(24904, 8367, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(24905, 8367, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(24906, 8367, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(24907, 8367, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(24908, 8367, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(24909, 8367, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(24910, 8367, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(24911, 8367, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(24912, 8367, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(24913, 8368, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(24914, 8368, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(24915, 8368, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(24916, 8368, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(24917, 8368, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(24918, 8368, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(24919, 8369, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(24920, 8369, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(24921, 8369, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(24922, 8369, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(24923, 8369, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(24924, 8369, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(24925, 8369, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(24926, 8369, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(24927, 8370, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(24928, 8370, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(24929, 8370, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(24930, 8370, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(24931, 8370, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(24932, 8370, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(24933, 8370, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(24934, 8370, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(24935, 8370, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(24936, 8370, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(24937, 8370, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(24938, 8371, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(24939, 8371, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(24940, 8371, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(24941, 8371, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(24942, 8371, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(24943, 8371, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(24944, 8371, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(24945, 8371, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(24946, 8371, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(24947, 8371, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(24948, 8371, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(24949, 8371, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(24950, 8372, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(24951, 8372, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(24952, 8372, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(24953, 8372, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(24954, 8372, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(24955, 8372, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(24956, 8372, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(24957, 8372, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(24958, 8373, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(24959, 8373, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(24960, 8373, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(24961, 8373, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(24962, 8373, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(24963, 8373, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(24964, 8373, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(24965, 8373, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(24966, 8373, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(24967, 8373, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(24968, 8374, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(24969, 8374, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(24970, 8374, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(24971, 8374, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(24972, 8374, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(24973, 8374, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(24974, 8374, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(24975, 8375, 5730, 2, '145.00', NULL, NULL, NULL, NULL, '290.00'),
(24976, 8375, 5731, 2, '115.00', NULL, NULL, NULL, NULL, '230.00'),
(24977, 8375, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(24978, 8375, 5748, 2, '62.00', NULL, NULL, NULL, NULL, '124.00'),
(24979, 8375, 5721, 2, '56.00', NULL, NULL, NULL, NULL, '112.00'),
(24980, 8375, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(24981, 8375, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(24982, 8375, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(24983, 8375, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(24984, 8375, 5749, 2, '50.00', NULL, NULL, NULL, NULL, '100.00'),
(24985, 8375, 5742, 1, '120.00', NULL, NULL, NULL, NULL, '120.00'),
(24986, 8376, 5720, 3, '27.00', NULL, NULL, NULL, NULL, '81.00'),
(24987, 8376, 5732, 3, '45.00', NULL, NULL, NULL, NULL, '135.00'),
(24988, 8376, 5729, 2, '260.00', NULL, NULL, NULL, NULL, '520.00'),
(24989, 8376, 5727, 4, '30.00', NULL, NULL, NULL, NULL, '120.00'),
(24990, 8376, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(24991, 8376, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(24992, 8376, 5747, 2, '110.00', NULL, NULL, NULL, NULL, '220.00'),
(24993, 8377, 5722, 2, '245.00', NULL, NULL, NULL, NULL, '490.00'),
(24994, 8377, 5723, 2, '135.00', NULL, NULL, NULL, NULL, '270.00'),
(24995, 8377, 5724, 3, '28.00', NULL, NULL, NULL, NULL, '84.00'),
(24996, 8377, 5733, 3, '35.00', NULL, NULL, NULL, NULL, '105.00'),
(24997, 8377, 5734, 3, '30.00', NULL, NULL, NULL, NULL, '90.00'),
(24998, 8377, 5739, 2, '40.00', NULL, NULL, NULL, NULL, '80.00'),
(24999, 8377, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25000, 8377, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25001, 8378, 5722, 2, '245.00', NULL, NULL, NULL, NULL, '490.00'),
(25002, 8378, 5723, 2, '135.00', NULL, NULL, NULL, NULL, '270.00'),
(25003, 8378, 5724, 3, '28.00', NULL, NULL, NULL, NULL, '84.00'),
(25004, 8378, 5733, 3, '35.00', NULL, NULL, NULL, NULL, '105.00'),
(25005, 8378, 5734, 3, '30.00', NULL, NULL, NULL, NULL, '90.00'),
(25006, 8378, 5739, 2, '40.00', NULL, NULL, NULL, NULL, '80.00'),
(25007, 8378, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25008, 8378, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25009, 8378, 5721, 2, '56.00', NULL, NULL, NULL, NULL, '112.00'),
(25010, 8378, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25011, 8378, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25012, 8378, 5749, 2, '50.00', NULL, NULL, NULL, NULL, '100.00'),
(25013, 8379, 5726, 3, '55.00', NULL, NULL, NULL, NULL, '165.00'),
(25014, 8379, 5728, 3, '20.00', NULL, NULL, NULL, NULL, '60.00'),
(25015, 8379, 5736, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25016, 8379, 5746, 2, '58.00', NULL, NULL, NULL, NULL, '116.00'),
(25017, 8379, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25018, 8379, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25019, 8379, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25020, 8379, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25021, 8379, 5747, 2, '110.00', NULL, NULL, NULL, NULL, '220.00'),
(25022, 8380, 5730, 2, '145.00', NULL, NULL, NULL, NULL, '290.00'),
(25023, 8380, 5731, 2, '115.00', NULL, NULL, NULL, NULL, '230.00'),
(25024, 8380, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25025, 8380, 5748, 2, '62.00', NULL, NULL, NULL, NULL, '124.00'),
(25026, 8380, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25027, 8381, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25028, 8381, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25029, 8381, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25030, 8381, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25031, 8381, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25032, 8381, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25033, 8381, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25034, 8381, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25035, 8381, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25036, 8381, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25037, 8382, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25038, 8382, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25039, 8382, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25040, 8382, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25041, 8382, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25042, 8382, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25043, 8382, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25044, 8383, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25045, 8383, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25046, 8383, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25047, 8383, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25048, 8383, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25049, 8383, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25050, 8383, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25051, 8383, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25052, 8383, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25053, 8383, 5740, 1, '105.00', NULL, NULL, NULL, NULL, '105.00'),
(25054, 8384, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(25055, 8384, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25056, 8384, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25057, 8384, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25058, 8384, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25059, 8384, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25060, 8385, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(25061, 8385, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25062, 8385, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25063, 8385, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25064, 8385, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25065, 8385, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25066, 8385, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25067, 8385, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25068, 8386, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25069, 8386, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25070, 8386, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25071, 8386, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(25072, 8386, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25073, 8386, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25074, 8386, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25075, 8386, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25076, 8386, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25077, 8386, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25078, 8386, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25079, 8387, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25080, 8387, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25081, 8387, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25082, 8387, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(25083, 8387, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25084, 8387, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25085, 8387, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25086, 8387, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25087, 8387, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25088, 8387, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25089, 8387, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25090, 8387, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25091, 8388, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25092, 8388, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25093, 8388, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25094, 8388, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25095, 8388, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25096, 8388, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25097, 8388, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25098, 8388, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25099, 8389, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25100, 8389, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25101, 8389, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25102, 8389, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25103, 8389, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25104, 8389, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25105, 8389, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25106, 8389, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25107, 8389, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25108, 8389, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25109, 8390, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25110, 8390, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25111, 8390, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25112, 8390, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25113, 8390, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25114, 8390, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25115, 8390, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25116, 8391, 5730, 2, '145.00', NULL, NULL, NULL, NULL, '290.00'),
(25117, 8391, 5731, 2, '115.00', NULL, NULL, NULL, NULL, '230.00'),
(25118, 8391, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25119, 8391, 5748, 2, '62.00', NULL, NULL, NULL, NULL, '124.00'),
(25120, 8391, 5721, 2, '56.00', NULL, NULL, NULL, NULL, '112.00'),
(25121, 8391, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25122, 8391, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25123, 8391, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25124, 8391, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25125, 8391, 5749, 2, '50.00', NULL, NULL, NULL, NULL, '100.00'),
(25126, 8391, 5741, 1, '185.00', NULL, NULL, NULL, NULL, '185.00'),
(25127, 8392, 5720, 3, '27.00', NULL, NULL, NULL, NULL, '81.00'),
(25128, 8392, 5732, 3, '45.00', NULL, NULL, NULL, NULL, '135.00'),
(25129, 8392, 5729, 2, '260.00', NULL, NULL, NULL, NULL, '520.00'),
(25130, 8392, 5727, 4, '30.00', NULL, NULL, NULL, NULL, '120.00'),
(25131, 8392, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25132, 8392, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25133, 8392, 5747, 2, '110.00', NULL, NULL, NULL, NULL, '220.00'),
(25134, 8393, 5722, 2, '245.00', NULL, NULL, NULL, NULL, '490.00'),
(25135, 8393, 5723, 2, '135.00', NULL, NULL, NULL, NULL, '270.00'),
(25136, 8393, 5724, 3, '28.00', NULL, NULL, NULL, NULL, '84.00'),
(25137, 8393, 5733, 3, '35.00', NULL, NULL, NULL, NULL, '105.00'),
(25138, 8393, 5734, 3, '30.00', NULL, NULL, NULL, NULL, '90.00'),
(25139, 8393, 5739, 2, '40.00', NULL, NULL, NULL, NULL, '80.00'),
(25140, 8393, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25141, 8393, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25142, 8394, 5722, 2, '245.00', NULL, NULL, NULL, NULL, '490.00'),
(25143, 8394, 5723, 2, '135.00', NULL, NULL, NULL, NULL, '270.00'),
(25144, 8394, 5724, 3, '28.00', NULL, NULL, NULL, NULL, '84.00'),
(25145, 8394, 5733, 3, '35.00', NULL, NULL, NULL, NULL, '105.00'),
(25146, 8394, 5734, 3, '30.00', NULL, NULL, NULL, NULL, '90.00'),
(25147, 8394, 5739, 2, '40.00', NULL, NULL, NULL, NULL, '80.00'),
(25148, 8394, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25149, 8394, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25150, 8394, 5721, 2, '56.00', NULL, NULL, NULL, NULL, '112.00'),
(25151, 8394, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25152, 8394, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25153, 8394, 5749, 2, '50.00', NULL, NULL, NULL, NULL, '100.00'),
(25154, 8395, 5726, 3, '55.00', NULL, NULL, NULL, NULL, '165.00'),
(25155, 8395, 5728, 3, '20.00', NULL, NULL, NULL, NULL, '60.00'),
(25156, 8395, 5736, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25157, 8395, 5746, 2, '58.00', NULL, NULL, NULL, NULL, '116.00'),
(25158, 8395, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25159, 8395, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25160, 8395, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25161, 8395, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25162, 8395, 5747, 2, '110.00', NULL, NULL, NULL, NULL, '220.00'),
(25163, 8396, 5730, 2, '145.00', NULL, NULL, NULL, NULL, '290.00'),
(25164, 8396, 5731, 2, '115.00', NULL, NULL, NULL, NULL, '230.00'),
(25165, 8396, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25166, 8396, 5748, 2, '62.00', NULL, NULL, NULL, NULL, '124.00'),
(25167, 8396, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25168, 8397, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25169, 8397, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25170, 8397, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25171, 8397, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25172, 8397, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25173, 8397, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25174, 8397, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25175, 8397, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25176, 8397, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25177, 8397, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25178, 8397, 5742, 1, '120.00', NULL, NULL, NULL, NULL, '120.00'),
(25179, 8398, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25180, 8398, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25181, 8398, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25182, 8398, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25183, 8398, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25184, 8398, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25185, 8398, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25186, 8399, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25187, 8399, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25188, 8399, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25189, 8399, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25190, 8399, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25191, 8399, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25192, 8399, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25193, 8399, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25194, 8399, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25195, 8400, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(25196, 8400, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25197, 8400, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25198, 8400, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25199, 8400, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25200, 8400, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25201, 8401, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(25202, 8401, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25203, 8401, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25204, 8401, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25205, 8401, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25206, 8401, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25207, 8401, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25208, 8401, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25209, 8402, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25210, 8402, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25211, 8402, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25212, 8402, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(25213, 8402, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25214, 8402, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25215, 8402, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25216, 8402, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25217, 8402, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25218, 8402, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25219, 8402, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25220, 8403, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25221, 8403, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25222, 8403, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25223, 8403, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(25224, 8403, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25225, 8403, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25226, 8403, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25227, 8403, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25228, 8403, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25229, 8403, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25230, 8403, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25231, 8403, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25232, 8403, 5740, 1, '105.00', NULL, NULL, NULL, NULL, '105.00'),
(25233, 8404, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25234, 8404, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25235, 8404, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25236, 8404, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25237, 8404, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25238, 8404, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25239, 8404, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25240, 8404, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25241, 8405, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25242, 8405, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25243, 8405, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25244, 8405, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25245, 8405, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25246, 8405, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25247, 8405, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25248, 8405, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25249, 8405, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25250, 8405, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25251, 8406, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25252, 8406, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25253, 8406, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25254, 8406, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25255, 8406, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25256, 8406, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25257, 8406, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25258, 8407, 5730, 2, '145.00', NULL, NULL, NULL, NULL, '290.00'),
(25259, 8407, 5731, 2, '115.00', NULL, NULL, NULL, NULL, '230.00'),
(25260, 8407, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25261, 8407, 5748, 2, '62.00', NULL, NULL, NULL, NULL, '124.00'),
(25262, 8407, 5721, 2, '56.00', NULL, NULL, NULL, NULL, '112.00'),
(25263, 8407, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25264, 8407, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25265, 8407, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25266, 8407, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25267, 8407, 5749, 2, '50.00', NULL, NULL, NULL, NULL, '100.00'),
(25268, 8408, 5720, 3, '27.00', NULL, NULL, NULL, NULL, '81.00'),
(25269, 8408, 5732, 3, '45.00', NULL, NULL, NULL, NULL, '135.00'),
(25270, 8408, 5729, 2, '260.00', NULL, NULL, NULL, NULL, '520.00'),
(25271, 8408, 5727, 4, '30.00', NULL, NULL, NULL, NULL, '120.00'),
(25272, 8408, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25273, 8408, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25274, 8408, 5747, 2, '110.00', NULL, NULL, NULL, NULL, '220.00'),
(25275, 8409, 5722, 2, '245.00', NULL, NULL, NULL, NULL, '490.00'),
(25276, 8409, 5723, 2, '135.00', NULL, NULL, NULL, NULL, '270.00'),
(25277, 8409, 5724, 3, '28.00', NULL, NULL, NULL, NULL, '84.00'),
(25278, 8409, 5733, 3, '35.00', NULL, NULL, NULL, NULL, '105.00'),
(25279, 8409, 5734, 3, '30.00', NULL, NULL, NULL, NULL, '90.00'),
(25280, 8409, 5739, 2, '40.00', NULL, NULL, NULL, NULL, '80.00'),
(25281, 8409, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25282, 8409, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25283, 8410, 5722, 2, '245.00', NULL, NULL, NULL, NULL, '490.00'),
(25284, 8410, 5723, 2, '135.00', NULL, NULL, NULL, NULL, '270.00'),
(25285, 8410, 5724, 3, '28.00', NULL, NULL, NULL, NULL, '84.00'),
(25286, 8410, 5733, 3, '35.00', NULL, NULL, NULL, NULL, '105.00'),
(25287, 8410, 5734, 3, '30.00', NULL, NULL, NULL, NULL, '90.00'),
(25288, 8410, 5739, 2, '40.00', NULL, NULL, NULL, NULL, '80.00'),
(25289, 8410, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25290, 8410, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25291, 8410, 5721, 2, '56.00', NULL, NULL, NULL, NULL, '112.00'),
(25292, 8410, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25293, 8410, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25294, 8410, 5749, 2, '50.00', NULL, NULL, NULL, NULL, '100.00'),
(25295, 8411, 5726, 3, '55.00', NULL, NULL, NULL, NULL, '165.00'),
(25296, 8411, 5728, 3, '20.00', NULL, NULL, NULL, NULL, '60.00'),
(25297, 8411, 5736, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25298, 8411, 5746, 2, '58.00', NULL, NULL, NULL, NULL, '116.00'),
(25299, 8411, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25300, 8411, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25301, 8411, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25302, 8411, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25303, 8411, 5747, 2, '110.00', NULL, NULL, NULL, NULL, '220.00'),
(25304, 8412, 5730, 2, '145.00', NULL, NULL, NULL, NULL, '290.00'),
(25305, 8412, 5731, 2, '115.00', NULL, NULL, NULL, NULL, '230.00'),
(25306, 8412, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25307, 8412, 5748, 2, '62.00', NULL, NULL, NULL, NULL, '124.00'),
(25308, 8412, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25309, 8413, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25310, 8413, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25311, 8413, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25312, 8413, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25313, 8413, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25314, 8413, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25315, 8413, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25316, 8413, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25317, 8413, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25318, 8413, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25319, 8413, 5742, 1, '120.00', NULL, NULL, NULL, NULL, '120.00'),
(25320, 8414, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25321, 8414, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25322, 8414, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25323, 8414, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25324, 8414, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25325, 8414, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25326, 8414, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25327, 8415, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25328, 8415, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25329, 8415, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25330, 8415, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25331, 8415, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25332, 8415, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25333, 8415, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25334, 8415, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25335, 8415, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25336, 8416, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(25337, 8416, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25338, 8416, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25339, 8416, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25340, 8416, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25341, 8416, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25342, 8417, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(25343, 8417, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25344, 8417, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25345, 8417, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25346, 8417, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25347, 8417, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25348, 8417, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25349, 8417, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25350, 8418, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25351, 8418, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25352, 8418, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25353, 8418, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(25354, 8418, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25355, 8418, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25356, 8418, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25357, 8418, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25358, 8418, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25359, 8418, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25360, 8418, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25361, 8419, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25362, 8419, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25363, 8419, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25364, 8419, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(25365, 8419, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25366, 8419, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25367, 8419, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25368, 8419, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25369, 8419, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25370, 8419, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25371, 8419, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25372, 8419, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25373, 8420, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25374, 8420, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25375, 8420, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25376, 8420, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25377, 8420, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25378, 8420, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25379, 8420, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25380, 8420, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25381, 8421, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25382, 8421, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25383, 8421, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25384, 8421, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25385, 8421, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25386, 8421, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25387, 8421, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25388, 8421, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25389, 8421, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25390, 8421, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25391, 8421, 5741, 1, '185.00', NULL, NULL, NULL, NULL, '185.00'),
(25392, 8422, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25393, 8422, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25394, 8422, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25395, 8422, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25396, 8422, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25397, 8422, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25398, 8422, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25399, 8423, 5730, 2, '145.00', NULL, NULL, NULL, NULL, '290.00'),
(25400, 8423, 5731, 2, '115.00', NULL, NULL, NULL, NULL, '230.00'),
(25401, 8423, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25402, 8423, 5748, 2, '62.00', NULL, NULL, NULL, NULL, '124.00'),
(25403, 8423, 5721, 2, '56.00', NULL, NULL, NULL, NULL, '112.00'),
(25404, 8423, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25405, 8423, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25406, 8423, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25407, 8423, 5745, 2, '310.00', NULL, NULL, NULL, NULL, '620.00'),
(25408, 8423, 5749, 2, '50.00', NULL, NULL, NULL, NULL, '100.00'),
(25409, 8424, 5720, 3, '27.00', NULL, NULL, NULL, NULL, '81.00'),
(25410, 8424, 5732, 3, '45.00', NULL, NULL, NULL, NULL, '135.00'),
(25411, 8424, 5729, 2, '260.00', NULL, NULL, NULL, NULL, '520.00'),
(25412, 8424, 5727, 4, '30.00', NULL, NULL, NULL, NULL, '120.00'),
(25413, 8424, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25414, 8424, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25415, 8424, 5747, 2, '110.00', NULL, NULL, NULL, NULL, '220.00'),
(25416, 8425, 5722, 2, '245.00', NULL, NULL, NULL, NULL, '490.00'),
(25417, 8425, 5723, 2, '135.00', NULL, NULL, NULL, NULL, '270.00'),
(25418, 8425, 5724, 3, '28.00', NULL, NULL, NULL, NULL, '84.00'),
(25419, 8425, 5733, 3, '35.00', NULL, NULL, NULL, NULL, '105.00'),
(25420, 8425, 5734, 3, '30.00', NULL, NULL, NULL, NULL, '90.00'),
(25421, 8425, 5739, 2, '40.00', NULL, NULL, NULL, NULL, '80.00'),
(25422, 8425, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25423, 8425, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25424, 8426, 5722, 2, '245.00', NULL, NULL, NULL, NULL, '490.00'),
(25425, 8426, 5723, 2, '135.00', NULL, NULL, NULL, NULL, '270.00'),
(25426, 8426, 5724, 3, '28.00', NULL, NULL, NULL, NULL, '84.00'),
(25427, 8426, 5733, 3, '35.00', NULL, NULL, NULL, NULL, '105.00'),
(25428, 8426, 5734, 3, '30.00', NULL, NULL, NULL, NULL, '90.00'),
(25429, 8426, 5739, 2, '40.00', NULL, NULL, NULL, NULL, '80.00'),
(25430, 8426, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25431, 8426, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25432, 8426, 5721, 2, '56.00', NULL, NULL, NULL, NULL, '112.00'),
(25433, 8426, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25434, 8426, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25435, 8426, 5749, 2, '50.00', NULL, NULL, NULL, NULL, '100.00'),
(25436, 8427, 5726, 3, '55.00', NULL, NULL, NULL, NULL, '165.00'),
(25437, 8427, 5728, 3, '20.00', NULL, NULL, NULL, NULL, '60.00'),
(25438, 8427, 5736, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25439, 8427, 5746, 2, '58.00', NULL, NULL, NULL, NULL, '116.00'),
(25440, 8427, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25441, 8427, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25442, 8427, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25443, 8427, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25444, 8427, 5747, 2, '110.00', NULL, NULL, NULL, NULL, '220.00'),
(25445, 8428, 5730, 2, '145.00', NULL, NULL, NULL, NULL, '290.00'),
(25446, 8428, 5731, 2, '115.00', NULL, NULL, NULL, NULL, '230.00'),
(25447, 8428, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25448, 8428, 5748, 2, '62.00', NULL, NULL, NULL, NULL, '124.00'),
(25449, 8428, 5725, 2, '95.00', NULL, NULL, NULL, NULL, '190.00'),
(25450, 8429, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25451, 8429, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25452, 8429, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25453, 8429, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25454, 8429, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25455, 8429, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25456, 8429, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25457, 8429, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25458, 8429, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25459, 8429, 5740, 1, '105.00', NULL, NULL, NULL, NULL, '105.00'),
(25460, 8430, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25461, 8430, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25462, 8430, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25463, 8430, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25464, 8430, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25465, 8430, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25466, 8430, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25467, 8431, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25468, 8431, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25469, 8431, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25470, 8431, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25471, 8431, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25472, 8431, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25473, 8431, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25474, 8431, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25475, 8432, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(25476, 8432, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25477, 8432, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25478, 8432, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25479, 8432, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25480, 8432, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25481, 8433, 5720, 2, '27.00', NULL, NULL, NULL, NULL, '54.00'),
(25482, 8433, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25483, 8433, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25484, 8433, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25485, 8433, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25486, 8433, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25487, 8433, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25488, 8433, 5742, 1, '120.00', NULL, NULL, NULL, NULL, '120.00'),
(25489, 8434, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25490, 8434, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25491, 8434, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25492, 8434, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(25493, 8434, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25494, 8434, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25495, 8434, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25496, 8434, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25497, 8434, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25498, 8434, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25499, 8434, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25500, 8435, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25501, 8435, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25502, 8435, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25503, 8435, 5733, 2, '35.00', NULL, NULL, NULL, NULL, '70.00'),
(25504, 8435, 5734, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25505, 8435, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25506, 8435, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25507, 8435, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25508, 8435, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25509, 8435, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25510, 8435, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25511, 8436, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25512, 8436, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25513, 8436, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25514, 8436, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25515, 8436, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25516, 8436, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25517, 8436, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25518, 8436, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25519, 8437, 5726, 2, '55.00', NULL, NULL, NULL, NULL, '110.00'),
(25520, 8437, 5728, 2, '20.00', NULL, NULL, NULL, NULL, '40.00'),
(25521, 8437, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25522, 8437, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25523, 8437, 5727, 2, '30.00', NULL, NULL, NULL, NULL, '60.00'),
(25524, 8437, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25525, 8437, 5732, 2, '45.00', NULL, NULL, NULL, NULL, '90.00'),
(25526, 8437, 5724, 2, '28.00', NULL, NULL, NULL, NULL, '56.00'),
(25527, 8437, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25528, 8438, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25529, 8438, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25530, 8438, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25531, 8438, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25532, 8438, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25533, 8438, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25534, 8438, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25539, 8442, 5726, 3, '55.00', NULL, NULL, NULL, NULL, '165.00'),
(25540, 8443, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25541, 8443, 5734, 3, '30.00', NULL, NULL, NULL, NULL, '90.00'),
(25542, 8444, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25543, 8444, 5720, 1, '27.00', NULL, NULL, NULL, NULL, '27.00'),
(25544, 8444, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25565, 8462, 5720, 1, '27.00', NULL, NULL, NULL, NULL, '27.00'),
(25566, 8462, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25567, 8463, 5744, 1, '99.00', NULL, NULL, NULL, NULL, '99.00'),
(25568, 8463, 5743, 1, '170.00', NULL, NULL, NULL, NULL, '170.00'),
(25569, 8463, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25570, 8463, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25571, 8464, 5720, 1, '27.00', NULL, NULL, NULL, NULL, '27.00'),
(25572, 8464, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25573, 8464, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25574, 8465, 5720, 1, '27.00', NULL, NULL, NULL, NULL, '27.00'),
(25575, 8465, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25576, 8465, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25577, 8465, 5734, 1, '30.00', NULL, NULL, NULL, NULL, '30.00'),
(25578, 8466, 5720, 1, '27.00', NULL, NULL, NULL, NULL, '27.00'),
(25579, 8466, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25580, 8466, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25581, 8467, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25582, 8468, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25583, 8468, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25584, 8468, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25585, 8468, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25586, 8468, 5734, 1, '30.00', NULL, NULL, NULL, NULL, '30.00'),
(25587, 8469, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25588, 8469, 5724, 1, '28.00', NULL, NULL, NULL, NULL, '28.00'),
(25589, 8469, 5733, 1, '35.00', NULL, NULL, NULL, NULL, '35.00'),
(25590, 8469, 5734, 1, '30.00', NULL, NULL, NULL, NULL, '30.00'),
(25591, 8469, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25592, 8469, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25593, 8470, 5728, 1, '20.00', NULL, NULL, NULL, NULL, '20.00'),
(25594, 8470, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25595, 8471, 5720, 1, '27.00', NULL, NULL, NULL, NULL, '27.00'),
(25596, 8471, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25597, 8471, 5740, 1, '94.50', NULL, NULL, NULL, NULL, '94.50'),
(25598, 8471, 5738, 1, '125.00', NULL, NULL, NULL, NULL, '125.00'),
(25599, 8471, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25600, 8471, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25601, 8471, 5749, 1, '50.00', NULL, NULL, NULL, NULL, '50.00'),
(25602, 8471, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25603, 8471, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25604, 8471, 5744, 1, '99.00', NULL, NULL, NULL, NULL, '99.00'),
(25605, 8471, 5743, 1, '170.00', NULL, NULL, NULL, NULL, '170.00'),
(25606, 8471, 5742, 1, '120.00', NULL, NULL, NULL, NULL, '120.00'),
(25607, 8471, 5741, 1, '185.00', NULL, NULL, NULL, NULL, '185.00'),
(25608, 8471, 5737, 1, '130.00', NULL, NULL, NULL, NULL, '130.00'),
(25609, 8471, 5736, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25610, 8471, 5735, 1, '175.00', NULL, NULL, NULL, NULL, '175.00'),
(25611, 8471, 5734, 1, '30.00', NULL, NULL, NULL, NULL, '30.00'),
(25612, 8471, 5733, 1, '35.00', NULL, NULL, NULL, NULL, '35.00'),
(25613, 8471, 5732, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25614, 8471, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25615, 8471, 5730, 1, '145.00', NULL, NULL, NULL, NULL, '145.00'),
(25616, 8471, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25617, 8471, 5728, 1, '20.00', NULL, NULL, NULL, NULL, '20.00'),
(25618, 8471, 5727, 1, '30.00', NULL, NULL, NULL, NULL, '30.00'),
(25619, 8471, 5726, 1, '55.00', NULL, NULL, NULL, NULL, '55.00'),
(25620, 8471, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25621, 8471, 5724, 1, '28.00', NULL, NULL, NULL, NULL, '28.00'),
(25622, 8471, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25623, 8471, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25624, 8471, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25625, 8472, 5720, 1, '27.00', NULL, NULL, NULL, NULL, '27.00'),
(25626, 8472, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25627, 8472, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25628, 8473, 5743, 1, '170.00', NULL, NULL, NULL, NULL, '170.00'),
(25629, 8473, 5744, 1, '99.00', NULL, NULL, NULL, NULL, '99.00'),
(25630, 8473, 5746, 1, '58.00', NULL, NULL, NULL, NULL, '58.00'),
(25631, 8473, 5725, 1, '95.00', NULL, NULL, NULL, NULL, '95.00'),
(25632, 8474, 5720, 1, '27.00', NULL, NULL, NULL, NULL, '27.00'),
(25633, 8474, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25634, 8474, 5742, 1, '120.00', NULL, NULL, NULL, NULL, '120.00'),
(25635, 8474, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25636, 8475, 5739, 1, '40.00', NULL, NULL, NULL, NULL, '40.00'),
(25637, 8475, 5747, 1, '110.00', NULL, NULL, NULL, NULL, '110.00'),
(25638, 8475, 5745, 1, '310.00', NULL, NULL, NULL, NULL, '310.00'),
(25639, 8476, 5725, 4, '95.00', NULL, NULL, NULL, NULL, '380.00'),
(25640, 8477, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25641, 8477, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25642, 8478, 5726, 1, '55.00', NULL, NULL, NULL, NULL, '55.00'),
(25643, 8478, 5727, 1, '30.00', NULL, NULL, NULL, NULL, '30.00'),
(25644, 8479, 5724, 1, '28.00', NULL, NULL, NULL, NULL, '28.00'),
(25645, 8479, 5723, 1, '135.00', NULL, NULL, NULL, NULL, '135.00'),
(25646, 8479, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25647, 8479, 5727, 1, '30.00', NULL, NULL, NULL, NULL, '30.00'),
(25696, 8504, 5746, 1, '55.00', '58.00', '5.00', 1, NULL, '55.00'),
(25697, 8505, 5746, 1, '55.00', '58.00', '5.00', 2, NULL, '55.00'),
(25698, 8505, 5824, 1, '30.00', NULL, NULL, NULL, NULL, '30.00'),
(25699, 8505, 5721, 1, '56.00', NULL, NULL, NULL, NULL, '56.00'),
(25700, 8505, 5722, 1, '245.00', NULL, NULL, NULL, NULL, '245.00'),
(25701, 8505, 5729, 1, '260.00', NULL, NULL, NULL, NULL, '260.00'),
(25702, 8505, 5728, 1, '20.00', NULL, NULL, NULL, NULL, '20.00'),
(25703, 8506, 5744, 1, '99.00', NULL, NULL, NULL, NULL, '99.00'),
(25704, 8506, 5748, 1, '62.00', NULL, NULL, NULL, NULL, '62.00'),
(25705, 8506, 5734, 1, '30.00', NULL, NULL, NULL, NULL, '30.00'),
(25706, 8506, 5746, 1, '55.00', '58.00', '5.00', 3, NULL, '55.00'),
(25707, 8507, 5731, 1, '115.00', NULL, NULL, NULL, NULL, '115.00'),
(25708, 8507, 5732, 1, '45.00', NULL, NULL, NULL, NULL, '45.00'),
(25725, 8516, 5746, 2, '58.00', NULL, NULL, NULL, NULL, '116.00'),
(25726, 8517, 5739, 3, '40.00', NULL, NULL, NULL, NULL, '120.00'),
(25743, 8526, 5734, 3, '29.00', '30.00', '3.00', 4, 5, '87.00');

-- --------------------------------------------------------

--
-- Table structure for table `staff_accounts`
--

CREATE TABLE `staff_accounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(20) NOT NULL,
  `pin_hash` varchar(255) NOT NULL,
  `status` enum('active','disabled') NOT NULL DEFAULT 'active',
  `failed_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `staff_accounts`
--

INSERT INTO `staff_accounts` (`id`, `shop_owner_id`, `name`, `username`, `pin_hash`, `status`, `failed_attempts`, `locked_until`, `created_at`, `last_login_at`) VALUES
(1, 465, 'Raj Sharma', 'raju.bhai', '$2y$10$tr3gRPh2xpQ/SUZpCfVpy.ck0xoPuJrMmuYtknxDPPFDRmcMh.NI.', 'active', 0, NULL, '2026-12-07 03:03:50', '2026-12-14 12:39:17'),
(2, 465, 'Kishore', 'kite12', '$2y$10$OzANXuAtLNMu5FmBszDnD.95ivap5Sb4.ovuMvfSclCtftX4v4T2W', 'active', 0, NULL, '2026-12-09 06:43:24', '2026-12-09 12:13:52');

-- --------------------------------------------------------

--
-- Table structure for table `staff_stock_requests`
--

CREATE TABLE `staff_stock_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `staff_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `note` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `staff_stock_requests`
--

INSERT INTO `staff_stock_requests` (`id`, `shop_owner_id`, `staff_id`, `product_id`, `note`, `created_at`) VALUES
(1, 465, 1, 5737, NULL, '2026-12-07 03:32:47');

-- --------------------------------------------------------

--
-- Table structure for table `stock_write_offs`
--

CREATE TABLE `stock_write_offs` (
  `id` int(10) UNSIGNED NOT NULL,
  `shop_owner_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(11) NOT NULL,
  `units` int(11) NOT NULL DEFAULT 0,
  `cost_value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'expired',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_write_offs`
--

INSERT INTO `stock_write_offs` (`id`, `shop_owner_id`, `product_id`, `units`, `cost_value`, `reason`, `created_at`) VALUES
(1, 465, 5721, 29, '1450.00', 'expired', '2026-12-10 13:49:21'),
(2, 465, 5720, 37, '888.00', 'expired', '2026-12-14 12:43:26');

-- --------------------------------------------------------

--
-- Table structure for table `tokens`
--

CREATE TABLE `tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `staff_id` int(10) UNSIGNED DEFAULT NULL,
  `role` enum('owner','staff') NOT NULL DEFAULT 'owner',
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `tokens`
--

INSERT INTO `tokens` (`id`, `user_id`, `staff_id`, `role`, `token_hash`, `expires_at`, `created_at`) VALUES
(1785, 465, NULL, 'owner', '40633ffa5f6712cb7eb85ff71fe73108f538a0c403ed1e397787b8ae253948f4', '2026-12-14 04:03:17', '2026-12-07 03:03:17'),
(1788, 465, 1, 'staff', '1b993c18e244e596dd53b6395936d1f39d6fc12099b457f0eebd2d0621a3e7e7', '2026-12-07 21:02:33', '2026-12-07 03:32:33'),
(1791, 465, NULL, 'owner', 'd58b1a25e7526363a059368e8bb711990c992469c57c1c9e2c12bf3da3099e8b', '2026-12-14 06:02:54', '2026-12-07 05:02:54'),
(1795, 465, NULL, 'owner', 'f36cdfc9eb138c3dd59c9832f4eb3cbde996351eb3852f221aeba8e2b87aa6d7', '2026-12-15 05:41:59', '2026-12-08 04:41:59'),
(1801, 465, 2, 'staff', '1b9a876f1240c9ba69db685d08b489f4a6a1289fe08b314652c5bc290279d964', '2026-12-10 00:13:52', '2026-12-09 06:43:52'),
(1804, 465, NULL, 'owner', 'fcbb391d96966f86b695c6da0b98b6fcc383b2381af1239555c1402534c8f1f5', '2026-12-17 06:15:46', '2026-12-10 05:15:46'),
(1822, 465, NULL, 'owner', '8a9ae5e17e5c942e1f2812988581699cc1e40a97a73c3edb01269ce3d3268797', '2026-12-21 08:10:11', '2026-12-14 07:10:11');

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `low_stock_alerts` tinyint(1) NOT NULL DEFAULT 1,
  `ai_recommendations` tinyint(1) NOT NULL DEFAULT 1,
  `daily_sales_summary` tinyint(1) NOT NULL DEFAULT 1,
  `weekly_email_digest` tinyint(1) NOT NULL DEFAULT 0,
  `theme_mode` varchar(20) NOT NULL DEFAULT 'SYSTEM',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `lead_time_days` int(10) UNSIGNED NOT NULL DEFAULT 2,
  `safety_days` int(10) UNSIGNED NOT NULL DEFAULT 3,
  `cover_days` int(10) UNSIGNED NOT NULL DEFAULT 7,
  `min_history_days` int(10) UNSIGNED NOT NULL DEFAULT 30,
  `slow_moving_threshold_days` int(10) UNSIGNED NOT NULL DEFAULT 60,
  `import_mode` enum('ADD','REPLACE') NOT NULL DEFAULT 'ADD',
  `timezone` varchar(50) NOT NULL DEFAULT 'Asia/Kolkata',
  `failed_password_attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `password_locked_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`id`, `user_id`, `low_stock_alerts`, `ai_recommendations`, `daily_sales_summary`, `weekly_email_digest`, `theme_mode`, `updated_at`, `lead_time_days`, `safety_days`, `cover_days`, `min_history_days`, `slow_moving_threshold_days`, `import_mode`, `timezone`, `failed_password_attempts`, `password_locked_until`) VALUES
(620, 465, 1, 1, 1, 1, 'LIGHT', '2026-12-10 03:49:03', 2, 3, 7, 30, 60, 'ADD', 'Asia/Kolkata', 0, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_cache`
--
ALTER TABLE `ai_cache`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_shop_cache` (`shop_id`,`cache_key`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `ai_usage`
--
ALTER TABLE `ai_usage`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_shop_day` (`shop_id`,`usage_date`),
  ADD KEY `idx_shop_last_req` (`shop_id`,`last_request_at`);

--
-- Indexes for table `bill_counters`
--
ALTER TABLE `bill_counters`
  ADD PRIMARY KEY (`shop_owner_id`);

--
-- Indexes for table `bundle_offers`
--
ALTER TABLE `bundle_offers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_active_bundle_offer` (`shop_owner_id`,`product_id_1`,`product_id_2`,`active_lock`),
  ADD KEY `idx_bundle_offers_shop_status` (`shop_owner_id`,`status`),
  ADD KEY `idx_bundle_offers_p1` (`product_id_1`),
  ADD KEY `idx_bundle_offers_p2` (`product_id_2`);

--
-- Indexes for table `device_tokens`
--
ALTER TABLE `device_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_fcm_token` (`fcm_token`),
  ADD KEY `idx_shop_id` (`shop_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `digest_log`
--
ALTER TABLE `digest_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_owner_sent` (`shop_owner_id`,`sent_at`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `import_history`
--
ALTER TABLE `import_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_import_owner` (`shop_owner_id`),
  ADD KEY `idx_owner_idempotency` (`shop_owner_id`,`idempotency_key`);

--
-- Indexes for table `import_mappings`
--
ALTER TABLE `import_mappings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_owner_headers` (`shop_owner_id`,`headers_hash`),
  ADD KEY `idx_owner` (`shop_owner_id`);

--
-- Indexes for table `intent_misses`
--
ALTER TABLE `intent_misses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_intent_conf` (`chosen_intent`,`confidence`),
  ADD KEY `idx_normalized_text` (`normalized_text`(191)),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_identifier_time` (`identifier`,`attempted_at`),
  ADD KEY `idx_ip_time` (`ip_address`,`attempted_at`);

--
-- Indexes for table `notification_states`
--
ALTER TABLE `notification_states`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_owner_notif` (`shop_owner_id`,`notification_key`),
  ADD KEY `idx_owner_read` (`shop_owner_id`,`read_at`);

--
-- Indexes for table `owner_account`
--
ALTER TABLE `owner_account`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_shop_sku` (`shop_owner_id`,`sku`),
  ADD KEY `idx_shop_owner` (`shop_owner_id`),
  ADD KEY `idx_shop_units` (`shop_owner_id`,`units`),
  ADD KEY `idx_products_icon_key` (`icon_key`),
  ADD KEY `idx_products_icon_manual` (`icon_is_manual`),
  ADD KEY `idx_products_owner_expiry` (`shop_owner_id`,`expiry_date`);

--
-- Indexes for table `product_batches`
--
ALTER TABLE `product_batches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_batches_owner_prod_exp` (`shop_owner_id`,`product_id`,`expiry_date`),
  ADD KEY `idx_product_batches_product_id` (`product_id`);

--
-- Indexes for table `product_offers`
--
ALTER TABLE `product_offers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_offers_owner_status` (`shop_owner_id`,`status`),
  ADD KEY `idx_product_offers_product_status` (`product_id`,`status`),
  ADD KEY `idx_product_offers_batch_id` (`batch_id`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_shop_order` (`shop_owner_id`,`order_no`),
  ADD KEY `idx_orders_owner_status` (`shop_owner_id`,`status`),
  ADD KEY `idx_po_received_by_staff` (`received_by_staff_id`),
  ADD KEY `idx_po_received_staff_id` (`received_by_staff_id`);

--
-- Indexes for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_poi_order` (`purchase_order_id`),
  ADD KEY `idx_poi_product` (`product_id`);

--
-- Indexes for table `push_log`
--
ALTER TABLE `push_log`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_shop_dedupe` (`shop_id`,`dedupe_key`),
  ADD KEY `idx_shop_id` (`shop_id`);

--
-- Indexes for table `rate_limits`
--
ALTER TABLE `rate_limits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_action_id_time` (`action`,`identifier`,`attempted_at`),
  ADD KEY `idx_action_ip_time` (`action`,`ip_address`,`attempted_at`);

--
-- Indexes for table `recommendation_responses`
--
ALTER TABLE `recommendation_responses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_owner_rec` (`shop_owner_id`,`recommendation_type`,`product_id_1`,`product_id_2`),
  ADD KEY `idx_rec_owner_type` (`shop_owner_id`,`recommendation_type`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_shop_bill` (`shop_owner_id`,`bill_no`),
  ADD KEY `idx_sales_owner_date` (`shop_owner_id`,`sale_date`),
  ADD KEY `idx_sales_staff_id` (`created_by_staff_id`);

--
-- Indexes for table `sales_items`
--
ALTER TABLE `sales_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sales_items_sale` (`sale_id`),
  ADD KEY `idx_sales_items_product` (`product_id`),
  ADD KEY `idx_sale_product` (`sale_id`,`product_id`),
  ADD KEY `idx_sales_items_offer_id` (`offer_id`);

--
-- Indexes for table `staff_accounts`
--
ALTER TABLE `staff_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_staff_username` (`username`),
  ADD KEY `idx_staff_owner_status` (`shop_owner_id`,`status`);

--
-- Indexes for table `staff_stock_requests`
--
ALTER TABLE `staff_stock_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ssr_owner_product_created` (`shop_owner_id`,`product_id`,`created_at`),
  ADD KEY `idx_ssr_staff_product_created` (`staff_id`,`product_id`,`created_at`),
  ADD KEY `fk_ssr_product` (`product_id`);

--
-- Indexes for table `stock_write_offs`
--
ALTER TABLE `stock_write_offs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_write_offs_owner_created` (`shop_owner_id`,`created_at`);

--
-- Indexes for table `tokens`
--
ALTER TABLE `tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_token_hash` (`token_hash`),
  ADD KEY `idx_token_user_id` (`user_id`),
  ADD KEY `idx_tokens_staff_id` (`staff_id`),
  ADD KEY `idx_token_staff_id` (`staff_id`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_cache`
--
ALTER TABLE `ai_cache`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32013;

--
-- AUTO_INCREMENT for table `ai_usage`
--
ALTER TABLE `ai_usage`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14862;

--
-- AUTO_INCREMENT for table `bundle_offers`
--
ALTER TABLE `bundle_offers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `device_tokens`
--
ALTER TABLE `device_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=428;

--
-- AUTO_INCREMENT for table `digest_log`
--
ALTER TABLE `digest_log`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT for table `import_history`
--
ALTER TABLE `import_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=507;

--
-- AUTO_INCREMENT for table `import_mappings`
--
ALTER TABLE `import_mappings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=242;

--
-- AUTO_INCREMENT for table `intent_misses`
--
ALTER TABLE `intent_misses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=97;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=184;

--
-- AUTO_INCREMENT for table `notification_states`
--
ALTER TABLE `notification_states`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=732;

--
-- AUTO_INCREMENT for table `owner_account`
--
ALTER TABLE `owner_account`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=498;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5867;

--
-- AUTO_INCREMENT for table `product_batches`
--
ALTER TABLE `product_batches`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `product_offers`
--
ALTER TABLE `product_offers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=512;

--
-- AUTO_INCREMENT for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=475;

--
-- AUTO_INCREMENT for table `push_log`
--
ALTER TABLE `push_log`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2077;

--
-- AUTO_INCREMENT for table `rate_limits`
--
ALTER TABLE `rate_limits`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=443;

--
-- AUTO_INCREMENT for table `recommendation_responses`
--
ALTER TABLE `recommendation_responses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=201;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8527;

--
-- AUTO_INCREMENT for table `sales_items`
--
ALTER TABLE `sales_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25744;

--
-- AUTO_INCREMENT for table `staff_accounts`
--
ALTER TABLE `staff_accounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `staff_stock_requests`
--
ALTER TABLE `staff_stock_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `stock_write_offs`
--
ALTER TABLE `stock_write_offs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tokens`
--
ALTER TABLE `tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1829;

--
-- AUTO_INCREMENT for table `user_settings`
--
ALTER TABLE `user_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=662;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bill_counters`
--
ALTER TABLE `bill_counters`
  ADD CONSTRAINT `fk_bill_counters_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bundle_offers`
--
ALTER TABLE `bundle_offers`
  ADD CONSTRAINT `fk_bundle_offers_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bundle_offers_p1` FOREIGN KEY (`product_id_1`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bundle_offers_p2` FOREIGN KEY (`product_id_2`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `import_history`
--
ALTER TABLE `import_history`
  ADD CONSTRAINT `fk_import_shop_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_states`
--
ALTER TABLE `notification_states`
  ADD CONSTRAINT `fk_notif_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_shop_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_batches`
--
ALTER TABLE `product_batches`
  ADD CONSTRAINT `fk_product_batches_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_offers`
--
ALTER TABLE `product_offers`
  ADD CONSTRAINT `fk_product_offers_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `fk_po_received_by_staff` FOREIGN KEY (`received_by_staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_po_received_staff` FOREIGN KEY (`received_by_staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_po_shop_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD CONSTRAINT `fk_poi_order` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_poi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `recommendation_responses`
--
ALTER TABLE `recommendation_responses`
  ADD CONSTRAINT `fk_rec_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_shop_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sales_staff` FOREIGN KEY (`created_by_staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `sales_items`
--
ALTER TABLE `sales_items`
  ADD CONSTRAINT `fk_sales_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_sales_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_accounts`
--
ALTER TABLE `staff_accounts`
  ADD CONSTRAINT `fk_staff_shop_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_stock_requests`
--
ALTER TABLE `staff_stock_requests`
  ADD CONSTRAINT `fk_ssr_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ssr_shop_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ssr_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_write_offs`
--
ALTER TABLE `stock_write_offs`
  ADD CONSTRAINT `fk_write_offs_owner` FOREIGN KEY (`shop_owner_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tokens`
--
ALTER TABLE `tokens`
  ADD CONSTRAINT `fk_tokens_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff_accounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD CONSTRAINT `fk_user_settings_owner` FOREIGN KEY (`user_id`) REFERENCES `owner_account` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
