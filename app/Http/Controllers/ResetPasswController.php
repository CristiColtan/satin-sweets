<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResetPasswController extends Controller
{
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => ['required', 'email'],]);

        Password::sendResetLink($request->only('email'));

        // același răspuns și când contul nu există, ca să nu se poată afla cine are cont
        return response()->json([
            'message' => 'Dacă există un cont cu acest email, vei primi un link de resetare a parolei.',
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'old_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', 'min:8'],
            'confirm_password' => ['required', 'same:new_password'],
        ]);

        if ($request['old_password'] === $request['new_password']) {
            throw ValidationException::withMessages([
                'new_password' => ['Parola nouă trebuie să fie diferită de cea veche.'],
            ]);
        }

        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($request->new_password),
        ])->save();

        return response()->json(['message' => 'Parola a fost resetata cu succes.']);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'Parola a fost resetată cu succes.',
            ]);
        }

        return response()->json([
            'message' => 'Linkul de resetare nu mai este valabil. Cere unul nou din „Recuperează parola”.',
        ], 422);
    }
}
