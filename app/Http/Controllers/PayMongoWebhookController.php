<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\PayMongo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class PayMongoWebhookController extends Controller
{
    public function __invoke(Request $request, PayMongo $payMongo): Response
    {
        if (! $payMongo->verifyWebhook($request->getContent(), $request->header('Paymongo-Signature'))) {
            abort(403, 'Invalid signature.');
        }

        if ($request->input('data.attributes.type') !== 'checkout_session.payment.paid') {
            return response('Ignored', 200);
        }

        $sessionId = $request->input('data.attributes.data.id');

        $order = $sessionId ? Order::where('payment_session_id', $sessionId)->first() : null;

        if (! $order) {
            Log::warning('PayMongo paid webhook matched no order.', ['session_id' => $sessionId]);

            return response('OK', 200);
        }

        if ($order->status === OrderStatus::Pending) {
            try {
                $order->moveTo(OrderStatus::Paid, attributes: ['paid_at' => now()]);
            } catch (InvalidArgumentException) {
                // Another request changed the order first; the status check below decides what to report.
            }

            $order->refresh();
        }

        if ($order->status === OrderStatus::Cancelled) {
            Log::warning('PayMongo reported a payment for a cancelled order.', [
                'order' => $order->number,
                'session_id' => $sessionId,
            ]);
        }

        return response('OK', 200);
    }
}
