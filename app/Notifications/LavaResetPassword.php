<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class LavaResetPassword extends Notification
{
    public $token;

    public function __construct($token)
    {
        $this->token = $token;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

  public function toMail($notifiable)
{
    $url = url(route('password.reset', [
        'token' => $this->token,
        'email' => $notifiable->getEmailForPasswordReset(),
    ], false));

    return (new \Illuminate\Notifications\Messages\MailMessage)
        ->subject('⚠️ [CRITICAL] RECOVERY_PROTOCOL_INITIALIZED')
        ->view('emails.lava-reset', [ 
            'url' => $url,
            'user' => $notifiable->name ?? 'User_Node'
        ]);
}
}