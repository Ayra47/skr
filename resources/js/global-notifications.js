import "./pusher";
import Toastify from "toastify-js";
import "toastify-js/src/toastify.css";

const userId = window.Laravel?.userId;
if (!userId) { throw new Error("global-notifications: no userId"); }

const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const VAPID_PUBLIC_KEY = document.querySelector('meta[name="vapid-public-key"]')?.content ?? '';

// ─── Sound ───────────────────────────────────────────────────────────────────
let soundEnabled = true;
const pingAudio = new Audio("/sounds/ping-2.mp3");
pingAudio.volume = 0.4;

function playPing() {
    if (!soundEnabled) { return; }
    pingAudio.currentTime = 0;
    pingAudio.play().catch(() => {});
}

// ─── Crypto (mirrors chat.js) ─────────────────────────────────────────────────
const Crypto = {
    importPrivateJwk: (jwk) => crypto.subtle.importKey('jwk', jwk, { name: 'ECDH', namedCurve: 'P-256' }, true, ['deriveKey', 'deriveBits']),
    importPublicJwk:  (jwk) => crypto.subtle.importKey('jwk', jwk, { name: 'ECDH', namedCurve: 'P-256' }, true, []),
    async deriveAesKey(privateKey, publicKey) {
        const bits = await crypto.subtle.deriveBits({ name: 'ECDH', public: publicKey }, privateKey, 256);
        const hkdf = await crypto.subtle.importKey('raw', bits, 'HKDF', false, ['deriveKey']);
        return crypto.subtle.deriveKey(
            { name: 'HKDF', hash: 'SHA-256', salt: new Uint8Array(32), info: new TextEncoder().encode('skr-chat-v1') },
            hkdf,
            { name: 'AES-GCM', length: 256 },
            false,
            ['decrypt'],
        );
    },
    async decrypt(aesKey, ivB64, ctB64) {
        const iv = Uint8Array.from(atob(ivB64), c => c.charCodeAt(0));
        const ct = Uint8Array.from(atob(ctB64), c => c.charCodeAt(0));
        const plain = await crypto.subtle.decrypt({ name: 'AES-GCM', iv }, aesKey, ct);
        return new TextDecoder().decode(plain);
    },
};

// ─── IndexedDB (same DB as chat.js) ──────────────────────────────────────────
async function idbGet(store, key) {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open('skr_chat', 3);
        req.onupgradeneeded = (e) => {
            const db = e.target.result;
            if (!db.objectStoreNames.contains('keys')) {
                db.createObjectStore('keys');
            }
            if (!db.objectStoreNames.contains('messages')) {
                const ms = db.createObjectStore('messages', { keyPath: 'id' });
                ms.createIndex('by_conv', 'conversation_id');
            }
        };
        req.onsuccess = (e) => {
            const tx = e.target.result.transaction(store, 'readonly');
            const r = tx.objectStore(store).get(key);
            r.onsuccess = () => resolve(r.result);
            r.onerror   = () => reject(r.error);
        };
        req.onerror = () => reject(req.error);
    });
}

async function idbPut(store, value) {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open('skr_chat', 3);
        req.onupgradeneeded = (e) => {
            const db = e.target.result;
            if (!db.objectStoreNames.contains('keys')) {
                db.createObjectStore('keys');
            }
            if (!db.objectStoreNames.contains('messages')) {
                const ms = db.createObjectStore('messages', { keyPath: 'id' });
                ms.createIndex('by_conv', 'conversation_id');
            }
        };
        req.onsuccess = (e) => {
            const tx = e.target.result.transaction(store, 'readwrite');
            const r = tx.objectStore(store).put(value);
            r.onsuccess = () => resolve();
            r.onerror = () => reject(r.error);
        };
        req.onerror = () => reject(req.error);
    });
}

async function idbPatchMessageContent(messageId, conversationId, encryptedPayload, editedAt = null) {
    if (!encryptedPayload) { return; }

    let existing = null;
    try {
        existing = await idbGet('messages', messageId);
    } catch {}

    await idbPut('messages', {
        ...(existing ?? {}),
        id: messageId,
        conversation_id: conversationId,
        encrypted_payload: encryptedPayload,
        content_available: true,
        ...(editedAt ? { edited_at: editedAt } : {}),
    });
}

// ─── Private key (loaded once at init) ───────────────────────────────────────
let myPrivateKey = null;

async function loadPrivateKey() {
    try {
        const stored = await idbGet('keys', 'keypair_' + userId);
        if (stored?.privateJwk) {
            myPrivateKey = await Crypto.importPrivateJwk(stored.privateJwk);
        }
    } catch {}
}

// ─── Partner public key (cached per user) ────────────────────────────────────
const publicKeyCache = {};

async function getPartnerPublicKey(partnerId) {
    if (publicKeyCache[partnerId]) { return publicKeyCache[partnerId]; }
    const data = await fetch('/chat/keys/' + partnerId, { headers: { Accept: 'application/json' } }).then(r => r.json());
    
    if (!data.public_key_jwk) { throw new Error('no key'); }
    const jwk = JSON.parse(data.public_key_jwk);
    const key = await Crypto.importPublicJwk(jwk);
    publicKeyCache[partnerId] = key;
    return key;
}

async function decryptPayload(encryptedPayload, senderId) {
    if (!myPrivateKey) { return null; }
    const partnerKey = await getPartnerPublicKey(senderId);
    const aesKey = await Crypto.deriveAesKey(myPrivateKey, partnerKey);
    const { iv, ciphertext } = JSON.parse(encryptedPayload);
    return Crypto.decrypt(aesKey, iv, ciphertext);
}

// ─── Preferences ─────────────────────────────────────────────────────────────
let pushEnabled = false;

async function loadPrefs() {
    try {
        const data = await fetch('/settings/notifications', { headers: { Accept: 'application/json' } }).then(r => r.json());
        pushEnabled = !!data.notify_push;
        soundEnabled = data.notify_sound ?? true;
    } catch {}
}

async function savePushEnabled(value) {
    pushEnabled = value;
    await fetch('/settings/notifications', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ notify_push: value }),
    }).catch(() => {});
}

// ─── Push subscription ────────────────────────────────────────────────────────
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(base64);
    return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
}

async function saveSubscription(sub) {
    const json = sub.toJSON();
    await fetch('/push/subscription', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ endpoint: json.endpoint, p256dh: json.keys.p256dh, auth: json.keys.auth }),
    }).catch(() => {});
}

async function registerAndSubscribe() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !VAPID_PUBLIC_KEY) { return; }
    const registration = await navigator.serviceWorker.register('/sw.js');
    await navigator.serviceWorker.ready;
    let sub = await registration.pushManager.getSubscription();
    if (!sub) {
        sub = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
        });
    }
    await saveSubscription(sub);
}

// ─── Permission ───────────────────────────────────────────────────────────────
async function requestAndEnable() {
    if (Notification.permission === 'granted') {
        if (!pushEnabled) { await savePushEnabled(true); }
        await registerAndSubscribe();
        return;
    }
    if (Notification.permission === 'default') {
        const result = await Notification.requestPermission();
        if (result === 'granted') {
            await savePushEnabled(true);
            await registerAndSubscribe();
        }
    }
}

document.addEventListener('click', async () => {
    if (Notification.permission === 'default') { await requestAndEnable(); }
}, { once: true });

// ─── Toast ────────────────────────────────────────────────────────────────────
function notificationText(senderLogin, text, conversationType, conversationTitle) {
    if (conversationType === 'group') {
        return 'Группа: ' + (conversationTitle || 'группа') + '\n' + senderLogin + ': ' + (text || 'Новое сообщение');
    }

    return text ? senderLogin + ': ' + text : 'Новое сообщение от ' + senderLogin;
}

function notificationUrl(senderLogin, senderId, conversationId, conversationType) {
    if (conversationType === 'group') {
        return '/chats?conversation=' + conversationId;
    }

    return '/chats?with=' + senderId + '&login=' + encodeURIComponent(senderLogin);
}

function showToast(senderLogin, senderId, text, conversationId, conversationType = 'direct', conversationTitle = null) {
    const body = notificationText(senderLogin, text, conversationType, conversationTitle);
    const url = notificationUrl(senderLogin, senderId, conversationId, conversationType);
    Toastify({
        text: body,
        duration: 4000,
        close: true,
        gravity: 'bottom',
        position: 'right',
        stopOnFocus: true,
        style: { background: 'var(--panel-2)', border: '1px solid var(--border-2)', color: 'var(--text)' },
        onClick: () => { window.location.href = url; },
    }).showToast();
}

// ─── Init ─────────────────────────────────────────────────────────────────────
Promise.all([loadPrefs(), loadPrivateKey()]).then(async () => {
    if (Notification.permission === 'granted') {
        await registerAndSubscribe();
    }

    // chat.js fires this after decrypting on the chat page — deduplicate
    const toastedIds = new Set();

    window.addEventListener('skr:incoming', (ev) => {
        const { msgId, senderLogin, senderId, conversationId, conversationType, conversationTitle, text } = ev.detail;
        toastedIds.add(msgId);
        showToast(senderLogin, senderId, text, conversationId, conversationType, conversationTitle);
    });

    window.Echo.private('chat.' + userId)
        .listen('.chat.message', async (e) => {
            playPing();

            if (window.currentConvId && window.currentConvId === e.conversation_id) { return; }

            // Give chat.js a tick to fire skr:incoming first (it runs in the same Echo handler)
            await new Promise(r => setTimeout(r, 0));
            if (toastedIds.has(e.id)) { return; }

            if (e.type !== 'system' && e.encrypted_payload) {
                await idbPut('messages', {
                    id: e.id,
                    conversation_id: e.conversation_id,
                    sender_id: e.sender_id,
                    client_message_id: e.client_message_id ?? null,
                    encrypted_payload: e.encrypted_payload,
                    content_available: true,
                    system_payload: e.system_payload ?? null,
                    created_at: e.created_at,
                    delivered_at: null,
                    read_at: null,
                }).catch(() => {});
            }

            // Decrypt here (works on any page as long as the key is in IndexedDB)
            let text = null;
            try {
                text = await decryptPayload(e.encrypted_payload, e.sender_id);
            } catch (e) {
                showToast('System', e.sender_id, 'Ошибка!');
            }

            toastedIds.add(e.id);

            showToast(
                e.sender_login ?? 'кто-то',
                e.sender_id,
                text,
                e.conversation_id,
                e.conversation_type ?? 'direct',
                e.conversation_title ?? null,
            );
        })
        .listen('.chat.message.edited', async (e) => {
            if (e.encrypted_payload) {
                await idbPatchMessageContent(e.id, e.conversation_id, e.encrypted_payload, e.edited_at).catch(() => {});
            }
        });
});
