<?php

namespace App\Http\Controllers\Billing;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Presentation;
use App\Services\Billing\Billing;
use App\Services\Billing\Discount;
use App\Services\Billing\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class BillingController extends Controller
{
    /** Страница пополнения */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Скидка показывается на витрине, но считается при оплате
        // заново (Billing::start) — витрина только обещает ту же цену
        // Большая из действующих скидок: кнопки или акции «Мы обновились»
        $current = Discount::current($user);
        $discount = $current !== null;
        $rubles = fn (int $kopecks) => number_format($kopecks / 100, 0, ',', ' ');

        // Пришли с закрытой пробной презентации: после оплаты откроем её
        // сами и вернём человека к ней
        $for = $this->presentationFor($request, $request->integer('for'));

        return Inertia::render('billing/Index', [
            'packages' => collect(Package::all($user->email))->map(function (Package $p) use ($current, $discount, $rubles) {
                $amount = $current !== null ? Discount::apply($p->amount, $current['percent']) : $p->amount;

                return [
                    'key' => $p->key,
                    'title' => $p->title,
                    'credits' => $p->credits,
                    'amount' => $rubles($amount),
                    'oldAmount' => $discount ? $p->amountForHumans() : null,
                    'perCredit' => $rubles((int) round($amount / $p->credits)),
                    'note' => $p->note,
                    'popular' => $p->popular,
                    // Месячный — большой карточкой, разовый — ссылкой под ними
                    'monthly' => $p->monthly,
                    'features' => $p->features,
                    'description' => $p->description,
                ];
            }),
            'discount' => $current !== null
                ? [
                    'percent' => $current['percent'],
                    'until' => $current['until']->toIso8601String(),
                ]
                : null,
            'credits' => $user->balance(),
            'trialAvailable' => ! $user->trial_used,
            // Действующий месячный тариф: сколько осталось и до какого числа
            'plan' => $user->planActive()
                ? [
                    'key' => $user->plan,
                    'title' => config("billing.packages.{$user->plan}.title", $user->plan),
                    'until' => $user->plan_until?->toIso8601String(),
                    'left' => $user->planCredits(),
                    // Автопродление: включено ли, с какой карты, можно ли включить
                    'autoRenew' => $user->renewsAutomatically(),
                    'card' => $user->payment_method_title,
                    'canRenew' => filled($user->payment_method_id) && Billing::recurring(),
                ]
                : null,
            // Подписки продлеваются сами — от этого зависят тексты на карточках
            'recurring' => Billing::recurring(),
            'unlockFor' => $for
                ? [
                    'id' => $for->id,
                    'title' => $for->outline['title'] ?? $for->topic,
                    'url' => route('presentations.show', $for),
                    'unlocked' => ! $for->isLocked(),
                    // Превью над тарифами: человек видит, что оплата откроет
                    // именно эту презентацию
                    'previewUrl' => $for->isReady()
                        ? route('presentations.preview', $for).'?v='.$for->updated_at->timestamp
                        : null,
                    'theme' => $for->theme ?? config('deck.default_theme'),
                    'palette' => $for->palette ?? config('deck.default_palette'),
                ]
                : null,
            'history' => $user->payments()
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (Payment $p) => [
                    'id' => $p->id,
                    'amount' => $p->amountForHumans(),
                    // Сумма числом нужна цели Метрики: в Директе по ней
                    // считается доход с рекламы
                    'amountValue' => round($p->amount / 100, 2),
                    'credits' => $p->credits_granted,
                    'status' => $p->status->value,
                    'statusLabel' => $p->status->label(),
                    'date' => $p->created_at?->toIso8601String(),
                    'receipt' => $p->hasReceipt()
                        ? route('billing.receipt', $p)
                        : null,
                ]),
        ]);
    }

    /**
     * Клик по кнопке скидки: записываем его для A/B-теста, запускаем
     * отсчёт скидки и ведём на тарифы, где цены уже со скидкой.
     */
    public function discount(Request $request): RedirectResponse
    {
        Discount::claim($request->user());

        return to_route('billing.index');
    }

    /**
     * Включить или отключить автопродление. Отключение — сразу и без
     * вопросов: подписка доживает оплаченный месяц, дальше не списываем.
     */
    public function autoRenew(Request $request): RedirectResponse
    {
        $user = $request->user();
        $enable = $request->boolean('enabled');

        if ($enable && (blank($user->payment_method_id) || ! Billing::recurring())) {
            return back()->with('toast', [
                'type' => 'info',
                'message' => 'Чтобы включить автопродление, оплатите подписку — карта сохранится при оплате.',
            ]);
        }

        $user->forceFill(['auto_renew' => $enable, 'renew_attempts' => 0])->save();

        return back()->with('toast', [
            'type' => 'success',
            'message' => $enable
                ? 'Автопродление включено.'
                : 'Автопродление отключено. Подписка действует до конца оплаченного месяца.',
        ]);
    }

    /**
     * Уводим человека на оплату.
     *
     * Inertia::location, а не redirect()->away: кнопка отправляет POST
     * через XHR, и обычное перенаправление браузер отработал бы внутри
     * этого же запроса — на чужой домен так нельзя, ответ не придёт, а
     * кнопка навсегда останется в состоянии «Переходим…». location
     * отвечает кодом 409 с заголовком, по которому клиент Inertia
     * уходит на адрес целой страницей.
     */
    public function checkout(Request $request): RedirectResponse|SymfonyResponse
    {
        // Список для проверки — тот же, что и на витрине: чужой ключ
        // пакета не пройдёт, даже если его подставить руками в запрос
        $available = collect(Package::all($request->user()->email))
            ->pluck('key')
            ->all();

        $request->validate([
            'package' => ['required', 'string', 'in:'.implode(',', $available)],
            'presentation' => ['nullable', 'integer'],
        ]);

        $for = $this->presentationFor($request, $request->integer('presentation'));

        try {
            $url = Billing::make()->start(
                $request->user(),
                Package::find($request->string('package')),
                route('billing.index', $for ? ['for' => $for->id] : []),
                $for,
            );
        } catch (Throwable $e) {
            report($e);

            return back()->with('toast', [
                'type' => 'error',
                'message' => 'Не получилось создать платёж. Попробуйте ещё раз.',
            ]);
        }

        return Inertia::location($url);
    }

    /**
     * Чек по платежу.
     *
     * Ссылка на «Мой налог» — перенаправлением, файл — отдаём сами:
     * он лежит вне публичной папки, иначе чужой чек открывался бы по
     * прямому адресу без всякой проверки.
     */
    public function receipt(Request $request, Payment $payment): SymfonyResponse
    {
        abort_unless(
            $payment->user_id === $request->user()?->id || $request->user()?->isAdmin(),
            404,
        );

        if (filled($payment->receipt_url)) {
            return redirect()->away($payment->receipt_url);
        }

        abort_unless(filled($payment->receipt_path), 404);
        abort_unless(Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->download(
            $payment->receipt_path,
            'Чек '.$payment->amountForHumans().' ₽.'.pathinfo($payment->receipt_path, PATHINFO_EXTENSION),
        );
    }

    /**
     * Вебхук провайдера. Без авторизации и без CSRF —
     * подпись проверяет сам провайдер внутри parseWebhook.
     */
    public function webhook(Request $request)
    {
        Billing::make()->handleWebhook($request->all(), $request->headers->all());

        // Провайдеру важен только код ответа: 200 значит «принято»,
        // иначе он будет слать это уведомление снова и снова.
        return response()->noContent();
    }

    // -----------------------------------------------------------------
    // Песочница: живёт только при провайдере fake
    // -----------------------------------------------------------------

    public function sandbox(Payment $payment): Response
    {
        abort_unless(config('billing.provider') === 'fake', 404);
        $this->authorizeOwnership($payment);

        return Inertia::render('billing/Sandbox', [
            'payment' => [
                'id' => $payment->id,
                'amount' => $payment->amountForHumans(),
                'credits' => $payment->credits_granted,
            ],
        ]);
    }

    public function sandboxSettle(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(config('billing.provider') === 'fake', 404);
        $this->authorizeOwnership($payment);

        $paid = $request->boolean('paid');

        // Песочница «сохраняет карту», если её об этом просили
        Billing::make()->settle(
            $payment->provider_payment_id,
            $paid,
            method: ! empty($payment->payload['save_method'])
                ? ['id' => 'fake-pm-'.$payment->user_id, 'saved' => true, 'title' => 'Карта *4242']
                : null,
        );

        $unlock = $payment->payload['unlock'] ?? null;

        return to_route('billing.index', is_int($unlock) ? ['for' => $unlock] : [])->with('toast', [
            'type' => $paid ? 'success' : 'info',
            'message' => $paid
                ? "Начислено генераций: {$payment->credits_granted}"
                : 'Оплата отменена.',
        ]);
    }

    /**
     * Своя презентация, ради которой человек пришёл к тарифам.
     * Чужую или несуществующую молча не замечаем.
     */
    private function presentationFor(Request $request, int $id): ?Presentation
    {
        if ($id < 1) {
            return null;
        }

        return $request->user()->presentations()->find($id);
    }

    private function authorizeOwnership(Payment $payment): void
    {
        abort_unless($payment->user_id === request()->user()?->id, 403);
        abort_unless($payment->status === PaymentStatus::Pending, 404);
    }
}
