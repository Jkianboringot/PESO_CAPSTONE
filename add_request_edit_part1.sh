#!/usr/bin/env bash
# Part 7: staff approve applies the change and writes audit entries
# Rewrites the staff detail component and page. Requires Parts 1 to 6. Safe to run twice.

set -e

if [ ! -f "artisan" ]; then
    echo "ERROR: run this from the Laravel project root (artisan not found)."
    exit 1
fi

COMP=app/Livewire/EditRequestDetail.php
VIEW=resources/views/livewire/edit-request-detail.blade.php

backup() {
    if [ ! -f "$1.part7.bak" ]; then
        cp "$1" "$1.part7.bak"
        echo "    backup: $1.part7.bak"
    fi
}

echo "==> Staff approve component"
if grep -q "AuditLogService" "$COMP"; then
    echo "    already applied, skipping"
else
    backup "$COMP"
    cat > "$COMP" <<'EOF'
<?php

namespace App\Livewire;

use App\Models\Applicant;
use App\Models\EditRequest;
use App\Services\ApplicantFieldRules;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
#[Title('Review Edit Request')]
class EditRequestDetail extends Component
{
    public EditRequest $editRequest;
    public string $remark = '';

    public function mount(EditRequest $editRequest): void
    {
        abort_unless($this->canReview(), 403);
        $this->editRequest = $editRequest->load('applicant', 'reviewer');
    }

    private function canReview(): bool
    {
        return Auth::guard('web')->check()
            && Auth::guard('web')->user()->hasAnyRole(['admin', 'staff']);
    }

    public function approve(): void
    {
        abort_unless($this->canReview(), 403);
        $this->resetErrorBag();

        $this->remark = trim($this->remark);
        $remark = $this->remark !== '' ? mb_substr($this->remark, 0, 2000) : null;

        $req   = $this->editRequest;
        $field = $req->field_to_change;

        if ($req->new_value === null || trim($req->new_value) === '') {
            $this->addError('approve', 'This request has no new value. Reject it and ask the applicant to send a new one.');
            return;
        }

        $value = $req->new_value;

        // Check the value again. The applicant form checked it, but the rules may have changed since.
        $check = Validator::make(['value' => $value], ['value' => ApplicantFieldRules::rulesFor($field)]);
        if ($check->fails()) {
            $this->addError('approve', 'The requested value is not valid: ' . $check->errors()->first('value') . ' Reject it and ask the applicant to send a new one.');
            return;
        }

        try {
            $result = DB::transaction(function () use ($req, $field, $value, $remark) {
                // Lock the request first, then the applicant, so two reviewers cannot both approve
                $locked = EditRequest::whereKey($req->id)->lockForUpdate()->first();
                if (! $locked || ! $locked->isPending()) {
                    return 'decided';
                }

                $applicant = Applicant::whereKey($locked->applicant_id)->lockForUpdate()->first();
                if (! $applicant) {
                    return 'missing';
                }
                if (! $applicant->is_active) {
                    return 'inactive';
                }

                $old = $applicant->getAttribute($field);
                if ($old instanceof \DateTimeInterface) {
                    $old = $old->format('Y-m-d');
                }

                $before = [$field => $old, 'status' => $applicant->status];
                $after  = [$field => $value, 'status' => 'Pending'];

                $applicant->update([$field => $value, 'status' => 'Pending']);

                $locked->update([
                    'status'        => EditRequest::STATUS_APPROVED,
                    'review_remark' => $remark,
                    'reviewed_by'   => Auth::guard('web')->id(),
                    'reviewed_at'   => now(),
                ]);

                $audit = app(AuditLogService::class);
                $audit->logApplicantUpdated($applicant, ['before' => $before, 'after' => $after]);
                $audit->log('EDIT_REQUEST_APPROVED', $locked);

                return 'ok';
            });
        } catch (Throwable $e) {
            report($e);
            $this->addError('approve', 'Something went wrong. Nothing was saved.');
            return;
        }

        if ($result === 'inactive') {
            $this->addError('approve', 'This applicant is deactivated. Reactivate the record first.');
            return;
        }

        if ($result === 'missing') {
            $this->addError('approve', 'The applicant record no longer exists.');
            return;
        }

        if ($result === 'decided') {
            session()->flash('notify', ['type' => 'error', 'message' => 'This request was already decided.']);
            $this->redirectRoute('edit-requests', navigate: true);
            return;
        }

        session()->flash('notify', [
            'type'    => 'success',
            'message' => 'Request approved. The applicant record was updated and set to Pending.',
        ]);
        $this->redirectRoute('edit-requests', navigate: true);
    }

    public function reject(): void
    {
        abort_unless($this->canReview(), 403);
        $this->resetErrorBag();

        $this->remark = trim($this->remark);
        if ($this->remark === '') {
            $this->addError('remark', 'A remark is required when rejecting a request.');
            return;
        }
        $remark = mb_substr($this->remark, 0, 2000);

        try {
            $ok = DB::transaction(function () use ($remark) {
                $locked = EditRequest::whereKey($this->editRequest->id)->lockForUpdate()->first();
                if (! $locked || ! $locked->isPending()) {
                    return false;
                }

                $locked->update([
                    'status'        => EditRequest::STATUS_REJECTED,
                    'review_remark' => $remark,
                    'reviewed_by'   => Auth::guard('web')->id(),
                    'reviewed_at'   => now(),
                ]);

                app(AuditLogService::class)->log('EDIT_REQUEST_REJECTED', $locked);

                return true;
            });
        } catch (Throwable $e) {
            report($e);
            $this->addError('remark', 'Something went wrong. Nothing was saved.');
            return;
        }

        if (! $ok) {
            session()->flash('notify', ['type' => 'error', 'message' => 'This request was already decided.']);
            $this->redirectRoute('edit-requests', navigate: true);
            return;
        }

        session()->flash('notify', ['type' => 'success', 'message' => 'Request rejected.']);
        $this->redirectRoute('edit-requests', navigate: true);
    }

    public function render()
    {
        abort_unless($this->canReview(), 403);

        $current = $this->editRequest->applicant?->getAttribute($this->editRequest->field_to_change);
        if ($current instanceof \DateTimeInterface) {
            $current = $current->format('Y-m-d');
        }

        return view('livewire.edit-request-detail', [
            'currentValue' => $current,
        ]);
    }
}
EOF
    echo "    written"
fi

echo "==> Staff detail page: shows current and requested values"
if grep -q "Current value on record" "$VIEW"; then
    echo "    already applied, skipping"
else
    backup "$VIEW"
    cat > "$VIEW" <<'EOF'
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
EOF
    echo "    written"
fi

echo "==> Clearing caches"
php artisan view:clear --no-interaction
php artisan route:clear --no-interaction
php artisan config:clear --no-interaction

echo "==> Checking"
echo "    AuditLogService references in component: $(grep -c 'AuditLogService' "$COMP")"
echo "    current value field in view: $(grep -c 'Current value on record' "$VIEW")"

echo ""
echo "Part 7 done. Backups saved as *.part7.bak."
echo "Next: approve a NEW request (request 2 is already marked approved, so it cannot be approved again)."