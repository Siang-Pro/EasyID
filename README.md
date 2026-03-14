# EasyID — Chat ID 擷取工具

輕鬆取得 **LINE** 與 **Telegram** 的使用者及群組 Chat ID，無需複雜設定。

[![Demo](https://img.shields.io/badge/demo-線上演示-00c853?style=flat-square)](https://tools.siang.pro/EasyID/)
[![License](https://img.shields.io/badge/license-禁止商用-red?style=flat-square)](LICENSE)

---

## 功能特色

- **LINE**：輸入 Channel Access Token → 產生臨時 Webhook URL → 設定後發送訊息 → 擷取使用者/群組 ID
- **Telegram**：輸入 Bot Token → 發送訊息 → 擷取 Chat ID
- **零資料留存**：不儲存 Token、Chat ID 或任何個人資料
- **虛擬主機友善**：純 PHP，無需資料庫或 Node.js
- **響應式設計**：支援桌面與行動裝置

---

## 線上演示

**https://tools.siang.pro/EasyID/**

---

## 系統需求

| 項目 | 需求 |
|------|------|
| PHP | 7.4+ |
| 擴充 | curl、json、mbstring |
| Web 伺服器 | Apache（mod_headers） |
| SSL | **必需**（LINE Webhook 需 HTTPS） |

---

## 快速部署

1. 下載或 clone 本專案
2. 上傳至支援 PHP 的虛擬主機
3. 確保 `tmp/` 目錄可寫入
4. 確認已啟用 HTTPS

詳細步驟請參考 [DEPLOYMENT.md](DEPLOYMENT.md)。

---

## 目錄結構

```
EasyID/
├── index.php              # 主頁面
├── config/config.php      # 共用設定
├── api/
│   ├── line-session.php   # LINE 工作階段
│   ├── line-webhook.php   # LINE Webhook 接收
│   ├── line-capture.php   # LINE 擷取
│   └── telegram-capture.php  # Telegram 擷取
├── assets/
│   ├── css/style.css
│   └── js/app.js
└── tmp/                   # 暫存（自動建立）
```

---

## 授權

**禁止商用** — 本專案僅供個人學習與非營利使用，未經授權不得用於商業用途。

詳見 [LICENSE](LICENSE) 檔案。

---

## 設計與開發

**[Siang.Pro](https://siang.pro)** — 設計與開發

---

© 2026 EasyID
