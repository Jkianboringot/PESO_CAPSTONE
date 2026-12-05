<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EditRequest extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    // Fields an applicant may ask staff to change.
    // Name, birthdate, and contact number are locked (surname, birthdate, and
    // contact number drive duplicate detection), so they are not listed here
    // as self-serve options; the request is how an applicant asks for them.
    public const FIELDS = [
        'address'       => 'Address',
        'email'         => 'Email address',
        'barangay'      => 'Barangay',
        'first_name'    => 'First name',
        'middle_name'   => 'Middle name',
        'last_name'     => 'Last name',
        'contact_number' => 'Contact number',
        'birthdate'     => 'Date of birth',
        'other'         => 'Other',
    ];

    protected $fillable = [
        'applicant_id',
        'field_to_change',
        'change_details',
        'reason',
        'selfie_path',
        'document_path',
        'document_original_name',
        'status',
        'reviewed_by',
        'review_remark',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function fieldLabel(): string
    {
        return self::FIELDS[$this->field_to_change] ?? $this->field_to_change;
    }
}
