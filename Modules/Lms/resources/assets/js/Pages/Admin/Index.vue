<script setup>
import { ref, computed } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
    GraduationCap,
    Plus,
    Search,
    Filter,
    Copy,
    Settings2,
    Trash2,
    Calendar,
    Users,
    BookOpen,
    Video,
    CheckCircle2,
    Clock,
    Award,
    MoreVertical,
    FileSpreadsheet,
    Edit3,
    AlertCircle,
    Lock,
    Loader2,
    RefreshCw,
    Layers,
    Archive,
    FileEdit,
    FileCheck,
    UserCheck,
    TrendingUp,
} from "lucide-vue-next";

const props = defineProps({
    courses: Object,
    stats: Object,
    categories: Array,
    filters: Object,
    authUser: Object,
});

// Search & Filter state
const search = ref(props.filters.search || "");
const selectedStatus = ref(props.filters.status || "all");
const selectedCategory = ref(props.filters.category || "all");

const applyFilters = () => {
    router.get(
        "/admin/lms",
        {
            search: search.value || undefined,
            status:
                selectedStatus.value !== "all"
                    ? selectedStatus.value
                    : undefined,
            category:
                selectedCategory.value !== "all"
                    ? selectedCategory.value
                    : undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = "";
    selectedStatus.value = "all";
    selectedCategory.value = "all";
    applyFilters();
};

const filterByStatus = (status) => {
    selectedStatus.value = status;
    applyFilters();
};

// Modal State: Create / Edit Course
const showCourseModal = ref(false);
const isEditing = ref(false);
const currentCourseId = ref(null);

const form = useForm({
    title: "",
    category: "",
    batch_name: "",
    instructor_name: "",
    description: "",
    start_date: "",
    end_date: "",
    zoom_date: "",
    zoom_start_time: "",
    zoom_end_time: "",
    zoom_link: "",
    zoom_meeting_id: "",
    zoom_passcode: "",
    status: "draft",
    cover_image: null,
});

const currentCourseCover = ref(null);
const coverPreviewUrl = ref(null);

const clearCoverPreview = () => {
    if (coverPreviewUrl.value) {
        URL.revokeObjectURL(coverPreviewUrl.value);
        coverPreviewUrl.value = null;
    }
};

const openCreateModal = () => {
    isEditing.value = false;
    currentCourseId.value = null;
    currentCourseCover.value = null;
    clearCoverPreview();
    form.reset();
    form.clearErrors();
    form.status = "draft";
    showCourseModal.value = true;
};

const openEditModal = (course) => {
    isEditing.value = true;
    currentCourseId.value = course.id;
    currentCourseCover.value = course.cover_image || null;
    clearCoverPreview();
    form.clearErrors();
    form.title = course.title || "";
    form.category = course.category || "";
    form.batch_name = course.batch_name || "";
    form.instructor_name = course.instructor_name || "";
    form.description = course.description || "";
    form.start_date = course.start_date
        ? course.start_date.substring(0, 10)
        : "";
    form.end_date = course.end_date ? course.end_date.substring(0, 10) : "";
    form.status = course.status || "draft";
    form.cover_image = null;
    showCourseModal.value = true;
};

const submitCourse = () => {
    if (isEditing.value) {
        form.transform((data) => {
            const payload = { ...data };
            if (!payload.cover_image) {
                delete payload.cover_image;
            }
            return payload;
        }).post(`/admin/lms/${currentCourseId.value}/update`, {
            preserveScroll: true,
            onSuccess: () => {
                clearCoverPreview();
                showCourseModal.value = false;
            },
        });
    } else {
        form.transform((data) => data).post("/admin/lms", {
            preserveScroll: true,
            onSuccess: () => {
                clearCoverPreview();
                showCourseModal.value = false;
            },
        });
    }
};

// Duplicate Course Modal State & Handlers
const showDuplicateModal = ref(false);
const duplicateSourceCourse = ref(null);
const duplicateForm = useForm({
    title: "",
    batch_name: "",
    instructor_name: "",
    start_date: "",
    end_date: "",
});

const openDuplicateModal = (course) => {
    duplicateSourceCourse.value = course;
    duplicateForm.clearErrors();
    duplicateForm.title = `${course.title} (Salinan)`;
    duplicateForm.batch_name = course.batch_name || "";
    duplicateForm.instructor_name =
        props.authUser?.name || course.instructor_name || "";
    duplicateForm.start_date = course.start_date
        ? course.start_date.substring(0, 10)
        : "";
    duplicateForm.end_date = course.end_date
        ? course.end_date.substring(0, 10)
        : "";
    showDuplicateModal.value = true;
};

const submitDuplicate = () => {
    if (!duplicateSourceCourse.value) return;
    duplicateForm.post(
        `/admin/lms/${duplicateSourceCourse.value.id}/duplicate`,
        {
            onSuccess: () => {
                showDuplicateModal.value = false;
            },
        },
    );
};

// Delete Course Action
const deletingCourseId = ref(null);
const deleteCourse = (course) => {
    if (
        confirm(
            `Apakah Anda yakin ingin menghapus kelas "${course.title}"? Data peserta dan materi di kelas ini akan dinonaktifkan.`,
        )
    ) {
        deletingCourseId.value = course.id;
        router.delete(`/admin/lms/${course.id}`, {
            preserveScroll: true,
            onFinish: () => {
                deletingCourseId.value = null;
            },
        });
    }
};

// Sync & Clean Orphaned Participants Action (Modal + Permanent Purge)
const showSyncModal = ref(false);
const isSyncing = ref(false);

const openSyncModal = () => {
    showSyncModal.value = true;
};

const executeSyncParticipants = () => {
    if (isSyncing.value) return;
    isSyncing.value = true;
    router.post(
        "/admin/lms/sync-participants",
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isSyncing.value = false;
                showSyncModal.value = false;
            },
        },
    );
};

const handleCoverChange = (e) => {
    const file = e.target.files[0] || null;
    clearCoverPreview();
    if (file) {
        const sizeMb = file.size / (1024 * 1024);
        if (sizeMb > 10) {
            alert(
                `Ukuran foto sampul "${file.name}" adalah ${sizeMb.toFixed(1)} MB, melebihi batas maksimal 10 MB.`,
            );
            e.target.value = "";
            form.cover_image = null;
            return;
        }
        coverPreviewUrl.value = URL.createObjectURL(file);
    }
    form.cover_image = file;
};

const formatDateIndo = (dateStr) => {
    if (!dateStr) return "";
    try {
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString("id-ID", {
            day: "numeric",
            month: "short",
            year: "numeric",
        });
    } catch (e) {
        return dateStr;
    }
};

const formatDateRange = (start, end) => {
    if (!start && !end) return "";
    if (start && !end) return formatDateIndo(start);
    if (!start && end) return formatDateIndo(end);
    if (start === end) return formatDateIndo(start);
    return `${formatDateIndo(start)} - ${formatDateIndo(end)}`;
};
</script>

<template>
    <DashboardLayout>
        <Head title="Manajemen LMS - BPVP Pangkep" />

        <div class="space-y-4 pb-10">
            <!-- Compact Header Section -->
            <div
                class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3.5"
            >
                <div class="flex items-center gap-2.5">
                    <span
                        class="p-2 bg-indigo-50 text-indigo-600 rounded-lg dark:bg-indigo-950 dark:text-indigo-400 shrink-0"
                    >
                        <GraduationCap class="w-5 h-5" />
                    </span>
                    <div>
                        <h1
                            class="text-xl font-bold tracking-tight text-slate-900 dark:text-white leading-tight"
                        >
                            Learning Management System (LMS)
                        </h1>
                        <p
                            class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"
                        >
                            Kelola kelas vokasi, modul mandiri, presensi Online
                            Meeting, dan sertifikat TTE resmi.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="openSyncModal"
                        :disabled="isSyncing"
                        title="Sinkronkan & bersihkan permanen peserta yatim dan bekas kelas yang sudah dihapus dari database"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold shadow-sm transition-all disabled:opacity-50 cursor-pointer"
                        :class="
                            stats.orphan_count > 0
                                ? 'text-amber-800 dark:text-amber-200 bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 dark:hover:bg-amber-900/60 border border-amber-300 dark:border-amber-700 ring-2 ring-amber-400/20'
                                : 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 border border-emerald-200 dark:border-emerald-800'
                        "
                    >
                        <RefreshCw
                            class="w-3.5 h-3.5"
                            :class="[
                                isSyncing ? 'animate-spin' : '',
                                stats.orphan_count > 0
                                    ? 'text-amber-600 dark:text-amber-400'
                                    : 'text-emerald-600 dark:text-emerald-400',
                            ]"
                        />
                        <span>{{
                            isSyncing ? "Menyinkronkan..." : "Sinkron Peserta"
                        }}</span>
                        <span
                            v-if="stats.orphan_count > 0"
                            class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-rose-600 text-white"
                        >
                            {{ stats.orphan_count }}
                        </span>
                    </button>
                    <Link
                        v-if="
                            authUser?.roles?.includes('super_admin') ||
                            authUser?.role === 'super_admin'
                        "
                        href="/admin/lms/participants"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold text-purple-700 dark:text-purple-300 bg-purple-50 hover:bg-purple-100 dark:bg-purple-950/40 dark:hover:bg-purple-900/50 border border-purple-200 dark:border-purple-800 shadow-sm transition-all"
                    >
                        <Users
                            class="w-3.5 h-3.5 text-purple-600 dark:text-purple-400"
                        />
                        <span>Seluruh Peserta</span>
                    </Link>
                    <button
                        @click="openCreateModal"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-all focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 cursor-pointer"
                    >
                        <Plus class="w-4 h-4" />
                        Buat Kelas Baru
                    </button>
                </div>
            </div>

            <!-- Compact Alert Banner: Unsynced Orphan / Deleted Data -->
            <div
                v-if="stats.orphan_count > 0"
                class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/80 rounded-lg px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
            >
                <div class="flex items-center gap-2.5 text-xs">
                    <AlertCircle
                        class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0"
                    />
                    <p class="text-amber-900 dark:text-amber-200">
                        <strong class="font-bold">Data sampah terdeteksi:</strong>
                        {{ stats.orphan_participants_count || 0 }} peserta yatim
                        (DB: {{ stats.raw_participants || 0 }} vs aktif:
                        {{ stats.total_participants || 0 }}),
                        {{ stats.orphan_enrollments_count || 0 }} pendaftaran
                        sampah, &
                        {{ stats.trashed_courses_count || 0 }} bekas kelas
                        terhapus.
                    </p>
                </div>
                <button
                    type="button"
                    @click="openSyncModal"
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 transition-colors shrink-0 cursor-pointer"
                >
                    <RefreshCw class="w-3.5 h-3.5" />
                    <span>Bersihkan</span>
                </button>
            </div>

            <!-- Unified Compact KPI & Quick-Filter Panel -->
            <div
                class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden"
            >
                <!-- Top Strip: Interactive Course Status Pills + Curriculum & Live Session Summary -->
                <div
                    class="px-3.5 py-2.5 bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2"
                >
                    <!-- Interactive Filter Tabs -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            @click="filterByStatus('all')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                            :class="
                                selectedStatus === 'all'
                                    ? 'bg-indigo-600 text-white shadow-sm'
                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-indigo-300'
                            "
                        >
                            <GraduationCap class="w-3.5 h-3.5" />
                            <span>Semua Kelas</span>
                            <span
                                class="px-1.5 py-0.2 rounded-md text-[11px] font-bold"
                                :class="
                                    selectedStatus === 'all'
                                        ? 'bg-white/20 text-white'
                                        : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'
                                "
                            >
                                {{ stats.total_courses || 0 }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="filterByStatus('published')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                            :class="
                                selectedStatus === 'published'
                                    ? 'bg-emerald-600 text-white shadow-sm'
                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-emerald-300'
                            "
                        >
                            <CheckCircle2
                                class="w-3.5 h-3.5"
                                :class="
                                    selectedStatus === 'published'
                                        ? 'text-white'
                                        : 'text-emerald-500'
                                "
                            />
                            <span>Kelas Aktif</span>
                            <span
                                class="px-1.5 py-0.2 rounded-md text-[11px] font-bold"
                                :class="
                                    selectedStatus === 'published'
                                        ? 'bg-white/20 text-white'
                                        : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                                "
                            >
                                {{ stats.active_courses || 0 }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="filterByStatus('archived')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                            :class="
                                selectedStatus === 'archived'
                                    ? 'bg-slate-700 text-white shadow-sm'
                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-slate-400'
                            "
                        >
                            <Archive
                                class="w-3.5 h-3.5"
                                :class="
                                    selectedStatus === 'archived'
                                        ? 'text-white'
                                        : 'text-slate-500'
                                "
                            />
                            <span>Selesai / Arsip</span>
                            <span
                                class="px-1.5 py-0.2 rounded-md text-[11px] font-bold"
                                :class="
                                    selectedStatus === 'archived'
                                        ? 'bg-white/20 text-white'
                                        : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'
                                "
                            >
                                {{ stats.completed_courses || 0 }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="filterByStatus('draft')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                            :class="
                                selectedStatus === 'draft'
                                    ? 'bg-amber-500 text-white shadow-sm'
                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-amber-300'
                            "
                        >
                            <FileEdit
                                class="w-3.5 h-3.5"
                                :class="
                                    selectedStatus === 'draft'
                                        ? 'text-white'
                                        : 'text-amber-500'
                                "
                            />
                            <span>Draf</span>
                            <span
                                class="px-1.5 py-0.2 rounded-md text-[11px] font-bold"
                                :class="
                                    selectedStatus === 'draft'
                                        ? 'bg-white/20 text-white'
                                        : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300'
                                "
                            >
                                {{ stats.draft_courses || 0 }}
                            </span>
                        </button>
                    </div>

                    <!-- Right Badges: Curriculum Totals & Live Zoom Status -->
                    <div
                        class="flex flex-wrap items-center gap-2 text-xs text-slate-600 dark:text-slate-300"
                    >
                        <div
                            class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700"
                        >
                            <span class="font-semibold text-slate-800 dark:text-slate-200"
                                >{{ stats.total_modules || 0 }} Modul</span
                            >
                            <span class="text-slate-300 dark:text-slate-600"
                                >|</span
                            >
                            <span class="font-semibold text-slate-800 dark:text-slate-200"
                                >{{ stats.total_lessons || 0 }} Bab</span
                            >
                            <template v-if="stats.total_quizzes > 0">
                                <span class="text-slate-300 dark:text-slate-600"
                                    >|</span
                                >
                                <span
                                    class="font-semibold text-slate-800 dark:text-slate-200"
                                    >{{ stats.total_quizzes }} Kuis</span
                                >
                            </template>
                        </div>

                        <div
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border font-semibold"
                            :class="
                                stats.live_zoom_open > 0
                                    ? 'bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300'
                                    : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400'
                            "
                        >
                            <span
                                v-if="stats.live_zoom_open > 0"
                                class="w-2 h-2 rounded-full bg-rose-500 animate-ping"
                            ></span>
                            <Video v-else class="w-3.5 h-3.5 text-blue-500" />
                            <span
                                >Absen Live:
                                <strong class="text-slate-900 dark:text-white">{{
                                    stats.live_zoom_open || 0
                                }}</strong>
                                Buka</span
                            >
                            <span class="text-slate-300 dark:text-slate-600"
                                >&bull;</span
                            >
                            <span
                                >Zoom:
                                <strong class="text-blue-600 dark:text-blue-400"
                                    >{{ stats.live_zoom_count || 0 }} ({{
                                        stats.live_zoom_percentage ?? 0
                                    }}%)</strong
                                ></span
                            >
                        </div>
                    </div>
                </div>

                <!-- Main Dense 4-Column KPI Grid (Divided cleanly, readable typography, zero wasted space) -->
                <div
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200 dark:divide-slate-800"
                >
                    <!-- Col 1: Jumlah Peserta Unik -->
                    <div class="px-4 py-3 flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span
                                    class="p-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400"
                                >
                                    <Users class="w-4 h-4" />
                                </span>
                                <span
                                    class="text-xs font-bold text-slate-700 dark:text-slate-200"
                                >
                                    Jumlah Peserta
                                </span>
                            </div>
                            <div class="flex items-baseline gap-1">
                                <span
                                    class="text-xl font-extrabold text-slate-900 dark:text-white"
                                >
                                    {{ stats.total_participants || 0 }}
                                </span>
                                <span
                                    class="text-xs font-medium text-slate-500 dark:text-slate-400"
                                    >orang</span
                                >
                            </div>
                        </div>
                        <div
                            class="flex flex-wrap items-center justify-between gap-1.5 text-xs text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/60 px-2.5 py-1.5 rounded-lg"
                        >
                            <span
                                >1 Kelas:
                                <strong
                                    class="text-slate-900 dark:text-white"
                                    >{{
                                        stats.single_course_participants || 0
                                    }}</strong
                                ></span
                            >
                            <span class="text-slate-300 dark:text-slate-600"
                                >|</span
                            >
                            <span
                                ><strong class="text-blue-600 dark:text-blue-400"
                                    >{{ stats.gender_male || 0 }} L</strong
                                >
                                &bull;
                                <strong class="text-pink-600 dark:text-pink-400"
                                    >{{ stats.gender_female || 0 }} P</strong
                                ></span
                            >
                        </div>
                    </div>

                    <!-- Col 2: Peserta Multi-Kelas (> 1 Kelas) -->
                    <div class="px-4 py-3 flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span
                                    class="p-1.5 rounded-lg bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400"
                                >
                                    <Layers class="w-4 h-4" />
                                </span>
                                <span
                                    class="text-xs font-bold text-slate-700 dark:text-slate-200"
                                >
                                    Ikut &gt; 1 Kelas
                                </span>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="text-xl font-extrabold text-purple-600 dark:text-purple-400"
                                >
                                    {{ stats.multi_course_participants || 0 }}
                                </span>
                                <span
                                    class="text-xs font-bold px-1.5 py-0.5 rounded bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300"
                                >
                                    {{ stats.multi_course_percentage ?? 0 }}%
                                </span>
                            </div>
                        </div>
                        <div
                            class="flex flex-wrap items-center justify-between gap-1.5 text-xs text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/60 px-2.5 py-1.5 rounded-lg"
                        >
                            <span
                                >Lulus Unik:
                                <strong
                                    class="text-emerald-600 dark:text-emerald-400"
                                    >{{
                                        stats.certified_participants || 0
                                    }}</strong
                                ></span
                            >
                            <span class="text-slate-300 dark:text-slate-600"
                                >|</span
                            >
                            <span
                                >Rata Progres:
                                <strong class="text-slate-900 dark:text-white"
                                    >{{ stats.avg_progress ?? 0 }}%</strong
                                ></span
                            >
                        </div>
                    </div>

                    <!-- Col 3: Belajar Mandiri -->
                    <div class="px-4 py-3 flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span
                                    class="p-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400"
                                >
                                    <BookOpen class="w-4 h-4" />
                                </span>
                                <span
                                    class="text-xs font-bold text-slate-700 dark:text-slate-200"
                                >
                                    Belajar Mandiri
                                </span>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="text-xl font-extrabold text-emerald-600 dark:text-emerald-400"
                                >
                                    {{ stats.self_study_percentage ?? 0 }}%
                                </span>
                                <span
                                    class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                                >
                                    ({{ stats.self_study_count || 0 }})
                                </span>
                            </div>
                        </div>
                        <div
                            class="flex flex-wrap items-center justify-between gap-1.5 text-xs text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/60 px-2.5 py-1.5 rounded-lg"
                        >
                            <span
                                >Aktif Belajar:
                                <strong class="text-blue-600 dark:text-blue-400"
                                    >{{
                                        stats.in_progress_enrollments || 0
                                    }}</strong
                                ></span
                            >
                            <span class="text-slate-300 dark:text-slate-600"
                                >|</span
                            >
                            <span
                                >Belum Mulai:
                                <strong class="text-slate-900 dark:text-white"
                                    >{{ stats.unattended_count || 0 }}</strong
                                ></span
                            >
                        </div>
                    </div>

                    <!-- Col 4: Sertifikat Terbit & Kelulusan -->
                    <div class="px-4 py-3 flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span
                                    class="p-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400"
                                >
                                    <Award class="w-4 h-4" />
                                </span>
                                <span
                                    class="text-xs font-bold text-slate-700 dark:text-slate-200"
                                >
                                    Sertifikat Terbit
                                </span>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="text-xl font-extrabold text-amber-600 dark:text-amber-400"
                                >
                                    {{ stats.total_certified || 0 }}
                                </span>
                                <span
                                    class="text-xs font-bold px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300"
                                >
                                    {{ stats.completion_percentage ?? 0 }}%
                                </span>
                            </div>
                        </div>
                        <div
                            class="flex flex-wrap items-center justify-between gap-1.5 text-xs text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/60 px-2.5 py-1.5 rounded-lg"
                        >
                            <span
                                >Selesai 100%:
                                <strong
                                    class="text-emerald-600 dark:text-emerald-400"
                                    >{{
                                        stats.completed_enrollments || 0
                                    }}</strong
                                ></span
                            >
                            <span class="text-slate-300 dark:text-slate-600"
                                >|</span
                            >
                            <span
                                >Komitmen TTD:
                                <strong class="text-slate-900 dark:text-white"
                                    >{{ stats.total_declarations || 0 }}</strong
                                ></span
                            >
                        </div>
                    </div>
                </div>
            </div>

            <!-- Compact Search & Category Toolbar -->
            <div
                class="bg-white dark:bg-slate-900 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row gap-2.5 items-center justify-between"
            >
                <div class="relative w-full sm:w-80 md:w-96">
                    <Search
                        class="w-4 h-4 absolute left-3 top-2.5 text-slate-400"
                    />
                    <input
                        v-model="search"
                        @keyup.enter="applyFilters"
                        type="text"
                        placeholder="Cari judul kelas, angkatan, atau kategori..."
                        class="w-full pl-9 pr-3 py-1.5 text-xs sm:text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    />
                </div>

                <div
                    class="flex flex-wrap items-center gap-2 w-full sm:w-auto justify-end"
                >
                    <!-- Status Filter -->
                    <select
                        v-model="selectedStatus"
                        @change="applyFilters"
                        class="text-xs font-medium bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option value="all">Semua Status</option>
                        <option value="published">Tayang (Aktif)</option>
                        <option value="draft">Draf</option>
                        <option value="archived">Selesai / Arsip</option>
                    </select>

                    <!-- Category Filter -->
                    <select
                        v-model="selectedCategory"
                        @change="applyFilters"
                        class="text-xs font-medium bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option value="all">Semua Kategori</option>
                        <option
                            v-for="cat in categories"
                            :key="cat"
                            :value="cat"
                        >
                            {{ cat }}
                        </option>
                    </select>

                    <button
                        v-if="
                            search ||
                            selectedStatus !== 'all' ||
                            selectedCategory !== 'all'
                        "
                        @click="resetFilters"
                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400 px-2 py-1 cursor-pointer"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <!-- Card Grid View (Main Dashboard Workspace) -->
            <div
                v-if="courses.data && courses.data.length > 0"
                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"
            >
                <div
                    v-for="course in courses.data"
                    :key="course.id"
                    class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm hover:shadow-md transition-all flex flex-col justify-between overflow-hidden group"
                >
                    <div>
                        <!-- Cover / Header Banner -->
                        <div
                            class="relative h-44 w-full bg-gradient-to-r from-slate-900 via-indigo-950 to-blue-950 overflow-hidden"
                        >
                            <img
                                v-if="course.cover_image"
                                :src="'/storage/' + course.cover_image"
                                :alt="course.title"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                            />
                            <div
                                v-else
                                class="w-full h-full flex flex-col items-center justify-center text-white/40 p-4 text-center"
                            >
                                <GraduationCap class="w-12 h-12 mb-1" />
                                <span
                                    class="text-xs font-semibold uppercase tracking-wider text-white/60"
                                    >BPVP Pangkep LMS</span
                                >
                            </div>

                            <!-- Status Badge -->
                            <div
                                class="absolute top-3 left-3 flex items-center gap-2"
                            >
                                <span
                                    v-if="course.status === 'published'"
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/90 text-white backdrop-blur-sm"
                                >
                                    Tayang
                                </span>
                                <span
                                    v-else-if="course.status === 'draft'"
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-500/90 text-white backdrop-blur-sm"
                                >
                                    Draft
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-600/90 text-white backdrop-blur-sm"
                                >
                                    Arsip
                                </span>

                                <!-- Live Online Meeting Pulse Indicator -->
                                <span
                                    v-if="course.is_zoom_attendance_open"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-600 text-white shadow-lg animate-pulse"
                                >
                                    <Video class="w-3.5 h-3.5" />
                                    ABSEN ONLINE BUKA
                                </span>
                            </div>

                            <!-- Batch Pill -->
                            <div
                                v-if="course.batch_name"
                                class="absolute top-3 right-3"
                            >
                                <span
                                    class="px-2.5 py-1 rounded-full text-xs font-medium bg-black/50 text-white backdrop-blur-sm"
                                >
                                    {{ course.batch_name }}
                                </span>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-5 space-y-4">
                            <div>
                                <div
                                    class="flex items-center gap-2 flex-wrap text-xs mb-1"
                                >
                                    <span
                                        v-if="course.category"
                                        class="font-semibold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider"
                                    >
                                        {{ course.category }}
                                    </span>
                                    <span
                                        v-if="course.category"
                                        class="text-slate-300 dark:text-slate-600"
                                        >&bull;</span
                                    >
                                    <span
                                        class="inline-flex items-center gap-1 font-bold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 px-2 py-0.5 rounded-md border border-amber-200/60 dark:border-amber-900/40 text-[11px]"
                                    >
                                        <Calendar
                                            class="w-3 h-3 text-amber-500"
                                        />
                                        {{ course.duration_in_days || 1 }} Hari
                                        Pelatihan
                                    </span>
                                </div>
                                <h3
                                    class="text-lg font-bold text-slate-900 dark:text-white line-clamp-2 mt-0.5 group-hover:text-indigo-600 transition-colors"
                                >
                                    {{ course.title }}
                                </h3>
                                <div class="flex flex-col gap-1 mt-1.5">
                                    <p
                                        v-if="course.instructor_name"
                                        class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-1"
                                    >
                                        <span>Instruktur:</span>
                                        <span
                                            class="font-medium text-slate-700 dark:text-slate-300"
                                            >{{ course.instructor_name }}</span
                                        >
                                    </p>
                                    <p
                                        v-if="
                                            course.start_date || course.end_date
                                        "
                                        class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-1.5"
                                    >
                                        <Clock
                                            class="w-3.5 h-3.5 text-slate-400 shrink-0"
                                        />
                                        <span>{{
                                            formatDateRange(
                                                course.start_date,
                                                course.end_date,
                                            )
                                        }}</span>
                                    </p>
                                </div>
                            </div>

                            <!-- Metrics Summary Grid on Card -->
                            <div
                                class="grid grid-cols-3 gap-2 py-3 px-3 bg-slate-50 dark:bg-slate-800/60 rounded-lg text-center border border-slate-100 dark:border-slate-800"
                            >
                                <div>
                                    <p
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Materi
                                    </p>
                                    <p
                                        class="text-sm font-bold text-slate-800 dark:text-slate-200 mt-0.5"
                                    >
                                        {{ course.modules_count || 0 }} Modul /
                                        {{ course.lessons_count || 0 }} Bab
                                    </p>
                                </div>
                                <div
                                    class="border-x border-slate-200 dark:border-slate-700"
                                >
                                    <p
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Peserta
                                    </p>
                                    <p
                                        class="text-sm font-bold text-indigo-600 dark:text-indigo-400 mt-0.5"
                                    >
                                        {{ course.enrollments_count || 0 }}
                                        Orang
                                    </p>
                                </div>
                                <div>
                                    <p
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Lulus / Sertifikat
                                    </p>
                                    <p
                                        class="text-sm font-bold text-emerald-600 dark:text-emerald-400 mt-0.5"
                                    >
                                        {{
                                            course.completed_enrollments_count ||
                                            0
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Actions -->
                    <div
                        class="p-5 pt-0 border-t border-slate-100 dark:border-slate-800/60 flex items-center justify-between gap-2 mt-2"
                    >
                        <!-- Primary Action: 1-Window Workspace (Only if can_manage) -->
                        <Link
                            v-if="course.can_manage"
                            :href="`/admin/lms/${course.id}/workspace`"
                            class="flex-1 inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-sm"
                        >
                            <Settings2 class="w-4 h-4" />
                            Kelola Kelas
                        </Link>
                        <div
                            v-else
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold text-slate-400 bg-slate-100 dark:bg-slate-800 dark:text-slate-500 cursor-not-allowed select-none"
                            title="Hanya instruktur penanggung jawab atau Super Admin yang dapat mengelola kelas ini"
                        >
                            <Lock class="w-3.5 h-3.5" />
                            <span>Instruktur Lain</span>
                        </div>

                        <!-- Duplicate Button (Always Available) -->
                        <button
                            @click="openDuplicateModal(course)"
                            title="Duplikasi Kelas beserta seluruh materinya"
                            class="p-2 text-slate-600 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors"
                        >
                            <Copy class="w-4 h-4" />
                        </button>

                        <!-- Edit Info (Only if can_manage) -->
                        <button
                            v-if="course.can_manage"
                            @click="openEditModal(course)"
                            title="Edit Info Kelas"
                            class="p-2 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors"
                        >
                            <Edit3 class="w-4 h-4" />
                        </button>

                        <!-- Delete (Only if can_manage) -->
                        <button
                            v-if="course.can_manage"
                            :disabled="deletingCourseId === course.id"
                            @click="deleteCourse(course)"
                            title="Hapus Kelas"
                            class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition-colors disabled:opacity-50 cursor-pointer"
                        >
                            <Loader2
                                v-if="deletingCourseId === course.id"
                                class="w-4 h-4 animate-spin text-rose-600"
                            />
                            <Trash2 v-else class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="bg-white dark:bg-slate-900 rounded-2xl border border-dashed border-slate-300 dark:border-slate-800 p-12 text-center"
            >
                <div
                    class="w-16 h-16 mx-auto bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 rounded-full flex items-center justify-center mb-4"
                >
                    <GraduationCap class="w-8 h-8" />
                </div>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                    Belum Ada Kelas LMS Ditemukan
                </h3>
                <p
                    class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto mt-1"
                >
                    Mulai dengan membuat kelas pelatihan baru atau sesuaikan
                    filter pencarian Anda di atas.
                </p>
                <button
                    @click="openCreateModal"
                    class="inline-flex items-center gap-2 mt-5 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-sm"
                >
                    <Plus class="w-4 h-4" />
                    Buat Kelas Pertama
                </button>
            </div>

            <!-- Pagination -->
            <div
                v-if="courses.links && courses.links.length > 3"
                class="flex justify-center mt-6"
            >
                <nav class="flex items-center gap-1">
                    <template v-for="(link, i) in courses.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            v-html="link.label"
                            class="px-3.5 py-2 text-xs font-semibold rounded-lg border transition-colors"
                            :class="
                                link.active
                                    ? 'bg-indigo-600 text-white border-indigo-600'
                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800'
                            "
                        />
                        <span
                            v-else
                            v-html="link.label"
                            class="px-3.5 py-2 text-xs font-semibold text-slate-400 border border-transparent"
                        />
                    </template>
                </nav>
            </div>
        </div>

        <!-- Modal: Buat / Edit Kelas Baru -->
        <div
            v-if="showCourseModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
        >
            <div
                class="bg-white dark:bg-slate-900 rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl border border-slate-200 dark:border-slate-800"
            >
                <!-- Modal Header -->
                <div
                    class="flex items-center justify-between p-6 border-b border-slate-200 dark:border-slate-800"
                >
                    <h2
                        class="text-lg font-bold text-slate-900 dark:text-white"
                    >
                        {{
                            isEditing
                                ? "Edit Informasi Kelas LMS"
                                : "Buat Kelas Pelatihan LMS Baru"
                        }}
                    </h2>
                    <button
                        @click="showCourseModal = false"
                        class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xl font-bold"
                    >
                        &times;
                    </button>
                </div>

                <!-- Modal Body Form -->
                <form
                    @submit.prevent="submitCourse"
                    class="overflow-y-auto p-6 space-y-4 flex-1"
                >
                    <div>
                        <label
                            class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                        >
                            Judul Kelas Pelatihan
                            <span class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            placeholder="Contoh: Pelatihan Teknisi AC Residential Angkatan I"
                            class="w-full text-sm px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                        />
                        <p
                            v-if="form.errors.title"
                            class="text-xs text-rose-500 mt-1"
                        >
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Kategori Pelatihan
                            </label>
                            <input
                                v-model="form.category"
                                type="text"
                                placeholder="Contoh: Refrigerasi / IT / Las"
                                class="w-full text-sm px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            />
                        </div>

                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Nama Angkatan / Batch
                            </label>
                            <input
                                v-model="form.batch_name"
                                type="text"
                                placeholder="Contoh: Angkatan I 2026"
                                class="w-full text-sm px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Nama Instruktur / Pengajar
                            </label>
                            <input
                                v-model="form.instructor_name"
                                type="text"
                                placeholder="Contoh: Ir. Ahmad Fauzi, M.T."
                                class="w-full text-sm px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            />
                        </div>

                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Status Kelas
                            </label>
                            <select
                                v-model="form.status"
                                class="w-full text-sm px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            >
                                <option value="draft">
                                    Draf (Belum Terlihat Siswa)
                                </option>
                                <option value="published">
                                    Tayang (Aktif)
                                </option>
                                <option value="archived">
                                    Diarsipkan (Selesai)
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Tanggal Mulai
                            </label>
                            <input
                                v-model="form.start_date"
                                type="date"
                                class="w-full text-sm px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            />
                        </div>

                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Tanggal Selesai
                            </label>
                            <input
                                v-model="form.end_date"
                                type="date"
                                class="w-full text-sm px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            />
                        </div>
                    </div>

                    <!-- Cover Image Upload -->
                    <div>
                        <label
                            class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                        >
                            Foto Sampul Kelas (Cover Image)
                        </label>
                        <!-- Existing / Selected Cover Preview -->
                        <div
                            v-if="coverPreviewUrl || (currentCourseCover && isEditing)"
                            class="mb-2 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center gap-3"
                        >
                            <img
                                :src="
                                    coverPreviewUrl
                                        ? coverPreviewUrl
                                        : '/storage/' + currentCourseCover
                                "
                                class="w-16 h-11 object-cover rounded-lg shadow-sm border border-slate-300 dark:border-slate-600 shrink-0"
                                alt="Sampul kelas"
                            />
                            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                <span
                                    class="font-semibold text-slate-700 dark:text-slate-200 block"
                                >
                                    {{
                                        coverPreviewUrl
                                            ? "Pratinjau Sampul Baru"
                                            : "Sampul Saat Ini Tetap Tersimpan"
                                    }}
                                </span>
                                <span>
                                    {{
                                        coverPreviewUrl
                                            ? "Sampul baru ini akan menggantikan sampul lama setelah disimpan."
                                            : "Biarkan kosong jika tidak ingin mengganti gambar sampul yang sudah ada."
                                    }}
                                </span>
                            </div>
                        </div>

                        <input
                            type="file"
                            accept="image/*"
                            @change="handleCoverChange"
                            class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-slate-800 dark:file:text-slate-200"
                        />
                        <p
                            v-if="form.errors.cover_image"
                            class="text-xs text-rose-500 mt-1"
                        >
                            {{ form.errors.cover_image }}
                        </p>
                    </div>

                    <!-- Description -->
                    <div>
                        <label
                            class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                        >
                            Deskripsi Ringkas Kelas
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="Tuliskan tujuan pelatihan, kompetensi yang dicapai, atau petunjuk belajar..."
                            class="w-full text-sm px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                        ></textarea>
                    </div>

                    <!-- Modal Actions -->
                    <div
                        class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3"
                    >
                        <button
                            type="button"
                            @click="showCourseModal = false"
                            class="px-4 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors shadow-sm disabled:opacity-50 inline-flex items-center gap-2 cursor-pointer"
                        >
                            <Loader2
                                v-if="form.processing"
                                class="w-4 h-4 animate-spin shrink-0"
                            />
                            <span>{{
                                form.processing
                                    ? "Menyimpan..."
                                    : isEditing
                                      ? "Simpan Perubahan"
                                      : "Buat Kelas & Buka Workspace"
                            }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Duplikasi Kelas -->
        <div
            v-if="showDuplicateModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
        >
            <div
                class="bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-5 animate-in fade-in zoom-in-95 duration-150"
            >
                <div
                    class="flex items-center justify-between border-b pb-4 dark:border-slate-800"
                >
                    <div class="flex items-center gap-2.5">
                        <span
                            class="p-2 bg-indigo-50 text-indigo-600 dark:bg-indigo-950 dark:text-indigo-400 rounded-lg"
                        >
                            <Copy class="w-5 h-5" />
                        </span>
                        <div>
                            <h3
                                class="text-lg font-bold text-slate-900 dark:text-white"
                            >
                                Duplikasi Kelas Pelatihan
                            </h3>
                            <p class="text-xs text-slate-500">
                                Salin seluruh Unit & Elemen Kompetensi ke kelas
                                baru Anda.
                            </p>
                        </div>
                    </div>
                    <button
                        @click="showDuplicateModal = false"
                        class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg font-bold"
                    >
                        &times;
                    </button>
                </div>

                <!-- Info Notice -->
                <div
                    class="p-3 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 rounded-xl text-xs text-amber-800 dark:text-amber-300 flex items-start gap-2"
                >
                    <AlertCircle class="w-4 h-4 shrink-0 mt-0.5" />
                    <span>
                        Seluruh kurikulum (Unit Kompetensi, Elemen materi, dan
                        Kuis) dari kelas sumber akan otomatis diduplikasi ke
                        kelas baru ini milik Anda.
                    </span>
                </div>

                <form @submit.prevent="submitDuplicate" class="space-y-4">
                    <div>
                        <label
                            class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                        >
                            Judul Kelas Baru *
                        </label>
                        <input
                            v-model="duplicateForm.title"
                            type="text"
                            required
                            class="w-full text-xs px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                        />
                        <p
                            v-if="duplicateForm.errors.title"
                            class="text-xs text-rose-500 mt-1"
                        >
                            {{ duplicateForm.errors.title }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Angkatan / Gelombang
                            </label>
                            <input
                                v-model="duplicateForm.batch_name"
                                type="text"
                                placeholder="Contoh: Gelombang II 2026"
                                class="w-full text-xs px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            />
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Nama Instruktur
                            </label>
                            <input
                                v-model="duplicateForm.instructor_name"
                                type="text"
                                class="w-full text-xs px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Tanggal Mulai Pelatihan
                            </label>
                            <input
                                v-model="duplicateForm.start_date"
                                type="date"
                                class="w-full text-xs px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            />
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1"
                            >
                                Tanggal Selesai Pelatihan
                            </label>
                            <input
                                v-model="duplicateForm.end_date"
                                type="date"
                                class="w-full text-xs px-3.5 py-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                            />
                        </div>
                    </div>

                    <div
                        class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3"
                    >
                        <button
                            type="button"
                            @click="showDuplicateModal = false"
                            class="px-4 py-2.5 text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="duplicateForm.processing"
                            class="px-5 py-2.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors shadow-sm disabled:opacity-50 flex items-center gap-1.5 cursor-pointer"
                        >
                            <Loader2
                                v-if="duplicateForm.processing"
                                class="w-3.5 h-3.5 animate-spin shrink-0"
                            />
                            <Copy v-else class="w-3.5 h-3.5" />
                            <span>{{
                                duplicateForm.processing
                                    ? "Menduplikasi..."
                                    : "Duplikat Sekarang"
                            }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Sinkron & Bersihkan Sampah Database Peserta -->
        <div
            v-if="showSyncModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
        >
            <div
                class="bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-5"
            >
                <div
                    class="flex items-center justify-between border-b pb-4 border-slate-200 dark:border-slate-800"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="p-2.5 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400"
                        >
                            <RefreshCw
                                class="w-5 h-5"
                                :class="{ 'animate-spin': isSyncing }"
                            />
                        </span>
                        <div>
                            <h3
                                class="text-lg font-bold text-slate-900 dark:text-white"
                            >
                                Sinkron & Bersihkan Database Peserta
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Hapus permanen peserta & kelas yang sudah dihapus
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showSyncModal = false"
                        class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xl font-bold"
                    >
                        &times;
                    </button>
                </div>

                <!-- Ringkasan Data yang Akan Dibersihkan -->
                <div class="space-y-3 text-xs">
                    <div
                        class="grid grid-cols-3 gap-2.5 text-center bg-slate-50 dark:bg-slate-800/70 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700"
                    >
                        <div>
                            <p class="text-slate-500 dark:text-slate-400">
                                Peserta Yatim
                            </p>
                            <p
                                class="text-xl font-bold mt-0.5"
                                :class="
                                    (stats.orphan_participants_count || 0) > 0
                                        ? 'text-rose-600 dark:text-rose-400'
                                        : 'text-emerald-600 dark:text-emerald-400'
                                "
                            >
                                {{ stats.orphan_participants_count || 0 }}
                            </p>
                        </div>
                        <div
                            class="border-x border-slate-200 dark:border-slate-700"
                        >
                            <p class="text-slate-500 dark:text-slate-400">
                                Pendaftaran Sampah
                            </p>
                            <p
                                class="text-xl font-bold mt-0.5"
                                :class="
                                    (stats.orphan_enrollments_count || 0) > 0
                                        ? 'text-amber-600 dark:text-amber-400'
                                        : 'text-emerald-600 dark:text-emerald-400'
                                "
                            >
                                {{ stats.orphan_enrollments_count || 0 }}
                            </p>
                        </div>
                        <div>
                            <p class="text-slate-500 dark:text-slate-400">
                                Bekas Kelas Hapus
                            </p>
                            <p
                                class="text-xl font-bold mt-0.5"
                                :class="
                                    (stats.trashed_courses_count || 0) > 0
                                        ? 'text-amber-600 dark:text-amber-400'
                                        : 'text-emerald-600 dark:text-emerald-400'
                                "
                            >
                                {{ stats.trashed_courses_count || 0 }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="stats.orphan_count > 0"
                        class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-800 dark:text-rose-200 space-y-1.5"
                    >
                        <p class="font-bold">
                            Tindakan ini akan menghapus permanen dari database:
                        </p>
                        <ul class="list-disc pl-4 space-y-1">
                            <li>
                                Peserta yang sudah dikeluarkan atau berasal dari
                                kelas yang telah dihapus (tidak terdaftar di
                                kelas aktif mana pun).
                            </li>
                            <li>
                                Riwayat pendaftaran, progres belajar, kuis, dan
                                bekas kelas yang sudah berada di tong sampah.
                            </li>
                        </ul>
                    </div>

                    <div
                        v-else
                        class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 text-emerald-800 dark:text-emerald-200 flex items-center gap-2.5"
                    >
                        <CheckCircle2 class="w-5 h-5 shrink-0 text-emerald-600" />
                        <span>
                            Database saat ini sudah sinkron dan bersih (Total
                            Peserta Aktif:
                            <strong>{{ stats.total_participants || 0 }}</strong
                            >). Anda tetap dapat menjalankan sinkronisasi ulang
                            untuk memastikan kebersihan tabel relasi.
                        </span>
                    </div>
                </div>

                <div
                    class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3"
                >
                    <button
                        type="button"
                        @click="showSyncModal = false"
                        class="px-4 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="executeSyncParticipants"
                        :disabled="isSyncing"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition-colors disabled:opacity-50 cursor-pointer"
                    >
                        <Loader2
                            v-if="isSyncing"
                            class="w-4 h-4 animate-spin shrink-0"
                        />
                        <Trash2
                            v-else-if="stats.orphan_count > 0"
                            class="w-4 h-4 shrink-0"
                        />
                        <RefreshCw v-else class="w-4 h-4 shrink-0" />
                        <span>{{
                            isSyncing
                                ? "Membersihkan Database..."
                                : stats.orphan_count > 0
                                  ? "Ya, Sinkron & Hapus Permanen"
                                  : "Jalankan Sinkronisasi"
                        }}</span>
                    </button>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
