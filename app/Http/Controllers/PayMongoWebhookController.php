<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\PayMongo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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

        if ($order && $order->status === OrderStatus::Pending) {
            $order->update([
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
            ]);
        }

        return response('OK', 200);
    }
}
