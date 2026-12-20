<?php
return [
  'faqs' => [
    ['What is ALTIORA?', 'ALTIORA is an institution management platform for schools, colleges and tuition centres. It brings attendance, assessments, timetables, fees and family updates into one workspace.'],
    ['Who can use ALTIORA?', 'Schools, colleges and tuition centres can create an institution account. Administrators manage the workspace, while teachers and accountants use tools assigned to their roles.'],
    ['How do I start a free trial?', 'Choose Start free trial and create an institution administrator account. New institutions start on the 14-day trial. No credit card is requested during registration.'],
    ['Can teachers handle more than one subject?', 'Yes. An administrator can assign a teacher to multiple subjects and classes. Each class can also have a class teacher.'],
    ['How do weekly timetables work?', 'Class teams can prepare and publish a timetable for an upcoming week. The scheduler checks overlapping periods and teacher clashes across classes. Timetables lock when the week starts.'],
    ['Can families view student progress?', 'The institution can share a signed student portal link showing attendance, marks, homework, achievements and fee information. The link provides access to that student’s portal, so share it only with intended recipients.'],
    ['Can ALTIORA track fees and payments?', 'Administrators and accountants can create student fees, record payments and issue receipts. Institutions can configure UPI payment details and share reminders through enabled notification channels.'],
    ['Does ALTIORA send WhatsApp, SMS or email updates?', 'Notifications can use enabled email, SMS or WhatsApp channels. Delivery depends on institution settings, recipient contact details and the configured mail or messaging providers.'],
    ['How is pricing calculated?', 'Available plans are shown on the pricing section of the home page. Plans may have a flat monthly or yearly price, a per-student price with a minimum charge, or a custom quote agreed for your institution.'],
    ['Can colleges and tuition centres use their own terminology?', 'Yes. Institution types adapt labels such as classes, courses, batches, teachers and terms to suit the selected institution type.'],
  ],
  'faq_categories' => [
    'getting-started' => ['label' => 'Getting started', 'indices' => [0, 1, 2, 9]],
    'teaching' => ['label' => 'Teaching & schedules', 'indices' => [3, 4]],
    'families' => ['label' => 'Families & updates', 'indices' => [5, 7]],
    'billing' => ['label' => 'Fees & pricing', 'indices' => [6, 8]],
  ],
  'features' => [
    'attendance' => [
      'title' => 'Student attendance management',
      'description' => 'Record class attendance, review attendance history and share updates with families using ALTIORA.',
      'intro' => 'Keep daily registers and student attendance history together for your teaching team.',
      'points' => ['Record present, absent, late and leave statuses in class registers.', 'Review attendance history and attendance streaks in the student portal.', 'Share attendance updates through configured notification channels.'],
    ],
    'assessments' => [
      'title' => 'Grades and assessments',
      'description' => 'Organize term assessments and student scores with the ALTIORA gradebook.',
      'intro' => 'Keep assessments, terms and student scores organized in the class workspace.',
      'points' => ['Create assessments for a class and record marks.', 'Review results using the institution’s grading settings.', 'Share assessment updates with students or families.'],
    ],
    'fees' => [
      'title' => 'Student fees and receipts',
      'description' => 'Track student dues, record payments, share receipts and configure UPI details with ALTIORA.',
      'intro' => 'Give your finance team a clear view of student fees and payment records.',
      'points' => ['Create fees for individual students or a class.', 'Record payments and review outstanding balances.', 'Share receipts and fee reminders using configured channels.'],
    ],
    'timetables' => [
      'title' => 'Weekly class timetables',
      'description' => 'Plan weekly class schedules, assign subject teachers and check for scheduling clashes with ALTIORA.',
      'intro' => 'Prepare weekly schedules around class subjects and teacher availability.',
      'points' => ['Assign teachers to class subjects, including multiple subjects per teacher.', 'Check for overlapping periods and teacher clashes.', 'Save drafts and publish upcoming weekly timetables before the week begins.'],
    ],
    'family-portal' => [
      'title' => 'Family and student portal',
      'description' => 'Share a signed student portal link for attendance, marks, homework and fees with ALTIORA.',
      'intro' => 'Give families or students a convenient view of key learning and fee records.',
      'points' => ['Share a signed link for an individual student.', 'Show attendance, recent marks, homework and achievements.', 'Display fee balances and relevant institution notices.'],
    ],
    'homework' => [
      'title' => 'Homework and class notes',
      'description' => 'Share class and individual homework notes with students through ALTIORA.',
      'intro' => 'Keep homework and learning notes connected to the class or student.',
      'points' => ['Create homework and notes for a class or individual student.', 'Review and search class notes in the workspace.', 'Share updates through enabled notification channels.'],
    ],
    'announcements' => [
      'title' => 'Institution announcements',
      'description' => 'Publish institution announcements and review staff read status with ALTIORA.',
      'intro' => 'Keep important institution updates visible in a shared announcement feed.',
      'points' => ['Publish announcements for a selected audience.', 'Mark important notices and set an expiry date.', 'Review staff read status for institution announcements.'],
    ],
    'courses-and-teachers' => [
      'title' => 'Courses and teacher management',
      'description' => 'Manage courses, teachers and class subject assignments in ALTIORA.',
      'intro' => 'Organize courses and teaching assignments across your institution.',
      'points' => ['Create and manage courses in the institution workspace.', 'Assign a class teacher and subject teachers to classes.', 'Reuse teachers across multiple subjects and plan weekly schedules.'],
    ],
  ],
];
