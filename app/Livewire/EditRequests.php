<?php

namespace App\Livewire;

use App\Models\EditRequest;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Edit Requests')]
class EditRequests extends Component
{
    use WithPagination;

    #[Url(as: 'status', history: true)]
    public string $statusFilter = 'pending';

    public function mount(): void
    {
        abort_unless($this->canReview(), 403);
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    private function canReview(): bool
    {
        return Auth::guard('web')->check()
            && Auth::guard('web')->user()->hasAnyRole(['admin', 'staff']);
    }

    public function render()
    {
        abort_unless($this->canReview(), 403);

        $filter = in_array($this->statusFilter, ['pending', 'approved', 'rejected', 'all'], true)
            ? $this->statusFilter
            : 'pending';

        $requests = EditRequest::with('applicant:id,reference_id,first_name,last_name')
            ->when($filter !== 'all', fn ($q) => $q->where('status', $filter))
            ->latest()
            ->paginate(15);

        return view('livewire.edit-requests', [
            'requests' => $requests,
            'filter'   => $filter,
        ]);
    }
}
