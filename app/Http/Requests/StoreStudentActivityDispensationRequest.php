<?php

namespace App\Http\Requests;

use App\Models\DispensationType;
use App\Models\TeacherAssignment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentActivityDispensationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isSiswa() || $user->isAdmin());
    }

    public function rules(): array
    {
        $isOtherType = DispensationType::query()
            ->whereKey($this->integer('type_id'))
            ->where('category', DispensationType::CATEGORY_ACTIVITY)
            ->whereRaw('LOWER(name) = ?', ['lainnya'])
            ->where('is_active', true)
            ->exists();

        $rules = [
            'type_id' => ['required', Rule::exists('dispensation_types', 'id')->where('category', DispensationType::CATEGORY_ACTIVITY)->where('is_active', true)],
            'other_type' => [$isOtherType ? 'required' : 'nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string'],
            'date_start' => ['required', 'date'],
            'date_end' => ['nullable', 'date', 'after_or_equal:date_start'],
            'time_start' => ['nullable'],
            'time_end' => ['nullable'],
            'location' => ['nullable', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'signatory_ids' => ['nullable', 'array'],
            'signatory_ids.*' => ['integer', 'distinct', Rule::exists('school_signatories', 'id')->where('is_active', true)],
            'responsible_teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('teacher_assignments', 'teacher_id')
                    ->where('assignment_type', TeacherAssignment::TYPE_EXTRACURRICULAR)
                    ->where('is_active', true),
            ],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ];

        if ($this->user()?->isAdmin()) {
            $rules['student_ids'] = ['required', 'array', 'min:1'];
            $rules['student_ids.*'] = ['exists:students,id'];
        } else {
            $rules['student_ids'] = ['nullable', 'array'];
            $rules['student_ids.*'] = ['exists:students,id'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['type_id', 'date_start'])) {
                return;
            }

            $assignmentIsActiveOnDate = fn ($query) => $query
                ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', $this->input('date_start')))
                ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $this->input('date_start')))
                ->whereHas('teacher', fn ($teacher) => $teacher->where('is_active', true));

            if (filled($this->input('responsible_teacher_id'))) {
                $hasSelectedMentor = TeacherAssignment::query()
                    ->where('teacher_id', $this->integer('responsible_teacher_id'))
                    ->where('assignment_type', TeacherAssignment::TYPE_EXTRACURRICULAR)
                    ->where('is_active', true)
                    ->where($assignmentIsActiveOnDate)
                    ->exists();

                if (! $hasSelectedMentor) {
                    $validator->errors()->add('responsible_teacher_id', 'Guru pembimbing yang dipilih tidak memiliki penugasan aktif pada tanggal kegiatan.');
                }

                return;
            }

            $activityName = DispensationType::query()
                ->whereKey($this->integer('type_id'))
                ->where('category', DispensationType::CATEGORY_ACTIVITY)
                ->where('is_active', true)
                ->value('name');

            if (! $activityName) {
                return;
            }

            $hasAssignedMentor = TeacherAssignment::query()
                ->where('assignment_type', TeacherAssignment::TYPE_EXTRACURRICULAR)
                ->where('is_active', true)
                ->whereRaw('LOWER(activity_name) = ?', [mb_strtolower($activityName)])
                ->where($assignmentIsActiveOnDate)
                ->exists();

            if (! $hasAssignedMentor) {
                $validator->errors()->add('responsible_teacher_id', 'Pilih guru pembina atau pembimbing kegiatan ini.');
            }
        });
    }
}
