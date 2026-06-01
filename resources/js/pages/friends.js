import "../../css/pages/friends.scss";
import "../app";
import QRCode from "qrcode";
import { initAccentOnLoad } from "../utils/accent.js";
import { initThemeOnLoad } from "../utils/theme.js";

// ── invite card ──────────────────────────────────────────────────────────────

const CODE_TTL = 300; // seconds
const PREVIEW_DEBOUNCE_MS = 300;
const RING_R   = 38;
const RING_C   = 2 * Math.PI * RING_R; // ≈ 238.76

let codeExpiresAt    = null;
let countdownInterval = null;
let requestInFlight = false;

const SVG_KEY     = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="M10.8 12.2L20 3"/><path d="M16 7l3 3"/><path d="M14 9l3 3"/></svg>`;
const SVG_COPY    = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>`;
const SVG_QR      = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3M21 14v7M14 21h3M17 17h4"/></svg>`;
const SVG_REFRESH = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>`;
const SVG_USER    = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>`;
const SVG_ALERT   = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>`;

let previewController = null;
let previewDebounceTimer = null;
let pendingPreviewCode = null;
let previewedCode = null;
let previewedRecipient = null;

function fmtTime(s) {
    const m   = Math.floor(s / 60);
    const sec = s % 60;
    return `${m}:${sec.toString().padStart(2, '0')}`;
}

function remainingSeconds() {
    if (!codeExpiresAt) { return 0; }
    return Math.max(0, Math.round((codeExpiresAt - Date.now()) / 1000));
}

function buildRingSvg(remaining) {
    const pct     = Math.max(0, remaining / CODE_TTL);
    const expired = remaining <= 0;
    const color   = (!expired && remaining < 30) ? 'var(--danger)' : (expired ? 'var(--danger)' : 'var(--accent)');
    const offset  = RING_C * (1 - pct);
    return `
        <svg width="84" height="84" style="transform:rotate(-90deg);display:block;">
            <circle cx="42" cy="42" r="${RING_R}" fill="none" stroke="#272b36" stroke-width="3"/>
            <circle id="ringProgress" cx="42" cy="42" r="${RING_R}" fill="none"
                stroke="${color}" stroke-width="3" stroke-linecap="round"
                stroke-dasharray="${RING_C}" stroke-dashoffset="${offset}"
                style="transition:stroke-dashoffset 1s linear,stroke .25s"/>
        </svg>
        <div class="fc-ring-text">
            <span class="fc-ring-time" id="ringTime">${expired ? '0:00' : fmtTime(remaining)}</span>
            <span class="fc-ring-label ${expired ? 'fc-ring-label--expired' : ''}" id="ringLabel">${expired ? 'истёк' : 'осталось'}</span>
        </div>`;
}

function buildEmptyState() {
    return `
        <div class="fc-empty-state">
            <div class="fc-empty-placeholder">Нет активного кода</div>
            <button class="fc-create-btn" id="createCodeBtn">
                ${SVG_KEY}
                Создать код
            </button>
        </div>`;
}

function buildActiveState(code, remaining) {
    const expired = remaining <= 0;
    const digits  = code.split('').map(d => `<span class="fc-digit">${d}</span>`).join('');
    return `
        <div class="fc-active-panel${expired ? ' fc-active-panel--expired' : ''}" id="fcActivePanel">
            <div class="fc-ring-wrap" id="fcRingWrap">
                ${buildRingSvg(remaining)}
            </div>
            <div class="fc-digits-wrap">
                <div class="fc-digits-label">Ваш код</div>
                <div class="fc-digits${expired ? ' fc-digits--expired' : ''}" id="fcDigits">${digits}</div>
            </div>
            <div class="fc-action-col">
                <button class="fc-action-btn" id="copyBtn" ${expired ? 'disabled' : ''}>
                    ${SVG_COPY} <span id="copyLabel">Копировать</span>
                </button>
                <button class="fc-action-btn" id="qrBtn" ${expired ? 'disabled' : ''}>
                    ${SVG_QR} QR-код
                </button>
                <button class="fc-action-btn" id="refreshBtn">
                    ${SVG_REFRESH} Обновить
                </button>
            </div>
        </div>`;
}

function renderEmpty() {
    const el = document.getElementById('inviteBody');
    if (!el) { return; }
    el.innerHTML = buildEmptyState();
    document.getElementById('createCodeBtn').addEventListener('click', createCode);
}

function renderActive(code, expiresAtMs) {
    const el = document.getElementById('inviteBody');
    if (!el) { return; }
    codeExpiresAt = expiresAtMs;
    const remaining = remainingSeconds();
    el.innerHTML = buildActiveState(code, remaining);
    document.getElementById('copyBtn').addEventListener('click', () => copyCode(code));
    document.getElementById('qrBtn').addEventListener('click', () => showQrModal(code));
    document.getElementById('refreshBtn').addEventListener('click', createCode);
    startTimer();
}

function updateRing() {
    const remaining = remainingSeconds();
    const expired   = remaining <= 0;
    const pct       = Math.max(0, remaining / CODE_TTL);
    const color     = (!expired && remaining < 30) ? 'var(--danger)' : (expired ? 'var(--danger)' : 'var(--accent)');

    const progress = document.getElementById('ringProgress');
    const timeEl   = document.getElementById('ringTime');
    const labelEl  = document.getElementById('ringLabel');
    if (!progress) { return; }

    progress.style.strokeDashoffset = RING_C * (1 - pct);
    progress.setAttribute('stroke', color);
    timeEl.textContent  = expired ? '0:00' : fmtTime(remaining);
    labelEl.textContent = expired ? 'истёк' : 'осталось';
    labelEl.className   = 'fc-ring-label' + (expired ? ' fc-ring-label--expired' : '');

    if (expired) {
        clearInterval(countdownInterval);
        countdownInterval = null;
        document.getElementById('fcActivePanel')?.classList.add('fc-active-panel--expired');
        document.getElementById('fcDigits')?.classList.add('fc-digits--expired');
        const copyBtn = document.getElementById('copyBtn');
        const qrBtn   = document.getElementById('qrBtn');
        if (copyBtn) { copyBtn.disabled = true; }
        if (qrBtn)   { qrBtn.disabled   = true; }
    }
}

function startTimer() {
    if (countdownInterval) { clearInterval(countdownInterval); }
    countdownInterval = setInterval(updateRing, 1000);
}

async function showQrModal(code) {
    const url = `${window.location.origin}/friends/join/${code}`;
    const dataUrl = await QRCode.toDataURL(url, {
        width: 240,
        margin: 2,
        color: { dark: 'var(--text-light)', light: 'var(--panel-medium)' },
    });

    const backdrop = document.createElement('div');
    backdrop.className = 'fc-qr-backdrop';
    backdrop.innerHTML = `
        <div class="fc-qr-modal" role="dialog" aria-modal="true">
            <div class="fc-qr-header">
                <span>QR-код</span>
                <button class="fc-qr-close" aria-label="Закрыть">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>
            </div>
            <img class="fc-qr-img" src="${dataUrl}" alt="QR-код" width="240" height="240">
            <p class="fc-qr-hint">Отсканируйте код, чтобы отправить запрос в друзья</p>
        </div>`;

    const close = () => backdrop.remove();
    backdrop.querySelector('.fc-qr-close').addEventListener('click', close);
    backdrop.addEventListener('click', (e) => { if (e.target === backdrop) { close(); } });
    document.addEventListener('keydown', function esc(e) {
        if (e.key === 'Escape') { close(); document.removeEventListener('keydown', esc); }
    });

    document.body.appendChild(backdrop);
    requestAnimationFrame(() => backdrop.classList.add('fc-qr-backdrop--open'));
}

function copyCode(code) {
    navigator.clipboard?.writeText(code);
    const label = document.getElementById('copyLabel');
    const btn   = document.getElementById('copyBtn');
    if (!label || !btn) { return; }
    label.textContent = 'Скопировано';
    btn.classList.add('fc-action-btn--copied');
    setTimeout(() => {
        label.textContent = 'Копировать';
        btn.classList.remove('fc-action-btn--copied');
    }, 1800);
}

async function createCode() {
    const response = await fetch("/friends/code", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken(),
        },
    });
    const data = await readJsonResponse(response);

    if (data.success) {
        renderActive(data.code, new Date(data.expires_at).getTime());
    }
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

async function readJsonResponse(response) {
    if (response.status === 429) {
        return {
            success: false,
            message: 'Слишком много попыток. Подождите минуту и попробуйте снова.',
        };
    }

    try {
        return await response.json();
    } catch {
        return {
            success: false,
            message: 'Не удалось обработать ответ сервера. Попробуйте ещё раз.',
        };
    }
}

function escapeHtml(value) {
    const el = document.createElement('div');
    el.textContent = value ?? '';
    return el.innerHTML;
}

function normalizeDisplayName(value, fallback = 'Друг') {
    const text = typeof value === 'string' ? value.trim() : '';
    if (text !== '') {
        return text;
    }

    return fallback;
}

function displayNameFrom(payload, keys, fallback = 'Друг') {
    for (const key of keys) {
        const value = payload?.[key];
        const text = typeof value === 'string' ? value.trim() : '';
        if (text !== '') {
            return text;
        }
    }

    return fallback;
}

function normalizeRequestId(value) {
    const requestId = Number.parseInt(value, 10);

    return Number.isFinite(requestId) ? requestId : 0;
}

function setSendButtonReady(isReady) {
    const sendBtn = document.getElementById('sendRequestBtn');
    if (!sendBtn) { return; }

    const canSend = isReady && !requestInFlight;
    sendBtn.disabled = !canSend;
    sendBtn.classList.toggle('fr-send-btn--ready', canSend);
}

function renderCodePreview(type = 'empty', payload = {}) {
    const preview = document.getElementById('recipientPreview');
    if (!preview) { return; }

    preview.className = `fr-code-preview${type === 'empty' ? '' : ` fr-code-preview--${type}`}`;

    if (type === 'empty') {
        preview.innerHTML = '';
        return;
    }

    if (type === 'loading') {
        preview.innerHTML = `
            <span class="fr-code-preview-icon">${SVG_REFRESH}</span>
            <span>Проверяем код...</span>`;
        return;
    }

    if (type === 'success') {
        const name = escapeHtml(payload.user?.feed_name ?? payload.user?.pseudonym ?? payload.user?.login ?? 'пользователю');
        preview.innerHTML = `
            <span class="fr-code-preview-icon">${SVG_USER}</span>
            <span>Запрос уйдёт пользователю <strong>${name}</strong></span>`;
        return;
    }

    preview.innerHTML = `
        <span class="fr-code-preview-icon">${SVG_ALERT}</span>
        <span>${escapeHtml(payload.message ?? 'Код не подходит.')}</span>`;
}

function resetCodePreview() {
    if (previewDebounceTimer) {
        clearTimeout(previewDebounceTimer);
        previewDebounceTimer = null;
    }

    if (previewController) {
        previewController.abort();
        previewController = null;
    }

    pendingPreviewCode = null;
    previewedCode = null;
    previewedRecipient = null;
    setSendButtonReady(false);
    renderCodePreview();
}

function isPreviewReadyFor(code) {
    return previewedCode === code && Boolean(previewedRecipient);
}

function isPreviewPendingFor(code) {
    return pendingPreviewCode === code || (previewedCode === code && Boolean(previewController));
}

function scheduleFriendCodePreview(code) {
    if (isPreviewReadyFor(code) || isPreviewPendingFor(code)) {
        return;
    }

    if (previewDebounceTimer) {
        clearTimeout(previewDebounceTimer);
    }

    if (previewController) {
        previewController.abort();
        previewController = null;
    }

    pendingPreviewCode = code;
    previewedCode = code;
    previewedRecipient = null;
    setSendButtonReady(false);
    renderCodePreview('loading');

    previewDebounceTimer = setTimeout(() => {
        previewDebounceTimer = null;
        previewFriendCode(code);
    }, PREVIEW_DEBOUNCE_MS);
}

async function previewFriendCode(code) {
    if (previewController) {
        previewController.abort();
    }

    pendingPreviewCode = null;
    previewedCode = code;
    previewedRecipient = null;
    setSendButtonReady(false);
    renderCodePreview('loading');

    const controller = new AbortController();
    previewController = controller;

    try {
        const response = await fetch("/friends/search", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
            body: JSON.stringify({ code }),
            signal: controller.signal,
        });
        const data = await readJsonResponse(response);

        if (controller.signal.aborted) { return; }

        if (data.success) {
            previewedCode = code;
            previewedRecipient = data.user;
            renderCodePreview('success', { user: data.user });
            setSendButtonReady(true);
            return;
        }

        previewedRecipient = null;
        renderCodePreview('error', { message: data.message });
        setSendButtonReady(false);
    } catch (error) {
        if (error.name === 'AbortError') { return; }

        previewedRecipient = null;
        renderCodePreview('error', { message: 'Не удалось проверить код. Попробуйте ещё раз.' });
        setSendButtonReady(false);
    } finally {
        if (previewController === controller) {
            previewController = null;
        }
    }
}

// ── initialise invite block ──────────────────────────────────────────────────
const initCode      = window.Laravel.activeCode;
const initExpiresAt = window.Laravel.activeCodeExpiresAt;

if (initCode && initExpiresAt) {
    renderActive(initCode, Date.parse(initExpiresAt));
} else {
    renderEmpty();
}

async function sendFriendRequest() {
    if (requestInFlight) {
        return;
    }

    const code = document.getElementById("searchCode").value.replace(/\D/g, '');

    if (code.length !== 10) {
        showMessage("Введите 10 цифр", "error");
        return;
    }

    if (!isPreviewReadyFor(code)) {
        showMessage("Сначала проверьте код", "error");
        previewFriendCode(code);
        return;
    }

    requestInFlight = true;
    setSendButtonReady(false);

    try {
        const response = await fetch("/friends/request", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
            body: JSON.stringify({ code }),
        });
        const data = await readJsonResponse(response);

        showMessage(data.message, data.success ? "success" : "error");

        if (data.success) {
            document.getElementById("searchCode").value = "";
            document.getElementById("digitCount").textContent = "0";
            document.getElementById("digitCount").className = "";
            resetCodePreview();
            return;
        }

        previewedRecipient = null;
        renderCodePreview('error', { message: data.message });
    } catch {
        showMessage("Не удалось отправить запрос. Попробуйте ещё раз.", "error");
        previewedRecipient = null;
        renderCodePreview('error', { message: 'Не удалось отправить запрос. Попробуйте ещё раз.' });
    } finally {
        requestInFlight = false;
        setSendButtonReady(isPreviewReadyFor(code));
    }
}

async function acceptRequest(requestId) {
    const response = await fetch("/friends/request/accept", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
                .content,
        },
        body: JSON.stringify({ request_id: requestId }),
    });
    const data = await response.json();

    if (data.success) {
        document.getElementById("request-" + requestId).remove();
        updateRequestCount(-1);
        // Reload to show new friend
        setTimeout(() => location.reload(), 500);
    }
}

async function declineRequest(requestId) {
    const response = await fetch("/friends/request/decline", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
                .content,
        },
        body: JSON.stringify({ request_id: requestId }),
    });
    const data = await response.json();

    if (data.success) {
        document.getElementById("request-" + requestId).remove();
        updateRequestCount(-1);
    }
}

async function removeFriend(friendId) {
    if (!confirm("Удалить этого друга?")) return;

    const response = await fetch("/friends/remove", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
                .content,
        },
        body: JSON.stringify({ friend_id: friendId }),
    });
    const data = await response.json();

    if (data.success) {
        document.getElementById(`friend-${friendId}`)?.remove();
        if (! document.querySelector('#friendsList .fr-row')) {
            document.getElementById('friendsList').innerHTML = '<div class="fr-empty">Пока нет друзей</div>';
        }
    }
}

function showMessage(text, type) {
    const messageEl = document.getElementById("addMessage");
    messageEl.textContent = text;
    messageEl.className = `fr-message fr-message--${type}`;
    messageEl.style.display = "block";
    setTimeout(() => {
        messageEl.style.display = "none";
    }, 3000);
}

function updateRequestCount(delta) {
    const badge = document.getElementById("requestBadge");
    let count = parseInt(badge.textContent || '0') + delta;
    badge.textContent = count;
    badge.classList.toggle('fr-badge--hidden', count <= 0);

    if (count <= 0) {
        const list = document.getElementById("requestsList");
        if (! list.querySelector('.fr-item')) {
            list.innerHTML = '<div class="fr-empty">Нет входящих запросов</div>';
        }
    }
}

function buildRequestItem(requestId, displayNameValue) {
    const safeRequestId = normalizeRequestId(requestId);
    const displayName = normalizeDisplayName(displayNameValue);
    const initial = displayName[0].toUpperCase();
    const safeDisplayName = escapeHtml(displayName);
    const safeInitial = escapeHtml(initial);
    const hue = displayName.charCodeAt(0) * 37 % 360;
    const item = document.createElement('div');
    item.className = 'fr-item';
    item.id = `request-${safeRequestId}`;
    item.innerHTML = `
        <div class="fr-avatar" style="--hue:${hue}">${safeInitial}</div>
        <div class="fr-info">
            <div class="fr-name">${safeDisplayName}</div>
            <div class="fr-sub">запрос по коду · только что</div>
        </div>
        <button class="fr-accept-btn" data-action="accept" data-request-id="${safeRequestId}">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L20 6"/></svg>
            Принять
        </button>
        <button class="fr-decline-btn" data-action="decline" data-request-id="${safeRequestId}">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>`;
    return item;
}

function bindEvents() {
    // ── search code input formatting (friends page only) ─────────────────────
    const searchInput = document.getElementById('searchCode');
    const sendBtn     = document.getElementById('sendRequestBtn');
    const digitCount  = document.getElementById('digitCount');

    if (searchInput && sendBtn && digitCount) {
        searchInput.addEventListener('input', () => {
            const raw     = searchInput.value.replace(/\D/g, '').slice(0, 10);
            const pairs   = raw.match(/.{1,2}/g) ?? [];
            searchInput.value = pairs.join(' ');

            const count = raw.length;
            digitCount.textContent = count;
            digitCount.className   = count === 10 ? 'fr-counter-valid' : '';

            if (count === 10) {
                scheduleFriendCodePreview(raw);
            } else {
                resetCodePreview();
            }
        });

        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !sendBtn.disabled) {
                sendFriendRequest();
            }
        });

        sendBtn.addEventListener('click', sendFriendRequest);
    }

    document.getElementById('requestsList')?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) { return; }
        const requestId = parseInt(btn.dataset.requestId);
        if (btn.dataset.action === 'accept') { acceptRequest(requestId); }
        if (btn.dataset.action === 'decline') { declineRequest(requestId); }
    });

    document.getElementById('friendsList')?.addEventListener('click', (e) => {
        if (e.target.closest('.fr-menu-btn')) { return; }
        const row = e.target.closest('.fr-row');
        if (row?.dataset.userId) {
            window.location.href = `/profile/${row.dataset.userId}`;
        }
    });

    document.getElementById('friendsList')?.addEventListener('click', (e) => {
        const btn = e.target.closest('.fr-menu-btn');
        if (!btn) { return; }
        e.stopPropagation();
        const row = btn.closest('.fr-row');
        if (row) { openFriendMenu(btn, row); }
    });

    document.getElementById('friendSearch')?.addEventListener('input', (e) => {
        const q = e.target.value.toLowerCase().trim();
        document.querySelectorAll('#friendsList .fr-row').forEach(item => {
            item.style.display = (!q || item.dataset.name.includes(q)) ? '' : 'none';
        });
    });
}

// ── Friend context menu ───────────────────────────────────────────────────────
let activeFriendMenu = null;

function closeFriendMenu() {
    if (activeFriendMenu) { activeFriendMenu.remove(); activeFriendMenu = null; }
    document.removeEventListener('click', onFriendMenuOutside);
}

function onFriendMenuOutside(e) {
    if (activeFriendMenu && !activeFriendMenu.contains(e.target)) { closeFriendMenu(); }
}

function openFriendMenu(btn, row) {
    closeFriendMenu();

    const userId = row.dataset.userId;
    const login  = row.dataset.login ?? '';

    const menu = document.createElement('div');
    menu.className = 'fr-menu';
    menu.innerHTML = `
        <button class="fr-menu-item" data-action="profile">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Профиль
        </button>
        <button class="fr-menu-item" data-action="message">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            Написать
        </button>
        <button class="fr-menu-item fr-menu-item--danger" data-action="remove">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="17" y1="8" x2="23" y2="14"/><line x1="23" y1="8" x2="17" y2="14"/></svg>
            Удалить
        </button>`;

    const rect = btn.getBoundingClientRect();
    menu.style.top  = (rect.bottom + 6) + 'px';
    menu.style.left = Math.max(8, rect.right - 162) + 'px';
    document.body.appendChild(menu);
    activeFriendMenu = menu;

    menu.addEventListener('click', (e) => {
        const item = e.target.closest('.fr-menu-item');
        if (!item) { return; }
        const action = item.dataset.action;
        closeFriendMenu();
        if (action === 'profile') { window.location.href = `/profile/${userId}`; }
        if (action === 'message') { startChatWith(parseInt(userId), login); }
        if (action === 'remove')  { removeFriend(parseInt(userId)); }
    });

    setTimeout(() => document.addEventListener('click', onFriendMenuOutside), 0);
}

function startChatWith(userId, login) {
    window.location.href = `/chats?with=${userId}&login=${encodeURIComponent(login)}`;
}

document.addEventListener('DOMContentLoaded', bindEvents);

// WebSocket for real-time notifications
const userId = window.Laravel.userId;

// Подписка на канал с обработкой ошибок
if (window.Echo && window.Echo.private) {
    const channel = window.Echo.private(`user.${userId}`);

    channel.error((error) => {
        console.error("WebSocket channel error:", error);
    });

    channel.listen(".friend.request", (e) => {
        const requestsList = document.getElementById("requestsList");
        const displayName = displayNameFrom(e, ['sender_pseudonym', 'sender_display_name', 'sender_login']);
        requestsList.querySelector('.fr-empty')?.remove();
        requestsList.prepend(buildRequestItem(e.friend_request_id, displayName));
        updateRequestCount(1);
    });

    channel.listen(".friend.accepted", (e) => {
        // Reload to show new friend
        location.reload();
    });
}

initThemeOnLoad();
initAccentOnLoad();
