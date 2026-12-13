<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesSignatoryAssignments;
use App\Models\DispensationType;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentActivityDispensationRequest extends FormRequest
{
    use ValidatesSignatoryAssignments;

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
            ->whereNull('parent_id')
            ->whereRaw('LOWER(name) = ?', ['lainnya'])
            ->where('is_active', true)
            ->exists();

        $rules = [
            'type_id' => ['required', Rule::exists('dispensation_types', 'id')->where('category', DispensationType::CATEGORY_ACTIVITY)->whereNull('parent_id')->where('is_active', true)],
            'other_type' => [$isOtherType ? 'required' : 'nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'reason' => ['nullable', 'string'],
            'date_start' => ['required', 'date'],
            'date_end' => ['nullable', 'date', 'after_or_equal:date_start'],
            'time_start' => ['nullable'],
            'time_end' => ['nullable'],
            'location' => ['nullable', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'signatory_ids' => ['nullable', 'array'],
            'signatory_ids.*' => ['integer', 'distinct', Rule::exists('school_signatories', 'id')->where('is_active', true)],
            'signatory_assignment_ids' => ['nullable', 'array'],
            'signatory_assignment_ids.*' => ['integer', 'distinct', Rule::exists('teacher_assignments', 'id')->where('is_active', true)],
            'extracurricular_activity' => [
                Rule::when($this->isExtracurricularType(), ['required', 'string', 'max:100'], ['prohibited']),
            ],
            'responsible_teacher_id' => Rule::when($this->isExtracurricularType(), ['prohibited'], [
                'nullable',
                'integer',
                Rule::exists('teachers', 'id')->where('is_active', true),
            ]),
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ];

        if ($this->user()?->isAdmin() || $this->user()?->isGuru()) {
            $rules['student_ids'] = ['required', 'array', 'min:1'];
            $rules['student_ids.*'] = ['integer', 'distinct', Rule::exists('students', 'id')->where('is_active', true)];
        } else {
            $rules['student_ids'] = ['nullable', 'array'];
            $rules['student_ids.*'] = ['integer', 'distinct', Rule::exists('students', 'id')->where('is_active', true)];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateSignatoryAssignments($validator);

            if ($validator->errors()->hasAny(['type_id', 'date_start'])) {
                return;
            }

            if ($this->isExtracurricularType()) {
                if (! $this->filled('extracurricular_activity')) {
                    if (TeacherAssignment::activeExtracurricularAssignments(
                        null,
                        Carbon::parse($this->input('date_start'))
                    )->isEmpty()) {
                        $validator->errors()->add(
                            'extracurricular_activity',
                            'Belum ada pembina aktif untuk kegiatan ekstrakurikuler. Hubungi Tata Usaha.'
                        );
                    }

                    return;
                }

                $activityName = trim((string) $this->input('extracurricular_activity'));
                $hasAssignedMentor = TeacherAssignment::activeExtracurricularAssignments(
                    $activityName,
                    Carbon::parse($this->input('date_start'))
                )->isNotEmpty();

                if (! $hasAssignedMentor) {
                    $validator->errors()->add('extracurricular_activity', 'Ekskul ini belum memiliki pembina aktif pada tanggal kegiatan. Hubungi Tata Usaha.');
                }

                return;
            }

            if ($validator->errors()->has('responsible_teacher_id')) {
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
                ->whereNull('parent_id')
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

    private function isExtracurricularType(): bool
    {
        return DispensationType::query()
            ->whereKey($this->integer('type_id'))
            ->where('category', DispensationType::CATEGORY_ACTIVITY)
            ->whereNull('parent_id')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['ekstrakurikuler'])
            ->where('is_active', true)
            ->exists();
    }
}
