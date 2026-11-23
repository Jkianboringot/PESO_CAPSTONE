<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class LoadTestAdminSeeder extends Seeder
{
    // Must match the accounts in locustfile.py.
    private const ADMIN_PASSWORD = 'password';
    private const EXTRA_ADMIN_FIRST = 2;
    private const EXTRA_ADMIN_LAST = 8;
    private const DOMAIN = 'peso-catanduanes.test';

    private const STAFF_EMAIL = 'staff@peso-catanduanes.gov.ph';
    private const APPLICANT_CONTACT = '09171110001';
    private const APPLICANT_PASSWORD = '123';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('Refusing to create load-test accounts in production.');
            return;
        }

        $this->seedExtraAdmins();
        $this->seedStaff();
        $this->seedApplicant();

        $this->command->info('Load-test accounts are ready.');
    }

    /** Extra admins: loadadmin2 to loadadmin8 (new accounts, safe to update). */
    private function seedExtraAdmins(): void
    {
        Role::findOrCreate('admin', 'web');

        for ($i = self::EXTRA_ADMIN_FIRST; $i <= self::EXTRA_ADMIN_LAST; $i++) {
            $user = User::updateOrCreate(
                ['email' => "loadadmin{$i}@" . self::DOMAIN],
                [
                    'name' => "Load Admin {$i}",
                    'password' => Hash::make(self::ADMIN_PASSWORD),
                    'is_active' => true,
                ]
            );

            $user->assignRole('admin');
        }

        $this->command->info('Extra admin accounts: loadadmin2 to loadadmin8.');
    }

    /**
     * Staff: the original account from AdminUserSeeder. Its password is not
     * changed. This only makes sure the account exists, is active, and has
     * the staff role, which the /dashboard route requires.
     */
    private function seedStaff(): void
    {
        Role::findOrCreate('staff', 'web');

        $staff = User::firstOrCreate(
            ['email' => self::STAFF_EMAIL],
            [
                'name' => 'PESO Staff',
                'password' => Hash::make(self::ADMIN_PASSWORD),
                'is_active' => true,
            ]
        );

        $staff->is_active = true;
        $staff->save();
        $staff->assignRole('staff');

        $this->command->info('Staff account ready: ' . self::STAFF_EMAIL);
    }

    /**
     * Applicant: the seeded test applicant (Maria Santos, 09171110001 / 123).
     * Matched by contact number, so running it again updates the record
     * instead of creating a duplicate.
     */
    private function seedApplicant(): void
    {
        Role::findOrCreate('applicant', 'applicant');

        $barangayId = \DB::table('barangays')->value('id');

        $applicant = Applicant::updateOrCreate(
            ['contact_number' => self::APPLICANT_CONTACT],
            [
                'reference_id' => 'PESO-LOADTEST001',
                'last_name' => 'Santos',
                'first_name' => 'Maria',
                'sex' => 'Female',
                'birthdate' => '1995-03-14',
                'civil_status' => 'Single',
                'password' => Hash::make(self::APPLICANT_PASSWORD),
                'address' => 'Purok 1, Load Test',
                'barangay_id' => $barangayId,
                'is_active' => true,
                'consent_given' => true,
                'consent_given_at' => now(),
                'last_name_metaphone' => metaphone('Santos'),
            ]
        );

        $applicant->assignRole('applicant');

        $this->command->info('Applicant account ready: ' . self::APPLICANT_CONTACT);
    }
}