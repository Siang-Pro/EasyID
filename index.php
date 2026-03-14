<?php
header("Content-Security-Policy: default-src 'self'; font-src 'self' https://fonts.gstatic.com; style-src 'self' https://fonts.googleapis.com; script-src 'self'; img-src 'self' data:;");
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>">
    <title>EasyID — Chat ID 擷取工具</title>
    <meta name="description" content="快速擷取 LINE 與 Telegram 的使用者及群組 Chat ID，無需複雜設定。">
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="header">
    <div class="header-inner">
        <div class="logo"><span class="logo-slash">//</span>EasyID</div>
        <div class="header-badge">TOOL</div>
    </div>
</header>

<main class="main">

    <section class="hero">
        <p class="hero-tag">// CHAT ID TOOL</p>
        <h1>取得你的 Chat ID</h1>
        <p class="hero-desc">快速擷取 LINE 與 Telegram 的使用者及群組 ID<br>無需複雜設定，幾個步驟輕鬆完成</p>
    </section>

    <!-- ── Switcher ── -->
    <div class="switcher" role="tablist" aria-label="選擇服務">
        <button class="switcher-btn active" data-service="line" role="tab" aria-selected="true" aria-controls="panel-line" id="tab-line">LINE</button>
        <button class="switcher-btn" data-service="telegram" role="tab" aria-selected="false" aria-controls="panel-telegram" id="tab-telegram">Telegram</button>
        <div class="switcher-indicator"></div>
    </div>

    <!-- ══ LINE Panel ══ -->
    <div id="panel-line" class="panel active" role="tabpanel" aria-labelledby="tab-line">
        <div class="steps-container">

            <div class="step active" id="line-step-1">
                <div class="step-marker">
                    <span class="step-num">01</span>
                    <div class="step-line"></div>
                </div>
                <div class="step-body">
                    <h3 class="step-title">輸入 Token</h3>
                    <div class="form-group">
                        <label for="line-token">Channel Access Token</label>
                        <div class="input-wrap">
                            <input type="text" id="line-token"
                                   placeholder="貼上你的 Channel Access Token"
                                   autocomplete="off" spellcheck="false">
                        </div>
                    </div>
                    <button id="btn-line-generate" class="btn btn-accent">
                        <span class="btn-text">產生 Webhook URL</span>
                        <span class="btn-icon">→</span>
                    </button>
                </div>
            </div>

            <div class="step" id="line-step-2">
                <div class="step-marker">
                    <span class="step-num">02</span>
                    <div class="step-line"></div>
                </div>
                <div class="step-body">
                    <h3 class="step-title">設定 Webhook</h3>
                    <p class="step-desc">前往 <a href="https://developers.line.biz/console/" target="_blank" rel="noopener noreferrer">LINE Developers Console</a>，將以下網址設為 Webhook URL：</p>
                    <div class="url-box">
                        <code id="line-webhook-url" class="url-text">等待產生...</code>
                        <button class="btn-copy" data-copy-target="line-webhook-url" title="複製 Webhook URL">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="9" y="9" width="13" height="13" rx="1"/>
                                <path d="M5 15H4a1 1 0 01-1-1V4a1 1 0 011-1h10a1 1 0 011 1v1"/>
                            </svg>
                        </button>
                    </div>
                    <div class="step-hint">
                        <span class="hint-icon">ℹ</span>
                        <span>設定完成後，在 LINE 中對 Bot 發送任一訊息，或將 Bot 加入群組後發送訊息。此臨時 URL 含有唯一識別碼，請勿分享給他人。</span>
                    </div>
                </div>
            </div>

            <div class="step" id="line-step-3">
                <div class="step-marker">
                    <span class="step-num">03</span>
                </div>
                <div class="step-body">
                    <h3 class="step-title">擷取 ID</h3>
                    <p class="step-desc">發送訊息後，點選下方按鈕擷取 Chat ID。可多次擷取。</p>
                    <button id="btn-line-capture" class="btn btn-accent" disabled>
                        <span class="btn-text">擷取</span>
                        <span class="btn-icon">↓</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- ══ Telegram Panel ══ -->
    <div id="panel-telegram" class="panel" role="tabpanel" aria-labelledby="tab-telegram">
        <div class="steps-container">

            <div class="step active" id="tg-step-1">
                <div class="step-marker">
                    <span class="step-num">01</span>
                    <div class="step-line"></div>
                </div>
                <div class="step-body">
                    <h3 class="step-title">輸入 Token 並發送訊息</h3>
                    <div class="form-group">
                        <label for="tg-token">Bot Token</label>
                        <div class="input-wrap">
                            <input type="text" id="tg-token"
                                   placeholder="格式：123456789:ABCdefGhIjKlmnOPQRstuvWXYZ"
                                   autocomplete="off" spellcheck="false">
                        </div>
                    </div>
                    <div class="step-hint">
                        <span class="hint-icon">ℹ</span>
                        <span>輸入 Token 後，在 Telegram 中對 Bot 發送任一訊息，或將 Bot 加入群組後發送訊息</span>
                    </div>
                    <label class="checkbox-wrap">
                        <input type="checkbox" id="tg-delete-webhook">
                        <span>自動清除 Bot 的 Webhook 設定（若 Bot 已設定 Webhook 需勾選此項）</span>
                    </label>
                </div>
            </div>

            <div class="step active" id="tg-step-2">
                <div class="step-marker">
                    <span class="step-num">02</span>
                </div>
                <div class="step-body">
                    <h3 class="step-title">擷取 ID</h3>
                    <p class="step-desc">發送訊息後，點選下方按鈕擷取 Chat ID</p>
                    <button id="btn-tg-capture" class="btn btn-accent">
                        <span class="btn-text">擷取</span>
                        <span class="btn-icon">↓</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- ══ Results ══ -->
    <section id="results-section" class="results-section" style="display: none;" aria-live="polite">
        <div class="results-header">
            <span class="results-tag">RESULT</span>
            <h3>擷取結果</h3>
        </div>
        <div id="results-list" class="results-list"></div>
        <div id="results-empty" class="results-empty" style="display: none;">
            <p>尚未收到任何訊息</p>
            <p class="hint">請先對 Bot 發送訊息，然後再次點選擷取</p>
        </div>
    </section>

</main>

<footer class="footer">
    <div class="privacy">
        <div class="privacy-icon">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
        </div>
        <div class="privacy-text">
            <strong>隱私承諾</strong>
            <span>本工具不儲存任何資料 — Token 僅在伺服器端暫時使用以呼叫 API，不會被記錄或保存。LINE Webhook 暫存資料會在 1 小時後自動過期清除。</span>
        </div>
    </div>
    <div class="footer-credits">
        <span class="footer-copyright">Copyright © <?= date('Y') ?> EasyID. All Rights Reserved.</span>
        <span class="footer-divider">·</span>
        <span class="footer-design">Designed &amp; Developed by <a href="https://siang.pro" target="_blank" rel="noopener noreferrer" class="footer-link">Siang.Pro</a></span>
    </div>
</footer>

<div id="toast" class="toast"></div>

<script src="assets/js/app.js"></script>
</body>
</html>
