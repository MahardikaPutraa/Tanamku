<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;

class OrderController extends Controller
{
    /**
     * Daftar pesanan milik pembeli yang sedang login.
     */
    public function mine()
    {
        $orders = Order::with(['store', 'items', 'reviews'])
            ->where('buyer_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('orders.mine', compact('orders'));
    }

    /**
     * Detail pesanan + tautan WhatsApp ke penjual.
     */
    public function show(Order $order, MidtransService $midtrans)
    {
        $user = auth()->user();

        $boleh = $order->buyer_id === $user->id
            || $user->isAdmin()
            || ($user->isSeller() && $user->store && $user->store->id === $order->store_id);

        abort_if(! $boleh, 403);

        $order->load(['store', 'items.plant', 'buyer']);
        $order->loadMissing(['reviews']);

        $midtransSiap = $midtrans->isConfigured();
        $midtransClientKey = $midtrans->clientKey();
        $midtransSnapUrl = $midtrans->snapJsUrl();

        $groupedOrders = ! empty($order->midtrans_order_id)
            ? Order::with(['store', 'items.plant'])->where('midtrans_order_id', $order->midtrans_order_id)->orderBy('id')->get()
            : collect([$order]);
        $groupedTotal = $groupedOrders->sum('total_harga');

        return view('orders.show', compact(
            'order',
            'midtransSiap',
            'midtransClientKey',
            'midtransSnapUrl',
            'groupedOrders',
            'groupedTotal'
        ));
    }

    /**
     * Pembeli mengonfirmasi bahwa pesanan telah diterima / selesai.
     */
    public function markCompleted(Order $order)
    {
        $user = auth()->user();

        abort_if($order->buyer_id !== $user->id, 403, 'Hanya pembeli yang dapat menyelesaikan pesanan ini.');

        if (! in_array($order->status, ['diproses', 'dikirim'], true)) {
            return back()->with('error', 'Hanya pesanan yang sedang diproses atau dikirim yang dapat dikonfirmasi selesai.');
        }

        $order->update(['status' => 'selesai']);

        return back()->with('success', 'Pesanan telah selesai! Silakan berikan ulasan dan rating di bawah.');
    }
}
