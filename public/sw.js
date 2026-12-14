// Register the click handler before Firebase Messaging installs its own handlers.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const data = event.notification.data || {};
    const target = new URL(data.url || data.FCM_MSG?.data?.url || '/cliente', self.location.origin).href;
    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
        const client = clients.find((item) => item.url === target);
        return client ? client.focus() : self.clients.openWindow(target);
    }));
});

importScripts('/firebase-config.js');

const CACHE = 'forja-pwa-v7';
const SHELL = ['/offline.html', '/icons/forja.svg', '/icons/forja-192.png', '/icons/forja-512.png', '/manifest.webmanifest'];

if (self.FORJA_FIREBASE_CONFIG?.apiKey && !self.FORJA_FIREBASE_CONFIG.apiKey.startsWith('REEMPLAZAR_')) {
    try {
        importScripts('https://www.gstatic.com/firebasejs/13.4.0/firebase-app-compat.js');
        importScripts('https://www.gstatic.com/firebasejs/13.4.0/firebase-messaging-compat.js');
        firebase.initializeApp(self.FORJA_FIREBASE_CONFIG);
        const messaging = firebase.messaging();
        messaging.onBackgroundMessage((payload) => {
            // FCM automatically displays messages with a notification payload.
            // Only data-only messages need this fallback display path.
            if (payload.notification) return;
            const data = payload.data || {};
            self.registration.showNotification(data.title || 'Aviso de Forja', {
                body: data.body || '',
                icon: data.icon || '/icons/forja-192.png',
                badge: '/icons/forja-192.png',
                tag: data.tag || 'forja-push',
                requireInteraction: true,
                data: { url: data.url || '/panel' },
            });
        });
    } catch (error) {
        console.warn('Firebase Messaging no se pudo iniciar en el service worker.', error);
    }
}

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(SHELL)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key)))));
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET' || new URL(event.request.url).origin !== self.location.origin) return;
    if (event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request).catch(() => caches.match('/offline.html')));
        return;
    }
    if (SHELL.some((path) => new URL(event.request.url).pathname === path)) {
        event.respondWith(caches.match(event.request).then((cached) => cached || fetch(event.request)));
    }
});
