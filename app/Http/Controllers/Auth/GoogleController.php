<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Support\Str;

class GoogleController extends Controller
{
    /**
     * Redirect the user to the Google authentication page.
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Obtain the user information from Google.
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Find user by Google ID
            $user = User::where('google_id', $googleUser->id)->first();

            if ($user) {
                // If user exists, log them in
                Auth::login($user);
                $targetRoute = $user->role === 'admin' ? 'admin.dashboard' : 'home';
                return redirect()->route($targetRoute)->with('success', 'Successfully logged in with Google.');
            }

            // Otherwise, check if user exists by email
            $existingUser = User::where('email', $googleUser->email)->first();

            if ($existingUser) {
                // Update their google_id and avatar if missing
                $existingUser->update([
                    'google_id' => $googleUser->id,
                    'avatar' => $existingUser->avatar ?? $googleUser->avatar
                ]);
                Auth::login($existingUser);
                $targetRoute = $existingUser->role === 'admin' ? 'admin.dashboard' : 'home';
                return redirect()->route($targetRoute)->with('success', 'Successfully linked Google account.');
            }

            // Create a new user
            $newUser = User::create([
                'name' => $googleUser->name,
                'email' => $googleUser->email,
                'google_id' => $googleUser->id,
                'avatar' => $googleUser->avatar,
                'password' => bcrypt(Str::random(16)), // Set random secure password
                'role' => 'customer',
            ]);

            Auth::login($newUser);
            return redirect()->route('home')->with('success', 'Successfully registered with Google.');

        } catch (Exception $e) {
            return redirect('/login')->withErrors(['email' => 'Unable to login with Google. Please try again.']);
        }
    }
}
