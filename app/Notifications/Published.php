<?php
namespace App\Notifications;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
class Published extends Notification {
    use Queueable;
    private const TEXT = 'An article you contributed to has been published. Thank you for your contribution.';
    public function __construct(public int $manuscriptId) {}
    public function via(object $notifiable): array { return ['database', 'mail']; }
    public function toArray(object $notifiable): array { return ['title'=>'Article published', 'status'=>'published', 'manuscript_id'=>$this->manuscriptId, 'message'=>self::TEXT, 'url'=>route('article.show', $this->manuscriptId)]; }
    public function toMail(object $notifiable): MailMessage { return (new MailMessage)->subject('Article published')->line(self::TEXT)->action('View article', route('article.show', $this->manuscriptId)); }
}
