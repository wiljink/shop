<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayMongo
{
    /**
     * Create a hosted PayMongo checkout session for the order.
     *
     * @return array{id: string, url: string}
     *
     * @throws RuntimeException When PayMongo is not configured or rejects the request.
     */
    public function createCheckoutSession(Order $order): array
    {
        $secret = config('services.paymongo.secret_key');

        if (! $secret) {
            throw new RuntimeException('PayMongo secret key is not configured.');
        }

        $order->loadMissing('items');

        $response = Http::withBasicAuth($secret, '')
            ->acceptJson()
            ->asJson()
            ->post(rtrim(config('services.paymongo.base_url'), '/').'/checkout_sessions', [
                'data' => [
                    'attributes' => [
                        'line_items' => $order->items->map(fn ($item): array => [
                            'name' => $item->product_name,
                            'amount' => $this->toCentavos($item->unit_price),
                            'currency' => 'PHP',
                            'quantity' => $item->quantity,
                        ])->all(),
                        'payment_method_types' => config('services.paymongo.payment_methods'),
                        'reference_number' => $order->number,
                        'description' => 'Order '.$order->number,
                        'send_email_receipt' => false,
                        'show_description' => true,
                        'show_line_items' => true,
                        'success_url' => route('orders.confirmation', $order),
                        'cancel_url' => route('orders.show', $order),
                        'metadata' => ['order_id' => (string) $order->id],
                    ],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('PayMongo could not create the checkout session: '.$response->body());
        }

        $id = $response->json('data.id');
        $url = $response->json('data.attributes.checkout_url');

        if (! $id || ! $url) {
            throw new RuntimeException('PayMongo returned an unexpected response.');
        }

        return ['id' => $id, 'url' => $url];
    }

    /**
     * Create a checkout session, remember it on the order and return the hosted payment URL.
     *
     * @throws RuntimeException
     */
    public function startPayment(Order $order): string
    {
        $session = $this->createCheckoutSession($order);

        $order->update(['payment_session_id' => $session['id']]);

        return $session['url'];
    }

    /**
     * Verify a webhook using PayMongo's "Paymongo-Signature" header (t=…,te=…,li=…).
     */
    public function verifyWebhook(string $payload, ?string $header): bool
    {
        $secret = config('services.paymongo.webhook_secret');

        if (! $secret || ! $header) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $parts[trim($key)] = trim($value);
        }

        if (($parts['t'] ?? '') === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $parts['t'].'.'.$payload, $secret);

        return collect([$parts['te'] ?? '', $parts['li'] ?? ''])
            ->filter()
            ->contains(fn (string $signature): bool => hash_equals($expected, $signature));
    }

    /**
     * Convert a decimal peso amount such as "100.50" to integer centavos.
     */
    private function toCentavos(string|float $amount): int
    {
        return (int) str_replace('.', '', number_format((float) $amount, 2, '.', ''));
    }
}
