<?php

namespace App\Livewire\Applicant;

use App\Models\Applicant;
use App\Models\EditRequest;
use App\Services\ApplicantFieldRules;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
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
    public string $new_value = '';
    public string $reason = '';

    // "selfie" is set by the camera script. "document" is the normal file input.
    public $selfie = null;
    public $document = null;

    public function mount(): void
    {
        abort_unless(Auth::guard('applicant')->check(), 403);
    }

    public function updatedFieldToChange(): void
    {
        // Each field needs a different kind of value, so clear the old one
        $this->new_value = '';
        $this->resetErrorBag('new_value');
    }

    protected function rules(): array
    {
        return [
            'field_to_change' => ['required', Rule::in(array_keys(EditRequest::FIELDS))],
            'reason'          => ['required', 'string', 'max:2000'],
            'selfie'          => ['required', 'image', 'max:2048'],
            'document'        => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    protected function messages(): array
    {
        return [
            'field_to_change.required' => 'Choose the field to change.',
            'field_to_change.in'       => 'Choose a field from the list.',
            'reason.required'          => 'Write the reason for the change.',
            'selfie.required'          => 'Complete the face check and capture your selfie first.',
            'document.required'        => 'Upload a supporting document.',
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
        $this->new_value       = trim($this->new_value);
        $this->reason          = trim($this->reason);

        $this->validate();

        // A blank value is never saved, including for optional fields
        if ($this->new_value === '') {
            $this->addError('new_value', 'Enter the new value.');
            return;
        }

        $valueCheck = Validator::make(
            ['new_value' => $this->new_value],
            ['new_value' => ApplicantFieldRules::rulesFor($this->field_to_change)],
            ['new_value.required' => 'Enter the new value.']
        );
        if ($valueCheck->fails()) {
            $this->addError('new_value', $valueCheck->errors()->first('new_value'));
            return;
        }

        $applicant  = $this->applicant();
        $dir        = 'edit-requests/' . $applicant->id;
        $selfiePath = null;
        $docPath    = null;

        try {
            // Files go to the local private disk (storage/app/private), never public
            $selfiePath = $this->selfie->store($dir, 'local');
            $docPath    = $this->document->store($dir, 'local');
            $docName    = mb_substr($this->document->getClientOriginalName(), 0, 250);

            DB::transaction(function () use ($applicant, $selfiePath, $docPath, $docName) {
                $req = EditRequest::create([
                    'applicant_id'           => $applicant->id,
                    'field_to_change'        => $this->field_to_change,
                    'new_value'              => $this->new_value,
                    'reason'                 => $this->reason,
                    'selfie_path'            => $selfiePath,
                    'document_path'          => $docPath,
                    'document_original_name' => $docName,
                    'status'                 => EditRequest::STATUS_PENDING,
                ]);

                app(AuditLogService::class)->log('EDIT_REQUEST_SUBMITTED', $req);
            });
        } catch (\Throwable $e) {
            report($e);
            $this->removeFiles($selfiePath, $docPath);
            $this->addError('save', 'Something went wrong: ' . $e->getMessage());
            return;
        }

        $this->reset('field_to_change', 'new_value', 'reason', 'selfie', 'document');
        $this->dispatch('edit-request-sent'); // the camera script resets itself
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
