<?php

namespace App\Http\Middleware;

use App\Models\Pengumuman;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => fn() => $request->user()
                    ? array_merge(
                        $request->user()
                            ->loadMissing('roles')
                            ->only('id', 'name', 'email'),
                        [
                            'roles' => $request->user()->roles
                                ->map(fn($role) => [
                                    'id' => $role->id,
                                    'name' => $role->name,
                                ])
                                ->values(),
                        ]
                    )
                    : null,

                'permissions' => fn() => $request->user()
                    ? $request->user()
                        ->getAllPermissions()
                        ->pluck('name')
                        ->values()
                    : [],
            ],

            // NOTIFIKASI PENGUMUMAN
            'pengumumanNotif' => function () use ($request) {
                $user = $request->user();

                if (!$user || !$user->can('pengumuman.view')) {
                    return [
                        'unread_count' => 0,
                        'items' => [],
                    ];
                }

                $baseQuery = Pengumuman::query()
                    ->where('status', 1);

                // Hitung pengumuman yang belum dibaca.
                $unreadCount = (clone $baseQuery)
                    ->whereDoesntHave('pembaca', function ($query) use ($user) {
                        $query->where('users.id', $user->id);
                    })
                    ->count();

                // Ambil 5 pengumuman terbaru beserta status baca.
                $items = (clone $baseQuery)
                    ->withExists([
                        'pembaca as is_read' => function ($query) use ($user) {
                            $query->where('users.id', $user->id);
                        },
                    ])
                    ->latest('tanggal')
                    ->limit(5)
                    ->get([
                        'id',
                        'judul',
                        'tanggal',
                        'pengumuman',
                        'lampiran',
                    ])
                    ->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'judul' => $item->judul,
                            'tanggal' => $item->tanggal,
                            'pengumuman' => $item->pengumuman,
                            'lampiran' => $item->lampiran,
                            'is_read' => (bool) $item->is_read,
                        ];
                    });

                return [
                    'unread_count' => $unreadCount,
                    'items' => $items,
                ];
            },
        ]);
    }
}
