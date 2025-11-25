<?php

namespace App\Http\Controllers;

use App\Services\MailService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Rules\Recaptcha;

class AuthController extends Controller
{
    // 1. REGISTER USER
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'recaptcha_token' => ['required', new Recaptcha]
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            // Note: email_verified_at is NULL by default
        ]);

        // 1. GENERATE VERIFICATION LINK (Signed URL)
        // Ituturo nito sa Backend API endpoint na gagawin natin mamaya
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify', // Route name
            Carbon::now()->addMinutes(60), // Expiration
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        // 2. SEND EMAIL VIA PHPMAILER
        $mailService = new MailService();
        $emailBody = "
            <h1>Welcome to TaskFlow, {$user->name}!</h1>
            <p>Please click the link below to verify your email address:</p>
            <a href='{$verificationUrl}'>Verify Email Address</a>
            <p>This link will expire in 60 minutes.</p>
        ";

        $mailService->send($user->email, 'Verify Your Email Address', $emailBody);

        return response()->json([
            'message' => 'Registration successful. Please check your email to verify your account.',
        ], 201);
    }

    // 2. LOGIN USER
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'recaptcha_token' => ['required', new Recaptcha]
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid login credentials'], 401);
        }

        // CHECK VERIFICATION
        if (!$user->email_verified_at) {
            return response()->json(['message' => 'Please verify your email address first.'], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'data' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    // 3. LOGOUT USER
    public function logout(Request $request)
    {
        // Revoke the token that was used to authenticate the current request
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }
}