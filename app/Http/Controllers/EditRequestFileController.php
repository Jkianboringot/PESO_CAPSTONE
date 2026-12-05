<?php

namespace App\Http\Controllers;

use App\Models\EditRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EditRequestFileController extends Controller
{
    /**
     * Serves a selfie or supporting document from the private disk.
     * Allowed for: the applicant who owns the request, and admin/staff users.
     * Other applicants and guests get a 404 (never reveal that the file exists).
     */
    public function show(Request $request, EditRequest $editRequest, string $type): StreamedResponse
    {
        $path = match ($type) {
            'selfie'   => $editRequest->selfie_path,
            'document' => $editRequest->document_path,
            default    => null,
        };

        abort_if($path === null, 404);

        $isOwner = Auth::guard('applicant')->check()
            && Auth::guard('applicant')->id() === $editRequest->applicant_id;

        // Staff check uses the web guard, so an applicant session never passes here
        $isStaff = Auth::guard('web')->check()
            && Auth::guard('web')->user()->hasAnyRole(['admin', 'staff']);

        abort_unless($isOwner || $isStaff, 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
