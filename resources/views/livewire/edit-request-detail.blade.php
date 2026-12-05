<div class="max-w-4xl mx-auto space-y-6">

    <a href="{{ route('edit-requests') }}" wire:navigate class="text-sm text-blue-600 hover:underline">
        &larr; Back to edit requests
    </a>

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-800">
                    {{ $editRequest->applicant->first_name }} {{ $editRequest->applicant->last_name }}
                </h2>
                <p class="text-xs text-slate-500">{{ $editRequest->applicant->reference_id }}</p>
            </div>
            <span @class([
                'text-xs font-medium px-2.5 py-1 rounded-full',
                'bg-amber-100 text-amber-800' => $editRequest->status === 'pending',
                'bg-emerald-100 text-emerald-800' => $editRequest->status === 'approved',
                'bg-red-100 text-red-800' => $editRequest->status === 'rejected',
            ])>{{ ucfirst($editRequest->status) }}</span>
        </div>

        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-slate-500">Field to change</dt>
                <dd class="text-slate-800 font-medium">{{ $editRequest->fieldLabel() }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Sent</dt>
                <dd class="text-slate-800">{{ $editRequest->created_at->format('M d, Y h:i A') }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Current value on record</dt>
                <dd class="text-slate-800">{{ $currentValue ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Requested value</dt>
                <dd class="text-slate-800 font-semibold">{{ $editRequest->new_value ?? '—' }}</dd>
            </div>
            <div class="md:col-span-2">
                <dt class="text-slate-500">Reason</dt>
                <dd class="text-slate-800 whitespace-pre-line">{{ $editRequest->reason }}</dd>
            </div>
        </dl>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <p class="text-sm text-slate-500 mb-2">Selfie</p>
                <img src="{{ route('edit-requests.file', [$editRequest, 'selfie']) }}" alt="Selfie"
                    class="rounded-lg border border-slate-200 w-full max-w-xs">
            </div>
            <div>
                <p class="text-sm text-slate-500 mb-2">Supporting document</p>
                <a href="{{ route('edit-requests.file', [$editRequest, 'document']) }}" target="_blank" rel="noopener"
                    class="inline-flex items-center gap-2 text-sm text-blue-600 hover:underline">
                    <i class="fas fa-paperclip"></i>
                    {{ $editRequest->document_original_name ?? 'Open document' }}
                </a>
            </div>
        </div>
    </div>

    @if ($editRequest->isPending())
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div>
                <label for="remark" class="block text-sm font-medium text-slate-700 mb-1">Remark</label>
                <textarea id="remark" rows="3" wire:model="remark"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    placeholder="Required when rejecting. Optional when approving."></textarea>
                @error('remark') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            @error('approve') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            <p class="text-xs text-slate-500">
                Approve saves the requested value to the applicant record and sets the record to Pending, so it is verified again.
                The duplicate check does not run automatically. If the change may create a duplicate, run Scan in Duplicate Review.
            </p>

            <div class="flex justify-end gap-2">
                <button type="button" wire:click="reject" wire:confirm="Reject this request?"
                    class="text-sm font-medium px-4 py-2 rounded-lg border border-red-200 text-red-700 hover:bg-red-50">
                    Reject
                </button>
                <button type="button" wire:click="approve" wire:confirm="Approve and apply this change?"
                    class="text-sm font-medium px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700">
                    Approve
                </button>
            </div>
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-700">
            <p>Reviewed by {{ $editRequest->reviewer->name ?? 'unknown' }} on {{ $editRequest->reviewed_at?->format('M d, Y h:i A') }}.</p>
            @if ($editRequest->review_remark)
                <p class="mt-1">Remark: {{ $editRequest->review_remark }}</p>
            @endif
        </div>
    @endif
</div>
