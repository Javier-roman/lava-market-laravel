<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * LAVA_VERIFY_EMAIL
 *
 * Notificación de verificación de email.
 * Usa el driver 'log' en local para no necesitar SMTP.
 * Las facturas siguen usando SMTP de Gmail (MAIL_MAILER del .env).
 */
class LavaVerifyEmail extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->mailer('log')  // ← Solo este email va al log, no el SMTP
            ->subject('⚠️ [LAVA_CORE] IDENTITY_VERIFICATION_REQUIRED')
            ->greeting('> PROTOCOLO_DE_ACTIVACIÓN_INICIADO')
            ->line('Se ha solicitado la verificación de identidad para el nodo:')
            ->line('**' . $notifiable->email . '**')
            ->action('VERIFY_IDENTITY_NODE', $url)
            ->line('Si no has creado esta cuenta, ignora este mensaje.')
            ->salutation('// LAVA_CORE_SYSTEM');
    }
}
