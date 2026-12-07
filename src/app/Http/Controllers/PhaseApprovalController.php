<?php

namespace App\Http\Controllers;

use App\Enums\Phase;
use App\Exceptions\Initiation\InitiationException;
use App\Exceptions\Phases\PhaseException;
use App\Exceptions\Planning\PlanningException;
use App\Http\Requests\RecordApprovalRequest;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\PhaseApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

class PhaseApprovalController extends Controller
{
    public function __construct(
        private readonly PhaseApprovalService $approvals,
    ) {}

    public function store(RecordApprovalRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $attachment = $request->file('attachment');
        $approved = $request->input('decision') === 'approved';
        $approver = Stakeholder::query()->findOrFail((string) $request->input('stakeholder_id'));

        try {
            $result = $this->approvals->record(
                $project,
                (int) $request->input('version'),
                $approver,
                $approved,
                Carbon::parse((string) $request->input('approved_on')),
                (string) $request->input('comment'),
                $attachment instanceof UploadedFile ? $attachment : null,
                $actor,
            );
        } catch (PhaseException|InitiationException|PlanningException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $message = match (true) {
            ! $approved => 'Rechazo registrado. El proyecto sigue en '.$result->current_phase->label().'.',
            $result->status->isFinal() => 'Aprobación de Cierre registrada. El proyecto queda Cerrado y en solo lectura.',
            $project->current_phase === Phase::Planning => 'Aprobación registrada. El proyecto pasa a '.$result->current_phase->label().' y las líneas base de alcance, cronograma y costo quedaron congeladas (versión 1).',
            default => 'Aprobación registrada. El proyecto pasa a '.$result->current_phase->label().'.',
        };

        return redirect()
            ->route('projects.phase', [$result, $result->current_phase->value])
            ->with('status', $message);
    }
}
