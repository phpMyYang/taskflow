<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Verified;
use App\Services\MailService; 
use Illuminate\Support\Facades\URL; 
use Carbon\Carbon; 

class VerificationController extends Controller
{
public function verify(Request $request, $id)
    {
        if (!$request->hasValidSignature()) {
            return response()->json(['message' => 'Invalid link.'], 401);
        }

        $user = User::findOrFail($id);

        if (!hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
             return response()->json(['message' => 'Invalid link.'], 401);
        }

        // Mark as Verified
        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        // --- AUTO LOGIN LOGIC ---
        // Create a token immediately
        $token = $user->createToken('auth_token')->plainTextToken;

        // Redirect to Frontend with Token
        $frontendUrl = env('APP_FRONTEND_URL', 'http://localhost:5173');
        
        // Ipapasa natin ang token at verified status sa URL
        return redirect("{$frontendUrl}/login?verified=1&token={$token}");
    }

    public function resend(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $user = User::where('email', $request->email)->first();

        // 1. Check kung verified na
        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified. You can login.'], 400);
        }

        // 2. Generate Verification Link (Same logic as Register)
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        // 3. Send Email via PHPMailer
        $mailService = new MailService();
        $emailBody = "
            <h1>Verify Your Email Address</h1>
            <p>You requested to resend the verification link. Click below:</p>
            <a href='{$verificationUrl}'>Verify Email Address</a>
            <p>This link will expire in 60 minutes.</p>
        ";

        $sent = $mailService->send($user->email, 'Resend Verification Link', $emailBody);

        if ($sent) {
            return response()->json(['message' => 'Verification link sent! Please check your inbox.']);
        } else {
            return response()->json(['message' => 'Failed to send email. Try again later.'], 500);
        }
    }
}