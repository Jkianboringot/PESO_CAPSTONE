<?php

use App\Http\Controllers\ApplicantFormController;
use App\Livewire\Applicant\Login as ApplicantLogin;
use App\Livewire\Applicant\ApplicantDashboard;
use App\Livewire\ApplicantManagement;
use App\Livewire\AuditLog;
use App\Livewire\Dashboard;
use App\Livewire\DuplicateReview;
use App\Livewire\RegistrationForm;
use App\Livewire\ReportGenerator;
use App\Livewire\SkillsGapAnalysis;
use App\Livewire\UserManagement;
use App\Livewire\WorkforceAnalyticsDashboard;
use App\Models\ActivityLog;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Livewire\Applicant\ChangePassword;
use App\Livewire\Applicant\EducationEmployment;
use App\Livewire\Applicant\Profile;
use App\Livewire\Applicant\Skills;
use App\Livewire\Applicant\Credentials;
use App\Livewire\Applicant\RequestEdit;
use App\Livewire\EditRequests;
use App\Livewire\EditRequestDetail;
use App\Http\Controllers\EditRequestFileController;
use App\Livewire\GeographicalManagement;
use App\Livewire\MunicipalityManagement;
use App\Livewire\SkillCategoryManagement;
use App\Livewire\SkillManagement;

/*
|--------------------------------------------------------------------------
| Public: applicant registration (base URL) + QR
|--------------------------------------------------------------------------
*/
// Add 'throttle:60,1' here later if the public form gets abused.
Route::middleware(['guest', 'log.jobportal'])->group(function () {
    Route::get('/', RegistrationForm::class)->name('job-portal.register');
});

// Old links and already-printed QR codes that still use /job-portal
Route::redirect('/job-portal', '/');

Route::get('/qr/job-portal', function () {
    $renderer = new ImageRenderer(new RendererStyle(300, 1), new SvgImageBackEnd());
    $svg = (new Writer($renderer))->writeString(url('/'));

    return response($svg, 200)->header('Content-Type', 'image/svg+xml');
})->name('qr.job-portal');

/*
|--------------------------------------------------------------------------
| Applicant portal (separate 'applicant' guard, NOT the staff/admin login)
|--------------------------------------------------------------------------
*/
Route::prefix('applicant')->name('applicant.')->group(function () {

    Route::get('/login', ApplicantLogin::class)
        ->middleware('guest:applicant')
        ->name('login');

    // auth first, then role (role:<role>,<guard>)
    Route::middleware(['auth:applicant', 'role:applicant'])->group(function () {

        Route::get('/dashboard', ApplicantDashboard::class)->name('dashboard');
        Route::get('/profile', Profile::class)->name('profile');
        Route::get('/skills', Skills::class)->name('skills');
        Route::get('/employment', EducationEmployment::class)->name('employment');
        Route::get('/password', ChangePassword::class)->name('password');
        Route::get('/edit-request', RequestEdit::class)->name('edit-request');

        Route::get('/credentials', Credentials::class)->name('credentials');
    });

    // keep logout outside the role check so any logged-in applicant can always sign out
    Route::post('/logout', function (Request $request) {
        Auth::guard('applicant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('applicant.login');
    })->middleware('auth:applicant')->name('logout');
});

/*
|--------------------------------------------------------------------------
| Staff / admin system (login is /login, defined in auth.php)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'throttle:60,1'])->group(function () {

    // ── Admin AND staff ──────────────────────────────────────────────
    Route::middleware('role:admin|staff')->group(function () {
        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/applicants', ApplicantManagement::class)->name('applicants');
        Route::get('/duplicates', DuplicateReview::class)->name('duplicates');
        Route::get('/analytics', WorkforceAnalyticsDashboard::class)->name('analytics');
        Route::get('/reports', ReportGenerator::class)->name('reports');
        Route::get('/skills-gap', SkillsGapAnalysis::class)->name('skills-gap');
        Route::get('/edit-requests', EditRequests::class)->name('edit-requests');
        Route::get('/edit-requests/{editRequest}', EditRequestDetail::class)->name('edit-requests.show');
        Route::get('/edit-requests/{editRequest}/file/{type}', [EditRequestFileController::class, 'show'])
            ->whereIn('type', ['selfie', 'document'])
            ->name('edit-requests.file');
    });

    // ── Admin ONLY ───────────────────────────────────────────────────
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/users', UserManagement::class)->name('admin.users');
        Route::get('/audit-logs', AuditLog::class)->name('admin.audit-logs');

        Route::get('/geographical', GeographicalManagement::class)->name('admin.geographical');
        Route::get('/municipalities', MunicipalityManagement::class)->name('admin.municipalities');
        Route::get('/skill-categories', SkillCategoryManagement::class)->name('admin.skill-categories');
        Route::get('/skills', SkillManagement::class)->name('admin.skills');


        Route::get('/reports/applicants/{applicant}/form', [ApplicantFormController::class, 'show'])
    ->name('reports.applicant-form');


        Route::get('/activity-stats', function () {
            $jobPortalViews = ActivityLog::where('event', 'job_portal_view');

            return view('activity-stats', [
                'total_job_portal_views' => (clone $jobPortalViews)->count(),
                'unique_visitors' => (clone $jobPortalViews)->distinct('ip_address')->count('ip_address'),
                'views_today' => (clone $jobPortalViews)->whereDate('created_at', today())->count(),
                'login_success' => ActivityLog::where('event', 'login_success')->count(),
                'login_failed' => ActivityLog::where('event', 'login_failed')->count(),
                'logs' => ActivityLog::with('user')->latest()->take(50)->get(),
            ]);
        })->name('admin.activity-stats');
    });
});

require __DIR__ . '/auth.php';