@php
    $serif = "font-family: Georgia, 'Times New Roman', serif;";
    $sans = "font-family: 'Instrument Sans', Arial, sans-serif;";
    $row = "padding: 4px 0; font-size: 16px; $serif";
@endphp
    <!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Am primit comanda ta #{{ $order->order_number }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f3f3; color: #101828;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f3f3f3;">
    <tr>
        <td align="center" style="padding: 16px 8px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                   style="max-width: 600px; background-color: #ffffff; border-radius: 12px; overflow: hidden;">
                <!--header-->
                <tr>
                    <td align="center" style="background-color: #D6A6A3; padding: 16px;">
                        <img src="{{ $message->embed(resource_path('assets/logo-email.png')) }}" alt="Satin&amp;Sweets"
                             width="180" style="display: block; width: 180px; height: auto; border: 0;">
                    </td>
                </tr>

                <!--mesaj-->
                <tr>
                    <td align="center" style="padding: 24px 20px 8px;">
                        <h1 style="margin: 0 0 12px; font-size: 26px; {{ $serif }}">Mulțumim pentru comandă!</h1>
                        <p style="margin: 0; font-size: 16px; line-height: 24px; {{ $sans }}">
                            Bună, {{ $details->first_name }}! Am primit comanda ta. Îi poți urmări stadiul oricând din
                            contul tău.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 12px 20px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td align="center"
                                    style="background-color: #f2dfe0; border-radius: 12px; padding: 14px;">
                                    <p style="margin: 0 0 4px; font-size: 16px; color: #4a5565; {{ $serif }}">Numărul
                                        comenzii tale:</p>
                                    <p style="margin: 0; font-size: 24px; font-weight: bold; color: #8C5A58; {{ $serif }}">
                                        #{{ $order->order_number }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!--produse-->
                <tr>
                    <td style="padding: 12px 20px 0;">
                        <h2 style="margin: 0 0 4px; font-size: 20px; {{ $serif }}">Produse</h2>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td style="padding: 10px 8px 10px 0; border-bottom: 1px solid #e5e7eb; {{ $serif }}">
                                        <span
                                            style="font-size: 17px; font-weight: bold;">{{ $item->product?->title ?? 'Produs' }}</span><br>
                                        <span
                                            style="font-size: 15px; color: #4a5565;">Cantitate: {{ $item->quantity }}</span>
                                        @foreach ($item->addons as $addon)
                                            <br><span style="font-size: 15px; color: #4a5565;">+ {{ $addonLabel($addon) }} ({{ $money($addon->price) }}{{ $item->quantity > 1 ? ' / buc' : '' }})</span>
                                        @endforeach
                                    </td>
                                    <td align="right" valign="top"
                                        style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-size: 17px; font-weight: bold; color: #8C5A58; white-space: nowrap; {{ $serif }}">
                                        {{ $money($item->total_price) }}
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>

                <!--total-->
                <tr>
                    <td style="padding: 8px 20px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="{{ $row }}">Subtotal</td>
                                <td align="right" style="{{ $row }}">{{ $money($order->subtotal) }}</td>
                            </tr>
                            <tr>
                                <td style="{{ $row }}">Transport</td>
                                <td align="right"
                                    style="{{ $row }}">{{ $order->transport > 0 ? $money($order->transport) : 'GRATIS' }}</td>
                            </tr>
                            @if ($order->discount > 0)
                                <tr>
                                    <td style="{{ $row }}">Discount {{ $order->coupon_code }}</td>
                                    <td align="right" style="{{ $row }} color: #00a63e;">
                                        - {{ $money($order->discount) }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td style="padding: 10px; background-color: #eeeeee; border-radius: 8px 0 0 8px; font-size: 18px; font-weight: bold; {{ $serif }}">
                                    Total:
                                </td>
                                <td align="right"
                                    style="padding: 10px; background-color: #eeeeee; border-radius: 0 8px 8px 0; font-size: 18px; font-weight: bold; {{ $serif }}">{{ $money($order->total_price) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!--livrare-->
                <tr>
                    <td style="padding: 12px 20px; font-size: 16px; line-height: 24px; {{ $serif }}">
                        <h2 style="margin: 0 0 4px; font-size: 20px;">Livrare</h2>
                        <strong>Data:</strong> {{ $deliveryDate }}<br>
                        <strong>Destinatar:</strong> {{ $details->last_name }} {{ $details->first_name }}
                        , {{ $details->phone_number }}<br>
                        <strong>Adresa:</strong> {{ $details->address }}, {{ $details->city }}, {{ $details->state }}
                        , {{ $details->zipcode }}
                        @if ($details->hasInvoice())
                            <br><strong>Factură pe firmă:</strong> {{ $details->invoice_details['company_name'] ?? '' }}
                            , CUI {{ $details->invoice_details['cui'] ?? '' }}
                        @endif
                    </td>
                </tr>

                <!--buton-->
                <tr>
                    <td align="center" style="padding: 12px 20px 28px;">
                        <a href="{{ $orderUrl }}"
                           style="display: inline-block; background-color: #B87E7A; border-radius: 10px; padding: 10px 28px; font-size: 18px; font-weight: bold; color: #ffffff; text-decoration: none; {{ $serif }}">Vezi
                            detalii comandă</a>
                    </td>
                </tr>

                <!--footer-->
                <tr>
                    <td align="center"
                        style="background-color: #B87E7A; padding: 16px; font-size: 15px; line-height: 22px; color: #ffffff; {{ $sans }}">
                        Ai întrebări? Scrie-ne la
                        <a href="mailto:satin.and.sweets@yahoo.com"
                           style="color: #ffffff;">satin.and.sweets@yahoo.com</a>
                        sau sună-ne la <a href="tel:+40767754040" style="color: #ffffff; white-space: nowrap;">+40 767
                            754 040</a>.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
