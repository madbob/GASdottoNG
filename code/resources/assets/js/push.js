class Push {
    static showStatus(status)
    {
        const panel = $('.push-notifications-status .card-body');
        panel.find('> :not([hidden])').prop('hidden', true);
        panel.find('.' + status).prop('hidden', false);
    }

    static urlBase64ToUint8Array(base64String)
    {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        return Uint8Array.from([...rawData].map((char) => char.charCodeAt(0)));
    }

    static csrfHeaders()
    {
        return {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        };
    }

    static async getRegistration()
    {
        const existing = await navigator.serviceWorker.getRegistration('/');
        if (existing) {
            return existing;
        }

        await navigator.serviceWorker.register('/sw.js', { scope: '/' });
        return await navigator.serviceWorker.ready;
    }

    static async registerPush()
    {
        this.showStatus('loading');

        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                this.checkPushStatus();
                return;
            }

            const vapidPublicKey = $('meta[name="vapi_public_key"]').attr('content');
            if (!vapidPublicKey) {
                throw new Error('Missing VAPID public key');
            }

            const registration = await this.getRegistration();

            let subscription = await registration.pushManager.getSubscription();
            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: this.urlBase64ToUint8Array(vapidPublicKey),
                });
            }

            const response = await fetch('/push/subscribe', {
                method: 'POST',
                headers: this.csrfHeaders(),
                body: JSON.stringify(subscription.toJSON()),
            });

            if (!response.ok) {
                await subscription.unsubscribe();
                throw new Error('Unable to store subscription');
            }
        }
        catch (error) {
            console.error(error);
        }

        this.checkPushStatus();
    }

    static async unsubscribePush()
    {
        this.showStatus('loading');

        try {
            const registration = await navigator.serviceWorker.getRegistration('/');
            const subscription = registration ? await registration.pushManager.getSubscription() : null;

            if (subscription) {
                await fetch('/push/subscribe', {
                    method: 'DELETE',
                    headers: this.csrfHeaders(),
                    body: JSON.stringify({ endpoint: subscription.endpoint }),
                });

                await subscription.unsubscribe();
            }
        }
        catch (error) {
            console.error(error);
        }

        this.checkPushStatus();
    }

    static async getCurrentPushStatus()
    {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            return 'unsupported';
        }

        const permission = Notification.permission;
        if (permission !== 'granted') {
            return permission;
        }

        try {
            const registration = await this.getRegistration();
            const subscription = await registration.pushManager.getSubscription();
            return subscription ? 'enabled' : 'disabled';
        }
        catch {
            return 'unsupported';
        }
    }

    static async checkPushStatus()
    {
        const status = await this.getCurrentPushStatus();
        let finalStatus;

        switch(status) {
            case 'unsupported':
            case 'denied':
            case 'enabled':
                finalStatus = status;
                break;
            default:
                finalStatus = 'disabled';
                break;
        }

        this.showStatus(finalStatus);
    }

    static init()
    {
        const panel = $('.push-notifications-status .card-body');

        panel.find('.disabled .btn').click((e) => {
            e.preventDefault();
            this.registerPush();
        });

        panel.find('.enabled .btn').click((e) => {
            e.preventDefault();
            this.unsubscribePush();
        });

        this.checkPushStatus();
    }
}

export default Push;
