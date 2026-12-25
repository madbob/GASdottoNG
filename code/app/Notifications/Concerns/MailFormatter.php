<?php

namespace App\Notifications\Concerns;

use Illuminate\Support\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use NotificationChannels\WebPush\WebPushMessage;

use App\Gas;

trait MailFormatter
{
    protected function generateText($user, $config_name, $params)
    {
        $type = systemParameters('MailTypes')[$config_name];

        /*
            In alcune circostanze il destinatario della mail non è uno User ma,
            ad esempio, un Supplier, il quale nella relazione "gas" non ha un
            singolo elemento ma una Collection. Qui arbitrariamente decido di
            usare le configurazioni del primo GAS assegnato
        */
        $gas = $user->gas;
        if (is_a($gas, Collection::class)) {
            $gas = $gas->first();
        }

        $config = json_decode($gas->getConfig('mail_' . $config_name));

        if (isset($params['user']) === false) {
            $params['user'] = $user;
        }

        $subject = $type->formatText($config->subject, $gas, $params);
        $body = $type->formatText($config->body, $gas, $params);

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    public function formatMail(MailMessage $message, $user, $config_name, $params = []): MailMessage
    {
        $texts = $this->generateText($user, $config_name, $params);

        $message->subject($texts['subject'])->view('emails.empty', [
            'content' => $texts['body'],
        ]);

        return $message;
    }

    public function formatPush(WebPushMessage $message, $user, $config_name, $params = []): WebPushMessage
    {
        $texts = $this->generateText($user, $config_name, $params);
        $message->title($texts['subject']);
        $message->body($texts['body']);
        return $message;
    }
}
