<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Giriş yapan kullanıcıyı rolüne ait panele gönderir.
 */
class DashboardRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        $role = match (true) {
            $user->hasRole(UserRole::Admin) => UserRole::Admin,
            $user->isApprovedSeller() => UserRole::Seller,
            default => UserRole::Customer,
        };

        return redirect()->route($role->homeRoute(), $request->only('verified'));
    }
}
