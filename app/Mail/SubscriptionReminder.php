<?php

namespace App\Mail;

use App\Models\User;
use App\Services\Billing\Package;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * «Завтра спишем оплату за подписку» — за день до автопродления.
 * Служебное письмо: о деньгах человек должен узнать заранее.
 */
class SubscriptionReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Завтра продлим подписку Слайдуши');
    }

    public function content(): Content
    {
        $package = Package::find((string) $this->user->plan);

        return new Content(markdown: 'mail.subscription.reminder', with: [
            'title' => $package->title,
            'amount' => $package->amountForHumans(),
            'credits' => $package->credits,
            'card' => $this->user->payment_method_title ?? 'сохранённой карты',
            'date' => $this->user->plan_until?->timezone(config('admin.timezone'))->translatedFormat('j F'),
            'url' => route('billing.index'),
        ]);
    }
}
