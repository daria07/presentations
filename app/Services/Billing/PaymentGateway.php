<?php

namespace App\Services\Billing;

use App\Models\Payment;

interface PaymentGateway
{
    /**
     * Заводит платёж и возвращает адрес страницы оплаты.
     *
     * $saveMethod — попросить провайдера сохранить способ оплаты для
     * автопродления подписки (человек согласился на него при покупке).
     */
    public function checkout(Payment $payment, string $returnUrl, bool $saveMethod = false): string;

    /**
     * Списание с сохранённого способа оплаты — без участия человека.
     *
     * @return array{id: string, status: string} status: succeeded | canceled | pending
     */
    public function charge(Payment $payment, string $methodId): array;

    /**
     * @return array{id: string, paid: bool, amount?: int, currency?: string,
     *               method?: array{id: string, saved: bool, title: string}|null}|null
     */
    public function parseWebhook(array $payload, array $headers): ?array;
}
