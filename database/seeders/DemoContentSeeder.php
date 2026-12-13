<?php

namespace Database\Seeders;

use App\Models\AcademicLevel;
use App\Models\Article;
use App\Models\Course;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\LiveClass;
use App\Models\Program;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Testimonial;
use App\Support\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Loads seed content into the database.
 * Batch 0 (2026-12-13): identity, contact, teacher, courses, live
 * classes, materials, articles, FAQs and settings are the academy's
 * REAL published data (see REAL-DATA-Aarem.md). Fees, timetable, email
 * and teacher qualifications remain unpublished placeholders; no
 * testimonials are seeded.
 * Structure: Class 8-12 (Secondary/SEE + Higher Secondary/+2, added
 * 2026-12-13) alongside Bachelor/Master degree programs and
 * semesters. Re-running on an existing database removes pre-pivot
 * Class 1-7 rows, old +2 stream rows and Batch 1 demo rows, but
 * keeps the Class 8-12 structure.
 * Idempotent: safe to re-run (updateOrCreate on slug/key, sync pivots).
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->removeSchoolStructure();

        // Levels (Secondary, Higher Secondary, Bachelor, Master);
        // semesters only for degree levels (school levels have none)
        $levels = [];
        $semesters = []; // "bachelor-8" => Semester
        foreach (DemoData::levels() as $i => $level) {
            $levels[$level['slug']] = AcademicLevel::updateOrCreate(
                ['slug' => $level['slug']],
                [
                    'name' => $level['name'],
                    'range_label' => $level['range'],
                    'description' => $level['desc'],
                    'image' => $level['image'],
                    'icon' => $level['icon'],
                    'sort_order' => $i + 1,
                    'status' => 'published',
                ]
            );

            for ($n = 1; $n <= $level['semesters']; $n++) {
                $semesters[$level['slug'].'-'.$n] = Semester::updateOrCreate(
                    ['slug' => $level['slug'].'-semester-'.$n],
                    [
                        'academic_level_id' => $levels[$level['slug']]->id,
                        'name' => Semester::ordinalName($n),
                        'semester_number' => $n,
                        'sort_order' => ($i * 10) + $n,
                        'status' => 'published',
                    ]
                );
            }
        }

        // Programs (Class 8-12, BBA/BBM/BIM/BBS, MBA/MBS)
        $programs = [];
        foreach (DemoData::programs() as $i => $program) {
            $programs[$program['slug']] = Program::updateOrCreate(
                ['slug' => $program['slug']],
                [
                    'academic_level_id' => $levels[$program['level']]->id,
                    'name' => $program['name'],
                    'description' => $program['desc'],
                    'icon' => $program['icon'],
                    'sort_order' => $i + 1,
                    'status' => 'published',
                ]
            );
        }

        // School + university subjects + program pivots
        $subjects = [];
        foreach (DemoData::subjects() as $i => $subject) {
            $model = Subject::updateOrCreate(
                ['slug' => Str::slug($subject['name'])],
                [
                    'name' => $subject['name'],
                    'icon' => $subject['icon'],
                    'sort_order' => $i + 1,
                    'status' => 'published',
                ]
            );
            $subjects[$subject['name']] = $model;

            $programIds = collect($subject['programs'])
                ->map(fn ($slug) => $programs[$slug]->id ?? null)
                ->filter()->all();
            $model->programs()->sync($programIds);
        }

        // Teachers (real: Ram Khadka)
        $teachers = [];
        foreach (DemoData::teachers() as $i => $teacher) {
            $teachers[] = Teacher::updateOrCreate(
                ['slug' => $teacher['slug']],
                [
                    'name' => $teacher['name'],
                    'photo' => $teacher['image'],
                    'qualification' => $teacher['qualification'] ?? null,
                    'experience' => $teacher['experience'] ?? null,
                    'subjects_text' => implode(', ', $teacher['subjects']),
                    'levels_text' => $teacher['levels'],
                    'philosophy' => $teacher['philosophy'],
                    'bio' => $teacher['bio'],
                    'featured' => true,
                    'sort_order' => $i + 1,
                    'status' => 'published',
                ]
            );
        }

        // Courses (real offerings; fees unpublished = price null).
        // Semester null = all semesters / not semester-specific.
        $courses = [];
        foreach (DemoData::courses() as $i => $course) {
            $semester = ($course['level'] && $course['semester'])
                ? $semesters[$course['level'].'-'.$course['semester']] ?? null
                : null;

            $model = Course::updateOrCreate(
                ['slug' => $course['slug']],
                [
                    'academic_level_id' => $course['level'] ? $levels[$course['level']]->id : null,
                    'semester_id' => $semester?->id,
                    'subject_id' => $course['subject'] ? ($subjects[$course['subject']]->id ?? null) : null,
                    'title' => $course['title'],
                    'subtitle' => $course['subtitle'] ?? null,
                    'description' => $course['desc'],
                    'type' => strtolower($course['type']),
                    'price' => null,
                    'discount_price' => null,
                    'thumbnail' => $course['image'],
                    'lessons_count' => null,
                    'duration_text' => null,
                    'featured' => $course['featured'] ?? true,
                    'sort_order' => $i + 1,
                    'status' => 'published',
                ]
            );
            $courses[$course['slug']] = $model;

            $programIds = collect($course['programs'])
                ->map(fn ($slug) => $programs[$slug]->id ?? null)
                ->filter()->all();
            $model->programs()->sync($programIds);

            // Degree courses are taught by Ram Khadka. School courses
            // stay teacher-less ("Teacher to be announced") until the
            // academy assigns a teacher in admin.
            if (! empty($course['teacher']) && $teachers) {
                $model->teachers()->syncWithoutDetaching([$teachers[0]->id]);
            } elseif (empty($course['teacher'])) {
                $model->teachers()->sync([]);
            }

            // No invented syllabus: chapters/lessons are added in admin
            // (recorded lectures live on the academy YouTube channel).
        }

        // Featured live classes (schedule to be announced = starts_at null)
        foreach (DemoData::featuredClasses() as $i => $item) {
            LiveClass::updateOrCreate(
                ['title' => $item['title'], 'featured' => true],
                [
                    'course_id' => $courses[$item['slug']]->id ?? null,
                    'teacher_id' => array_key_exists('teacher', $item) && $item['teacher'] === null ? null : ($teachers[0]->id ?? null),
                    'program_id' => $item['program'] ? $programs[$item['program']]->id : null,
                    'semester_id' => $this->semesterFor($semesters, $programs, $item),
                    'subject_id' => $subjects[$item['subject']]->id ?? null,
                    'topic' => $item['topic'] ?? 'Topic to be announced',
                    'starts_at' => null,
                    'duration_minutes' => null,
                    'meeting_link' => null,
                    'status' => 'scheduled',
                    'sort_order' => $i + 1,
                ]
            );
        }

        // Upcoming live classes (no invented dates/times/links)
        foreach (DemoData::upcomingClasses() as $i => $item) {
            LiveClass::updateOrCreate(
                ['title' => $item['title'], 'featured' => false],
                [
                    'course_id' => $courses[$item['slug']]->id ?? null,
                    'teacher_id' => array_key_exists('teacher', $item) && $item['teacher'] === null ? null : ($teachers[0]->id ?? null),
                    'program_id' => $item['program'] ? $programs[$item['program']]->id : null,
                    'semester_id' => $this->semesterFor($semesters, $programs, $item),
                    'subject_id' => $subjects[$item['subject']]->id ?? null,
                    'topic' => $item['topic'],
                    'starts_at' => null,
                    'duration_minutes' => null,
                    'meeting_link' => null,
                    'status' => 'scheduled',
                    'sort_order' => $i + 1,
                ]
            );
        }

        // Study materials (the four real services from admission graphics)
        $categories = ['notes', 'previous-year', 'other', 'other'];
        foreach (DemoData::materials() as $i => $material) {
            StudyMaterial::updateOrCreate(
                ['slug' => Str::slug($material['title'])],
                [
                    'title' => $material['title'],
                    'category' => $categories[$i] ?? 'other',
                    'label' => $material['label'],
                    'description' => $material['desc'],
                    'file_path' => null,
                    'external_url' => $material['external_url'] ?? null,
                    'is_free' => true,
                    'featured' => true,
                    'sort_order' => $i + 1,
                    'status' => 'published',
                ]
            );
        }

        // Articles (real announcements from published posts)
        foreach (DemoData::articles() as $article) {
            Article::updateOrCreate(
                ['slug' => $article['slug']],
                [
                    'title' => $article['title'],
                    'category' => $article['category'],
                    'author_name' => 'Ram Khadka',
                    'excerpt' => $article['desc'],
                    'body' => $article['body'],
                    'image' => $article['image'],
                    'published_at' => $article['date'] ?? null,
                    'featured' => true,
                    'status' => 'published',
                ]
            );
        }

        // Testimonials: none seeded (no real named reviews found)
        foreach (DemoData::testimonials() as $i => $t) {
            Testimonial::updateOrCreate(
                ['name' => $t['name'], 'program_label' => $t['class'], 'sort_order' => $i + 1],
                [
                    'quote' => $t['text'],
                    'rating' => null,
                    'featured' => true,
                    'status' => 'approved',
                ]
            );
        }

        // FAQs
        foreach (DemoData::faqs() as $i => $faq) {
            Faq::updateOrCreate(
                ['question' => $faq['q']],
                [
                    'answer' => $faq['a'],
                    'category' => 'General',
                    'sort_order' => $i + 1,
                    'status' => 'published',
                ]
            );
        }

        // Site settings (real identity/contact/socials/stats; email placeholder)
        $settings = DemoData::settings();
        $rows = [
            ['site_name', $settings['name'], 'general', 'Site name'],
            ['tagline', $settings['tagline'], 'general', 'Tagline'],
            ['contact_phone', $settings['phone'], 'contact', 'Phone'],
            ['contact_whatsapp', $settings['whatsapp'], 'contact', 'WhatsApp number'],
            ['contact_email', $settings['email'], 'contact', 'Email'],
            ['contact_location', $settings['location'], 'contact', 'Location'],
            ['social_facebook', $settings['facebook'], 'social', 'Facebook URL'],
            ['social_instagram', '', 'social', 'Instagram URL'],
            ['social_youtube', $settings['youtube'], 'social', 'YouTube URL'],
            ['social_tiktok', '', 'social', 'TikTok URL'],
            // Real, accurately-labelled stats (checked 2026-12-13):
            // Facebook followers, programs named in academy posts/videos
            // (Class 8-12 + BBA/BBM/BIM/BBS/MBA/MBS = 11), universities
            // named, views on the
            // most-viewed lecture.
            ['stats_facebook_followers', '6,387', 'stats', 'Facebook Followers (stat)'],
            ['stats_programs', '11', 'stats', 'Programs Supported — Class 8–12, BBA/BBM/BIM/BBS/MBA/MBS (stat)'],
            ['stats_universities', '3', 'stats', 'Universities Covered — TU/PU/Pokhara (stat)'],
            ['stats_top_lecture_views', '15K+', 'stats', 'Views on Top YouTube Lecture (stat)'],
            // Batch 5 payments: toggles on, manual details intentionally
            // blank placeholders — the academy adds real bank/wallet
            // details in Admin > Site Settings before manual checkout
            // becomes available. Gateway secrets are env-only.
            ['payment_esewa_enabled', '1', 'payments', 'Enable eSewa checkout'],
            ['payment_khalti_enabled', '1', 'payments', 'Enable Khalti checkout'],
            ['payment_manual_enabled', '1', 'payments', 'Enable manual payments'],
            ['manual_bank_name', '', 'payments', 'Manual payment — bank name'],
            ['manual_account_name', '', 'payments', 'Manual payment — account holder name'],
            ['manual_account_number', '', 'payments', 'Manual payment — account number'],
            ['manual_esewa_id', '', 'payments', 'Manual payment — eSewa wallet ID'],
            ['manual_khalti_id', '', 'payments', 'Manual payment — Khalti wallet ID'],
            ['manual_payment_instructions', '', 'payments', 'Manual payment — instructions'],
        ];
        foreach ($rows as [$key, $value, $group, $label]) {
            if ($group === 'payments') {
                // Never wipe bank/wallet details the academy entered.
                Setting::firstOrCreate(['key' => $key], ['value' => $value, 'group' => $group, 'label' => $label]);
            } else {
                Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group, 'label' => $label]);
            }
        }
        // Retire the old placeholder stat keys.
        Setting::whereIn('key', ['stats_teachers', 'stats_courses', 'stats_resources', 'stats_students'])->delete();

        // Remove Batch 1 demo rows so re-seeding an existing database
        // replaces demonstration content with the real content above.
        Teacher::whereIn('slug', ['teacher-1', 'teacher-2', 'teacher-3', 'teacher-4'])->delete();
        Course::whereIn('slug', [
            'class-5-mathematics', 'class-8-science', 'class-10-see-mathematics',
            'class-10-science', 'class-11-physics', 'class-11-accountancy',
            'class-12-chemistry', 'class-12-business-studies',
        ])->delete();
        Article::whereIn('slug', [
            'how-to-prepare-for-see', 'effective-study-habits', 'score-better-class-11-12',
        ])->delete();
        Testimonial::where('name', 'like', '%(demo)%')->delete();
        LiveClass::whereIn('title', [
            'Class 5 Mathematics', 'Class 8 Science', 'Class 10 SEE Mathematics',
            'Class 11 Physics', 'Class 6 English', 'Class 9 Science', 'Class 12 Chemistry',
        ])->delete();
        StudyMaterial::whereIn('slug', [
            'chapter-wise-notes', 'model-questions', 'previous-year-questions',
            'syllabus-and-worksheets',
        ])->delete();
        Faq::where('question', 'like', '%ArramEdu%')->delete();

        // Sample enquiries so the inbox is demonstrable (clearly marked demo).
        Enquiry::updateOrCreate(
            ['email' => 'demo.parent@example.com', 'subject' => '[Demo] Course enquiry'],
            [
                'name' => 'Demo Student',
                'phone' => '98XXXXXXXX',
                'type' => 'course',
                'course_id' => $courses['derivative-finance-bba-8th-semester']->id ?? null,
                'program_label' => 'BBA',
                'semester_label' => '8th Semester',
                'message' => 'Demonstration enquiry seeded for the admin inbox. Delete me.',
                'source' => 'seed',
                'status' => 'new',
            ]
        );
        Enquiry::updateOrCreate(
            ['email' => 'demo.student@example.com', 'subject' => '[Demo] Notify me'],
            [
                'name' => 'Demo Student',
                'phone' => '98XXXXXXXX',
                'type' => 'notify',
                'program_label' => 'MBS',
                'semester_label' => '2nd Semester',
                'message' => 'Demonstration notify-me enquiry seeded for the admin inbox. Delete me.',
                'source' => 'seed',
                'status' => 'read',
                'read_at' => now(),
            ]
        );
    }

    /** Semester id for a live-class seed item, via its program's level. */
    private function semesterFor(array $semesters, array $programs, array $item): ?int
    {
        if (empty($item['program']) || empty($item['semester'])) {
            return null;
        }

        $levelSlug = DemoData::find(DemoData::programs(), $item['program'])['level'] ?? null;

        return $levelSlug ? ($semesters[$levelSlug.'-'.$item['semester']]->id ?? null) : null;
    }

    /**
     * Cleanup of pre-pivot rows when re-seeding an existing database:
     * Class 1-7 levels and old +2 stream programs/subjects. The
     * Class 8-12 structure (secondary / higher-secondary levels,
     * class-8..class-12 programs, school subjects) is current and
     * must NOT be removed. No-op on a fresh database.
     */
    private function removeSchoolStructure(): void
    {
        AcademicLevel::whereIn('slug', [
            'primary', 'lower-secondary',
        ])->delete();

        Program::whereIn('slug', [
            'science', 'management', 'humanities', 'education',
        ])->delete();

        Subject::whereIn('slug', [
            'humanities', 'education',
        ])->delete();

        // Any leftover pre-pivot semester rows (old "Class N" records).
        Semester::where('slug', 'like', 'class-%')->delete();
    }
}
