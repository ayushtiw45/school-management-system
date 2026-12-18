<?php

namespace Tests\Feature;

/** The "A School Day" presentation page on the website (v1.16.0). */
class SchoolDayPageTest extends SchoolTestCase
{
    public function test_school_day_page_shows_the_whole_day_and_is_in_the_menu(): void
    {
        auth()->logout();
        $this->get(route('school-day'))->assertOk()
            ->assertSee('One school day with')
            ->assertSeeInOrder(['7:30', 'Transport incharge', '8:15', 'Teacher', '12:00', 'Accountant', '8:00', 'Parent', '2:30'])
            ->assertSee('Every login sees only its own work')
            ->assertSee("How your school's data stays safe", false)
            ->assertSee(route('demo', ['from' => 'school-day']), false);
        $this->get('/')->assertSee(route('school-day'));
    }

    public function test_every_screenshot_on_the_page_exists(): void
    {
        $html = $this->get(route('school-day'))->getContent();
        preg_match_all('#assets/day/([a-z_]+)\.webp#', $html, $m);
        $this->assertCount(8, array_unique($m[1]));
        foreach (array_unique($m[1]) as $f) {
            $this->assertFileExists(public_path('assets/day/'.$f.'.webp'));
        }
    }
}
