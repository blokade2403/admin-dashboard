<?php

namespace App\Services\Workflow;

use App\Models\Rkbu\Rkbu;
use Illuminate\Validation\ValidationException;

class RkbuPengusulChangeService
{
    public function isSubmitted(Rkbu $rkbu): bool
    {
        return (bool) $rkbu->workflow_instance_id;
    }

    public function originalSubmitterId(Rkbu $rkbu): string
    {
        $instance = $rkbu->workflowInstance;
        $submitterId = $instance?->submitted_by
            ?? $instance?->submittedAssignment?->user_id
            ?? $rkbu->created_by;

        return (string) $submitterId;
    }

    /** Keep the first submitter on a document that has entered validation. */
    public function assertAllowed(Rkbu $rkbu, string $newCreatorId): void
    {
        if (! $this->isSubmitted($rkbu)) {
            return;
        }

        if ($newCreatorId !== $this->originalSubmitterId($rkbu)) {
            throw ValidationException::withMessages([
                'created_by' => 'Pengusul tidak dapat diganti setelah RKBU diajukan ke validasi. Data harus tetap menggunakan pengusul pertama.',
            ]);
        }
    }
}
