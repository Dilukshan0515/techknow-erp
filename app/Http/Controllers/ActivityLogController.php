<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ActivityLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:users.view')];
    }

    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->input('q'), fn ($query, $term) => $query->where('description', 'like', "%$term%"))
            ->when($request->input('action'), fn ($query, $action) => $query->where('action', $action))
            ->when($request->input('user'), fn ($query, $userId) => $query->where('user_id', $userId))
            ->latest('id')->paginate(20)->withQueryString();

        return view('activity.index', [
            'logs' => $logs,
            'actions' => ['created', 'updated', 'deleted', 'login', 'logout'],
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
