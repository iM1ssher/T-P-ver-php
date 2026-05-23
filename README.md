# PHP + MySQL 旅遊平台

這是一個以 PHP 8 + MySQL + PDO 重建的旅遊平台範例，沒有使用 Next.js、React、Prisma 或 Node.js。介面文案使用繁體中文。

## 建表 SQL

建表檔案位於：

```text
migrations/schema.sql
```

匯入方式：

```powershell
mysql -u root -p < migrations/schema.sql
```

如果本機 root 沒有密碼，可改用：

```powershell
mysql -u root < migrations/schema.sql
```

預設資料庫名稱是 `travel_platform_php`。PDO 連線會讀取環境變數 `DB_HOST`、`DB_PORT`、`DB_NAME`、`DB_USER`、`DB_PASS`；未設定時使用 `127.0.0.1:3306`、`travel_platform_php`、`root`、空密碼。

## 種子資料

匯入 schema 後執行：

```powershell
php seed.php
```

如果系統的 `php` 指令不可用，可使用 XAMPP：

```powershell
& 'C:\xampp\php\php.exe' seed.php
```

種子帳號密碼皆為 `password123`：

| 角色 | Email |
| --- | --- |
| 管理員 | `admin@example.com` |
| 旅人 | `traveler@example.com` |
| 規劃師 | `planner@example.com` |
| 規劃師 | `planner2@example.com` |

## 啟動本機 PHP Server

從專案根目錄啟動：

```powershell
php -S localhost:8000 -t public public/router.php
```

或使用 XAMPP PHP：

```powershell
& 'C:\xampp\php\php.exe' -S localhost:8000 -t public public/router.php
```

開啟：

```text
http://localhost:8000/index.php
```

## 主要測試流程

1. 未登入開啟首頁，確認只能看到公開行程與公開規劃師。
2. 搜尋 `京都`、`極光` 或 `Sarah`，確認行程與規劃師搜尋正常。
3. 用 `traveler@example.com` 登入，收藏行程、收藏規劃師、參加行程並新增評論。
4. 對同一行程再次評論，應顯示每人每行程只能評論一次。
5. 取消參加行程，確認該行程的個人評論會一併刪除且評分重算。
6. 用 `planner@example.com` 登入，建立草稿、發布行程，並確認只能編輯自己的行程。
7. 未登入或非作者嘗試查看草稿，應顯示找不到資料或無權限。
8. 用 `admin@example.com` 登入，更新使用者角色、刪除評論，確認評分重算。

## 檔案結構

```text
config/database.php
lib/auth.php
lib/helpers.php
lib/trips.php
lib/reviews.php
migrations/schema.sql
seed.php
partials/header.php
partials/footer.php
public/index.php
public/login.php
public/register.php
public/logout.php
public/trip.php
public/planner.php
public/traveler-dashboard.php
public/planner-dashboard.php
public/admin-dashboard.php
public/editor.php
public/router.php
public/assets/app.css
actions/*.php
```
