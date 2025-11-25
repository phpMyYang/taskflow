<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use App\Services\MailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Rules\Recaptcha;

class NewPasswordController extends Controller
{
    // 1. SEND RESET LINK EMAIL
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'recaptcha_token' => ['required', new Recaptcha]
        ]);

        // 1. Generate Token
        $token = Str::random(60);
        $email = $request->email;

        // 2. Save Token to DB (Manually inserting to password_reset_tokens table)
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'email' => $email,
                'token' => Hash::make($token),
                'created_at' => Carbon::now()
            ]
        );

        // 3. Construct Link (Pointing to Frontend)
        $frontendUrl = env('APP_FRONTEND_URL', 'http://localhost:5173');
        // Example: http://localhost:5173/password-reset/TOKEN?email=user@example.com
        $resetLink = "{$frontendUrl}/password-reset/{$token}?email={$email}";

        // 4. Send Email via PHPMailer
        $mailService = new MailService();
        $emailBody = "
            <h1>Reset Your Password</h1>
            <p>You requested a password reset. Click the link below to create a new password:</p>
            <a href='{$resetLink}'>Reset Password</a>
            <p>If you did not request this, please ignore this email.</p>
        ";

        $sent = $mailService->send($email, 'Reset Password Request', $emailBody);

        if ($sent) {
            return response()->json(['status' => 'We have emailed your password reset link.']);
        } else {
            return response()->json(['message' => 'Unable to send email. Please try again later.'], 500);
        }
    }

    // 2. RESET PASSWORD (ACTUAL PROCESS)
    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        // 1. Check Token in DB
        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
             return response()->json(['email' => 'Invalid token or email.'], 400);
        }

        // 2. Update User Password
        $user = \App\Models\User::where('email', $request->email)->first();
        $user->forceFill([
            'password' => Hash::make($request->password)
        ])->setRememberToken(Str::random(60));
        $user->save();

        // 3. Delete Token
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json(['status' => 'Password has been reset!']);
    }
}