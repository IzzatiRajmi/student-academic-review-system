<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;

class ForgotPasswordController extends Controller
{
    private const TAC_MINUTES = 10;
    private const MAX_WRONG_TRIES = 5;
    private const MAX_REQUESTS = 3;   // TAC requests per 10 minutes

    /** Step 1 page: request TAC. */
    public function showRequest()
    {
        return view('auth.forgot-password');
    }

    // create TAC and send it by email
    public function sendTac(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Please enter your email.',
            'email.email' => 'Please enter a valid email address.',
        ]);

        $email = Str::lower(trim($data['email']));

        // Limit TAC requests
        $limitKey = 'tac-request|'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($limitKey, self::MAX_REQUESTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limitKey) / 60);

            return back()->withInput()->withErrors([
                'email' => "Too many TAC requests. Please try again in {$minutes} minute(s).",
            ]);
        }
        RateLimiter::hit($limitKey, self::TAC_MINUTES * 60);

        $user = User::where('email', $email)->first();

        if ($user) {
            $tac = (string) random_int(100000, 999999);

            // Only a hash of the TAC is stored.           
 		Cache::put($this->cacheKey($email), [
                'hash' => Hash::make($tac),
                'tries' => 0,
                'expires_at' => now()->addMinutes(self::TAC_MINUTES)->timestamp,
            ], now()->addMinutes(self::TAC_MINUTES));

            try {
                Mail::raw(
                    "Hello {$user->name},\n\n"
                    ."Your TAC (Transaction Authorization Code) to reset your Student Academic Review System password is:\n\n"
                    ."    {$tac}\n\n"
                    ."This TAC is valid for ".self::TAC_MINUTES." minutes and can be used once only.\n"
                    ."If you did not request a password reset, please ignore this email.",
                    fn ($message) => $message->to($user->email)->subject('SARS Password Reset TAC')
                );
            } catch (Throwable $e) {
                report($e);
                Cache::forget($this->cacheKey($email));

                return back()->withInput()->withErrors([
                    'email' => 'Unable to send the TAC right now. Please try again later.',
                ]);
            }
        }

        return redirect()->route('password.reset', ['email' => $email])
            ->with('success', 'If the email is registered, a 6-digit TAC has been sent to it. The TAC is valid for '.self::TAC_MINUTES.' minutes.');
    }

    //enter TAC and new password
    public function showReset(Request $request)
    {
        return view('auth.reset-password', ['email' => (string) $request->query('email', '')]);
    }

    //check TAC and change password
    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'tac' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'email.required' => 'Please enter your email.',
            'email.email' => 'Please enter a valid email address.',
            'tac.required' => 'Please enter the TAC sent to your email.',
            'tac.digits' => 'The TAC must be 6 digits.',
            'password.required' => 'Please enter a new password.',
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        $email = Str::lower(trim($data['email']));
        $key = $this->cacheKey($email);
        $entry = Cache::get($key);
        $user = User::where('email', $email)->first();

        if (! $user || ! $entry || $entry['expires_at'] < now()->timestamp) {
            return $this->failed($request, 'The TAC is invalid or has expired. Please request a new TAC.');
        }

        if (! Hash::check($data['tac'], $entry['hash'])) {
            $entry['tries']++;

            if ($entry['tries'] >= self::MAX_WRONG_TRIES) {
                Cache::forget($key);

                return $this->failed($request, 'Too many wrong TAC attempts. Please request a new TAC.');
            }

            // Keep the original expiry time
            Cache::put($key, $entry, now()->setTimestamp($entry['expires_at']));
            $left = self::MAX_WRONG_TRIES - $entry['tries'];

            return $this->failed($request, "Incorrect TAC. {$left} attempt(s) left.");
        }

        // TAC is correct: use it once only
        Cache::forget($key);

        $user->password = $data['password'];          // hashed by the User model
        $user->setRememberToken(Str::random(60));     // log out "remember me" sessions
        $user->save();

        RateLimiter::clear($email.'|'.$request->ip()); // unlock login if it was locked

        return redirect()->route('login')
            ->with('success', 'Your password has been reset. Please log in with your new password.');
    }

    private function failed(Request $request, string $message)
    {
        return back()->withInput($request->only('email'))->withErrors(['tac' => $message]);
    }

    private function cacheKey(string $email): string
    {
        return 'password-tac|'.$email;
    }
}
