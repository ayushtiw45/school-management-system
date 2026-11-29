<?php

/*
 | Content of the website's Catalog page (/catalog).
 |
 | Every entry in "steps" is one scroll step: its text scrolls on one side while the laptop on the
 | other side shows "screen". A step with "page_title" starts a new catalog page.
 |   screen: a file in public/assets/catalog/<name>.webp, or one of the drawn screens: modules, mosaic, company
 |   lists:  [title or null, [items], style] where style is "check" (default), "benefits", "roles" or "numbered"
 */

return [
    'pages' => [
        1 => 'Front Cover',
        2 => 'Software Introduction',
        3 => 'Admissions & Students',
        4 => 'Fee & Payments',
        5 => 'Administration & Expenses',
        6 => 'School Transport',
        7 => 'Staff & Teachers',
        8 => 'Reception & Communication',
        9 => 'Complete Solution',
        10 => 'About Us',
    ],

    'steps' => [
        // ---------------------------------------------------------------- page 1
        [
            'page' => 1, 'type' => 'cover', 'screen' => 'dashboard', 'caption' => 'Admin Dashboard',
        ],

        // ---------------------------------------------------------------- page 2
        [
            'page' => 2, 'screen' => 'modules', 'caption' => '13 modules in one software',
            'page_label' => 'Software Introduction',
            'page_title' => 'Everything Your School Needs. In One Place.',
            'paras' => [
                'The Digital Strokes School ERP is a comprehensive school management software designed to simplify the daily administrative, financial and operational activities of educational institutions.',
                'Our integrated platform enables school owners, principals, administrators, accountants and staff members to manage their responsibilities efficiently through a centralised system.',
                'From the first admission enquiry to the annual financial report, our software helps schools reduce paperwork, organise records and simplify everyday operations.',
            ],
            'lists' => [
                ['Why Choose Our School ERP?', ['13 Integrated Management Modules', 'Centralised School Administration', 'Digital Admission Management', 'Comprehensive Student Records', 'Simplified Fee Collection', 'Staff & Payroll Management', 'School Transport Management', 'Role-Based User Access', 'Financial Reports & Analytics', 'Simplified Parent Communication', 'User-Friendly Interface']],
                ['Designed For', ['School Owners & Directors', 'Principals', 'School Administrators', 'Accountants', 'Receptionists', 'Teachers & Staff', 'Transport Managers'], 'roles'],
            ],
            'closing' => 'Less Paperwork. Better Management. Smarter Schools.',
        ],

        // ---------------------------------------------------------------- page 3
        [
            'page' => 3, 'screen' => 'admission', 'caption' => 'New Admission form',
            'page_label' => 'Admissions & Student Management',
            'page_title' => 'Simplify Every Student\'s Journey',
            'page_intro' => 'Manage the complete student journey from admission to academic promotion through a centralised digital platform.',
            'module' => 1, 'title' => 'Admission Management',
            'desc' => 'Simplify the admission process and maintain organised digital admission records.',
            'lists' => [[null, ['Office-based admission forms', 'Online admission forms', 'Automatic admission number generation', 'Student photograph uploads', 'Student document management', 'Printable admission forms', 'Printable admission receipts']]],
        ],
        [
            'page' => 3, 'screen' => 'students', 'caption' => 'All Students',
            'module' => 2, 'title' => 'Student Records',
            'desc' => 'Access and manage complete student information whenever required.',
            'lists' => [[null, ['Comprehensive student profiles', 'Student search and advanced filters', 'Individual student ID card generation', 'Class-wise bulk ID card generation', 'Student promotion management', 'Transfer Certificate records', 'School leaving records']]],
        ],
        [
            'page' => 3, 'screen' => 'classes', 'caption' => 'Classes & Sections',
            'module' => 3, 'title' => 'Classes & Sections',
            'desc' => 'Organise your school\'s academic structure efficiently.',
            'lists' => [[null, ['Nursery to Class 12 support', 'Multiple class sections', 'Sections A, B, C and more', 'Class-wise student organisation', 'Academic session management', 'April–March academic session support']]],
            'closing' => 'From the first admission to the final school year.',
        ],

        // ---------------------------------------------------------------- page 4
        [
            'page' => 4, 'screen' => 'structure', 'caption' => 'Class-wise Fee Structure',
            'page_label' => 'Fee & Payment Management',
            'page_title' => 'Smarter Financial Management',
            'page_intro' => 'Simplify fee collection, maintain accurate payment records and monitor your school\'s financial activities.',
            'module' => 4, 'title' => 'Fee Management',
            'lists' => [[null, ['Class-wise fee structure creation', 'Monthly fee management', 'Quarterly fee management', 'Yearly fee management', 'Student fee concessions', 'Automatic fee dues generation', 'Pending fee tracking']]],
        ],
        [
            'page' => 4, 'screen' => 'collect', 'caption' => 'Collect Fee',
            'module' => 5, 'title' => 'Payments & Receipts',
            'lists' => [[null, ['Cash payment recording', 'UPI payment recording', 'Bank payment recording', 'Cheque payment recording', 'Partial payment support', 'Late fee management', 'Fee discount management', 'Unique receipt number generation', 'Printable payment receipts']]],
        ],
        [
            'page' => 4, 'screen' => 'reports', 'caption' => 'Fee Reports',
            'module' => 6, 'title' => 'Fee Reports',
            'lists' => [
                [null, ['Daily fee collection reports', 'Monthly fee collection reports', 'Class-wise fee reports', 'Student-wise fee reports', 'Pending fee reports', 'Discount summaries', 'Collection summaries', 'Excel report downloads', 'PDF report downloads']],
                ['Key Benefits', ['Reduced manual calculations', 'Organised financial records', 'Better visibility of pending fees', 'Simplified financial reporting', 'Transparent payment records'], 'benefits'],
            ],
            'closing' => 'Every Payment. Every Record. One Platform.',
        ],

        // ---------------------------------------------------------------- page 5
        [
            'page' => 5, 'screen' => 'dashboard', 'caption' => 'Admin Dashboard',
            'page_label' => 'Administration & Expense Management',
            'page_title' => 'Complete Control Over Your School',
            'page_intro' => 'Access essential administrative and financial information through a centralised management system.',
            'module' => 7, 'title' => 'Admin Dashboard',
            'desc' => 'Get a clear overview of your school\'s administrative and financial activities.',
            'lists' => [[null, ['Total student count', 'Total admissions', 'Today\'s fee collection', 'Academic session fee collection', 'Pending fee overview', 'Class-wise student strength']]],
        ],
        [
            'page' => 5, 'screen' => 'expenses', 'caption' => 'Expenses',
            'module' => 8, 'title' => 'Expense Management',
            'desc' => 'Monitor and organise your school\'s daily and monthly expenses.',
            'lists' => [[null, ['Staff salary expense records', 'Electricity expenses', 'Maintenance expenses', 'General school expenses', 'Bill and document uploads', 'Monthly income tracking', 'Monthly expense tracking', 'Income versus expense summary']]],
        ],
        [
            'page' => 5, 'screen' => 'users', 'caption' => 'Users & Roles',
            'module' => 9, 'title' => 'Users & Roles',
            'desc' => 'Provide employees with appropriate access according to their responsibilities.',
            'lists' => [
                ['Available User Roles', ['Admin', 'Principal', 'Reception', 'Accounts', 'Transport'], 'roles'],
                ['Access Management Features', ['Separate user accounts', 'Role-based permissions', 'Restricted screen access', 'Secure login', 'Department-wise access management']],
            ],
            'closing' => 'Better Visibility. Better Control. Better Decisions.',
        ],

        // ---------------------------------------------------------------- page 6
        [
            'page' => 6, 'screen' => 'transport', 'caption' => 'Transport Dashboard',
            'page_label' => 'School Transport Management',
            'page_title' => 'Your Entire School Fleet. One Digital Platform.',
            'module' => 10, 'title' => 'Transport Management',
            'desc' => 'A comprehensive transport management module designed to simplify school vehicle operations, maintenance records, staff management and transport finances.',
            'lists' => [['Fleet & Route Management', ['School bus management', 'Vehicle information management', 'Transport route management', 'Bus stop management', 'Driver records', 'Conductor records']]],
        ],
        [
            'page' => 6, 'screen' => 'maintenance', 'caption' => 'Vehicle Maintenance',
            'lists' => [['Vehicle Maintenance', ['Fuel expense tracking', 'Vehicle service records', 'Vehicle repair records', 'Maintenance expense management', 'Insurance expiry reminders', 'Pollution Under Control (PUC) expiry reminders']]],
        ],
        [
            'page' => 6, 'screen' => 'treports', 'caption' => 'Transport Reports',
            'lists' => [
                ['Transport Financial Management', ['Bus-wise income and expenses', 'Bus-wise profit and loss reports', 'Route-wise profit and loss reports', 'Transport expense monitoring']],
                ['Key Benefits', ['Centralised vehicle information', 'Better transport expense management', 'Organised maintenance records', 'Timely document expiry reminders', 'Improved transport financial visibility'], 'benefits'],
            ],
            'closing' => 'Simplify School Transport Operations with Smart Technology.',
        ],

        // ---------------------------------------------------------------- page 7
        [
            'page' => 7, 'screen' => 'staff', 'caption' => 'All Staff',
            'page_label' => 'Staff & Teacher Management',
            'page_title' => 'Empower Your Administration. Manage Your Team.',
            'module' => 11, 'title' => 'Staff & Teacher Management',
            'desc' => 'Manage your school\'s employees, attendance, academic schedules and payroll through one comprehensive module.',
            'lists' => [['Employee Management', ['Staff profiles', 'Teacher profiles', 'Employee document management', 'Staff ID card generation', 'Employee letters']]],
        ],
        [
            'page' => 7, 'screen' => 'attendance', 'caption' => 'Staff Attendance',
            'lists' => [
                ['Attendance & Leave Management', ['Staff attendance records', 'Employee leave management', 'Leave balance tracking']],
                ['Academic Staff Management', ['Teacher timetable management', 'Substitute teacher management']],
            ],
        ],
        [
            'page' => 7, 'screen' => 'payroll', 'caption' => 'Payroll',
            'lists' => [
                ['Payroll & Salary Management', ['Staff payroll management', 'Salary calculations', 'Loss of pay calculations', 'Salary advance management', 'Salary slip generation']],
                ['Key Benefits', ['Centralised employee records', 'Reduced administrative paperwork', 'Simplified salary calculations', 'Organised attendance records', 'Efficient leave management', 'Better teacher administration'], 'benefits'],
            ],
            'closing' => 'Simplifying Staff Administration, Attendance & Payroll.',
        ],

        // ---------------------------------------------------------------- page 8
        [
            'page' => 8, 'screen' => 'enquiries', 'caption' => 'Enquiries & Follow-ups',
            'page_label' => 'Reception & Parent Communication',
            'page_title' => 'Connect Better. Manage Enquiries Smarter.',
            'module' => 12, 'title' => 'Reception & Enquiries',
            'desc' => 'Organise school visitor records and prospective admission enquiries through a dedicated reception management module.',
            'lists' => [[null, ['Visitor enquiry management', 'Admission enquiry records', 'Enquiry follow-up management', 'Pending admission records', 'Admission confirmation after fee payment', 'Unique Student ID generation']]],
            'flow' => ['Admission Workflow', ['Enquiry', 'Follow-up', 'Fee Payment', 'Admission Confirmation', 'Student ID']],
        ],
        [
            'page' => 8, 'screen' => 'pending', 'caption' => 'Pending Fees & WhatsApp reminders',
            'module' => 13, 'title' => 'SMS & WhatsApp Communication',
            'desc' => 'Simplify communication between school administration and parents.',
            'lists' => [
                [null, ['Pending fee reminders', 'Fee payment confirmation messages', 'School announcements', 'Parent communication', 'Free one-click WhatsApp reminders', 'SMS communication']],
                ['Key Benefits', ['Organised admission enquiries', 'Simplified enquiry follow-ups', 'Convenient parent communication', 'Reduced manual reminder work', 'Better admission management'], 'benefits'],
            ],
            'note' => 'Third-party SMS and automated WhatsApp API charges may apply.',
            'closing' => 'Stronger Communication. Simplified Admissions.',
        ],

        // ---------------------------------------------------------------- page 9
        [
            'page' => 9, 'screen' => 'mosaic', 'caption' => 'One software for the whole school',
            'page_label' => 'Complete School Management Solution',
            'page_title' => 'One Software. 13 Powerful Modules. Endless Possibilities.',
            'page_intro' => 'Experience the convenience of managing your school\'s essential operations through one integrated digital platform.',
            'lists' => [['All 13 Modules', ['Admission Management', 'Student Records', 'Classes & Sections', 'Fee Management', 'Payments & Receipts', 'Fee Reports', 'Admin Dashboard', 'Expense Management', 'Users & Roles', 'Transport Management', 'Staff & Teacher Management', 'Reception & Enquiries', 'SMS & WhatsApp Communication'], 'numbered']],
            'cards' => ['How Our Software Transforms School Management', [
                ['bi-journal-text', 'Digital Administration', 'Replace scattered registers and manual records with organised digital information.'],
                ['bi-currency-rupee', 'Financial Management', 'Monitor fee collections, pending payments, expenses and financial reports through one platform.'],
                ['bi-mortarboard', 'Student Management', 'Maintain complete student records throughout their academic journey.'],
                ['bi-person-badge', 'Staff Management', 'Simplify attendance, leave management, timetables and payroll.'],
                ['bi-bus-front', 'Transport Management', 'Manage vehicles, routes, maintenance and transport expenses efficiently.'],
                ['bi-chat-dots', 'Parent Communication', 'Keep parents informed through convenient communication tools.'],
            ]],
            'lists_after' => [['Benefits for Your Institution', ['Reduced administrative workload', 'Less manual paperwork', 'Centralised school records', 'Improved financial visibility', 'Simplified daily operations', 'Organised staff management', 'Better admission management', 'Convenient access to reports', 'Improved operational efficiency'], 'benefits']],
            'closing' => 'Transform Your School with Digital Technology.',
        ],

        // ---------------------------------------------------------------- page 10
        [
            'page' => 10, 'type' => 'about', 'screen' => 'company', 'caption' => 'The Digital Strokes, Lucknow',
            'page_label' => 'About The Digital Strokes',
            'page_title' => 'Your School Growth & Technology Partner',
            'paras' => [
                'The Digital Strokes is a digital marketing and technology solutions company based in Lucknow, Uttar Pradesh, India.',
                'We specialise in helping educational institutions improve their digital presence, generate admission enquiries and simplify internal operations through modern technology.',
                'Our mission is to provide schools with comprehensive marketing and technology solutions that support institutional growth and efficient management.',
            ],
            'stats' => [['60+', 'Clients Served'], ['₹1 Crore+', 'Meta Ads Spending Experience'], ['13', 'Integrated ERP Modules']],
            'lists' => [['Our Services', ['School ERP Software', 'Digital Marketing', 'Meta Ads – Facebook & Instagram', 'Google Ads', 'Search Engine Optimisation', 'Social Media Management', 'Google Business Profile Management', 'School Admission Lead Generation', 'Website Development', 'Mobile Application Development', 'CRM & Custom Software Development', 'Video Production & Creative Designing']]],
        ],
    ],
];
