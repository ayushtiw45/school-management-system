<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Shared validation + saving for the admission form and the student edit form. */
class StudentForm
{
    /** Clear messages shown next to the fields. */
    public static function messages(): array
    {
        return [
            'dob.required' => 'Enter the date of birth.',
            'dob.date' => 'Enter a valid date of birth.',
            'dob.before' => 'Date of birth must be before today.',
            'concession_percent.numeric' => 'Fee concession must be a number between 0 and 100.',
            'concession_percent.min' => 'Fee concession cannot be less than 0%.',
            'concession_percent.max' => 'Fee concession cannot be more than 100%.',
        ];
    }

    public static function attributes(): array
    {
        return ['school_class_id' => 'class', 'section_id' => 'section', 'first_name' => 'first name', 'dob' => 'date of birth', 'father_name' => 'father\'s name',
            'father_phone' => 'father\'s mobile', 'mother_phone' => 'mother\'s mobile', 'guardian_phone' => 'guardian\'s mobile', 'concession_percent' => 'fee concession'];
    }

    public static function rules(bool $public = false): array
    {
        $rules = [
            'school_class_id' => ['required', \App\Support\Tenant::exists('school_classes')],
            'section_id' => ['nullable', \App\Support\Tenant::exists('sections')],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'dob' => ['required', 'date', 'before:today'],
            'blood_group' => ['nullable', 'string', 'max:5'],
            'religion' => ['nullable', 'string', 'max:50'],
            'category' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'father_name' => ['required', 'string', 'max:100'],
            'father_phone' => ['required', 'string', 'max:20'],
            'father_occupation' => ['nullable', 'string', 'max:100'],
            'mother_name' => ['nullable', 'string', 'max:100'],
            'mother_phone' => ['nullable', 'string', 'max:20'],
            'guardian_name' => ['nullable', 'string', 'max:100'],
            'guardian_relation' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'previous_class' => ['nullable', 'string', 'max:30'],
            'tc_number' => ['nullable', 'string', 'max:50'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'documents' => ['nullable', 'array', 'max:10'],
            'documents.*.title' => ['nullable', 'string', 'max:100'],
            'documents.*.file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ];

        if (! $public) {
            $rules += [
                'admission_date' => ['required', 'date'],
                'roll_no' => ['nullable', 'string', 'max:20'],
                'concession_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'remarks' => ['nullable', 'string', 'max:1000'],
            ];
        }

        return $rules;
    }

    public static function validate(Request $request, bool $public = false): array
    {
        return $request->validate(self::rules($public));
    }

    /** Section must belong to the chosen class. */
    public static function checkSection(Validator $v, Request $request): void
    {
        if ($request->filled('section_id')) {
            $ok = Section::where('id', $request->section_id)->where('school_class_id', $request->school_class_id)->exists();
            if (! $ok) {
                $v->errors()->add('section_id', 'This section does not belong to the selected class.');
            }
        }
    }

    public static function save(Student $student, array $data, Request $request): Student
    {
        $files = ['photo', 'documents'];
        $student->fill(collect($data)->except($files)->all());
        // an emptied field means no concession; a form without the field (online form) keeps what is saved
        $student->concession_percent = array_key_exists('concession_percent', $data) ? ($data['concession_percent'] ?? 0) : ($student->concession_percent ?? 0);

        if ($request->hasFile('photo')) {
            $student->photo = $request->file('photo')->store('students/photos');
        }
        $student->save();

        foreach ($request->file('documents', []) as $i => $doc) {
            if (! empty($doc['file'])) {
                $student->documents()->create([
                    'title' => $request->input("documents.$i.title") ?: $doc['file']->getClientOriginalName(),
                    'path' => $doc['file']->store('students/documents'),
                ]);
            }
        }

        return $student;
    }
}
