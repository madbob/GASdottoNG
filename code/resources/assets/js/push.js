class Push {
    static urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        return Uint8Array.from([...rawData].map((char) => char.charCodeAt(0)));
    }

    static async registerPush() {
        const vapidPublicKey = $('meta[name="vapi_public_key"]').attr('content');

        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            this.checkPushStatus();
            return;
        }

        const registration = await navigator.serviceWorker.getRegistration('/');
        await navigator.serviceWorker.ready;

        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: this.urlBase64ToUint8Array(vapidPublicKey),
        });

        await fetch('/push/subscribe', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },
            body: JSON.stringify(subscription.toJSON()),
        });

        this.checkPushStatus();
    }

    static async getCurrentPushSubscription() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            return 'unsupported';
        }

        const permission = Notification.permission;
        if (permission !== 'granted') {
            return permission;
        }

        try {
            const registration = (await navigator.serviceWorker.getRegistration('/')) ?? (await navigator.serviceWorker.register('/sw.js', { scope: '/' }));
            if (!registration) {
                return 'unsupported';
            }

            const subscription = await registration.pushManager.getSubscription();
            return subscription;
        }
        catch {
            return 'unsupported';
        }
    }

    static async checkPushStatus() {
        const panel = $('.push-notifications-status .card-body');
        const status = await this.getCurrentPushSubscription();
        panel.find('> :not([hidden])').prop('hidden', true);

        switch(status) {
            case 'unsupported':
                panel.find('.unsupported').prop('hidden', false);
                break;
            case 'default':
                panel.find('.disabled').prop('hidden', false);
                break;
            case 'denied':
                panel.find('.denied').prop('hidden', false);
                break;
            default:
                panel.find('.enabled').prop('hidden', false);
                break;
        }
    }
}

export default Push;
