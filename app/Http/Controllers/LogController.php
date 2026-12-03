<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::query()
            ->with('causer')
            ->latest();

        // Pencarian
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('event', 'like', "%{$search}%")
                    ->orWhere('subject_type', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        // Filter aktivitas
        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        // Filter tanggal
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('created_at', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('created_at', '<=', $request->tanggal_akhir);
        }

        $logs = $query->paginate(10)->withQueryString();

        return Inertia::render('Log/Index', [
            'logs' => $logs,
            'summary' => [
                'total' => ActivityLog::count(),
                'created' => ActivityLog::where('event', 'created')->count(),
                'updated' => ActivityLog::where('event', 'updated')->count(),
                'deleted' => ActivityLog::where('event', 'deleted')->count(),
            ],
            'filters' => $request->only([
                'search',
                'event',
                'tanggal_mulai',
                'tanggal_akhir',
            ]),
        ]);
    }
}
