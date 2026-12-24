Mulțumim pentru comandă!

Bună, {!! $details->first_name !!}! Am primit comanda ta. Îi poți urmări stadiul oricând din contul tău.

Numărul comenzii: #{{ $order->order_number }}

PRODUSE
@foreach ($order->items as $item)
    - {!! $item->product?->title ?? 'Produs' !!} x {{ $item->quantity }}: {{ $money($item->total_price) }}
    @foreach ($item->addons as $addon)
        + {!! $addonLabel($addon) !!} ({{ $money($addon->price) }}{{ $item->quantity > 1 ? ' / buc' : '' }})
    @endforeach
@endforeach

Subtotal: {{ $money($order->subtotal) }}
Transport: {{ $order->transport > 0 ? $money($order->transport) : 'GRATIS' }}
@if ($order->discount > 0)
    Discount {{ $order->coupon_code }}: - {{ $money($order->discount) }}
@endif
Total: {{ $money($order->total_price) }}

LIVRARE
Data: {{ $deliveryDate }}
Destinatar: {!! $details->last_name !!} {!! $details->first_name !!}, {!! $details->phone_number !!}
Adresa: {!! $details->address !!}, {!! $details->city !!}, {!! $details->state !!}, {!! $details->zipcode !!}

Vezi detalii comandă: {!! $orderUrl !!}

Ai întrebări? Scrie-ne la satin.and.sweets@yahoo.com sau sună-ne la +40 767 754 040.
