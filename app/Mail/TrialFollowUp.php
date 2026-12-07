<?php

namespace App\Mail;

use App\Http\Controllers\UnsubscribeController;
use App\Models\Presentation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * «Ваша презентация ждёт вас» со скидкой. Шлёт задача SendTrialFollowUp.
 */
class TrialFollowUp extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{percent: int, source: string, until: Carbon}|null  $discount
     */
    public function __construct(
        public User $user,
        public Presentation $presentation,
        public ?array $discount = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->discount
            ? "Ваша презентация готова — откройте её со скидкой {$this->discount['percent']}%"
            : 'Ваша презентация готова и ждёт вас');
    }

    /** Отписка в один клик из почтового клиента — как в остальных рассылках */
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.UnsubscribeController::url($this->user).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.news.trial-follow-up',
            with: [
                'title' => $this->presentation->title ?: $this->presentation->topic,
                // К тарифам с этой презентацией: оплата сразу откроет её
                'url' => route('billing.index', ['for' => $this->presentation->id]),
                'percent' => $this->discount['percent'] ?? null,
                'until' => isset($this->discount['until'])
                    ? $this->discount['until']->timezone(config('admin.timezone'))->translatedFormat('j F, H:i')
                    : null,
                'site' => (string) config('legal.site'),
                'legalName' => (string) config('legal.name'),
                'legalInn' => (string) config('legal.inn'),
                'unsubscribeUrl' => UnsubscribeController::url($this->user),
            ],
        );
    }
}
