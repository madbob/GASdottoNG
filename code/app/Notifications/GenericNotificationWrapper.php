<?php

namespace App\Notifications;

use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

use App\Notifications\Concerns\ManyMailNotification;

class GenericNotificationWrapper extends ManyMailNotification
{
    /*
        Reminder: le notifiche sono salvate all'interno di una transazione su
        DB, dunque è elevato il rischio di andare in race condition e attivare
        la funzione asincrona di invio email prima che la transazione stessa sia
        ultimata. Dunque qui forzo l'esecuzione del job a dopo il commit
    */
    public $afterCommit = true;

    private $notification = null;

    public function __construct($notification)
    {
        $this->notification = $notification;
    }

    public function via($notifiable)
    {
        return ['mail', WebPushChannel::class];
    }

    private function plainBody($notifiable)
    {
        if (filled($this->notification->mailtype)) {
            return $this->notification->formattedContent($notifiable);
        }
        else {
            return $this->notification->content;
        }
    }

    public function toMail($notifiable)
    {
        $message = $this->initMailMessage($notifiable);
        $message->subject(__('texts.mail.notification.defaults.subject', [
            'gas' => $notifiable->gas->name,
        ]));

        $body = $this->plainBody($notifiable);

        if (filled($this->notification->mailtype)) {
            $message->view('emails.empty', ['content' => $body]);
        }
        else {
            $message->view('emails.notification', ['notification' => $body]);
        }

        if ($this->notification->creator) {
            $replyto = $this->notification->creator->email;
            if (filled($replyto)) {
                $message->replyTo($replyto);
            }
        }

        $disk = config('gasdotto.storage.disk', 'local');

        foreach ($this->notification->attachments as $attachment) {
            $message->attachFromStorageDisk($disk, $attachment->path, $attachment->name);
        }

        return $message;
    }

    public function toWebPush($notifiable, $notification)
    {
        $message = new WebPushMessage();

        $subject = __('texts.mail.notification.defaults.subject', [
            'gas' => $notifiable->gas->name,
        ]);

        $message->title($subject);

        $body = $this->plainBody($notifiable);
        $message->body($body);

        return $message;
    }
}
