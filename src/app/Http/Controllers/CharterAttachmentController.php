<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ProjectCharterService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga autorizada del adjunto de una decisión del sponsor desde el disco privado (research R12).
 */
class CharterAttachmentController extends Controller
{
    public function __invoke(ProjectCharterService $charters, Project $project, string $event): StreamedResponse
    {
        Gate::authorize('downloadEvidence', $project);

        $file = $charters->forProject($project)?->findEvent($event)['attachment'] ?? null;
        $path = is_array($file) && ($file['type'] ?? null) === 'file' ? (string) ($file['path'] ?? '') : '';

        abort_if($path === '' || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, (string) ($file['original_name'] ?? basename($path)));
    }
}
