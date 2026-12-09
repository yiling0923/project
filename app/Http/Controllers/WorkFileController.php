<?php

namespace App\Http\Controllers;

use App\Models\Prerequisite;
use App\Models\PrerequisiteFile;
use App\Models\WorkRequirement;
use App\Support\WorkAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download a requirement or prerequisite file. Files are on the private disk; only people who can see the project or
 * campaign get them, always as a download (never shown inline), so an uploaded file cannot run in the browser.
 */
class WorkFileController extends Controller
{
    public function __invoke(Request $request, string $kind, string $file): StreamedResponse
    {
        $uuid = $file;   // /work-files/req|pre/{uuid}: never the numeric id (2026-11-25)
        $file = match ($kind) {
            'req' => WorkRequirement::where(WorkRequirement::hasUuidColumn() ? 'uuid' : 'id', $uuid)->firstOrFail(),
            'pre' => PrerequisiteFile::where(PrerequisiteFile::hasUuidColumn() ? 'uuid' : 'id', $uuid)->firstOrFail(),
            default => abort(404),
        };
        $owner = $file instanceof WorkRequirement ? $file : Prerequisite::findOrFail($file->prerequisite_id);
        $work = $owner->project_id ? $owner->project()->first() : $owner->campaign()->first();
        abort_unless($work && $file->file_path && (new WorkAccess($request->user()))->canOpenOverview($work), 404);
        abort_unless(Storage::disk('local')->exists($file->file_path), 404);

        return Storage::disk('local')->download($file->file_path, $file->file_name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
