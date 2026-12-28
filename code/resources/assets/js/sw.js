import { precacheAndRoute, cleanupOutdatedCaches } from 'workbox-precaching';

cleanupOutdatedCaches();

const buildBase = self.location.origin + '/build/';
precacheAndRoute(self.__WB_MANIFEST.map((entry) => ({
    ...entry,
    url: new URL(entry.url, buildBase).pathname,
})));

self.skipWaiting();
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    }
    catch {
        payload = { body: event.data ? event.data.text() : '' };
    }

    const title = payload.title || 'Nuova notifica';

    event.waitUntil(
        self.registration.showNotification(title, {
            body: payload.body || '',
            icon: payload.icon || '/icon-192.png',
            data: { url: payload.url || '/' },
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = event.notification.data?.url || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if ('focus' in client) {
                    return client.focus().then((focused) => (focused || client).navigate(targetUrl)).catch(() => clients.openWindow?.(targetUrl));
                }
            }
            return clients.openWindow?.(targetUrl);
        })
    );
});
