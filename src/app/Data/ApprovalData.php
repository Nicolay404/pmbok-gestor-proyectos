<?php

namespace App\Data;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * Datos de la aprobación del paso de fase que registra el gerente (FR-011, ADR-002 D1).
 */
final readonly class ApprovalData
{
    public function __construct(
        public bool $approved,
        public string $approverName,
        public string $approverRole,
        public Carbon $approvedOn,
        public string $comment,
        public ?UploadedFile $attachment = null,
    ) {}
}
