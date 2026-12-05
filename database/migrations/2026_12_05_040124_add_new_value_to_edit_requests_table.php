<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edit_requests', function (Blueprint $table) {
            // The value the applicant wants saved. Validated again on approval.
            $table->string('new_value', 255)->nullable()->after('field_to_change');
            // No longer written by the applicant form
            $table->text('change_details')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('edit_requests', function (Blueprint $table) {
            $table->dropColumn('new_value');
        });
    }
};
