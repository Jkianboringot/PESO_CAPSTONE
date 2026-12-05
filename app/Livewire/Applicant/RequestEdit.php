<?php

namespace App\Livewire\Applicant;

use App\Models\Applicant;
use App\Models\EditRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.applicant-app')]
#[Title('Request Edit')]
class RequestEdit extends Component
{
    use WithFileUploads;

    public string $field_to_change = '';
    public string $change_details = '';
    public string $reason = '';

    // "selfie" is set by the camera script (Livewire upload).
    // "document" is set by the normal file input.
    public $selfie = null;
    public $document = null;

    public function mount(): void
    {
        abort_unless(Auth::guard('applicant')->check(), 403);
    }

    protected function rules(): array
    {
        return [
            'field_to_change' => ['required', Rule::in(array_keys(EditRequest::FIELDS))],
            'change_details'  => ['required', 'string', 'max:2000'],
            'reason'          => ['required', 'string', 'max:2000'],
            // The browser face check is only a UI gate. The server still requires a real image.
            'selfie'          => ['required', 'image', 'max:2048'],
            // Supporting document: any proof the applicant has. Content is not checked.
            'document'        => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    protected function messages(): array
    {
        return [
            'selfie.required'    => 'Complete the face check and capture your selfie first.',
            'document.required'  => 'Upload a supporting document.',
            'field_to_change.in' => 'Choose a field from the list.',
        ];
    }

    #[Computed]
    public function requests()
    {
        return $this->applicant()->editRequests()->latest()->get();
    }

    public function save(): void
    {
        // Livewire::test() does not run the trim middleware, so trim here
        $this->field_to_change = trim($this->field_to_change);
        $this->change_details  = trim($this->change_details);
        $this->reason          = trim($this->reason);

        $this->validate();

        $applicant  = $this->applicant();
        $dir        = 'edit-requests/' . $applicant->id;
        $selfiePath = null;
        $docPath    = null;

        try {
            // Files go to the local private disk (storage/app/private), never public
            $selfiePath = $this->selfie->store($dir, 'local');
            $docPath    = $this->document->store($dir, 'local');
            $docName    = mb_substr($this->document->getClientOriginalName(), 0, 250);

            $created = DB::transaction(function () use ($applicant, $selfiePath, $docPath, $docName) {
                // Lock the applicant row so two quick submits cannot both create a pending request
                Applicant::whereKey($applicant->id)->lockForUpdate()->first();

                $hasPending = EditRequest::where('applicant_id', $applicant->id)
                    ->where('status', EditRequest::STATUS_PENDING)
                    ->exists();

                if ($hasPending) {
                    return false;
                }

                EditRequest::create([
                    'applicant_id'           => $applicant->id,
                    'field_to_change'        => $this->field_to_change,
                    'change_details'         => $this->change_details,
                    'reason'                 => $this->reason,
                    'selfie_path'            => $selfiePath,
                    'document_path'          => $docPath,
                    'document_original_name' => $docName,
                    'status'                 => EditRequest::STATUS_PENDING,
                ]);

                return true;
            });

            if (! $created) {
                $this->removeFiles($selfiePath, $docPath);
                $this->addError('save', 'You already have a pending request. Wait for staff to review it first.');
                return;
            }
        } catch (\Throwable $e) {
            report($e);
            $this->removeFiles($selfiePath, $docPath);
            $this->addError('save', 'Something went wrong. Please try again.');
            return;
        }

        $this->reset('field_to_change', 'change_details', 'reason', 'selfie', 'document');
        $this->dispatch('edit-request-sent'); // the camera script listens for this and resets itself
        session()->flash('status', 'Your request was sent to PESO staff.');
    }

    private function applicant(): Applicant
    {
        return Auth::guard('applicant')->user();
    }

    private function removeFiles(?string ...$paths): void
    {
        $paths = array_filter($paths);
        if ($paths) {
            Storage::disk('local')->delete($paths);
        }
    }

    public function render()
    {
        return view('livewire.applicant.applicant-request-edit', [
            'fields' => EditRequest::FIELDS,
        ]);
    }
}
