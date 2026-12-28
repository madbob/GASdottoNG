<?php

namespace App\Notifications;

use App\Notifications\Concerns\ManyMailNotification;
use App\Notifications\Concerns\MailFormatter;
use App\Notifications\Concerns\MailReplyTo;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NewOrderNotification extends ManyMailNotification
{
    use MailFormatter, MailReplyTo;

    private $order;

    public function __construct($order)
    {
        $this->order = $order;
    }

    public function via($notifiable)
    {
        return ['mail', WebPushChannel::class];
    }

    private function formattableData()
    {
        $contacts = [];
        foreach ($this->order->enforcedContacts() as $user) {
            foreach ($user->getContactsByType('email') as $mail) {
                $contacts[] = $mail;
            }
        }

        $contacts = implode(', ', array_filter($contacts));

        return [
            'supplier_name' => $this->order->supplier->name,
            'order_comment' => $this->order->comment ?? '',
            'gas_booking_link' => $this->order->getBookingURL(),
            'contacts' => $contacts,
            'closing_date' => printableDate($this->order->end),
        ];
    }

    public function toMail($notifiable)
    {
        $message = $this->initMailMessage($notifiable);

        $data = $this->formattableData();
        $message = $this->formatMail($message, $notifiable, 'new_order', $data);
        $message = $this->guessReplyTo($message, $this->order);

        return $message;
    }

    public function toWebPush($notifiable, $notification)
    {
        $message = new WebPushMessage();

        $data = $this->formattableData();
        $message = $this->formatPush($message, $notifiable, 'new_order', $data);

        $message->data([
            'url' => $this->order->getBookingURL(),
        ]);

        return $message;
    }
}
