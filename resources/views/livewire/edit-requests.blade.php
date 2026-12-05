<div class="max-w-6xl mx-auto space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-1 bg-white rounded-lg border border-slate-200 p-1">
            @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
                <button type="button" wire:click="$set('statusFilter', '{{ $key }}')"
                    @class([
                        'text-sm px-3 py-1.5 rounded-md',
                        'bg-slate-800 text-white' => $filter === $key,
                        'text-slate-600 hover:bg-slate-100' => $filter !== $key,
                    ])>{{ $label }}</button>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-600 text-left">
                <tr>
                    <th class="px-4 py-3 font-medium">Applicant</th>
                    <th class="px-4 py-3 font-medium">Field</th>
                    <th class="px-4 py-3 font-medium">Sent</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($requests as $req)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">{{ $req->applicant->first_name ?? '' }} {{ $req->applicant->last_name ?? '' }}</div>
                            <div class="text-xs text-slate-500">{{ $req->applicant->reference_id ?? '' }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $req->fieldLabel() }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $req->created_at->format('M d, Y') }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'text-xs font-medium px-2.5 py-0.5 rounded-full',
                                'bg-amber-100 text-amber-800' => $req->status === 'pending',
                                'bg-emerald-100 text-emerald-800' => $req->status === 'approved',
                                'bg-red-100 text-red-800' => $req->status === 'rejected',
                            ])>{{ ucfirst($req->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('edit-requests.show', $req) }}" wire:navigate
                                class="text-sm text-blue-600 hover:underline">Review</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No requests here.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $requests->links() }}</div>
</div>
