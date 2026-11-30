<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleRedirector
{
    public static function redirectAfterLogin(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->session()->flash('just_logged_in', true);
        $intended = $request->session()->pull('url.intended');

        if ($user && is_string($intended) && self::isAllowedIntendedUrl($user, $intended)) {
            return redirect()->to($intended);
        }

        return redirect()->to(route('dashboard', absolute: false));
    }

    private static function isAllowedIntendedUrl(User $user, string $url): bool
    {
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        if ($path === '/' || $path === '/login' || $path === '/two-factor-challenge') {
            return false;
        }

        $rolePrefix = match ($user->role) {
            User::ROLE_ADMIN => '/admin',
            User::ROLE_GURU => '/guru',
            User::ROLE_GURU_PIKET => '/piket',
            User::ROLE_SISWA => '/siswa',
            default => null,
        };

        if ($rolePrefix && ($path === $rolePrefix || str_starts_with($path, $rolePrefix.'/'))) {
            return true;
        }

        return str_starts_with($path, '/dispensations/') && str_ends_with($path, '/print');
    }
}
