<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edit_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();

            // What the applicant wants changed (dropdown value) and the details (free text)
            $table->string('field_to_change', 50);
            $table->text('change_details');
            $table->text('reason');

            // Verification files, stored on the local private disk
            $table->string('selfie_path');
            $table->string('document_path');
            $table->string('document_original_name')->nullable();

            // pending | approved | rejected
            $table->string('status', 20)->default('pending');

            // Staff review
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_remark')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(['applicant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edit_requests');
    }
};
