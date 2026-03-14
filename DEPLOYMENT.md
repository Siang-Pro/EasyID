# EasyID 部署文檔

## 一、系統需求

| 項目 | 最低需求 |
|------|----------|
| PHP 版本 | 7.4 以上（建議 8.0+） |
| PHP 擴充 | `curl`、`json`、`mbstring` |
| Web 伺服器 | Apache（需 `mod_rewrite` 及 `mod_headers`） |
| SSL 憑證 | **必需**（LINE Webhook 僅接受 HTTPS） |
| 磁碟寫入 | `tmp/` 目錄需可寫入 |

---

## 二、檔案結構

```
EasyID/
├── index.php              # 主頁面
├── .htaccess              # Apache 安全設定
├── config/
│   └── config.php         # 共用設定與工具函式
├── api/
│   ├── line-session.php   # LINE：建立 Webhook 工作階段
│   ├── line-webhook.php   # LINE：接收 Webhook 事件
│   ├── line-capture.php   # LINE：擷取 Chat ID 結果
│   └── telegram-capture.php  # Telegram：擷取 Chat ID 結果
├── assets/
│   ├── css/
│   │   └── style.css      # 樣式表
│   └── js/
│       └── app.js         # 前端邏輯
├── tmp/                   # 暫存目錄（自動建立）
│   └── .htaccess          # 禁止直接存取
├── DEPLOYMENT.md          # 本文件
└── DEVELOPMENT_PLAN.md    # 開發規劃文件
```

---

## 三、部署步驟

### 3.1 上傳檔案

將整個 `EasyID/` 目錄上傳至虛擬主機的 Web 根目錄（或子目錄）。

```
範例路徑：
/public_html/tools/EasyID/
/htdocs/tools/EasyID/
```

### 3.2 設定 tmp 目錄權限

確保 `tmp/` 目錄可被 Web 伺服器寫入：

```bash
chmod 755 tmp/
```

如果 `tmp/` 目錄不存在，系統會在首次使用時自動建立。但虛擬主機可能需要手動建立：

```bash
mkdir tmp
chmod 755 tmp
```

### 3.3 驗證 .htaccess

確認虛擬主機的 Apache 有啟用 `AllowOverride All`（大多數虛擬主機預設已啟用）。

驗證方式：瀏覽器存取 `https://你的網域/路徑/EasyID/tmp/` 應顯示 403 Forbidden。

### 3.4 確認 HTTPS

LINE Webhook 必須使用 HTTPS。確認你的虛擬主機已安裝 SSL 憑證。

驗證方式：用瀏覽器存取 `https://你的網域/路徑/EasyID/` 應正常顯示頁面。

### 3.5 驗證 PHP 環境

在瀏覽器中測試以下功能：

1. **頁面載入**：存取 `index.php`，確認 CSS 與 JS 正常載入
2. **LINE 功能**：點擊「產生 Webhook URL」，應回傳含有完整 HTTPS 網址的回應
3. **Telegram 功能**：輸入測試 Token，點擊「擷取」，應回傳錯誤訊息（表示 API 呼叫正常運作）

---

## 四、環境疑難排解

### 4.1 API 回傳 500 錯誤

**可能原因：**
- `tmp/` 目錄不存在或無寫入權限
- PHP `curl` 擴充未啟用

**解決方式：**
```bash
# 檢查 tmp 目錄
ls -la tmp/

# 檢查 PHP 擴充
php -m | grep curl
php -m | grep json
```

若虛擬主機不支援 `curl`，系統會自動 fallback 使用 `file_get_contents`（需確認 `allow_url_fopen = On`）。

### 4.2 LINE Webhook 無法接收

**可能原因：**
- 未使用 HTTPS
- SSL 憑證不被 LINE 信任（自簽憑證不可用）
- Webhook URL 設定錯誤

**解決方式：**
- 確認使用 Let's Encrypt 或其他公開 CA 發行的 SSL 憑證
- 在 LINE Developers Console 點擊「Verify」測試連線
- 確認 Webhook URL 格式正確：`https://你的網域/路徑/EasyID/api/line-webhook.php?id=xxxxx`

### 4.3 Telegram 回傳 409 Conflict

**原因：** Bot 已設定 Webhook，無法使用 `getUpdates`。

**解決方式：** 在頁面上勾選「自動清除 Bot 的 Webhook 設定」即可。

### 4.4 CSS / JS 無法載入

**可能原因：** 路徑問題，通常發生在子目錄部署時。

**解決方式：** 確認 `index.php` 中的 `<base>` 標籤正確產生基礎路徑。可檢視頁面原始碼確認 `<base href="...">` 的值是否正確。

### 4.5 Google Fonts 無法載入

**可能原因：** CSP（Content Security Policy）設定過嚴或主機封鎖外部資源。

**解決方式：** 若字體無法載入，系統會自動 fallback 使用系統字體（Segoe UI 等），不影響功能。

---

## 五、安全注意事項

### 5.1 已實施的安全措施

| 措施 | 說明 |
|------|------|
| UUID 工作階段 | 使用密碼學安全的 `random_bytes()` 產生 |
| 輸入驗證 | Token 格式與長度驗證、UUID 格式驗證 |
| 目錄保護 | `tmp/` 透過 .htaccess 禁止直接存取 |
| 安全標頭 | CSP、X-Content-Type-Options、X-Frame-Options |
| XSS 防護 | 所有動態內容經過 HTML 跳脫處理 |
| 自動清理 | 暫存檔案 1 小時後自動過期刪除 |
| 最小資料 | 僅儲存 source type 與 ID，不儲存訊息內容 |

### 5.2 建議額外措施

若部署於公開環境，建議：

1. **強制 HTTPS**：在 `.htaccess` 中加入：
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>
```

2. **設定存取限制**：若僅供內部使用，可在 `.htaccess` 中限制 IP。

---

## 六、維護

### 6.1 暫存清理

系統會在每次建立新 LINE 工作階段時自動清理過期檔案。若需手動清理：

```bash
# 清除所有暫存
rm -f tmp/*.json

# 清除超過 1 小時的暫存
find tmp/ -name "*.json" -mmin +60 -delete
```

### 6.2 更新

直接覆蓋上傳新版本檔案即可，不需要執行任何遷移腳本。

---

## 七、使用流程摘要

### LINE

```
1. 輸入 Channel Access Token
2. 點擊「產生 Webhook URL」
3. 複製產生的 Webhook URL
4. 前往 LINE Developers Console → Messaging API → Webhook settings
5. 貼上 Webhook URL 並啟用 Webhook
6. 在 LINE 中對 Bot 發送訊息（或將 Bot 加入群組後發送訊息）
7. 回到 EasyID 頁面，點擊「擷取」
8. 查看結果並複製需要的 Chat ID
```

### Telegram

```
1. 輸入 Bot Token（從 @BotFather 取得）
2. 在 Telegram 中對 Bot 發送任意訊息（或將 Bot 加入群組後發送訊息）
3. 回到 EasyID 頁面，點擊「擷取」
4. 查看結果並複製需要的 Chat ID
```

---

*文件版本：1.0*
*建立日期：2026-03-14*
