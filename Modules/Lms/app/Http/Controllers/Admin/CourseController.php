<?php

namespace Modules\Lms\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonProgress;
use Modules\Lms\Models\Module;
use Modules\Lms\Models\ModuleAttendance;
use Modules\Lms\Models\Participant;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Models\QuizAttempt;

class CourseController extends Controller
{
    /**
     * Display Card Grid Dashboard for LMS Admin.
     */
    public function index(Request $request): Response
    {
        $query = Course::query()
            ->withCount([
                'modules',
                'lessons',
                'enrollments',
                'enrollments as completed_enrollments_count' => function ($q) {
                    $q->where('status', 'completed');
                },
            ]);

        // Search filter
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('batch_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Status filter: default to 'published' (Kelas Aktif) so only active courses show initially
        $status = $request->input('status', 'published');
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        // Category filter
        if ($category = $request->input('category')) {
            if ($category !== 'all') {
                $query->where('category', $category);
            }
        }

        $courses = $query->orderByDesc('id')->paginate(12)->withQueryString();

        $user = $request->user();
        $courses->getCollection()->transform(function ($course) use ($user) {
            $course->can_manage = $course->canManage($user);
            return $course;
        });

        // Calculate overarching statistics (scoped to existing/non-deleted courses)
        // Strict status-based counts: a course only enters 'completed_courses' when explicitly changed to 'archived' (Selesai)
        $totalCourses = Course::count();
        $activeCourses = Course::where('status', 'published')->count();
        $draftCourses = Course::where('status', 'draft')->count();
        $archivedCourses = Course::where('status', 'archived')->count();
        $completedCourses = $archivedCourses;
        $ongoingCourses = $activeCourses;

        // Count live attendance open (including module-level attendance windows)
        $liveZoomOpen = Course::with('modules')->get()->filter(fn ($c) => $c->is_attendance_open_now)->count();

        // Curriculum totals across existing courses
        $totalModules = Module::whereHas('course')->count();
        $totalLessons = Lesson::whereHas('course')->count();
        $totalQuizzes = Quiz::whereHas('course')->where('is_active', true)->count();

        // Participant & Enrollment breakdowns
        $activeEnrollmentsQuery = Enrollment::whereHas('course');
        $totalActiveEnrollments = (clone $activeEnrollmentsQuery)->count();

        $totalParticipants = Participant::whereHas('enrollments', fn ($q) => $q->whereHas('course'))->count();
        $singleCourseParticipants = Participant::whereHas('enrollments', fn ($q) => $q->whereHas('course'), '=', 1)->count();
        $multiCourseParticipants = Participant::whereHas('enrollments', fn ($q) => $q->whereHas('course'), '>', 1)->count();
        $certifiedParticipants = Participant::whereHas('enrollments', function ($q) {
            $q->whereHas('course')->where(function ($sub) {
                $sub->where('status', 'completed')->orWhereNotNull('certificate_number');
            });
        })->count();

        $genderMale = Participant::whereHas('enrollments', fn ($q) => $q->whereHas('course'))->where('gender', 'L')->count();
        $genderFemale = Participant::whereHas('enrollments', fn ($q) => $q->whereHas('course'))->where('gender', 'P')->count();

        $completedEnrollments = (clone $activeEnrollmentsQuery)->where('status', 'completed')->count();
        $inProgressEnrollments = (clone $activeEnrollmentsQuery)->where('status', 'in_progress')->count();
        $notStartedEnrollments = (clone $activeEnrollmentsQuery)->where('status', 'enrolled')->where('progress_percentage', '<=', 0)->count();

        $totalCertified = (clone $activeEnrollmentsQuery)
            ->where(function ($q) {
                $q->where('status', 'completed')->orWhereNotNull('certificate_number');
            })
            ->count();

        $totalDeclarations = (clone $activeEnrollmentsQuery)
            ->where(function ($q) {
                $q->whereNotNull('declaration_letter_path')->orWhereNotNull('declaration_signed_at');
            })
            ->count();

        $liveZoomCount = (clone $activeEnrollmentsQuery)
            ->where(function ($q) {
                $q->where('attendance_path', 'live_zoom')
                    ->orWhereHas('moduleAttendances', fn ($ma) => $ma->where('attendance_path', 'live_zoom'));
            })
            ->count();

        $selfStudyCount = (clone $activeEnrollmentsQuery)
            ->where(function ($q) {
                $q->where('status', 'completed')
                    ->orWhereNotNull('certificate_number')
                    ->orWhere('progress_percentage', '>', 0)
                    ->orWhere('attendance_path', 'self_study')
                    ->orWhereHas('lessonProgress', fn ($lp) => $lp->where('is_completed', true))
                    ->orWhereHas('quizAttempts')
                    ->orWhereHas('moduleAttendances', fn ($ma) => $ma->where('attendance_path', 'self_study'));
            })
            ->count();

        $unattendedCount = (clone $activeEnrollmentsQuery)
            ->where('status', '!=', 'completed')
            ->whereNull('certificate_number')
            ->where(function ($q) {
                $q->whereNull('attendance_path')->orWhere('attendance_path', 'none');
            })
            ->where('progress_percentage', '<=', 0)
            ->whereDoesntHave('moduleAttendances')
            ->count();

        $avgProgress = $totalActiveEnrollments > 0
            ? round((float) (clone $activeEnrollmentsQuery)->avg('progress_percentage'), 1)
            : 0;

        $completionPercentage = $totalActiveEnrollments > 0
            ? round(($totalCertified / $totalActiveEnrollments) * 100, 1)
            : 0;

        $liveZoomPercentage = $totalActiveEnrollments > 0
            ? round(($liveZoomCount / $totalActiveEnrollments) * 100, 1)
            : 0;

        $selfStudyPercentage = $totalActiveEnrollments > 0
            ? round(($selfStudyCount / $totalActiveEnrollments) * 100, 1)
            : 0;

        $multiCoursePercentage = $totalParticipants > 0
            ? round(($multiCourseParticipants / $totalParticipants) * 100, 1)
            : 0;

        $orphanParticipantsCount = Participant::whereDoesntHave('enrollments', fn ($q) => $q->whereHas('course'))->count();
        $orphanEnrollmentsCount = Enrollment::whereDoesntHave('course')->count();
        $trashedCoursesCount = Course::onlyTrashed()->count();
        $rawParticipantsCount = Participant::count();

        $stats = [
            // Courses & Curriculum
            'total_courses' => $totalCourses,
            'active_courses' => $activeCourses,
            'ongoing_courses' => $ongoingCourses,
            'completed_courses' => $completedCourses,
            'archived_courses' => $archivedCourses,
            'draft_courses' => $draftCourses,
            'live_zoom_open' => $liveZoomOpen,
            'total_modules' => $totalModules,
            'total_lessons' => $totalLessons,
            'total_quizzes' => $totalQuizzes,

            // Participants
            'total_participants' => $totalParticipants,
            'raw_participants' => $rawParticipantsCount,
            'single_course_participants' => $singleCourseParticipants,
            'multi_course_participants' => $multiCourseParticipants,
            'multi_course_percentage' => $multiCoursePercentage,
            'certified_participants' => $certifiedParticipants,
            'gender_male' => $genderMale,
            'gender_female' => $genderFemale,

            // Learning, Attendance & Certification
            'total_enrollments' => $totalActiveEnrollments,
            'completed_enrollments' => $completedEnrollments,
            'in_progress_enrollments' => $inProgressEnrollments,
            'not_started_enrollments' => $notStartedEnrollments,
            'total_certified' => $totalCertified,
            'completion_percentage' => $completionPercentage,
            'total_declarations' => $totalDeclarations,
            'live_zoom_count' => $liveZoomCount,
            'live_zoom_percentage' => $liveZoomPercentage,
            'self_study_count' => $selfStudyCount,
            'self_study_percentage' => $selfStudyPercentage,
            'unattended_count' => $unattendedCount,
            'avg_progress' => $avgProgress,

            // Database sync health
            'orphan_participants_count' => $orphanParticipantsCount,
            'orphan_enrollments_count' => $orphanEnrollmentsCount,
            'trashed_courses_count' => $trashedCoursesCount,
            'orphan_count' => $orphanParticipantsCount + $orphanEnrollmentsCount + $trashedCoursesCount,
        ];

        // Available categories list
        $categories = Course::select('category')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category');

        return Inertia::render('Lms::Admin/Index', [
            'courses' => $courses,
            'stats' => $stats,
            'categories' => $categories,
            'filters' => [
                'search' => $request->input('search', ''),
                'status' => $status,
                'category' => $request->input('category', 'all'),
            ],
            'authUser' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'roles' => $user->roles,
                'is_instructor' => $user->hasRole(['admin_lms_instructor', 'instructor']) && ! $user->hasRole(['super_admin', 'admin', 'admin_lms']),
            ],
        ]);
    }

    /**
     * Store a newly created course (+ Buat Kelas Baru).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'batch_name' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'instructor_name' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'zoom_date' => 'nullable|date',
            'zoom_start_time' => 'nullable|string|max:10',
            'zoom_end_time' => 'nullable|string|max:10',
            'zoom_link' => 'nullable|url|max:500',
            'zoom_meeting_id' => 'nullable|string|max:100',
            'zoom_passcode' => 'nullable|string|max:100',
            'status' => 'required|in:draft,published,archived',
            'cover_image' => 'nullable|image|max:10240',
        ]);

        $zoomDate = $validated['zoom_date'] ?? $validated['start_date'] ?? null;
        if (! empty($zoomDate) && ! empty($validated['zoom_start_time'])) {
            try {
                $validated['zoom_start_at'] = Carbon::parse($zoomDate . ' ' . $validated['zoom_start_time']);
            } catch (\Exception $e) {
            }
        }
        if (! empty($zoomDate) && ! empty($validated['zoom_end_time'])) {
            try {
                $validated['zoom_end_at'] = Carbon::parse($zoomDate . ' ' . $validated['zoom_end_time']);
            } catch (\Exception $e) {
            }
        }
        unset($validated['zoom_date'], $validated['zoom_start_time'], $validated['zoom_end_time']);

        $validated['user_id'] = $request->user()->id;
        if (empty($validated['instructor_name'])) {
            $validated['instructor_name'] = $request->user()->name;
        }

        $baseSlug = Str::slug($validated['title']);
        $slug = $baseSlug;
        $counter = 1;
        while (Course::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }
        $validated['slug'] = $slug;

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('lms/covers', 'public');
            $validated['cover_image'] = $path;
        }

        $course = Course::create($validated);

        return redirect()->route('admin.lms.workspace', $course->id)
            ->with('success', "Kelas '{$course->title}' berhasil dibuat. Silakan kelola materi dan peserta!");
    }

    /**
     * 1-Click Duplicate Course (📋 Duplikasi Kelas).
     */
    public function duplicate(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'batch_name' => 'nullable|string|max:100',
            'instructor_name' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $validated['user_id'] = $request->user()->id;
        if (empty($validated['instructor_name'])) {
            $validated['instructor_name'] = $request->user()->name;
        }

        $newCourse = $course->duplicate($validated);

        return redirect()->route('admin.lms.workspace', $newCourse->id)
            ->with('success', "Kelas '{$newCourse->title}' berhasil diduplikasi beserta seluruh materi!");
    }

    /**
     * 1 Jendela Workspace Manajemen Kelas.
     */
    public function workspace(Request $request, Course $course): Response
    {
        if (! $course->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola kelas ini karena Anda bukan instruktur yang ditugaskan.');
        }
        $course->load([
            'modules' => function ($q) {
                $q->with([
                    'lessons' => function ($l) {
                        $l->orderBy('order_index');
                    },
                    'quiz.questions',
                    'quizzes.questions',
                    'attendances',
                ])->orderBy('day_number')->orderBy('order_index');
            },
            'enrollments' => function ($q) {
                $q->with(['participant', 'moduleAttendances'])
                    ->withCount([
                        'lessonProgress as completed_lessons_count' => function ($lp) {
                            $lp->where('is_completed', true);
                        },
                        'moduleAttendances as attended_days_count',
                    ])
                    ->orderByDesc('id');
            },
        ]);

        $totalLessons = $course->lessons()->count();

        $metrics = [
            'total_modules' => $course->modules->count(),
            'total_lessons' => $totalLessons,
            'total_students' => $course->enrollments->count(),
            'completed_students' => $course->enrollments->where('status', 'completed')->count(),
            'live_zoom_attendees' => $course->enrollments->where('attendance_path', 'live_zoom')->count(),
            'self_study_attendees' => $course->enrollments->where('attendance_path', 'self_study')->count(),
        ];

        return Inertia::render('Lms::Admin/Workspace', [
            'course' => $course,
            'metrics' => $metrics,
        ]);
    }

    /**
     * Update course settings.
     */
    public function update(Request $request, Course $course): RedirectResponse
    {
        if (! $course->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola kelas ini.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'batch_name' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'instructor_name' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'zoom_date' => 'nullable|date',
            'zoom_start_time' => 'nullable|string|max:10',
            'zoom_end_time' => 'nullable|string|max:10',
            'zoom_link' => 'nullable|url|max:500',
            'zoom_meeting_id' => 'nullable|string|max:100',
            'zoom_passcode' => 'nullable|string|max:100',
            'status' => 'required|in:draft,published,archived',
            'cover_image' => 'nullable|image|max:10240',
            'certificate_number_format' => 'nullable|string|max:100',
        ]);

        $zoomDate = $validated['zoom_date'] ?? $validated['start_date'] ?? ($course->start_date ? $course->start_date->format('Y-m-d') : null);
        if (! empty($zoomDate) && ! empty($validated['zoom_start_time'])) {
            try {
                $validated['zoom_start_at'] = Carbon::parse($zoomDate . ' ' . $validated['zoom_start_time']);
            } catch (\Exception $e) {
            }
        }
        if (! empty($zoomDate) && ! empty($validated['zoom_end_time'])) {
            try {
                $validated['zoom_end_at'] = Carbon::parse($zoomDate . ' ' . $validated['zoom_end_time']);
            } catch (\Exception $e) {
            }
        }
        unset($validated['zoom_date'], $validated['zoom_start_time'], $validated['zoom_end_time']);

        if ($request->hasFile('cover_image')) {
            if ($course->cover_image) {
                Storage::disk('public')->delete($course->cover_image);
            }
            $validated['cover_image'] = $request->file('cover_image')->store('lms/covers', 'public');
        } else {
            unset($validated['cover_image']);
        }

        $course->update($validated);

        return back()->with('success', 'Data kelas berhasil diperbarui!');
    }

    /**
     * Update course status (draft, published, archived).
     */
    public function updateStatus(Request $request, Course $course): RedirectResponse
    {
        if (! $course->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola kelas ini.');
        }

        $validated = $request->validate([
            'status' => 'required|in:draft,published,archived',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $updateData = ['status' => $validated['status']];
        if (array_key_exists('start_date', $validated)) {
            $updateData['start_date'] = $validated['start_date'];
        }
        if (array_key_exists('end_date', $validated)) {
            $updateData['end_date'] = $validated['end_date'];
        }

        $course->update($updateData);

        $msg = match ($validated['status']) {
            'published' => "Pelatihan '{$course->title}' resmi DIMULAI dan TAYANG! Peserta kini dapat mengakses ruang kelas.",
            'draft' => "Status pelatihan '{$course->title}' dikembalikan menjadi DRAFT.",
            'archived' => "Pelatihan '{$course->title}' telah diarsipkan.",
        };

        return back()->with('success', $msg);
    }

    /**
     * Update course schedule dates (start_date, end_date).
     */
    public function updateDates(Request $request, Course $course): RedirectResponse
    {
        if (! $course->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola kelas ini.');
        }

        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $course->update($validated);

        return back()->with('success', 'Jadwal durasi pelatihan berhasil diperbarui!');
    }

    /**
     * Soft delete course.
     */
    public function destroy(Request $request, Course $course): RedirectResponse
    {
        if (! $course->canManage($request->user())) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus kelas ini.');
        }

        $title = $course->title;
        $course->delete();

        return redirect()->route('admin.lms.index')
            ->with('success', "Kelas '{$title}' berhasil dihapus.");
    }

    /**
     * Synchronize and permanently clean up:
     * 1. Soft-deleted courses (along with their covers, templates, modules, lessons, quizzes)
     * 2. Orphaned enrollments, lesson progress, quiz attempts, and module attendances
     * 3. Orphaned participants without any valid course enrollments (and their student user accounts)
     */
    public function syncParticipants(Request $request): RedirectResponse
    {
        $purgedCourses = 0;
        $deletedEnrollments = 0;
        $deletedParticipants = 0;

        DB::transaction(function () use (&$purgedCourses, &$deletedEnrollments, &$deletedParticipants): void {
            // 1. Delete enrollments belonging to soft-deleted or non-existent courses first (including PDF declarations)
            $orphanEnrollments = Enrollment::whereDoesntHave('course')->get();
            foreach ($orphanEnrollments as $enrollment) {
                if ($enrollment->declaration_letter_path) {
                    Storage::disk('public')->delete($enrollment->declaration_letter_path);
                }
                $enrollment->delete();
                $deletedEnrollments++;
            }

            // 2. Permanently purge soft-deleted courses and their stored media files
            $trashedCourses = Course::onlyTrashed()->with(['lessons'])->get();
            foreach ($trashedCourses as $trashedCourse) {
                if ($trashedCourse->cover_image) {
                    Storage::disk('public')->delete($trashedCourse->cover_image);
                }
                if ($trashedCourse->certificate_template_path) {
                    Storage::disk('public')->delete($trashedCourse->certificate_template_path);
                }
                foreach ($trashedCourse->lessons as $lesson) {
                    if ($lesson->media_path) {
                        Storage::disk('public')->delete($lesson->media_path);
                    }
                }
                $trashedCourse->forceDelete();
                $purgedCourses++;
            }

            // 3. Clean up any dangling child progress/attendance/quiz rows without valid enrollment or course
            LessonProgress::whereDoesntHave('enrollment')->orWhereDoesntHave('lesson')->delete();
            QuizAttempt::whereDoesntHave('enrollment')->orWhereDoesntHave('quiz')->delete();
            ModuleAttendance::whereDoesntHave('enrollment')->orWhereDoesntHave('course')->delete();

            // 3b. Normalize completed/certified enrollments whose progress_percentage was left < 100
            Enrollment::whereHas('course')
                ->where(function ($q) {
                    $q->where('status', 'completed')->orWhereNotNull('certificate_number');
                })
                ->where('progress_percentage', '<', 100)
                ->update(['progress_percentage' => 100.0]);

            // 4. Permanently delete participants that no longer have any active/existing course enrollments
            $orphanParticipants = Participant::with('user')
                ->whereDoesntHave('enrollments', fn ($q) => $q->whereHas('course'))
                ->get();

            foreach ($orphanParticipants as $participant) {
                if ($participant->user_id && $participant->user) {
                    $linkedUser = $participant->user;
                    if ($linkedUser->role === 'user' || $linkedUser->role === null) {
                        $linkedUser->delete();
                    }
                }
                $participant->delete();
                $deletedParticipants++;
            }
        });

        if ($purgedCourses === 0 && $deletedEnrollments === 0 && $deletedParticipants === 0) {
            return back()->with('success', 'Sinkronisasi selesai: Database peserta & kelas sudah 100% bersih tanpa data sampah.');
        }

        $details = [];
        if ($deletedParticipants > 0) {
            $details[] = "{$deletedParticipants} peserta yatim/terhapus";
        }
        if ($deletedEnrollments > 0) {
            $details[] = "{$deletedEnrollments} pendaftaran sampah";
        }
        if ($purgedCourses > 0) {
            $details[] = "{$purgedCourses} bekas kelas terhapus";
        }

        return back()->with(
            'success',
            'Sinkronisasi database berhasil! Dibersihkan permanen: '.implode(', ', $details).'.'
        );
    }
}
