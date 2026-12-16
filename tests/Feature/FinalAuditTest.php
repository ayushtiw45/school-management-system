<?php

namespace Tests\Feature;

use App\Models\Hr\Employee;
use App\Models\PlanPayment;
use App\Models\Section;
use App\Models\User;
use App\Support\SpreadsheetReader;

/** Fixes from the pre-launch audit (v1.15.1). */
class FinalAuditTest extends SchoolTestCase
{
    public function test_excel_file_with_empty_text_cells_can_be_read(): void
    {
        $dir = sys_get_temp_dir().'/xl'.uniqid();
        $path = $dir.'.xlsx';
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="S" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Name</t></si><si><r><t>Ra</t></r><r><t>vi</t></r></si><si/></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="inlineStr"><is><t>Phone</t></is></c></row>'
            .'<row r="2"><c r="A2" t="s"><v>1</v></c><c r="B2" t="inlineStr"></c><c r="C2" t="s"><v>2</v></c></row>'
            .'</sheetData></worksheet>');
        $zip->close();

        $rows = SpreadsheetReader::read($path, 'xlsx');
        @unlink($path);

        $this->assertSame('Name', $rows[0][0]);
        $this->assertSame('Phone', $rows[0][1]);
        $this->assertSame('Ravi', $rows[1][0]);
        $this->assertSame('', (string) ($rows[1][1] ?? ''));
    }

    public function test_owner_packages_page_opens_when_a_school_bought_an_sms_pack(): void
    {
        PlanPayment::create(['school_id' => $this->school->id, 'plan_id' => null, 'sms_qty' => 1000, 'months' => 0, 'list_amount' => 35400, 'amount' => 35400, 'status' => 'paid', 'paid_at' => now()]);
        $owner = User::where('email', 'owner@tds.test')->first();
        $this->actingAs($owner)->get(route('super.plans'))->assertOk()->assertSee('SMS pack');
    }

    public function test_receptionist_does_not_see_status_buttons_she_cannot_use(): void
    {
        $student = $this->admit();
        $this->actingAs($this->user('receptionist'))->get(route('students.show', $student))->assertOk()
            ->assertDontSee(route('students.leave', $student), false);
        $this->actingAs($this->user('admin'))->get(route('students.show', $student))->assertOk()
            ->assertSee(route('students.leave', $student), false);
    }

    public function test_billing_reminders_are_only_for_admin_and_principal(): void
    {
        $this->actingAs($this->user('teacher'))->get(route('attendance.index'))->assertOk()->assertDontSee('Plan &amp; Billing', false);
        $this->actingAs($this->user('admin'))->get(route('dashboard'))->assertOk()->assertSee('Plan &amp; Billing', false);
    }

    public function test_teacher_sees_own_class_first_in_attendance(): void
    {
        $teacher = $this->user('teacher');
        $emp = Employee::create(['name' => 'Meera', 'email' => $teacher->email, 'phone' => '9876501234', 'role' => 'teacher', 'status' => 'active']);
        $section = Section::first();
        $section->update(['class_teacher_id' => $emp->id]);

        $this->actingAs($teacher)->get(route('attendance.index'))->assertOk()
            ->assertSeeInOrder(['Your class', $section->schoolClass->name.' - '.$section->name]);
        $this->actingAs($this->user('admin'))->get(route('attendance.index'))->assertOk()->assertDontSee('Your class');
    }
}
