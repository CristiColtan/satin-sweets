@php
    $serif = "font-family: Georgia, 'Times New Roman', serif;";
    $sans = "font-family: 'Instrument Sans', Arial, sans-serif;";
@endphp
    <!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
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

                @yield('content')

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
