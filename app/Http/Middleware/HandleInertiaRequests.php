<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'company' => fn (): array => [
                'whatsapp' => config('elwafa.whatsapp'),
                'email' => config('elwafa.email'),
                'address' => config('elwafa.address'),
                'ppiu_license' => config('elwafa.ppiu_license'),
                'office_hours' => config('elwafa.office_hours'),
            ],
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('success'),
                'error' => fn (): ?string => $request->session()->get('error'),
            ],
            'notificationFeed' => function () use ($request): array {
                $user = $request->user();

                if ($user === null) {
                    return ['unreadCount' => 0, 'items' => []];
                }

                return [
                    'unreadCount' => $user->unreadNotifications()->count(),
                    'items' => $user->notifications()
                        ->latest()
                        ->limit(5)
                        ->get()
                        ->map(fn (DatabaseNotification $notification): array => [
                            'id' => $notification->id,
                            'title' => $notification->data['title'] ?? 'Notifikasi',
                            'message' => $notification->data['message'] ?? '',
                            'url' => $notification->data['url'] ?? route('notifications.index'),
                            'readAt' => $notification->read_at?->toIso8601String(),
                            'createdAt' => $notification->created_at->toIso8601String(),
                        ])
                        ->all(),
                ];
            },
        ];
    }
}
