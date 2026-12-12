<?php

/*
 * Short guided tours, shown the first time someone opens a page
 * (and again from the "Page guide" button at the top).
 * Keyed by route name. Each step points at a CSS selector; a step whose
 * element is missing or hidden for this user (role, plan, phone screen) is skipped.
 * A step with 'el' => null is shown in the middle of the screen.
 */
return [
    'dashboard' => [
        ['el' => null, 'title' => 'Welcome to your school software', 'text' => 'This 30-second guide shows you around. You can open it again any time from the Page guide button at the top.'],
        ['el' => '[data-tour=setup]', 'title' => 'Start here', 'text' => 'Finish these steps once to get your school ready. Each step ticks itself when it is done.'],
        ['el' => '[data-tour=quick-actions]', 'title' => 'Your daily work', 'text' => 'The jobs you do most, one tap away. You only see the buttons for your own work.'],
        ['el' => '#sidebar', 'title' => 'Everything else is here', 'text' => 'The menu on the left has every page. Items with a lock need a higher package.'],
        ['el' => '#hxBtn', 'title' => 'Stuck? Ask for help', 'text' => 'Tap Help and type your question in Hindi or English, like "fee kaise jama karein". You get step-by-step steps.'],
    ],
    'admissions.create' => [
        ['el' => '[data-tour=adm-details]', 'title' => 'Choose the class', 'text' => 'Pick the class and section the child is joining. The admission number is given automatically.'],
        ['el' => '[data-tour=adm-personal]', 'title' => "Child's details", 'text' => 'Fields with a red star (*) are required. Everything else you can fill later from the student profile.'],
        ['el' => '[data-tour=adm-parents]', 'title' => 'Parent details', 'text' => "The father's mobile number is used for fee receipts, reminders and the parent app."],
        ['el' => '[data-tour=adm-save]', 'title' => 'Save the form', 'text' => 'The admission stays pending until the admission fee is paid at Collect Fee. Then the Student ID is given.'],
        ['el' => '[data-tour=adm-blank]', 'title' => 'Prefer paper?', 'text' => 'Print a blank admission form with your school name for parents to fill by hand.'],
    ],
    'payments.create' => [
        ['el' => '[data-tour=pay-search]', 'title' => 'Find the student', 'text' => 'Type a name, Student ID, admission number or mobile number. Or pick the class below.'],
        ['el' => '[data-tour=pay-classes]', 'title' => 'Or go class by class', 'text' => 'Tap a class, then a section, to see every student who still has fees to pay.'],
        ['el' => '[data-tour=pay-details]', 'title' => 'Tick the fees and choose how they paid', 'text' => 'Tick the fees being paid, change the amount for a part payment, then choose Cash, UPI, Cheque or Card.'],
        ['el' => '[data-tour=pay-save]', 'title' => 'Save and print', 'text' => 'The receipt opens for printing and is sent to the parent on WhatsApp or SMS if that is turned on.'],
    ],
    'attendance.index' => [
        ['el' => '[data-tour=att-date]', 'title' => 'Pick the day', 'text' => 'It opens on today. Change the date to see or fix an earlier day.'],
        ['el' => 'main .card', 'title' => 'Tap a class', 'text' => 'Classes with a green tick are done. "Not marked" means attendance for that class is still to be taken.'],
    ],
    'attendance.sheet' => [
        ['el' => '[data-tour=att-all]', 'title' => 'Everyone starts present', 'text' => 'Just tap the students who are absent. Tap again to change.'],
        ['el' => '[data-tour=att-save]', 'title' => 'Save', 'text' => 'Parents of absent students get a message if absent alerts are turned on.'],
    ],
    'fee-structure.index' => [
        ['el' => '[data-tour=fs-grid]', 'title' => 'One box per class and fee', 'text' => 'Type the amount for each class. Leave a box empty if that fee is not charged for that class.'],
        ['el' => '[data-tour=fs-save]', 'title' => 'Save', 'text' => 'Only the boxes you changed are saved, so you will not overwrite a colleague.'],
        ['el' => '[data-tour=fs-assign]', 'title' => 'Give fees to students', 'text' => 'After changing fees, press this to add them to every active student. Fees already given are not added twice.'],
    ],
    'students.index' => [
        ['el' => '[data-tour=st-filter]', 'title' => 'Find any student', 'text' => 'Search by name, ID or mobile, or filter by class. Tap a name to open the full profile, fees and documents.'],
    ],
    'enquiries.create' => [
        ['el' => '[name=child_name]', 'title' => 'Note the enquiry', 'text' => "Write the child's name, the parent's mobile and the class they want."],
        ['el' => '[name=next_follow_up]', 'title' => 'When to call back', 'text' => 'Pick a follow-up date. On that day it shows on your dashboard under Follow-ups due.'],
        ['el' => '[data-tour=enq-save]', 'title' => 'Save', 'text' => 'Later, open the enquiry and press Start admission. The form is filled for you.'],
    ],
    'settings.edit' => [
        ['el' => '[data-tour=set-details]', 'title' => 'Your school details', 'text' => 'Everything here is printed on receipts, fee slips, forms and ID cards. Check the name, address and phone.'],
        ['el' => '#upi', 'title' => 'UPI ID', 'text' => "Enter your school's own UPI ID to print a scan-and-pay QR on fee slips."],
        ['el' => '[data-tour=set-logo]', 'title' => 'School logo', 'text' => 'Upload your logo here. It appears on all printouts.'],
        ['el' => '[data-tour=set-save]', 'title' => 'Save', 'text' => 'Press Save settings after making changes. The logo and signature save on their own Upload button.'],
    ],
];
