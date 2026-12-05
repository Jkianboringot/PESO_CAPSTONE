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
