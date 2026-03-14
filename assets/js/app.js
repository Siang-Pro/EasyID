(function () {
    'use strict';

    const state = {
        service: 'line',
        line: { token: '', webhookId: '', webhookUrl: '' },
        telegram: { token: '' },
    };

    const $ = (sel, ctx) => (ctx || document).querySelector(sel);
    const $$ = (sel, ctx) => (ctx || document).querySelectorAll(sel);

    const els = {
        switcherBtns: $$('.switcher-btn'),
        indicator:    $('.switcher-indicator'),
        panelLine:    $('#panel-line'),
        panelTg:      $('#panel-telegram'),

        lineToken:     $('#line-token'),
        btnLineGen:    $('#btn-line-generate'),
        webhookUrl:    $('#line-webhook-url'),
        lineStep2:     $('#line-step-2'),
        lineStep3:     $('#line-step-3'),
        btnLineCap:    $('#btn-line-capture'),

        tgToken:       $('#tg-token'),
        tgDeleteWh:    $('#tg-delete-webhook'),
        btnTgCap:      $('#btn-tg-capture'),

        results:       $('#results-section'),
        resultsList:   $('#results-list'),
        resultsEmpty:  $('#results-empty'),
        toast:         $('#toast'),
    };

    /* ── Service Switcher ── */

    els.switcherBtns.forEach(function (btn, idx) {
        btn.addEventListener('click', function () {
            var svc = btn.dataset.service;
            if (svc === state.service) return;
            state.service = svc;

            els.switcherBtns.forEach(function (b) {
                b.classList.remove('active');
                b.setAttribute('aria-selected', 'false');
            });
            btn.classList.add('active');
            btn.setAttribute('aria-selected', 'true');
            els.indicator.style.transform = 'translateX(' + (idx * 100) + '%)';

            $$('.panel').forEach(function (p) { p.classList.remove('active'); });
            $('#panel-' + svc).classList.add('active');
            els.results.style.display = 'none';
        });
    });

    /* ── LINE: Generate Webhook ── */

    els.btnLineGen.addEventListener('click', async function () {
        var token = els.lineToken.value.trim();
        if (!token) {
            els.lineToken.classList.add('input-error');
            toast('請輸入 Channel Access Token', 'error');
            els.lineToken.focus();
            return;
        }
        els.lineToken.classList.remove('input-error');
        state.line.token = token;
        setLoading(els.btnLineGen, true);

        try {
            var res = await fetch('api/line-session.php', { method: 'POST' });
            var data = await res.json();

            if (data.success) {
                state.line.webhookId  = data.webhook_id;
                state.line.webhookUrl = data.webhook_url;
                els.webhookUrl.textContent = data.webhook_url;

                els.lineStep2.classList.add('active');
                els.lineStep3.classList.add('active');
                els.btnLineCap.disabled = false;
                els.results.style.display = 'none';

                toast('Webhook URL 已產生', 'success');
                smoothScroll(els.lineStep2);
            } else {
                toast(data.error || '產生失敗', 'error');
            }
        } catch (e) {
            toast('網路錯誤，請稍後再試', 'error');
        } finally {
            setLoading(els.btnLineGen, false);
        }
    });

    /* ── LINE: Capture ── */

    els.btnLineCap.addEventListener('click', async function () {
        if (!state.line.webhookId || !state.line.token) {
            toast('請先產生 Webhook URL', 'error');
            return;
        }
        setLoading(els.btnLineCap, true);

        try {
            var res = await fetch('api/line-capture.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    webhook_id: state.line.webhookId,
                    token: state.line.token,
                }),
            });
            var data = await res.json();

            if (data.success) {
                showResults(data.data, data.message);
            } else {
                toast(data.error || '擷取失敗', 'error');
            }
        } catch (e) {
            toast('網路錯誤，請稍後再試', 'error');
        } finally {
            setLoading(els.btnLineCap, false);
        }
    });

    /* ── Telegram: Capture ── */

    els.btnTgCap.addEventListener('click', async function () {
        var token = els.tgToken.value.trim();
        if (!token) {
            els.tgToken.classList.add('input-error');
            toast('請輸入 Bot Token', 'error');
            els.tgToken.focus();
            return;
        }
        els.tgToken.classList.remove('input-error');
        state.telegram.token = token;
        setLoading(els.btnTgCap, true);

        try {
            var res = await fetch('api/telegram-capture.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    token: token,
                    delete_webhook: els.tgDeleteWh.checked,
                }),
            });
            var data = await res.json();

            if (data.success) {
                showResults(data.data, data.message);
            } else {
                if (data.webhook_conflict) {
                    els.tgDeleteWh.checked = true;
                }
                toast(data.error || '擷取失敗', 'error');
            }
        } catch (e) {
            toast('網路錯誤，請稍後再試', 'error');
        } finally {
            setLoading(els.btnTgCap, false);
        }
    });

    /* ── Show Results ── */

    function showResults(data, message) {
        els.results.style.display = 'block';
        els.results.classList.remove('results-section');
        void els.results.offsetWidth;
        els.results.classList.add('results-section');

        if (!data || data.length === 0) {
            els.resultsList.style.display = 'none';
            els.resultsEmpty.style.display = 'block';
            if (message) {
                els.resultsEmpty.querySelector('p').textContent = message;
            }
            smoothScroll(els.results);
            return;
        }

        els.resultsList.style.display = 'block';
        els.resultsEmpty.style.display = 'none';

        var html = data.map(function (item) {
            return '<div class="result-item">' +
                '<div class="result-type">' +
                    '<span class="type-badge type-' + escAttr(item.type) + '">' + esc(typeLabel(item.type)) + '</span>' +
                '</div>' +
                '<div class="result-info">' +
                    '<span class="result-name">' + esc(item.name || '—') + '</span>' +
                    '<code class="result-id">' + esc(item.id) + '</code>' +
                '</div>' +
                '<button class="btn-copy-id" data-value="' + escAttr(item.id) + '" title="複製 ID">' +
                    '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
                        '<rect x="9" y="9" width="13" height="13" rx="1"/>' +
                        '<path d="M5 15H4a1 1 0 01-1-1V4a1 1 0 011-1h10a1 1 0 011 1v1"/>' +
                    '</svg>' +
                    '<span>複製</span>' +
                '</button>' +
            '</div>';
        }).join('');

        els.resultsList.innerHTML = html;

        $$('.btn-copy-id', els.resultsList).forEach(function (btn) {
            btn.addEventListener('click', function () {
                copyText(btn.dataset.value, btn);
            });
        });

        smoothScroll(els.results);
    }

    /* ── Copy Handlers (Webhook URL) ── */

    $$('.btn-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.dataset.copyTarget;
            var target = document.getElementById(targetId);
            if (target) {
                copyText(target.textContent, btn);
            }
        });
    });

    /* ── Enter Key Support ── */

    els.lineToken.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') els.btnLineGen.click();
    });

    els.tgToken.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') els.btnTgCap.click();
    });

    /* ── Clear error on input ── */

    els.lineToken.addEventListener('input', function () {
        this.classList.remove('input-error');
    });

    els.tgToken.addEventListener('input', function () {
        this.classList.remove('input-error');
    });

    /* ── Utilities ── */

    function copyText(text, btn) {
        if (!text || text === '等待產生...') return;

        var done = function () {
            toast('已複製到剪貼簿', 'success');
            if (btn) {
                btn.classList.add('copied');
                var label = btn.querySelector('span');
                var prev = label ? label.textContent : '';
                if (label) label.textContent = '✓';
                setTimeout(function () {
                    btn.classList.remove('copied');
                    if (label) label.textContent = prev;
                }, 1500);
            }
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(function () {
                fallbackCopy(text);
                done();
            });
        } else {
            fallbackCopy(text);
            done();
        }
    }

    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.cssText = 'position:fixed;opacity:0;left:-9999px';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
    }

    var toastTimer;
    function toast(msg, type) {
        clearTimeout(toastTimer);
        els.toast.textContent = msg;
        els.toast.className = 'toast toast-' + (type || 'info') + ' toast-show';
        toastTimer = setTimeout(function () {
            els.toast.classList.remove('toast-show');
        }, 2800);
    }

    function setLoading(btn, on) {
        if (on) {
            btn.classList.add('loading');
            btn.disabled = true;
        } else {
            btn.classList.remove('loading');
            if (btn === els.btnLineCap && !state.line.webhookId) {
                btn.disabled = true;
            } else {
                btn.disabled = false;
            }
        }
    }

    function smoothScroll(el) {
        setTimeout(function () {
            el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 100);
    }

    function typeLabel(type) {
        var map = {
            user: '使用者', group: '群組', supergroup: '超級群組',
            private: '私人', channel: '頻道', room: '聊天室',
        };
        return map[type] || type;
    }

    function esc(str) {
        var d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function escAttr(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }
})();
