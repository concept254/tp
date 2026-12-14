<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeCredentials extends Notification
{
    public function __construct(public string $password) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your TEE Properties portal login')
            ->greeting("Hello {$notifiable->name},")
            ->line('Your account on the TEE Properties work portal is ready.')
            ->line("Email: {$notifiable->email}")
            ->line("Temporary password: {$this->password}")
            ->action('Sign in', url('/login'))
            ->line('You will be asked to choose a new password the first time you sign in.');
    }
}
