<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Автопродление не прошло после всех попыток — выключили и сообщаем */
class SubscriptionRenewalFailed extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $title) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Не получилось продлить подписку Слайдуши');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.subscription.failed', with: [
            'title' => $this->title,
            'card' => $this->user->payment_method_title ?? 'сохранённой карты',
            'url' => route('billing.index'),
        ]);
    }
}
