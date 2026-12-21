<?php

/*
 | Website keyword pages (SEO step 2). One entry = one public page at /{slug}.
 | Text is plain English. Every claim must match what the software really does.
 |   shots: files in public/assets/demo/<name>.webp ('phone' or 'laptop' frame)
 |   plan:  which package includes it (shown as a note)
 |   watch: which role demo to open on the Demo page (teacher, office, principal or '' for full)
 */

return [
    'school-admission-software' => [
        'nav' => 'Admission Software',
        'icon' => 'bi-person-plus',
        'meta_title' => 'School Admission Software with Online Admission Form | TDS School',
        'description' => 'School admission software for Indian schools: online admission form, enquiry follow-ups, automatic Student ID, photos and documents, printable admission form. Free trial.',
        'eyebrow' => 'Admission management',
        'h1' => 'School Admission Software',
        'lead' => 'Take admissions online and at the office desk, follow up every enquiry, and confirm each admission with a unique Student ID. Ready for the new admission season in minutes.',
        'intro' => [
            'Admission season is the busiest time of the school year. Parents call, walk in and send WhatsApp messages, and every enquiry has to be noted, followed up and turned into an admission. Paper registers and loose forms make it easy to lose a family that was ready to join.',
            'TDS School keeps the whole admission journey in one place: the first enquiry, every follow-up call, the admission form, the admission fee and the final Student ID. Reception, the office and the principal all see the same up-to-date list.',
        ],
        'shots' => [['enquiries', 'laptop', 'Enquiries and follow-ups'], ['apply', 'laptop', 'Online admission form for parents'], ['admission', 'laptop', 'New admission form at the office']],
        'groups' => [
            ['Enquiries & follow-ups', ['Note every walk-in and phone enquiry', 'Set the next follow-up date for each family', "Today's follow-ups come first", 'Status from new enquiry to admitted', 'Daily enquiry report for the principal']],
            ['Online admission form', ['A link with your school name and logo', 'Share it on your website, Google profile and WhatsApp', 'Parents apply from their phone', 'Applications arrive in your admission list']],
            ['Admission at the office', ['Admission form with student photo and documents', 'Admission number and Student ID made automatically', 'Admission stays pending until the admission fee is paid', 'Print the admission form or share it on WhatsApp']],
            ['After admission', ['Complete student record with parent details', 'Student ID cards for one student or a whole class', 'Import existing students from Excel', 'Promotion and transfer certificate (TC) records']],
        ],
        'steps' => [
            ['Enquiry', 'Reception notes the parent, class and phone number, and sets a follow-up date.'],
            ['Follow-up', 'Each day the software shows whom to call. Every call is noted against the enquiry.'],
            ['Admission form', 'The parent fills the online form, or the office fills it with photo and documents.'],
            ['Fee & Student ID', 'Once the admission fee is collected, the admission is confirmed and the Student ID is created.'],
        ],
        'faqs' => [
            ['Can parents fill the admission form online?', 'Yes. Every school gets its own online admission form link with the school name and logo. Parents fill it from their phone and the application appears in your admission list.'],
            ['How is the Student ID created?', 'The software creates the admission number and a unique Student ID automatically when the admission is confirmed, so there are no duplicate numbers.'],
            ['Can we track enquiries that have not joined yet?', 'Yes. Every enquiry has a status and a next follow-up date, and reception sees today\'s follow-ups first. The principal can see the daily enquiry report.'],
            ['Can we print the admission form?', 'Yes. You can print the filled admission form with your school logo or share it with the parent on WhatsApp.'],
            ['Which package has admission software?', 'Admissions and the online admission form are in every package. Enquiries and follow-ups are in the Standard and Premium packages.'],
        ],
        'plan' => 'Admissions and the online form are in every package. Enquiries & follow-ups: Standard and Premium.',
        'watch' => 'office',
        'related' => ['school-fee-management-software', 'student-attendance-software', 'school-management-software-lucknow'],
    ],

    'school-fee-management-software' => [
        'nav' => 'Fee Management',
        'icon' => 'bi-cash-coin',
        'meta_title' => 'School Fee Management Software: Fee Collection & Receipts | TDS School',
        'description' => 'School fee management software: class-wise fee structure, fee collection in a few taps, printed receipts, pending fee list, free WhatsApp reminders and fee reports in Excel and PDF.',
        'eyebrow' => 'Fee management',
        'h1' => 'School Fee Management Software',
        'lead' => 'Set your fee structure once, collect fees in a few taps, print a clean receipt and see who has not paid. No receipt book and no calculator.',
        'intro' => [
            'Fees are the lifeline of a private school, and they are also where most office time goes: writing receipts, adding up the day\'s collection, finding pending dues and calling parents again and again.',
            'With TDS School the fee structure is set once for each class. Dues for every student are made automatically, the accountant collects fees by choosing class, section and student, and every report is ready the moment a payment is saved.',
        ],
        'shots' => [['collect', 'laptop', 'Collect fee: class, section, student'], ['receipt', 'laptop', 'Printable fee receipt'], ['pending', 'laptop', 'Pending fees with WhatsApp reminders']],
        'groups' => [
            ['Fee structure', ['Class-wise fee structure', 'Monthly, quarterly or yearly fees', 'Admission, tuition, exam and transport fees', 'Concessions only on the fee types you allow', 'Dues made automatically for every student']],
            ['Fee collection', ['Choose class, section and student', 'Pending dues shown before you collect', 'Cash, UPI, bank transfer, cheque or online', 'Partial payments, discount and late fine', 'Receipt with your logo and signature']],
            ['Pending fees', ['Pending list by class, section and month', 'Free one-click WhatsApp reminder', 'SMS reminders with SMS packs', 'Parents can pay online in the parent app (Premium)']],
            ['Fee reports', ['Daily and monthly collection', 'Class-wise and student-wise dues', 'Discount and concession report', 'Download in Excel or PDF']],
        ],
        'steps' => [
            ['Set the fee structure', 'Enter the fees for each class once: monthly, quarterly or yearly.'],
            ['Dues are created', 'Every student\'s dues are made automatically, including concessions.'],
            ['Collect & print', 'Pick the student, collect the amount and print or share the receipt.'],
            ['Remind & report', 'Send WhatsApp reminders to pending parents and download reports.'],
        ],
        'faqs' => [
            ['Can we collect partial fees?', 'Yes. You can collect part of the due amount. The balance stays pending and shows in the pending fee list.'],
            ['Does it support concessions and late fine?', 'Yes. You can give concessions on the fee types you allow, add a discount on a payment, and a late fine can be added to overdue fees.'],
            ['How do fee reminders work?', 'The pending fee list has a free one-click WhatsApp reminder for each parent. SMS reminders are also possible with SMS packs, which are bought separately.'],
            ['Can parents pay fees online?', 'Yes, in the Premium package. Parents log in to the parent app and pay online; the receipt is created automatically.'],
            ['Can I download fee reports in Excel?', 'Yes. Every fee report can be downloaded in Excel or PDF.'],
        ],
        'plan' => 'Fee structure, fee collection, receipts and pending fees are in every package. Online fee payment by parents: Premium.',
        'watch' => 'office',
        'related' => ['school-parent-app', 'school-admission-software', 'pricing'],
    ],

    'student-attendance-software' => [
        'nav' => 'Attendance Software',
        'icon' => 'bi-calendar-check',
        'meta_title' => 'Student Attendance Software & App for Schools | TDS School',
        'description' => 'Student attendance software for schools: teachers mark attendance from the phone, everyone starts present, SMS to parents of absent students and a monthly attendance register.',
        'eyebrow' => 'Student attendance',
        'h1' => 'Student Attendance Software for Schools',
        'lead' => 'Teachers take attendance from their phone in under a minute. Everyone starts present, so they only tap the absent ones.',
        'intro' => [
            'Paper attendance registers take time every morning, the monthly totals are added up by hand, and parents only learn that their child was absent much later.',
            'In TDS School the class teacher opens their own class on the phone, marks the absent, late or on-leave students and saves. The monthly register is ready by itself, and parents of absent students can get an SMS the same day.',
        ],
        'shots' => [['attendance', 'phone', 'Attendance on the teacher\'s phone'], ['parent', 'phone', 'Parents see attendance in the parent app']],
        'groups' => [
            ['For teachers', ['Mark attendance from the phone', 'Everyone starts present: tap only the absent ones', 'Present, absent, late or leave', "The teacher's own class comes first", 'Install it on the phone like an app']],
            ['For the office and principal', ['Monthly attendance register for each class', "Today's attendance on the dashboard", 'Class-wise view for the whole school']],
            ['For parents', ['SMS to parents of absent students (with SMS packs)', 'Attendance in the parent app (Premium)']],
        ],
        'steps' => [
            ['Open your class', 'The teacher logs in on the phone; their own class is shown first.'],
            ['Tap the absent', 'Everyone is present by default. Mark only absent, late or leave.'],
            ['Save', 'Attendance is saved and parents of absent students can get an SMS.'],
        ],
        'faqs' => [
            ['Do teachers need a computer?', 'No. Teachers mark attendance from their own phone in the browser, and can install the software on the phone like an app.'],
            ['Can parents get an SMS when a child is absent?', 'Yes. When SMS is set up with an SMS pack, parents of absent students get an SMS after attendance is saved.'],
            ['Is there a monthly attendance register?', 'Yes. The monthly register for each class is made automatically from the daily attendance.'],
            ['Can a teacher see other classes?', 'Teachers see the attendance screens for their work. Their own class is shown first.'],
        ],
        'plan' => 'Student attendance is in every package. SMS to parents needs an SMS pack (bought separately).',
        'watch' => 'teacher',
        'related' => ['report-card-software', 'school-parent-app', 'school-admission-software'],
    ],

    'report-card-software' => [
        'nav' => 'Report Card Software',
        'icon' => 'bi-journal-check',
        'meta_title' => 'Report Card Software for Schools: Marks, Results & Admit Cards | TDS School',
        'description' => 'Report card software for schools: set up exams, teachers enter marks from the phone, totals, percentage and grades worked out automatically, printable report cards and admit cards.',
        'eyebrow' => 'Exams & report cards',
        'h1' => 'Report Card Software for Schools',
        'lead' => 'Set up exams, let teachers type marks on the phone, and print report cards with totals, percentage and grades worked out for you.',
        'intro' => [
            'Result time means long evenings of adding marks, calculating percentages and writing report cards by hand, and one mistake means doing a card again.',
            'With TDS School the exam is set up once with its subjects and maximum marks. Teachers enter marks subject by subject, the software works out the totals and grades, and report cards and admit cards are ready to print. Results can also be published to parents.',
        ],
        'shots' => [['marks', 'phone', 'Marks entry on the phone'], ['reportcard', 'laptop', 'Printable report card']],
        'groups' => [
            ['Exam setup', ['Exams with subjects, maximum and pass marks', 'Date and time for each paper', 'Same setup for many classes at once', 'Admit cards to print']],
            ['Marks entry', ['Teachers enter marks from the phone', 'Type A for an absent student', 'The cursor moves down with Enter', 'One subject at a time']],
            ['Results & report cards', ['Totals, percentage and grade worked out automatically', 'Printable report cards with your logo', 'Publish results to parents (Premium)']],
        ],
        'steps' => [
            ['Create the exam', 'Choose classes, subjects, maximum and pass marks.'],
            ['Enter marks', 'Teachers type the marks on their phone, subject by subject.'],
            ['Print & publish', 'Print report cards and admit cards, and publish results to parents.'],
        ],
        'faqs' => [
            ['Are grades calculated automatically?', 'Yes. Totals, percentage and grades are worked out from the marks the teachers enter.'],
            ['Can teachers enter marks from the phone?', 'Yes. The marks screen works on the phone; teachers type marks one subject at a time.'],
            ['Can we print admit cards?', 'Yes. Admit cards can be printed for each exam.'],
            ['Can parents see results online?', 'Yes, in the Premium package. Results are published to the parent app, where parents can see the report card.'],
        ],
        'plan' => 'Exams, marks, report cards and admit cards: Standard and Premium. Results in the parent app: Premium.',
        'watch' => 'teacher',
        'related' => ['student-attendance-software', 'school-parent-app', 'pricing'],
    ],

    'school-parent-app' => [
        'nav' => 'Parent App',
        'icon' => 'bi-phone',
        'meta_title' => 'School Parent App with Online Fee Payment | TDS School',
        'description' => 'A parent app for your school: parents see fees, attendance, results and school messages on their phone and pay fees online. Login with Student ID and mobile number.',
        'eyebrow' => 'Parent app',
        'h1' => 'School Parent App with Online Fee Payment',
        'lead' => 'Give parents their own login on the phone: fees due, online payment, receipts, attendance, results and messages from the school.',
        'intro' => [
            'Parents want to know how much fee is due, whether their child was present and how the last test went. Answering these calls takes a lot of office time.',
            'With the TDS School parent app, parents log in with the Student ID and their mobile number and see everything themselves. They can pay fees online, and the receipt is created at once.',
        ],
        'shots' => [['parent', 'phone', 'Parent app home'], ['parentfees', 'phone', 'Fees due and online payment']],
        'groups' => [
            ['For parents', ['Login with Student ID and mobile number', 'Fees due with dates', 'Pay fees online by UPI or card', 'Receipts right away', 'Attendance and results', 'Messages from the school', 'Brothers and sisters in one login']],
            ['For the school', ['Fewer calls to the office', 'Online payments are recorded automatically', 'Install on the phone like an app', 'English and Hindi']],
        ],
        'steps' => [
            ['Share the link', 'Send parents your school\'s parent app link.'],
            ['Parents log in', 'With the Student ID and the mobile number saved in the school record.'],
            ['Pay and check', 'Parents pay fees online and see attendance, results and messages.'],
        ],
        'faqs' => [
            ['How do parents log in?', 'With their child\'s Student ID and the mobile number saved in the school record. No separate password is needed.'],
            ['Can parents pay fees online?', 'Yes. Parents can pay online by UPI or card, and the payment and receipt are recorded in the school software automatically.'],
            ['Do parents need to download an app?', 'No download from a store is needed. The parent app opens in the phone browser and can be added to the home screen like an app.'],
            ['Which package has the parent app?', 'The parent app with online fee payment is in the Premium package.'],
        ],
        'plan' => 'Parent app with online fee payment: Premium.',
        'watch' => 'teacher',
        'related' => ['school-fee-management-software', 'student-attendance-software', 'report-card-software'],
    ],

    'school-transport-management-software' => [
        'nav' => 'Transport Software',
        'icon' => 'bi-bus-front',
        'meta_title' => 'School Transport Management Software: Buses, Routes, Fuel | TDS School',
        'description' => 'School transport management software: buses, routes and stops, drivers and conductors, fuel, maintenance, insurance and PUC reminders, transport fees and bus-wise profit and loss.',
        'eyebrow' => 'Transport management',
        'h1' => 'School Transport Management Software',
        'lead' => 'Run your school buses from one screen: routes, drivers, fuel, repairs, renewals and transport fees, with profit and loss for every bus.',
        'intro' => [
            'School buses bring daily costs and many papers to track: fuel bills, repairs, driver salaries, insurance and pollution certificates. It is hard to know which bus or route actually earns money.',
            'TDS School keeps vehicles, routes, stops, drivers and conductors, fuel and maintenance in one place, reminds you before insurance or PUC expires, and shows bus-wise and route-wise profit and loss.',
        ],
        'shots' => [['transport', 'laptop', 'Transport dashboard']],
        'groups' => [
            ['Fleet & routes', ['Buses and vehicle details', 'Routes and bus stops', 'Students on each route', 'Transport fee for each student']],
            ['Drivers & conductors', ['Driver and conductor records', 'Daily attendance and leave', 'Salary for transport staff']],
            ['Running costs', ['Fuel entries', 'Service and repair records', 'Insurance and PUC expiry reminders', 'Trips and transport expenses']],
            ['Reports', ['Bus-wise and route-wise profit and loss', 'Transport dashboard']],
        ],
        'steps' => [
            ['Add buses & routes', 'Enter vehicles, routes and stops, and put students on their route.'],
            ['Record daily costs', 'Fuel, repairs and trips are noted as they happen.'],
            ['Stay ahead', 'Get reminders before insurance and PUC expire, and see profit and loss.'],
        ],
        'faqs' => [
            ['Does it remind us about insurance and PUC?', 'Yes. The software shows reminders before a vehicle\'s insurance or pollution (PUC) certificate expires.'],
            ['Can we see profit or loss for each bus?', 'Yes. Transport fees and running costs give bus-wise and route-wise profit and loss.'],
            ['Is attendance for drivers and conductors included?', 'Yes. Transport staff attendance, leave and salary are part of the transport module.'],
            ['Which package has transport management?', 'Transport management is in the Premium package.'],
        ],
        'plan' => 'Transport management: Premium.',
        'watch' => 'office',
        'related' => ['school-fee-management-software', 'school-payroll-software', 'pricing'],
    ],

    'school-payroll-software' => [
        'nav' => 'Staff & Payroll',
        'icon' => 'bi-person-badge',
        'meta_title' => 'School Payroll & Staff Management Software | TDS School',
        'description' => 'School payroll and staff management software: staff records, staff attendance, leave balances, timetable and substitution, salary with loss of pay, advances and payslips.',
        'eyebrow' => 'Staff & payroll',
        'h1' => 'School Payroll & Staff Management Software',
        'lead' => 'Staff records, attendance, leave, timetable and salary in one place. Make salary for all staff in one click, with loss of pay and advances worked out.',
        'intro' => [
            'Working out salaries means checking attendance, leave and advances for every teacher and staff member, which takes days each month and often leads to mistakes.',
            'In TDS School the staff record, attendance and leave balance are already there, so the month\'s salary is made in one click with loss of pay and advances worked out. Payslips and the salary register are ready to print.',
        ],
        'shots' => [['payroll', 'laptop', 'Payroll for all staff'], ['leaves', 'laptop', 'Leave requests and balances'], ['staff', 'laptop', 'Staff dashboard']],
        'groups' => [
            ['Staff records', ['Teacher and staff profiles', 'Documents, ID cards and letters', 'Staff dashboard: present, on leave, birthdays']],
            ['Attendance & leave', ['Daily staff attendance', 'Casual, sick and earned leave per year', 'Approve or reject leave in one tap', 'Unpaid leave cut from salary']],
            ['Timetable', ['Class timetable', 'Substitute teachers for absent staff']],
            ['Payroll', ['Salary for all staff in one click', 'Loss of pay from attendance', 'Advances and deductions', 'Payslips and salary register', 'Salaries added to expenses']],
        ],
        'steps' => [
            ['Add staff', 'Enter each staff member with salary details and documents.'],
            ['Daily attendance & leave', 'Mark attendance and approve leave as it comes.'],
            ['Make salary', 'Make the month\'s salary in one click and print payslips.'],
        ],
        'faqs' => [
            ['Is loss of pay calculated automatically?', 'Yes. Days present and unpaid leave are taken from attendance, and loss of pay is worked out for each staff member.'],
            ['Can we give salary advances?', 'Yes. Advances are recorded and deducted from salary.'],
            ['Can we print payslips?', 'Yes. Payslips for one or all staff and a salary register can be printed.'],
            ['Which package has staff and payroll?', 'Staff and teachers, attendance, leave, timetable and payroll are in the Standard and Premium packages.'],
        ],
        'plan' => 'Staff & payroll: Standard and Premium.',
        'watch' => 'principal',
        'related' => ['school-transport-management-software', 'student-attendance-software', 'pricing'],
    ],

    'school-management-software-lucknow' => [
        'nav' => 'School Software in Lucknow',
        'icon' => 'bi-geo-alt',
        'meta_title' => 'School Management Software in Lucknow | School ERP | TDS School',
        'description' => 'School management software made in Lucknow by The Digital Strokes: admissions, fees, attendance, exams, parent app and transport for schools in Lucknow and Uttar Pradesh. Free demo.',
        'eyebrow' => 'Made in Lucknow',
        'h1' => 'School Management Software in Lucknow',
        'lead' => 'A complete school ERP made by The Digital Strokes in Lucknow, for Nursery to Class 12 schools in Lucknow and across Uttar Pradesh.',
        'intro' => [
            'TDS School is made and supported by The Digital Strokes, a technology and digital marketing company based in Lucknow, Uttar Pradesh. Schools can talk to a local team for demos, setup and support.',
            'It covers admissions, fee collection and receipts, student attendance, exams and report cards, a parent app with online fee payment, staff payroll and transport. It works online, so there is nothing to install, and every login can use it in English or Hindi.',
        ],
        'shots' => [['dashboard', 'laptop', 'School dashboard'], ['collect', 'laptop', 'Fee collection']],
        'groups' => [
            ['Why schools choose TDS School', ['A local team in Lucknow', 'Works on computer and phone, nothing to install', 'English and Hindi', 'Free trial and a free demo', 'Packages from ₹{price} a month']],
            ['All the modules', ['Admissions and online admission form', 'Fee collection, receipts and reminders', 'Student attendance and report cards', 'Parent app with online fees', 'Staff, payroll and transport']],
        ],
        'steps' => [
            ['Book a free demo', 'Tell us your school name and city; we show the software with your classes.'],
            ['Set up', 'Classes, fee structure and students are entered, or imported from Excel.'],
            ['Start using', 'Staff get their own logins and the help button guides them on every page.'],
        ],
        'faqs' => [
            ['Is TDS School a Lucknow company?', 'Yes. TDS School is made by The Digital Strokes, which is based in Lucknow, Uttar Pradesh.'],
            ['Does it work for UP Board, CBSE and ICSE schools?', 'Yes. You set your own classes, sections, subjects, fee structure and exams, so it suits schools of any board from Nursery to Class 12.'],
            ['Can our staff use it in Hindi?', 'Yes. Each user can switch the software menu between English and Hindi.'],
            ['How much does it cost?', 'Packages start from ₹{price} a month, and every package can be tried free first. See the pricing page for details.'],
        ],
        'plan' => null,
        'watch' => '',
        'related' => ['school-admission-software', 'school-fee-management-software', 'pricing'],
    ],
];
