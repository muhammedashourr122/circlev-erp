<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        $q = DB::table('audit_logs')
            ->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->select('audit_logs.*', 'users.name as user_name')
            ->orderByDesc('audit_logs.id');

        if ($action = $request->string('action')->trim()->value()) {
            $q->where('audit_logs.action', 'like', $action.'%');
        }

        return Inertia::render('shop/audit', [
            'logs' => $q->paginate(50)->withQueryString()->through(fn ($r) => [
                'id' => $r->id, 'action' => $r->action, 'user' => $r->user_name,
                'subject' => $r->subject_type ? "{$r->subject_type} #{$r->subject_id}" : null,
                'before' => $r->before ? json_decode($r->before, true) : null,
                'after' => $r->after ? json_decode($r->after, true) : null,
                'meta' => $r->meta ? json_decode($r->meta, true) : null,
                'ip' => $r->ip, 'created_at' => $r->created_at,
            ]),
            'filter' => $action ?: '',
        ]);
    }
}
