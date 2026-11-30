<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkerCredentialsNotification extends Notification
{
    use Queueable;

    public string $name;
    public string $email;
    public string $password;
    public string $staffId;
    public string $jobTitle;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $name, string $email, string $password, string $staffId, string $jobTitle)
    {
        $this->name = $name;
        $this->email = $email;
        $this->password = $password;
        $this->staffId = $staffId;
        $this->jobTitle = $jobTitle;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $loginUrl = url('/admin/login');

        return (new MailMessage)
            ->subject('Your Staff Login Credentials - Dormitory Management System')
            ->greeting("Hello {$this->name},")
            ->line("An employee account has been set up for you in the Dormitory Management System.")
            ->line("**Staff ID:** {$this->staffId}")
            ->line("**Role / Position:** {$this->jobTitle}")
            ->line("**Login Email:** {$this->email}")
            ->line("**Temporary Password:** {$this->password}")
            ->action('Access Staff Portal', $loginUrl)
            ->line('For security reasons, please log in and change your password as soon as possible.')
            ->salutation('Best regards, Dormitory Management Team');
    }
}
