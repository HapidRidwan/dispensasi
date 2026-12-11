<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesSignatoryAssignments;
use App\Models\DispensationType;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeacherPermitRequest extends FormRequest
{
    use ValidatesSignatoryAssignments;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isGuru() || $user->isAdmin());
    }

    public function rules(): array
    {
        $isOtherType = DispensationType::query()
            ->whereKey($this->integer('type_id'))
            ->where('category', DispensationType::CATEGORY_TEACHER)
            ->whereRaw('LOWER(name) = ?', ['lainnya'])
            ->where('is_active', true)
            ->exists();

        $rules = [
            'type_id' => ['required', Rule::exists('dispensation_types', 'id')->where('category', DispensationType::CATEGORY_TEACHER)->where('is_active', true)],
            'other_type' => [$isOtherType ? 'required' : 'nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'reason' => ['nullable', 'string'],
            'address' => ['required', 'string', 'max:500'],
            'missed_classes' => ['required', 'string', 'max:1000'],
            'date_start' => ['required', 'date'],
            'date_end' => ['nullable', 'date', 'after_or_equal:date_start'],
            'time_start' => ['nullable'],
            'time_end' => ['nullable'],
            'location' => ['nullable', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'signatory_ids' => ['nullable', 'array'],
            'signatory_ids.*' => ['integer', 'distinct', Rule::exists('school_signatories', 'id')->where('is_active', true)],
            'signatory_assignment_ids' => ['nullable', 'array'],
            'signatory_assignment_ids.*' => ['integer', 'distinct', Rule::exists('teacher_assignments', 'id')->where('is_active', true)],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ];

        if ($this->user()?->isAdmin()) {
            $rules['teacher_id'] = ['required', Rule::exists('teachers', 'id')->where('is_active', true)];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $validator) => $this->validateSignatoryAssignments($validator));
    }
}
