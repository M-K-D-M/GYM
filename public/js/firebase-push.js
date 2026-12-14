import { initializeApp, getApps, getApp } from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-app.js';
import { deleteToken, getMessaging, getToken, onMessage } from 'https://www.gstatic.com/firebasejs/13.4.0/firebase-messaging.js';

const config = window.FORJA_FIREBASE_CONFIG;
const enableButton = document.querySelector('[data-enable-push]');
const disableButton = document.querySelector('[data-disable-push]');
const status = document.querySelector('[data-push-status]');
const registrationData = enableButton?.parentElement?.dataset;
let foregroundListenerAttached = false;

const setStatus = (message, isError = false) => {
    if (!status) return;
    status.textContent = message;
    status.classList.toggle('push-status-error', isError);
};

const configured = () => config
    && ['apiKey', 'authDomain', 'projectId', 'messagingSenderId', 'appId', 'vapidKey']
        .every((key) => config[key] && !config[key].startsWith('REEMPLAZAR_'));

const app = () => getApps().length ? getApp() : initializeApp(config);

const attachForegroundListener = (messaging) => {
    if (foregroundListenerAttached) return;
    foregroundListenerAttached = true;
    onMessage(messaging, async (payload) => {
        const data = payload.data || {};
        const registration = await navigator.serviceWorker.ready;
        await registration.showNotification(data.title || 'Aviso de Forja', {
            body: data.body || '',
            icon: data.icon || '/icons/forja-192.png',
            badge: '/icons/forja-192.png',
            tag: data.tag || 'forja-push',
            requireInteraction: true,
            data: { url: data.url || '/panel' },
        });
    });
};

const sendToken = async (url, method, token) => {
    const response = await fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        },
        body: JSON.stringify({ token }),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.message || 'No se pudo guardar el dispositivo.');
    return result;
};

if (configured() && 'Notification' in window && Notification.permission === 'granted') {
    attachForegroundListener(getMessaging(app()));
}

if (enableButton && disableButton && registrationData) {
    enableButton.addEventListener('click', async () => {
        enableButton.disabled = true;
        try {
            if (!configured()) throw new Error('Falta completar public/firebase-config.js con los datos de tu aplicación web de Firebase.');
            if (!('Notification' in window) || !('serviceWorker' in navigator)) throw new Error('Este navegador no admite notificaciones push.');
            const isIos = /iPhone|iPad|iPod/i.test(navigator.userAgent)
                || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            const isInstalledPwa = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
            if (isIos && !isInstalledPwa) throw new Error('En iPhone, agrega Forja a la pantalla de inicio y abre la app desde su icono antes de activar los avisos.');
            let permission = Notification.permission;
            if (permission === 'default') permission = await Notification.requestPermission();
            if (permission !== 'granted') throw new Error('Permite las notificaciones para este sitio en la configuración del navegador.');

            const serviceWorkerRegistration = await navigator.serviceWorker.register('/sw.js');
            const messaging = getMessaging(app());
            const token = await getToken(messaging, { vapidKey: config.vapidKey, serviceWorkerRegistration });
            if (!token) throw new Error('Firebase no pudo registrar este dispositivo.');
            await sendToken(registrationData.pushRegistrationUrl, 'POST', token);
            localStorage.setItem('forja-fcm-token', token);
            setStatus('Notificaciones push activadas en este dispositivo.');

            attachForegroundListener(messaging);
        } catch (error) {
            setStatus(error.message || 'No se pudieron activar las notificaciones.', true);
        } finally {
            enableButton.disabled = false;
        }
    });

    disableButton.addEventListener('click', async () => {
        disableButton.disabled = true;
        try {
            const token = localStorage.getItem('forja-fcm-token');
            if (token) await sendToken(registrationData.pushRemovalUrl, 'DELETE', token);
            if (configured()) await deleteToken(getMessaging(app())).catch(() => false);
            localStorage.removeItem('forja-fcm-token');
            setStatus('Notificaciones desactivadas en este dispositivo.');
        } catch (error) {
            setStatus(error.message || 'No se pudieron desactivar las notificaciones.', true);
        } finally {
            disableButton.disabled = false;
        }
    });
}
