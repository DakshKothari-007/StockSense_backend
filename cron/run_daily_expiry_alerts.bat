@echo off
REM ========================================================
REM StockSense Daily Expiry Alerts Notification Runner
REM Triggered by Windows Task Scheduler: Daily at 8:00 AM IST
REM Linux cron: 0 8 * * * php /path/cron/daily_expiry_alerts.php
REM ========================================================
C:\xampp\php\php.exe C:\xampp\htdocs\StockSense_backend\cron\daily_expiry_alerts.php >> C:\xampp\htdocs\StockSense_backend\cron\daily_expiry_alerts.log 2>&1
