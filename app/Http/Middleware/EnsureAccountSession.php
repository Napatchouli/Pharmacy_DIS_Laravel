<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $user = Auth::user()?->fresh();
        $sessionVersion = $request->session()->get('account_session_version');

        if (! $user || ! $user->is_active || $sessionVersion === null || (int) $sessionVersion !== $user->session_version) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->is('livewire/*')) {
                return response()->json(['message' => 'บัญชีนี้ไม่สามารถใช้งาน session เดิมได้แล้ว'], 401);
            }

            return redirect()->route('login');
        }

        Auth::setUser($user);

        return $next($request);
    }
}
