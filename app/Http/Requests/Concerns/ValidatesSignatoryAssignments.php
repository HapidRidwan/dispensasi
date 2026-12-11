<?php

namespace App\Http\Requests\Concerns;

use App\Models\TeacherAssignment;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;

trait ValidatesSignatoryAssignments
{
    protected function validateSignatoryAssignments(Validator $validator): void
    {
        $assignmentIds = collect($this->input('signatory_assignment_ids', []));

        if ($assignmentIds->isEmpty() || $validator->errors()->hasAny(['date_start', 'signatory_assignment_ids'])) {
            return;
        }

        $activeAssignmentIds = TeacherAssignment::activeSignatoryAssignments(
            Carbon::parse($this->input('date_start'))
        )->pluck('id');

        if ($assignmentIds->diff($activeAssignmentIds)->isNotEmpty()) {
            $validator->errors()->add(
                'signatory_assignment_ids',
                'Penugasan guru yang dipilih tidak aktif pada tanggal surat.'
            );
        }
    }
}
