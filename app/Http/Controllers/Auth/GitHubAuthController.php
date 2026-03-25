<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GitHubAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.github.client_id') || ! config('services.github.client_secret')) {
            return redirect()->route('home')->with(
                'error',
                'GitHub OAuth is not configured. Please set GITHUB_CLIENT_ID and GITHUB_CLIENT_SECRET in .env.'
            );
        }

        $redirectUrl = config('services.github.redirect') ?: route('auth.github.callback');

        return Socialite::driver('github')
            ->redirectUrl($redirectUrl)
            ->scopes(['repo', 'read:user', 'user:email'])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        if (request()->query('error')) {
            return redirect()->route('home')->with(
                'error',
                'GitHub login was cancelled or denied: '.request()->query('error_description', request()->query('error'))
            );
        }

        try {
            $redirectUrl = config('services.github.redirect') ?: route('auth.github.callback');
            $githubUser = Socialite::driver('github')->redirectUrl($redirectUrl)->user();
            $fallbackLogin = $githubUser->nickname ?: 'github-user-'.$githubUser->id;
            $email = $githubUser->email ?: ($fallbackLogin.'@users.noreply.github.com');

            $user = User::query()
                ->where('github_id', (string) $githubUser->id)
                ->orWhere('email', $email)
                ->first();

            if (! $user) {
                $user = new User();
                $user->password = null;
            }

            $user->fill([
                'name' => $githubUser->name ?: $fallbackLogin,
                'email' => $email,
                'role' => $user->role ?: 'user',
                'github_id' => (string) $githubUser->id,
                'github_username' => $fallbackLogin,
                'github_token' => $githubUser->token,
            ])->save();

            Auth::login($user, true);

            return redirect()->route('projects.index')->with('status', 'GitHub account connected.');
        } catch (RequestException $exception) {
            Log::warning('GitHub callback request failed', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()->route('home')->with(
                'error',
                'GitHub OAuth failed. Check client ID/secret and callback URL in your GitHub OAuth App.'
            );
        } catch (Throwable $exception) {
            Log::error('GitHub callback crashed', [
                'message' => $exception->getMessage(),
            ]);

            return redirect()->route('home')->with(
                'error',
                'Unexpected GitHub login error. Please retry after checking OAuth configuration.'
            );
        }
    }

    public function logout(): RedirectResponse
    {
        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('home');
    }
}
