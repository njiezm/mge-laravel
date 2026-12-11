<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function __invoke(Request $request): View
    {
        $f = $request->validate(['action' => ['nullable', 'string', 'max:80']]);
        $entrees = AuditLog::query()->with('user:id,nom,prenom')
            ->when($f['action'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->latest('created_at')->paginate(40)->withQueryString();
        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');

        return view('admin.journal', compact('entrees', 'actions', 'f'));
    }
}
