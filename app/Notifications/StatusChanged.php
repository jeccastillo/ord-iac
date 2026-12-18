<?php
namespace App\Notifications;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
class StatusChanged extends Notification {
    use Queueable;
    public function __construct(public string $title, public string $status, public ?int $manuscriptId = null) {}
    public function via(object $notifiable): array { return ['database', 'mail']; }
    public function toArray(object $notifiable): array { return ['title'=>$this->title, 'status'=>$this->status, 'manuscript_id'=>$this->manuscriptId]; }
    public function toMail(object $notifiable): MailMessage { return (new MailMessage)->subject('Submission status updated')->line($this->title.' is now '.str_replace('_', ' ', $this->status).'.'); }
}

