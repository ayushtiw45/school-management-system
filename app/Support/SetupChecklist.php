<?php

namespace App\Support;

use App\Models\AcademicSession;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\School;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;

/**
 * The "Get your school ready" list shown on the admin dashboard of a new school.
 * Every step is worked out from the school's own data, so it ticks itself
 * when the work is done anywhere in the software.
 */
class SetupChecklist
{
    public const HIDDEN_KEY = 'setup_checklist_hidden';

    /** @return list<array{key:string,title:string,text:string,done:bool,url:string,button:string,icon:string}> */
    public static function steps(School $school): array
    {
        $session = AcademicSession::current();

        return [
            [
                'key' => 'details', 'icon' => 'bi-building-gear',
                'title' => 'Add school details and logo',
                'text' => 'Your phone number, address and logo are printed on receipts, fee slips and ID cards.',
                'done' => filled(Setting::get('school_phone')) && filled(Setting::get('logo_path')),
                'url' => route('settings.edit'), 'button' => 'Open settings',
            ],
            [
                'key' => 'classes', 'icon' => 'bi-diagram-3',
                'title' => 'Check classes and sections',
                'text' => 'We added Nursery to Class 12 for you. Add sections like A and B, or remove classes you do not have.',
                'done' => Section::exists(),
                'url' => route('classes.index'), 'button' => 'Open classes',
            ],
            [
                'key' => 'fees', 'icon' => 'bi-grid-3x3',
                'title' => 'Enter your fee structure',
                'text' => 'Type the fee of each class once. Admissions and Collect Fee then use it automatically.',
                'done' => $session !== null && FeeStructure::where('academic_session_id', $session->id)->where('amount', '>', 0)->exists(),
                'url' => route('fee-structure.index'), 'button' => 'Enter fees',
            ],
            [
                'key' => 'upi', 'icon' => 'bi-qr-code',
                'title' => "Add your school's UPI ID",
                'text' => 'Parents can then scan a QR code on the fee slip and pay you directly.',
                'done' => upi_link() !== null,
                'url' => route('settings.edit').'#upi', 'button' => 'Add UPI ID',
            ],
            [
                'key' => 'staff', 'icon' => 'bi-shield-lock',
                'title' => 'Give logins to your staff',
                'text' => 'Create a login for your receptionist, accountant or principal. Each person only sees their own work.',
                'done' => User::where('school_id', $school->id)->count() > 1,
                'url' => route('users.index'), 'button' => 'Add a login',
            ],
            [
                'key' => 'admission', 'icon' => 'bi-person-plus',
                'title' => 'Add your first student',
                'text' => 'Fill the admission form, or bring all your students at once from Excel (Import & Export).',
                'done' => Student::exists(),
                'url' => route('admissions.create'), 'button' => 'New admission',
            ],
            [
                'key' => 'payment', 'icon' => 'bi-cash-coin',
                'title' => 'Collect your first fee',
                'text' => 'Pick the class, then the student, tick the fees and print the receipt.',
                'done' => Payment::exists(),
                'url' => route('payments.create'), 'button' => 'Collect fee',
            ],
        ];
    }

    /** Show the list until every step is done or the admin hides it. */
    public static function visible(School $school): bool
    {
        return Setting::get(self::HIDDEN_KEY) !== '1';
    }
}
