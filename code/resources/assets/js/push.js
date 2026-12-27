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

    static async registerPush()
    {
        this.showStatus('loading');

        const vapidPublicKey = $('meta[name="vapi_public_key"]').attr('content');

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

    static async unsubscribePush() {
        this.showStatus('loading');

        const registration = await navigator.serviceWorker.getRegistration('/');
        const subscription = await registration.pushManager.getSubscription();
        const endpoint = subscription.endpoint;

        const response = await fetch('/push/subscribe', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },
            body: JSON.stringify({ endpoint }),
        });

        await subscription.unsubscribe();
        this.checkPushStatus();
    }

    static async getCurrentPushStatus()
    {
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
            return 'enabled';
        }
        catch {
            return 'unsupported';
        }
    }

    static async checkPushStatus()
    {
        const status = await this.getCurrentPushStatus();

        switch(status) {
            case 'unsupported':
            case 'denied':
            case 'enabled':
                status = status;
                break;
            case 'default':
                status = 'disabled';
                break;
        }

        this.showStatus(status);
    }

    static init()
    {
        const panel = $('.push-notifications-status .card-body');

        panel.find('.disabled .btn').click(() => {
            this.registerPush();
        });

        panel.find('.enabled .btn').click(() => {
            this.unsubscribePush();
        });

        this.checkPushStatus();
    }
}

export default Push;
