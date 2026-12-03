<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminActivityController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $filters = $request->validate(['acao' => ['nullable', Rule::in(array_keys(AuditLog::ACTIONS))]]);
        $activities = AuditLog::query()->when($filters['acao'] ?? null, fn ($query, $action) => $query->where('action', $action))->latest('id')->paginate(20)->withQueryString();

        return view('admin.activities', compact('activities'));
    }
}
