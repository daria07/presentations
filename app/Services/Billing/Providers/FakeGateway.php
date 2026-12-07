<?php

namespace App\Services\Billing\Providers;

use App\Models\Payment;
use App\Services\Billing\PaymentGateway;

/**
 * Заглушка для разработки: вместо ухода на сайт банка человек
 * попадает на внутреннюю страницу, где может «оплатить» или
 * «отменить». Позволяет прогонять весь сценарий целиком,
 * включая вебхук, не подключая настоящий эквайринг.
 */
class FakeGateway implements PaymentGateway
{
    public function checkout(Payment $payment, string $returnUrl, bool $saveMethod = false): string
    {
        // Песочница «сохраняет карту», если попросили: так проверяется
        // автопродление без настоящего провайдера
        if ($saveMethod) {
            $payment->update(['payload' => [...($payment->payload ?? []), 'save_method' => true]]);
        }

        return route('billing.sandbox', $payment);
    }

    /** Песочница: карта «fake-declined» отказывает, остальные платят */
    public function charge(Payment $payment, string $methodId): array
    {
        return [
            'id' => 'fake-'.$payment->id,
            'status' => $methodId === 'fake-declined' ? 'canceled' : 'succeeded',
        ];
    }

    public function parseWebhook(array $payload, array $headers): ?array
    {
        if (blank($payload['id'] ?? null)) {
            return null;
        }

        // Суммы заглушка не сообщает: проверять нечего, платежа
        // в реальном мире не было
        return [
            'id' => (string) $payload['id'],
            'paid' => ($payload['status'] ?? null) === 'succeeded',
        ];
    }
}
