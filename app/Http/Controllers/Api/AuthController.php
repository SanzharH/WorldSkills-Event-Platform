<?php

namespace App\Http\Controllers\Api;

use App\Models\Attendee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends ApiController
{
    /** B3a: lastname + registration code; token = md5(username) until logout. */
    public function login(Request $request): JsonResponse
    {
        $lastname = $request->input('lastname');
        $code = $request->input('registration_code');

        if (! is_string($lastname) || ! is_string($code) || $lastname === '' || $code === '') {
            return $this->message('Invalid login', 401);
        }

        $attendee = Attendee::where('lastname', $lastname)
            ->where('registration_code', $code)
            ->first();

        if (! $attendee) {
            return $this->message('Invalid login', 401);
        }

        $attendee->update(['login_token' => md5($attendee->username)]);

        return response()->json([
            'firstname' => $attendee->firstname,
            'lastname' => $attendee->lastname,
            'username' => $attendee->username,
            'email' => $attendee->email,
            'token' => $attendee->login_token,
        ]);
    }

    /** B3b */
    public function logout(Request $request): JsonResponse
    {
        $attendee = $this->attendee($request);

        if (! $attendee) {
            return $this->message('Invalid token', 401);
        }

        $attendee->update(['login_token' => null]);

        return $this->message('Logout success', 200);
    }
}
