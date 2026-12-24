<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function show(Request $request, Order $order)
    {
        $user = $request->user();

        if ((int)$order->created_by !== (int)$user->id) {
            return abort(404);
        }

        return response()->json($this->loadDetails($order));
    }

    public function cancel(Request $request, Order $order)
    {
        $user = $request->user();

        if ((int)$order->created_by !== (int)$user->id) {
            return abort(404);
        }

        $order = DB::transaction(function () use ($order, $user) {
            // blocăm comanda, ca să nu fie anulată de două ori sau plătită între timp
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (!$order->canBeCanceledByCustomer()) {
                abort(409, 'Comanda nu mai poate fi anulată. Contactează-ne pentru ajutor.');
            }

            $order->setStatus('canceled', $user->id);

            // cuponul a fost numărat la plasarea comenzii
            if ($order->coupon_code) {
                Coupon::where('code', $order->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
            }

            return $order;
        });

        return response()->json($this->loadDetails($order));
    }

    public function myOrders(Request $request)
    {
        $user = $request->user();
        $perPage = 3;

        $orders = Order::query()->where('created_by', $user->id)->with(['details', 'lastPayment'])->orderByDesc('created_at')->paginate($perPage);
        return response()->json($orders);
    }

    public function storeOne(Request $request)
    {
        $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:10240'],
        ]);

        $file = $request->file('photo');

        $folder = $this->baseFolder($request);

        $filename = Str::uuid()->toString() . '.' . $file->getClientOriginalExtension();
        $relativePath = $file->storeAs($folder, $filename, 'public');

        return response()->json([
            'success' => true,
            'url' => Storage::disk('public')->url($relativePath),
            'path' => $relativePath,
        ]);
    }

    private function loadDetails(Order $order): Order
    {
        return $order->load(['details', 'items', 'items.product', 'items.product.media', 'items.addons', 'lastPayment', 'statusLogs']);
    }

    private function baseFolder(Request $request): string
    {
        $userId = optional($request->user())->id;

        if ($userId) {
            return 'order-uploads/tmp/user-' . $userId . '/' . now()->format('Y/m/d');
        }

        $token = $request->input('upload_token'); // trimis din frontend
        if (!$token) {
            $token = (string)Str::uuid();
        }

        return 'order-uploads/tmp/guest-' . $token . '/' . now()->format('Y/m/d');
    }

}
