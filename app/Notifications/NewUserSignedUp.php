<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells whoever runs OctoMCP that someone has signed up.
 */
class NewUserSignedUp extends Notification
{
    public function __construct(public readonly User $user) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New OctoMCP sign-up: {$this->user->name}")
            ->greeting('Someone new has signed up.')
            ->line("Name: {$this->user->name}")
            ->line("Email: {$this->user->email}")
            ->line('Signed up: '.$this->user->created_at->timezone('Europe/London')->format('j M Y, H:i').' UK time')
            ->line('They are user number '.$this->user->id.'. They still need to connect their Octopus account before they can use it.')
            ->salutation('OctoMCP');
    }
}
