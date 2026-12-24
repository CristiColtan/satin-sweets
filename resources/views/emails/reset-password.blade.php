@extends('emails.layout')

@php
    $serif = "font-family: Georgia, 'Times New Roman', serif;";
    $sans = "font-family: 'Instrument Sans', Arial, sans-serif;";
@endphp

@section('title', 'Resetează-ți parola')

@section('content')
    <!--mesaj-->
    <tr>
        <td align="center" style="padding: 24px 20px 8px;">
            <h1 style="margin: 0 0 12px; font-size: 26px; {{ $serif }}">Resetează-ți parola</h1>
            <p style="margin: 0; font-size: 16px; line-height: 24px; {{ $sans }}">
                Bună, {{ $user->first_name }}! Am primit o cerere de resetare a parolei pentru contul tău.
                Apasă butonul de mai jos ca să alegi o parolă nouă.
            </p>
        </td>
    </tr>

    <!--buton-->
    <tr>
        <td align="center" style="padding: 16px 20px;">
            <a href="{{ $resetUrl }}"
               style="display: inline-block; background-color: #B87E7A; border-radius: 10px; padding: 10px 28px; font-size: 18px; font-weight: bold; color: #ffffff; text-decoration: none; {{ $serif }}">Alege
                o parolă nouă</a>
        </td>
    </tr>

    <!--expirare-->
    <tr>
        <td style="padding: 8px 20px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    <td align="center"
                        style="background-color: #f2dfe0; border-radius: 12px; padding: 14px; font-size: 16px; line-height: 24px; color: #4a5565; {{ $serif }}">
                        Linkul este valabil {{ $expireMinutes }} de minute.<br>
                        Dacă nu ai cerut tu resetarea, ignoră acest email. Parola ta rămâne neschimbată.
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    <!--link-->
    <tr>
        <td style="padding: 4px 20px 24px; font-size: 14px; line-height: 20px; color: #4a5565; word-break: break-all; {{ $sans }}">
            Dacă butonul nu merge, copiază linkul în browser:<br>
            <a href="{{ $resetUrl }}" style="color: #8C5A58;">{{ $resetUrl }}</a>
        </td>
    </tr>
@endsection
