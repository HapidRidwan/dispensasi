<?php

namespace App\Http\Requests;

use App\Models\DispensationType;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentActivityDispensationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isSiswa() || $user->isGuru() || $user->isAdmin());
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
                Rule::exists('teachers', 'id')->where('is_active', true),
            ],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ];

        if ($this->user()?->isAdmin() || $this->user()?->isGuru()) {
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
            if ($validator->errors()->hasAny(['type_id', 'date_start', 'responsible_teacher_id'])) {
                return;
            }

            if (filled($this->input('responsible_teacher_id'))) {
                $isActiveTeacher = Teacher::query()
                    ->whereKey($this->integer('responsible_teacher_id'))
                    ->where('is_active', true)
                    ->exists();

                if (! $isActiveTeacher) {
                    $validator->errors()->add('responsible_teacher_id', 'Guru pembimbing yang dipilih sedang tidak aktif.');
                }

                return;
            }

            $activityType = DispensationType::query()
                ->whereKey($this->integer('type_id'))
                ->where('category', DispensationType::CATEGORY_ACTIVITY)
                ->where('is_active', true)
                ->first();

            if (! $activityType) {
                return;
            }

            $candidateNames = collect([$activityType->name, $this->input('other_type')])
                ->filter()
                ->map(fn (string $name): string => mb_strtolower(trim($name)))
                ->unique()
                ->values();

            $hasAssignedMentor = TeacherAssignment::query()
                ->where('assignment_type', TeacherAssignment::TYPE_EXTRACURRICULAR)
                ->where('is_active', true)
                ->where(function ($query) use ($candidateNames): void {
                    foreach ($candidateNames as $name) {
                        $query->orWhereRaw('LOWER(activity_name) = ?', [$name]);
                    }
                })
                ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', $this->input('date_start')))
                ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $this->input('date_start')))
                ->whereHas('teacher', fn ($teacher) => $teacher->where('is_active', true))
                ->exists();

            if (! $hasAssignedMentor) {
                $validator->errors()->add('responsible_teacher_id', 'Pilih guru pembina ekstrakurikuler atau pembimbing kegiatan ini.');
            }
        });
    }
}
