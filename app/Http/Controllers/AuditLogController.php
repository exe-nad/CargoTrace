<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Unauthorized. Only Administrators can view the CargoTrace audit log.');
        }

        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $selectedCustomerId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;

        // Dedicated Customer Login History Query (Web + API Logins)
        $loginHistoryQuery = AuditLog::with('user')
            ->whereIn('action', ['LOGIN_SUCCESS', 'API_LOGIN', 'LOGIN_FAILED', 'LOGOUT'])
            ->whereHas('user', fn ($u) => $u->where('role', 'customer'));

        if ($selectedCustomerId) {
            $loginHistoryQuery->where('user_id', $selectedCustomerId);
        }

        $customerLoginLogs = (clone $loginHistoryQuery)->latest('created_at')->limit(15)->get();
        $customerLoginSuccessCount = (clone $loginHistoryQuery)->whereIn('action', ['LOGIN_SUCCESS', 'API_LOGIN'])->count();

        // Main Full Audit Trail Query
        $query = AuditLog::with('user');

        if ($selectedCustomerId) {
            $query->where('user_id', $selectedCustomerId);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', $search)
                  ->orWhere('entity_type', 'like', $search)
                  ->orWhere('ip_address', 'like', $search)
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $search)->orWhere('email', 'like', $search));
            });
        }

        $logs = $query->latest('created_at')->paginate(20)->withQueryString();

        return view('audit.index', compact(
            'logs',
            'customers',
            'selectedCustomerId',
            'customerLoginLogs',
            'customerLoginSuccessCount'
        ));
    }
}
