<x-layouts.app title="Audit Logs">
    <div class="space-y-4">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="flex gap-2">
            <input name="action" type="search" value="{{ $action }}" placeholder="Filter action (e.g. payment, inventory)..."
                class="w-72 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white">Filter</button>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Timestamp</th>
                        <th class="px-4 py-3">Actor</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Target</th>
                        <th class="px-4 py-3">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-500 whitespace-nowrap">{{ $log->created_at->timezone($settings->timezone)->format('Y-m-d H:i:s') }}</td>
                            <td class="px-4 py-2.5 font-semibold text-slate-800">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-4 py-2.5 font-mono text-indigo-700">{{ $log->action }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '—' }}</td>
                            <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600">{{ $log->new_values ? json_encode($log->new_values) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No audit entries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="border-t border-slate-100 px-5 py-3">{{ $logs->links() }}</div>
        </div>
    </div>
</x-layouts.app>
