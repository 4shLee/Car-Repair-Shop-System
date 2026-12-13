<x-layouts.app title="Job Orders">
    <div class="space-y-4">
        <form method="GET" action="{{ route('job-orders.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">All Statuses</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">Filter</button>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">JO #</th>
                        <th class="px-4 py-3">Customer / Vehicle</th>
                        <th class="px-4 py-3">Assigned Mechanics</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Opened</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($jobOrders as $jo)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs font-bold">
                                <a href="{{ route('job-orders.show', $jo) }}" class="text-indigo-700 hover:underline">{{ $jo->jo_number }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900">{{ $jo->customer->name }}</p>
                                <p class="text-xs text-slate-500">{{ $jo->vehicle->displayLabel() }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">
                                {{ $jo->activeAssignments->map(fn($a) => $a->employee->full_name)->join(', ') ?: 'Unassigned' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $jo->status->badgeClasses() }}">{{ $jo->status->label() }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $jo->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('job-orders.show', $jo) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No job orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="border-t border-slate-100 px-5 py-3">{{ $jobOrders->links() }}</div>
        </div>
    </div>
</x-layouts.app>
