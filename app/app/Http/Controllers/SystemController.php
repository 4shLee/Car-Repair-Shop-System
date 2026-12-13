<?php

namespace App\Http\Controllers;

use App\Enums\TaxMode;
use App\Models\AuditLog;
use App\Models\ShopSetting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function auditLogs(Request $request): View
    {
        Gate::authorize('view-audit-logs');

        $action = trim((string) $request->query('action', ''));
        $logs = AuditLog::query()
            ->with('user')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', "%{$action}%"))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('system.audit-logs', [
            'logs' => $logs,
            'action' => $action,
            'settings' => ShopSetting::current(),
        ]);
    }

    public function editSettings(): View
    {
        Gate::authorize('view-settings');

        return view('system.settings', [
            'settings' => ShopSetting::current(),
            'taxModes' => TaxMode::cases(),
        ]);
    }

    public function updateSettings(Request $request, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-system');

        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'currency_code' => ['required', 'string', 'max:8'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'timezone' => ['required', 'timezone'],
            'tax_mode' => ['required', Rule::enum(TaxMode::class)],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:1'],
            'warranty_terms' => ['nullable', 'string', 'max:2000'],
            'photo_retention_years' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $settings = ShopSetting::query()->first();
        $old = $settings?->only(['tax_mode', 'tax_rate', 'currency_code']);

        if ($settings) {
            $settings->update($data);
        } else {
            $settings = ShopSetting::query()->create($data);
        }

        $audit->log('settings.updated', $settings, $old, $settings->only(['tax_mode', 'tax_rate', 'currency_code']), $request->user());

        return redirect()->route('settings.edit')->with('status', 'Shop settings saved.');
    }
}
