<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Services\PublicSiteCacheService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $authUser = null;
        if ($user) {
            $roles = $user->getRoleNames()->values()->all();
            $primaryRole = $roles[0] ?? null;
            $roleEnum = $primaryRole ? UserRole::tryFrom($primaryRole) : null;

            $authUser = [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'roles' => $roles,
                'role_label' => $roleEnum?->label() ?? 'Pengguna',
                'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                'portal_home' => $user->primaryPortalPath(),
            ];
        }

        return [
            ...parent::share($request),
            'appName' => config('app.name', 'Karsa Belajar'),
            'auth' => [
                'user' => $authUser,
            ],
            'flash' => [
                'success' => fn (): mixed => $request->session()->get('success'),
                'error' => fn (): mixed => $request->session()->get('error'),
                'warning' => fn (): mixed => $request->session()->get('warning'),
                'ticketCode' => fn (): mixed => $request->session()->get('ticketCode'),
            ],
            'site' => fn (): array => app(PublicSiteCacheService::class)->getSharedSiteData(),
        ];
    }
}
