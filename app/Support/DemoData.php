<?php

namespace App\Support;

/**
 * Seed data source for DemoContentSeeder.
 *
 * Batch 0 real content (2026-12-13): identity, contact, teacher, courses
 * and services below are the academy's REAL published data, researched
 * from its Facebook profile and YouTube channel — see
 * ~/workspace/projects/arramedu/REAL-DATA-Aarem.md for sources.
 * Still placeholder (not published by the academy): email, course fees
 * (price = null, "to be announced"), live-class timetable
 * (starts_at = null), teacher qualifications/experience, testimonials
 * (none seeded — no real named reviews found). Structure: Class 8-12
 * (Secondary/SEE + Higher Secondary/+2, added 2026-12-13 at the
 * academy's direction) alongside Bachelor/Master degree programs
 * (BBA/BBM/BIM/BBS/MBA/MBS) with semesters. School subjects follow the
 * standard Nepal curriculum and are admin-editable; school courses
 * have no named teacher until the academy assigns one in admin.
 * Public controllers/views read only the database, never this class.
 */
class DemoData
{
    public static function settings(): array
    {
        return [
            'name' => 'Aarem Online Educational Academy',
            'tagline' => 'Learn Smart. Achieve More.',
            // Real published WhatsApp number (Facebook graphics + YouTube descriptions).
            'phone' => '+977 9843543297',
            'whatsapp' => '9779843543297',
            'email' => 'Email to be announced (placeholder)',
            'location' => 'Kathmandu, Nepal',
            'facebook' => 'https://www.facebook.com/Aarem99',
            'youtube' => 'https://www.youtube.com/@Aaremonline-Educationalacademy',
        ];
    }

    public static function levels(): array
    {
        // School & +2 levels first, then degree levels. `range` is
        // stored in academic_levels.range_label and shown on cards/nav.
        // School levels have no semesters (semesters = 0).
        return [
            ['slug' => 'secondary', 'name' => 'Secondary Level', 'range' => 'Class 8 · 9 · 10 (SEE)',
             'desc' => 'Online tuition, study material and SEE exam preparation for Class 8, 9 and 10 students.',
             'image' => 'images/levels/secondary.svg', 'icon' => '🎒', 'semesters' => 0],
            ['slug' => 'higher-secondary', 'name' => 'Higher Secondary (+2)', 'range' => 'Class 11 · 12 (+2)',
             'desc' => 'Online tuition, study material and board exam preparation for Class 11 and 12 (+2) students.',
             'image' => 'images/levels/higher-secondary.svg', 'icon' => '📖', 'semesters' => 0],
            ['slug' => 'bachelor', 'name' => 'Bachelor Level', 'range' => 'BBA · BBM · BIM · BBS',
             'desc' => 'Online tuition, study material and exam preparation for Bachelor level students.',
             'image' => 'images/levels/bachelor.svg', 'icon' => '🎓', 'semesters' => 8],
            ['slug' => 'master', 'name' => 'Master Level', 'range' => 'MBA · MBS',
             'desc' => 'Online tuition, study material and exam preparation for Master level students.',
             'image' => 'images/levels/master.svg', 'icon' => '🎓', 'semesters' => 4],
        ];
    }

    public static function programs(): array
    {
        // Class 8-12 (added 2026-12-13) + real degree programs named on
        // the academy's Facebook/YouTube channels.
        return [
            ['slug' => 'class-8', 'name' => 'Class 8', 'level' => 'secondary', 'icon' => '🎒',
             'desc' => 'Online tuition for Class 8: Mathematics, Science, English, Nepali, Social Studies and Computer Science, with study material and exam preparation.'],
            ['slug' => 'class-9', 'name' => 'Class 9', 'level' => 'secondary', 'icon' => '📐',
             'desc' => 'Online tuition for Class 9: Mathematics, Science, English, Nepali, Social Studies and Computer Science, building a strong base for SEE.'],
            ['slug' => 'class-10', 'name' => 'Class 10 (SEE)', 'level' => 'secondary', 'icon' => '🎯',
             'desc' => 'SEE online tuition for Class 10: live and recorded classes till board exam, study material and Old is Gold question solutions.'],
            ['slug' => 'class-11', 'name' => 'Class 11 (+2)', 'level' => 'higher-secondary', 'icon' => '🔬',
             'desc' => 'Online tuition for Class 11 (+2): Physics, Chemistry, Biology, Mathematics, Accountancy, Economics and more, with study material and exam preparation.'],
            ['slug' => 'class-12', 'name' => 'Class 12 (+2)', 'level' => 'higher-secondary', 'icon' => '🏆',
             'desc' => 'Online tuition for Class 12 (+2): live and recorded classes till board exam, study material and Old is Gold question solutions.'],
            ['slug' => 'bba', 'name' => 'BBA', 'level' => 'bachelor', 'icon' => '📊',
             'desc' => 'Online tuition for BBA students: Finance, Accounting, Management, study material and old question solutions till board exam.'],
            ['slug' => 'bbm', 'name' => 'BBM', 'level' => 'bachelor', 'icon' => '💼',
             'desc' => 'Online tuition for BBM students: Finance, Accounting, Management, study material and old question solutions till board exam.'],
            ['slug' => 'bim', 'name' => 'BIM', 'level' => 'bachelor', 'icon' => '💻',
             'desc' => 'Online tuition for BIM students: Finance, Accounting, Management, study material and old question solutions till board exam.'],
            ['slug' => 'bbs', 'name' => 'BBS', 'level' => 'bachelor', 'icon' => '🏢',
             'desc' => 'Online tuition for BBS students, including Corporate Finance, with concept-based teaching and numerical practice.'],
            ['slug' => 'mba', 'name' => 'MBA', 'level' => 'master', 'icon' => '🎓',
             'desc' => 'Online tuition support for MBA students: Finance, Accounting and Management guidance, study material and old question solutions.'],
            ['slug' => 'mbs', 'name' => 'MBS', 'level' => 'master', 'icon' => '📚',
             'desc' => 'Online tuition for MBS semesters 1–4: live and recorded classes, exam preparation, study material and old question solutions.'],
        ];
    }

    /**
     * Subjects; `programs` = programs they are taught for. School
     * subjects follow the standard Nepal curriculum (admin-editable);
     * university subjects are the academy's real published subjects.
     */
    public static function subjects(): array
    {
        $all = ['bba', 'bbm', 'bim', 'bbs', 'mba', 'mbs'];
        $school = ['class-8', 'class-9', 'class-10', 'class-11', 'class-12'];
        $secondary = ['class-8', 'class-9', 'class-10'];
        $plus2 = ['class-11', 'class-12'];

        return [
            ['name' => 'Mathematics', 'icon' => '📐', 'programs' => $school],
            ['name' => 'Science', 'icon' => '🔬', 'programs' => $secondary],
            ['name' => 'English', 'icon' => '🔤', 'programs' => $school],
            ['name' => 'Nepali', 'icon' => '🇳🇵', 'programs' => $school],
            ['name' => 'Social Studies', 'icon' => '🌏', 'programs' => $secondary],
            ['name' => 'Computer Science', 'icon' => '💻', 'programs' => $school],
            ['name' => 'Optional Mathematics', 'icon' => '∑', 'programs' => $secondary],
            ['name' => 'Physics', 'icon' => '⚛️', 'programs' => $plus2],
            ['name' => 'Chemistry', 'icon' => '🧪', 'programs' => $plus2],
            ['name' => 'Biology', 'icon' => '🧬', 'programs' => $plus2],
            ['name' => 'Accountancy', 'icon' => '🧾', 'programs' => $plus2],
            ['name' => 'Economics', 'icon' => '📈', 'programs' => $plus2],
            ['name' => 'Business Studies', 'icon' => '💼', 'programs' => $plus2],
            ['name' => 'Derivative Finance', 'icon' => '📉', 'programs' => ['bba']],
            ['name' => 'Production and Operation Management', 'icon' => '🏭', 'programs' => ['mbs']],
            ['name' => 'Management Accounting', 'icon' => '🧾', 'programs' => ['mbs']],
            ['name' => 'Corporate Finance', 'icon' => '🏢', 'programs' => ['bbs']],
            ['name' => 'Financial Management', 'icon' => '💰', 'programs' => $all],
            ['name' => 'Financial Accounting', 'icon' => '📒', 'programs' => $all],
            ['name' => 'Managerial Economics', 'icon' => '📈', 'programs' => ['mbs']],
            ['name' => 'Marketing Management', 'icon' => '📣', 'programs' => ['mbs']],
            ['name' => 'Statistical Methods', 'icon' => '📊', 'programs' => ['mbs']],
            ['name' => 'Managerial Communication', 'icon' => '🗣', 'programs' => ['mbs']],
            ['name' => 'Organization Behavior', 'icon' => '👥', 'programs' => ['mbs']],
            ['name' => 'Business Mathematics', 'icon' => '∑', 'programs' => ['bba', 'bbm', 'bbs', 'mbs']],
            ['name' => 'Statistics', 'icon' => '📊', 'programs' => $all],
        ];
    }

    public static function courses(): array
    {
        // Real courses/lecture series published on the academy's YouTube
        // channel and Facebook posts. Fees are not published anywhere, so
        // price stays null ("Price: to be announced"); enquire on WhatsApp.
        // level: secondary|higher-secondary|bachelor|master|null;
        // programs: program slugs; semester: number within the level,
        // null = all semesters / school class (no semesters).
        // teacher: null for school courses until the academy assigns
        // one in admin (Ram Khadka is the Bachelor/Master lecturer).
        $mk = fn ($slug, $title, $subtitle, $subject, $image, $desc, $level, $programs, $semester, $teacher = 'Ram Khadka', $featured = true) => [
            'slug' => $slug, 'title' => $title, 'subtitle' => $subtitle,
            'level' => $level, 'programs' => $programs, 'semester' => $semester,
            'subject' => $subject, 'type' => 'Both',
            'teacher' => $teacher, 'featured' => $featured,
            'lessons' => 'Lessons: to be announced',
            'duration' => 'Duration: to be announced',
            'price' => 'Price: to be announced',
            'image' => 'images/courses/' . $image . '.svg',
            'desc' => $desc,
            'demo' => false,
        ];

        return [
            $mk('derivative-finance-bba-8th-semester', 'Derivative Finance', 'BBA 8th Semester · Tribhuvan University', 'Derivative Finance', 'derivative-finance',
                'Complete Derivative Finance lecture series for BBA 8th Semester (TU) by Ram Khadka: structure of option markets, valuation of an option, binomial option pricing models, Black-Scholes model, hedge ratio and swap market — concept-based teaching with numerical problem-solving and exam-oriented preparation. Live online tuition till board exam, with study material and old question solutions.', 'bachelor', ['bba'], 8),
            $mk('production-and-operation-management-mbs-2nd-semester', 'Production and Operation Management', 'MBS 2nd Semester · Tribhuvan University', 'Production and Operation Management', 'operations-management',
                'Production and Operation Management for MBS 2nd Semester (TU), including Linear Programming Problem (LPP) graphical methods, taught by Ram Khadka with practical examples and examination-focused learning.', 'master', ['mbs'], 2),
            $mk('management-accounting-mbs-2nd-semester', 'Management Accounting', 'MBS 2nd Semester · Tribhuvan University', 'Management Accounting', 'management-accounting',
                'Management Accounting for MBS 2nd Semester (TU): cost classification and estimation, income measurement and reporting, with TU solution classes by Ram Khadka.', 'master', ['mbs'], 2),
            $mk('corporate-finance-bbs-4th-year', 'Corporate Finance', 'BBS 4th Year', 'Corporate Finance', 'corporate-finance',
                'Corporate Finance for BBS 4th year students, including interest rate concepts, with concept-based explanations and numerical practice by Ram Khadka.', 'bachelor', ['bbs'], null),
            $mk('mbs-1st-semester-online-tuition', 'MBS 1st Semester Online Tuition', 'MBS Semesters 1–4 · Admissions Open', 'Managerial Economics', 'mbs-tuition',
                'Online tuition for MBS 1st Semester: Managerial Communication, Organization Behavior, Statistical Methods, Managerial Economics and Marketing Management. Live classes, recorded classes and exam preparation, with support for semesters 1–4.', 'master', ['mbs'], 1),
            $mk('bba-bbm-bim-online-tuition', 'BBA / BBM / BIM Online Tuition', 'Bachelor Level · TU · PU · Pokhara University', 'Financial Management', 'bachelor-tuition',
                'Academic support for BBA, BBM and BIM students: study material, online tuition class till board exam, course book if you do not have one, and old question papers with solutions. Expert guidance, conceptual understanding and exam-oriented preparation.', 'bachelor', ['bba', 'bbm', 'bim'], null),
            $mk('mba-online-tuition', 'MBA Online Tuition', 'Master Level · Admissions Open', 'Financial Accounting', 'mba-tuition',
                'Online tuition support for MBA students: study material, online tuition class till board exam, course book support and old question solutions, with Finance, Accounting and Management guidance by Ram Khadka.', 'master', ['mba'], null),
            $mk('financial-management-and-accounting', 'Financial Management & Accounting', 'Bachelor and Master Level', 'Financial Management', 'finance-accounting',
                'Finance and Accounting lectures for Bachelor and Master level students — Financial Management, Corporate Finance, Financial Accounting, Business Mathematics and Statistics — taught conceptually with numerical solutions.', null, ['bba', 'bbm', 'bim', 'bbs', 'mba', 'mbs'], null),
            // Class 8-12 tuition (added 2026-12-13 at the academy's
            // direction). Fees unpublished = price null; teacher to be
            // announced/assigned in admin — not assigned to Ram Khadka.
            $mk('class-8-online-tuition', 'Class 8 Online Tuition', 'Secondary Level · Admissions Open', null, 'class-8-tuition',
                'Online tuition for Class 8 students: Mathematics, Science, English, Nepali, Social Studies and Computer Science. Live and recorded classes, study material, course book support and exam-oriented preparation.', 'secondary', ['class-8'], null, null, false),
            $mk('class-9-online-tuition', 'Class 9 Online Tuition', 'Secondary Level · Admissions Open', null, 'class-9-tuition',
                'Online tuition for Class 9 students: Mathematics, Science, English, Nepali, Social Studies and Computer Science. Live and recorded classes with study material, building a strong foundation for SEE.', 'secondary', ['class-9'], null, null, false),
            $mk('class-10-see-online-tuition', 'Class 10 (SEE) Online Tuition', 'SEE · Admissions Open', null, 'class-10-tuition',
                'SEE online tuition for Class 10 students: Mathematics, Science, English, Nepali, Social Studies and Computer Science. Live classes till board exam, recorded lectures, study material and "Old is Gold" question solutions with exam-oriented preparation.', 'secondary', ['class-10'], null, null, true),
            $mk('class-11-online-tuition', 'Class 11 (+2) Online Tuition', 'Higher Secondary (+2) · Admissions Open', null, 'class-11-tuition',
                'Online tuition for Class 11 (+2) students: Physics, Chemistry, Biology, Mathematics, Accountancy, Economics, English and Computer Science. Live and recorded classes, study material and exam-oriented preparation.', 'higher-secondary', ['class-11'], null, null, false),
            $mk('class-12-online-tuition', 'Class 12 (+2) Online Tuition', 'Higher Secondary (+2) · Admissions Open', null, 'class-12-tuition',
                'Online tuition for Class 12 (+2) students: Physics, Chemistry, Biology, Mathematics, Accountancy, Economics, English and Computer Science. Live classes till board exam, recorded lectures, study material and "Old is Gold" question solutions.', 'higher-secondary', ['class-12'], null, null, true),
        ];
    }

    public static function featuredClasses(): array
    {
        // Real current lecture series; no timetable is published, so the
        // schedule stays "to be announced" (starts_at null).
        return [
            ['title' => 'Derivative Finance — BBA 8th Semester', 'program' => 'bba', 'semester' => 8, 'subject' => 'Derivative Finance', 'type' => 'Live + Recorded', 'slug' => 'derivative-finance-bba-8th-semester', 'topic' => 'Value of an Option — binomial model numericals'],
            ['title' => 'Production & Operation Management — MBS 2nd Semester', 'program' => 'mbs', 'semester' => 2, 'subject' => 'Production and Operation Management', 'type' => 'Live + Recorded', 'slug' => 'production-and-operation-management-mbs-2nd-semester', 'topic' => 'Linear Programming Problem (LPP) — graphical method'],
            ['title' => 'Management Accounting — MBS 2nd Semester', 'program' => 'mbs', 'semester' => 2, 'subject' => 'Management Accounting', 'type' => 'Live + Recorded', 'slug' => 'management-accounting-mbs-2nd-semester', 'topic' => 'Income measurement and reporting'],
            ['title' => 'MBS 1st Semester Online Tuition', 'program' => 'mbs', 'semester' => 1, 'subject' => 'Managerial Economics', 'type' => 'Live', 'slug' => 'mbs-1st-semester-online-tuition', 'topic' => 'Admissions open — semesters 1–4 support'],
            ['title' => 'Class 10 (SEE) Online Tuition', 'program' => 'class-10', 'semester' => null, 'subject' => 'Mathematics', 'type' => 'Live + Recorded', 'slug' => 'class-10-see-online-tuition', 'topic' => 'Admissions open — SEE preparation, enquire on WhatsApp', 'teacher' => null],
        ];
    }

    public static function upcomingClasses(): array
    {
        // No invented dates/times or joining links — timetable unpublished.
        return [
            ['title' => 'BBA / BBM / BIM Online Tuition', 'program' => null, 'semester' => null, 'slug' => 'bba-bbm-bim-online-tuition', 'subject' => 'Financial Management', 'topic' => 'Admissions open — enquire on WhatsApp', 'schedule' => 'Schedule to be announced'],
            ['title' => 'MBA Online Tuition', 'program' => 'mba', 'semester' => null, 'slug' => 'mba-online-tuition', 'subject' => 'Financial Accounting', 'topic' => 'Admissions open — enquire on WhatsApp', 'schedule' => 'Schedule to be announced'],
            ['title' => 'Corporate Finance — BBS 4th Year', 'program' => 'bbs', 'semester' => null, 'slug' => 'corporate-finance-bbs-4th-year', 'subject' => 'Corporate Finance', 'topic' => 'Topic to be announced', 'schedule' => 'Schedule to be announced'],
            ['title' => 'Derivative Finance Live Class — BBA 8th Semester', 'program' => 'bba', 'semester' => 8, 'slug' => 'derivative-finance-bba-8th-semester', 'subject' => 'Derivative Finance', 'topic' => 'Chapter-wise live class — enquire on WhatsApp', 'schedule' => 'Schedule to be announced'],
            ['title' => 'Class 12 (+2) Online Tuition', 'program' => 'class-12', 'semester' => null, 'slug' => 'class-12-online-tuition', 'subject' => 'Physics', 'topic' => 'Admissions open — enquire on WhatsApp', 'schedule' => 'Schedule to be announced', 'teacher' => null],
            ['title' => 'Class 8, 9 & 11 Online Tuition', 'program' => null, 'semester' => null, 'slug' => 'class-8-online-tuition', 'subject' => 'Science', 'topic' => 'Admissions open — enquire on WhatsApp', 'schedule' => 'Schedule to be announced', 'teacher' => null],
        ];
    }

    public static function teachers(): array
    {
        // The one real, named lecturer on the academy's channels.
        // Formal qualifications/experience are not published, so they stay
        // null in the seeder ("To be announced") rather than invented.
        return [
            [
                'slug' => 'ram-khadka',
                'name' => 'Ram Khadka',
                'qualification' => null,
                'experience' => null,
                'subjects' => ['Derivative Finance', 'Financial Management', 'Corporate Finance', 'Management Accounting', 'Production and Operation Management', 'Financial Accounting', 'Statistics'],
                'levels' => 'Bachelor & Master Level · BBA · BBM · BIM · BBS · MBA · MBS',
                'philosophy' => 'Your Success is My Mission. Concept-based teaching, practical examples, numerical problem-solving and exam-oriented preparation.',
                'bio' => 'Mr. Ram Khadka is the Finance & Account Lecturer at Aarem Online Educational Academy, teaching online tuition classes for Bachelor and Master level students of Tribhuvan University, Purbanchal University and Pokhara University. He is the author of "Fundamentals of Financial Derivatives & Risk Management" (2025) and publishes lecture series on Derivative Finance, Production and Operation Management, Management Accounting and Corporate Finance on the academy YouTube channel.',
                'image' => 'images/teacher-placeholder.svg',
                'demo' => false,
            ],
        ];
    }

    public static function materials(): array
    {
        // The four real services from the academy's admission graphics.
        return [
            ['title' => 'Study Material', 'icon' => '🗒', 'label' => 'Class 8–12 (+2) · BBA · BBM · BIM · MBA · MBS',
             'desc' => 'Study material provided for enrolled online tuition students.'],
            ['title' => 'Old is Gold — Questions & Solutions', 'icon' => '🕘', 'label' => 'Past board questions',
             'desc' => 'Old question papers with solutions for exam-oriented preparation.'],
            ['title' => 'Course Books', 'icon' => '📚', 'label' => 'If you do not have the book',
             'desc' => 'Course book support for students who do not have the course book.'],
            ['title' => 'Recorded Lectures on YouTube', 'icon' => '▶️', 'label' => 'Free on our YouTube channel',
             'desc' => 'Free recorded lectures: Derivative Finance (BBA 8th), Production & Operation Management and Management Accounting (MBS), Corporate Finance (BBS) and more.',
             'external_url' => 'https://www.youtube.com/@Aaremonline-Educationalacademy'],
        ];
    }

    public static function testimonials(): array
    {
        // No real named student reviews were found on the academy's
        // channels, so none are seeded. The homepage shows its empty
        // state until approved feedback is added in admin.
        return [];
    }

    public static function articles(): array
    {
        // Real announcements based on the academy's published posts.
        return [
            ['slug' => 'admissions-open-bba-bbm-bim-mba', 'title' => 'Admissions Open: BBA, BBM, BIM and MBA Online Tuition',
             'category' => 'Admissions', 'date' => '2026-12-11',
             'image' => 'images/articles/admissions.svg',
             'desc' => 'Aarem Online Educational Academy is enrolling BBA, BBM, BIM and MBA students for online tuition till board exam, with study material, course book support and old question solutions.',
             'body' => "Aarem Online Educational Academy — Learn Smart. Achieve More.\n\nIf you are pursuing BBA, BBM, BIM or MBA and looking for reliable academic guidance, join Aarem today. We provide study material, online tuition class till board exam, course book if you do not have one, and \u201cOld is Gold\u201d question and solution support, with expert guidance, conceptual understanding and exam-oriented preparation for Tribhuvan University, Purbanchal University and Pokhara University students.\n\nOnline Lecturer: Ram Khadka. For admission and enquiries, WhatsApp 9843543297."],
            ['slug' => 'mbs-online-tuition-semesters-1-4', 'title' => 'MBS Online Tuition: Live and Recorded Classes for Semesters 1–4',
             'category' => 'MBS', 'date' => '2026-12-11',
             'image' => 'images/articles/mbs-tuition.svg',
             'desc' => 'MBS students can join live and recorded online classes with exam preparation support for semesters 1–4, including Production and Operation Management and Management Accounting.',
             'body' => "Aarem Online Educational Academy provides quality online education through conceptual teaching, practical examples and examination-focused learning.\n\nMBS online tuition covers semesters 1–4 with live classes, recorded classes and exam preparation. First-semester subjects include Managerial Communication, Organization Behavior, Statistical Methods, Managerial Economics and Marketing Management; current lecture series include Production and Operation Management and Management Accounting for MBS 2nd Semester (TU).\n\nLecturer: Mr. Ram Khadka. For online tuition and admission, WhatsApp 9843543297, and subscribe to our YouTube channel for free recorded lectures."],
            ['slug' => 'admissions-open-class-8-9-10-11-12', 'title' => 'Admissions Open: Class 8, 9, 10 (SEE), 11 & 12 (+2) Online Tuition',
             'category' => 'Admissions', 'date' => '2026-12-13',
             'image' => 'images/articles/admissions.svg',
             'desc' => 'Aarem Online Educational Academy is now enrolling Class 8, 9, 10 (SEE), 11 and 12 (+2) students for online tuition with live and recorded classes, study material and old question solutions.',
             'body' => "Aarem Online Educational Academy — Learn Smart. Achieve More.\n\nAdmissions are open for Class 8, Class 9, Class 10 (SEE), Class 11 (+2) and Class 12 (+2) online tuition. Students receive live online tuition classes till board exam, recorded lectures, study material, course book support and \u201cOld is Gold\u201d question and solution support, with concept-based teaching and exam-oriented preparation.\n\nFor admission and enquiries, WhatsApp 9843543297."],
        ];
    }

    public static function faqs(): array
    {
        return [
            ['q' => 'Which programs does Aarem Online Educational Academy support?',
             'a' => 'We provide online tuition for Class 8, 9 and 10 (SEE), Class 11 and 12 (+2), and Bachelor and Master level students — BBA, BBM, BIM, BBS, MBA and MBS — including students of Tribhuvan University, Purbanchal University and Pokhara University.'],
            ['q' => 'Do you offer SEE and +2 tuition?',
             'a' => 'Yes. Class 10 (SEE) and Class 11–12 (+2) online tuition is available with live and recorded classes till board exam, study material and "Old is Gold" question solutions. Class 8 and 9 tuition is also available.'],
            ['q' => 'Who teaches at Aarem?',
             'a' => 'Classes are taught by Mr. Ram Khadka, Finance & Account Lecturer and author of "Fundamentals of Financial Derivatives & Risk Management" (2025).'],
            ['q' => 'Are live and recorded classes available?',
             'a' => 'Yes. We run live online tuition classes till board exam, and recorded lectures are published on our YouTube channel (Aarem Online Educational Academy), including Derivative Finance, Production and Operation Management, Management Accounting and Corporate Finance series.'],
            ['q' => 'What study support is included?',
             'a' => 'Enrolled students receive study material, course book support if they do not have the book, and "Old is Gold" past question papers with solutions, with exam-oriented preparation.'],
            ['q' => 'How can I enrol or ask about fees?',
             'a' => 'Message us on WhatsApp at 9843543297 or send an enquiry through this website. Fees and class schedules are confirmed directly with you on WhatsApp.'],
            ['q' => 'How can I contact the academy?',
             'a' => 'WhatsApp: 9843543297. You can also follow us on Facebook (facebook.com/Aarem99) and YouTube (@Aaremonline-Educationalacademy).'],
        ];
    }

    public static function why(): array
    {
        return [
            ['icon' => '🧑‍🏫', 'title' => 'Expert Lecturer', 'desc' => 'Learn Finance, Accounting and Management from lecturer Ram Khadka — "Your Success is My Mission."'],
            ['icon' => '🧭', 'title' => 'Concept-Based Teaching', 'desc' => 'Clear concepts, practical examples and numerical problem-solving, not rote learning.'],
            ['icon' => '🔴', 'title' => 'Live Classes Till Board Exam', 'desc' => 'Online tuition classes continue until your board examination.'],
            ['icon' => '▶️', 'title' => 'Recorded Lectures', 'desc' => 'Free recorded lecture series on our YouTube channel to revise anytime.'],
            ['icon' => '📚', 'title' => 'Study Material & Old Questions', 'desc' => 'Study material, course book support and "Old is Gold" questions with solutions.'],
            ['icon' => '🎓', 'title' => 'Class 8 to Master', 'desc' => 'Class 8–12 (SEE & +2) plus BBA, BBM, BIM, BBS, MBA and MBS students of TU, PU and Pokhara University.'],
        ];
    }

    public static function find(array $items, string $slug): ?array
    {
        foreach ($items as $item) {
            if (($item['slug'] ?? null) === $slug) {
                return $item;
            }
        }
        return null;
    }
}
