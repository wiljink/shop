<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\PayMongo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class OrderController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        return view('orders.show', [
            'order' => $order->load('items'),
        ]);
    }

    public function confirmation(Request $request, Order $order): View|RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status === OrderStatus::Cancelled) {
            return redirect()->route('orders.show', $order);
        }

        $user = $request->user();
        $team = $user->currentTeam ?? $user->personalTeam();

        return view('orders.confirmation', [
            'order' => $order->load('items'),
            'dashboardUrl' => route('dashboard', ['current_team' => $team->slug]),
        ]);
    }

    public function pay(Request $request, Order $order, PayMongo $payMongo): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status !== OrderStatus::Pending) {
            return redirect()->route('orders.show', $order);
        }

        try {
            return redirect()->away($payMongo->startPayment($order));
        } catch (RuntimeException $e) {
            report($e);

            return redirect()->route('orders.show', $order)
                ->with('order-error', __('We could not start the payment. Please try again.'));
        }
    }
}
