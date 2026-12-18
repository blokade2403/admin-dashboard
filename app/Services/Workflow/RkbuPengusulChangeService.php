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
        // The RKBU owner is the source of truth for the Pengusul field. A
        // workflow submitter can differ (for example after an administrative
        // submission), and using that ID can leave the edit form with a value
        // that does not match the RKBU creator.
        $submitterId = $rkbu->created_by
            ?? $instance?->submitted_by
            ?? $instance?->submittedAssignment?->user_id;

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
