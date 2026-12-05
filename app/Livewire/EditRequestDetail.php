<?php

namespace App\Livewire;

use App\Models\EditRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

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
        $this->decide(EditRequest::STATUS_APPROVED, trim($this->remark) ?: null);
    }

    public function reject(): void
    {
        $this->remark = trim($this->remark);
        if ($this->remark === '') {
            $this->addError('remark', 'A remark is required when rejecting a request.');
            return;
        }
        $this->resetErrorBag();
        $this->decide(EditRequest::STATUS_REJECTED, $this->remark);
    }

    private function decide(string $status, ?string $remark): void
    {
        abort_unless($this->canReview(), 403);

        $remark = $remark !== null ? mb_substr($remark, 0, 2000) : null;

        $ok = DB::transaction(function () use ($status, $remark) {
            // Lock the row so two staff cannot both decide on the same request
            $locked = EditRequest::whereKey($this->editRequest->id)->lockForUpdate()->first();

            if (! $locked || ! $locked->isPending()) {
                return false;
            }

            $locked->update([
                'status'        => $status,
                'review_remark' => $remark,
                'reviewed_by'   => Auth::guard('web')->id(),
                'reviewed_at'   => now(),
            ]);

            return true;
        });

        if (! $ok) {
            $this->editRequest->refresh();
            session()->flash('notify', ['type' => 'error', 'message' => 'This request was already decided.']);
            $this->redirectRoute('edit-requests', navigate: true);
            return;
        }

        session()->flash('notify', [
            'type' => 'success',
            'message' => $status === EditRequest::STATUS_APPROVED
                ? 'Request approved. Apply the change to the applicant record manually.'
                : 'Request rejected.',
        ]);
        $this->redirectRoute('edit-requests', navigate: true);
    }

    public function render()
    {
        abort_unless($this->canReview(), 403);
        return view('livewire.edit-request-detail');
    }
}
