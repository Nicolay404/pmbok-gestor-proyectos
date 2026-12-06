<?php

namespace App\Http\Controllers;

use App\Data\ApprovalData;
use App\Exceptions\Phases\PhaseException;
use App\Http\Requests\RecordApprovalRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

class PhaseApprovalController extends Controller
{
    public function __construct(
        private readonly PhaseEngine $engine,
    ) {}

    public function store(RecordApprovalRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $attachment = $request->file('attachment');

        $data = new ApprovalData(
            approved: $request->input('decision') === 'approved',
            approverName: (string) $request->input('approver_name'),
            approverRole: (string) $request->input('approver_role'),
            approvedOn: Carbon::parse((string) $request->input('approved_on')),
            comment: (string) $request->input('comment'),
            attachment: $attachment instanceof UploadedFile ? $attachment : null,
        );

        try {
            $result = $this->engine->recordApproval($project, (int) $request->input('version'), $data, $actor);
        } catch (PhaseException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $message = match (true) {
            ! $data->approved => 'Rechazo registrado. El proyecto sigue en '.$result->current_phase->label().'.',
            $result->status->isFinal() => 'Aprobación de Cierre registrada. El proyecto queda Cerrado y en solo lectura.',
            default => 'Aprobación registrada. El proyecto pasa a '.$result->current_phase->label().'.',
        };

        return redirect()
            ->route('projects.phase', [$result, $result->current_phase->value])
            ->with('status', $message);
    }
}
