<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga autorizada de evidencias y adjuntos desde el disco privado (constitución XII, research R6).
 */
class EvidenceDownloadController extends Controller
{
    public function deliverable(Project $project, string $deliverable): StreamedResponse
    {
        Gate::authorize('downloadEvidence', $project);

        return $this->download($project->findDeliverable($deliverable)['evidence'] ?? null);
    }

    public function transition(Project $project, string $transition): StreamedResponse
    {
        Gate::authorize('downloadEvidence', $project);

        return $this->download($project->findTransition($transition)['attachment'] ?? null);
    }

    /**
     * @param  array<string, mixed>|null  $file
     */
    private function download(?array $file): StreamedResponse
    {
        $path = is_array($file) && ($file['type'] ?? null) === 'file' ? (string) ($file['path'] ?? '') : '';

        abort_if($path === '' || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, (string) ($file['original_name'] ?? basename($path)));
    }
}
