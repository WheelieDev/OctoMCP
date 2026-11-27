<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent on sign-up, with a way back to setup for anyone who stops partway.
 */
class WelcomeNotification extends Notification
{
    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to OctoMCP')
            ->greeting("Hi {$notifiable->name},")
            ->line('Thanks for signing up. To start asking your AI assistant about your Octopus Energy account, connect it to OctoMCP. It takes a couple of minutes.')
            ->line('You will need your Octopus account number and API key. Both are on the API access page of your Octopus account: sign in at octopus.energy, then go to Personal details, then API access.')
            ->action('Connect your Octopus account', route('setup.connect'))
            ->line('Once that is done, the settings page shows how to add OctoMCP to Claude, ChatGPT and other assistants.')
            ->salutation('OctoMCP');
    }
}
