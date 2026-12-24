<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Services\CartPricing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class CheckoutController extends Controller
{
    public function store(Request $request, CartPricing $pricing)
    {
        $data = $request->validate([
            ...CartPricing::itemRules(),

            // totalul văzut de client
            'expected_total' => 'required|numeric|min:0',

            'delivery_date' => [
                'required',
                'date',
                function ($attribute, $value, $fail) {
                    $date = Carbon::parse($value)->startOfDay();

                    $min = now()->addDays(4)->startOfDay();
                    if ($date->lt($min)) {
                        $fail('Data livrării trebuie să fie peste 4 zile în viitor.');
                    }

                    if ($date->isWeekend()) {
                        $fail('Livrarea nu este disponibilă în weekend.');
                    }
                }
            ],

            'payment_method' => 'required|in:card',

            'needs_invoice' => 'required|boolean',

            'invoice_details' => ['nullable', 'array', Rule::requiredIf(fn() => $request->boolean('needs_invoice'))],
            'invoice_details.company_name' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'string', 'max:255'],
            'invoice_details.cui' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'string', 'max:50'],
            'invoice_details.nr_reg_com' => ['nullable', 'string', 'max:50'],
            'invoice_details.contact' => [
                Rule::requiredIf(fn() => $request->boolean('needs_invoice')),
                'array',
            ],
            'invoice_details.contact.first_name' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'string', 'max:100'],
            'invoice_details.contact.last_name' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'string', 'max:100'],
            'invoice_details.contact.phone_number' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'string', 'max:20'],
            'invoice_details.contact.email' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'email', 'max:255'],
            'invoice_details.address' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'array'],
            'invoice_details.address.state' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'string', 'max:100'],
            'invoice_details.address.city' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'string', 'max:100'],
            'invoice_details.address.zipcode' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'string', 'max:100'],
            'invoice_details.address.address' => [Rule::requiredIf(fn() => $request->boolean('needs_invoice')), 'string', 'max:255'],

            'shipping' => ['required', 'array'],
            ...AddressRequest::addressRules('shipping.'),

            'save_address' => ['sometimes', 'boolean'],
        ], [
            ...AddressRequest::addressMessages('shipping.'),
            'expected_total.required' => 'Reîncarcă pagina și încearcă din nou.',
        ]);

        if (!$request->boolean('needs_invoice')) {
            $data['invoice_details'] = null;
        }

        $user = $request->user();

        return DB::transaction(function () use ($user, $data, $pricing) {
            $quote = $pricing->quote($data['items'], $data['coupon_code'] ?? null, true);
            $unavailable = collect($quote['items'])->firstWhere('unavailable');

            // nu creăm comanda cu altă sumă decât cea văzută de client
            if ($unavailable || !$pricing->sameTotal($quote, $data['expected_total'])) {
                return response()->json([
                    'message' => $unavailable
                        ? 'Un produs din coș nu mai este disponibil. Șterge-l din coș ca să poți continua.'
                        : 'Totalul comenzii s-a schimbat. Verifică noul total și trimite din nou comanda.',
                    'quote' => $pricing->present($quote),
                ], 409);
            }

            $coupon = $quote['coupon'];
            $coupon?->increment('used_count');

            //order
            $order = Order::create([
                'total_price' => $quote['total'],
                'status' => 'pending',
                'created_by' => $user?->id,
                'updated_by' => null,
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'transport' => $quote['transport'],
                'coupon_code' => $coupon?->code,
                'payment_method' => $data['payment_method'],
                'delivery_date' => $data['delivery_date'],
            ]);

            $order_status_log = OrderStatusLog::create(['order_id' => $order->id, 'status' => 'pending', 'created_by' => $user?->id]);

            //order items + addons
            foreach ($quote['items'] as $line) {
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['product_price'],
                    'total_price' => $line['total_cents'] / 100,
                ]);

                $orderItem->addons()->createMany($line['addons']);
            }

            //order details
            OrderDetail::create([
                'order_id' => $order->id,
                'first_name' => $data['shipping']['first_name'],
                'last_name' => $data['shipping']['last_name'],
                'email' => $data['shipping']['email'],
                'phone_number' => $data['shipping']['phone_number'],
                'state' => $data['shipping']['state'],
                'city' => $data['shipping']['city'],
                'zipcode' => $data['shipping']['zipcode'],
                'address' => $data['shipping']['address'],
                'country_code' => "RO",
                'invoice_details' => $data['invoice_details'] ?? null,
            ]);

            //order number
            $year = now()->year;
            $prefix = 'SS';
            $number = str_pad($order->id, 4, '0', STR_PAD_LEFT);

            $order_number = "{$prefix}-{$year}-{$number}";

            $order->update(['order_number' => $order_number]);

            $addressSaved = ($data['save_address'] ?? false) && $this->saveAddress($user, $data['shipping']);

            DB::afterCommit(fn() => $this->sendConfirmation($order));

            return response()->json([
                'message' => 'Comanda a fost creată cu succes.',
                'order_id' => $order->id,
                'order_number' => $order_number,
                'address_saved' => $addressSaved,
            ], 201);
        });
    }

    // comanda e deja salvată, deci o problemă la email nu trebuie să o strice
    protected function sendConfirmation(Order $order): void
    {
        try {
            Mail::to($order->details->email)->queue(new OrderConfirmation($order));
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected function saveAddress(User $user, array $shipping): bool
    {
        $customer = $user->customer;

        // fără client nu putem salva adresa, dar comanda rămâne validă
        if (!$customer) {
            return false;
        }

        $address = collect($shipping)->only([
            'email', 'first_name', 'last_name', 'phone_number', 'state', 'city', 'zipcode', 'address',
        ])->all();

        if (!$customer->addresses()->shipping()->where($address)->exists()) {
            $customer->saveShippingAddress($address);
        }

        return true;
    }
}
