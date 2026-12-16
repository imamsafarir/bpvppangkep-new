<script setup>
import { ref, watch } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
    ClipboardList,
    Users,
    HelpCircle,
    Upload,
    Download,
    Plus,
    Trash2,
    Pencil,
    Tv,
    UserCheck,
    Search,
    CheckCircle2,
    AlertTriangle,
    X,
} from "lucide-vue-next";

const props = defineProps({
    canManage: { type: Boolean, default: false },
    peserta: { type: Object, required: true },
    stats: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: "", status: "" }) },
    timSeleksi: { type: Array, default: () => [] },
    pegawaiOptions: { type: Array, default: () => [] },
    pertanyaan: { type: Array, default: () => [] },
    totalMaxScore: { type: Number, default: 0 },
    mejaAktif: { type: Array, default: () => [] },
    liveTvUrl: { type: String, required: true },
    timSeleksiDashboardUrl: { type: String, required: true },
});

const activeTab = ref("peserta");
const search = ref(props.filters.search || "");
const statusFilter = ref(props.filters.status || "");

let searchTimer = null;
const applyFilter = () => {
    router.get(
        "/admin/pemberdayaan/seleksi",
        { search: search.value, status: statusFilter.value },
        { preserveState: true, replace: true }
    );
};

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilter, 350);
});

// --- PESERTA MODAL ---
const showPesertaModal = ref(false);
const editingPeserta = ref(null);
const pesertaForm = useForm({
    kode_transaksi: "",
    nik: "",
    nama: "",
    no_hp: "",
    email: "",
    gender: "L",
    alamat: "",
    program_pelatihan: "",
    kejuruan: "",
    metode_pelatihan: "",
});

const openCreatePeserta = () => {
    editingPeserta.value = null;
    pesertaForm.reset();
    showPesertaModal.value = true;
};

const openEditPeserta = (item) => {
    editingPeserta.value = item;
    pesertaForm.kode_transaksi = item.kode_transaksi || "";
    pesertaForm.nik = item.nik || "";
    pesertaForm.nama = item.nama || "";
    pesertaForm.no_hp = item.no_hp || "";
    pesertaForm.email = item.email || "";
    pesertaForm.gender = item.gender || "L";
    pesertaForm.alamat = item.alamat || "";
    pesertaForm.program_pelatihan = item.program_pelatihan || "";
    pesertaForm.kejuruan = item.kejuruan || "";
    pesertaForm.metode_pelatihan = item.metode_pelatihan || "";
    showPesertaModal.value = true;
};

const submitPeserta = () => {
    if (editingPeserta.value) {
        pesertaForm.put(`/admin/pemberdayaan/seleksi/peserta/${editingPeserta.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showPesertaModal.value = false;
            },
        });
    } else {
        pesertaForm.post("/admin/pemberdayaan/seleksi/peserta", {
            preserveScroll: true,
            onSuccess: () => {
                showPesertaModal.value = false;
                pesertaForm.reset();
            },
        });
    }
};

const deletePeserta = (item) => {
    if (!confirm(`Hapus peserta "${item.nama}"?`)) return;
    router.delete(`/admin/pemberdayaan/seleksi/peserta/${item.id}`, { preserveScroll: true });
};

// --- IMPORT SIAPKERJA MODAL ---
const showImportModal = ref(false);
const importForm = useForm({ file: null });
const handleFileChange = (e) => {
    importForm.file = e.target.files[0] || null;
};
const submitImport = () => {
    importForm.post("/admin/pemberdayaan/seleksi/peserta/import", {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showImportModal.value = false;
            importForm.reset();
        },
    });
};

// --- TIM SELEKSI ---
const timForm = useForm({ user_id: "" });
const submitTim = () => {
    timForm.post("/admin/pemberdayaan/seleksi/tim", {
        preserveScroll: true,
        onSuccess: () => timForm.reset(),
    });
};
const removeTim = (item) => {
    if (!confirm(`Hapus ${item.user?.name} dari Tim Seleksi?`)) return;
    router.delete(`/admin/pemberdayaan/seleksi/tim/${item.id}`, { preserveScroll: true });
};

// --- PERTANYAAN SELEKSI ---
const editingPertanyaan = ref(null);
const pertanyaanForm = useForm({
    pertanyaan: "",
    max_score: 20,
    urutan: 1,
    is_active: true,
});

const startEditPertanyaan = (q) => {
    editingPertanyaan.value = q;
    pertanyaanForm.pertanyaan = q.pertanyaan;
    pertanyaanForm.max_score = q.max_score;
    pertanyaanForm.urutan = q.urutan;
    pertanyaanForm.is_active = Boolean(q.is_active);
};

const cancelEditPertanyaan = () => {
    editingPertanyaan.value = null;
    pertanyaanForm.reset();
};

const submitPertanyaan = () => {
    if (editingPertanyaan.value) {
        pertanyaanForm.put(`/admin/pemberdayaan/seleksi/pertanyaan/${editingPertanyaan.value.id}`, {
            preserveScroll: true,
            onSuccess: () => cancelEditPertanyaan(),
        });
    } else {
        pertanyaanForm.post("/admin/pemberdayaan/seleksi/pertanyaan", {
            preserveScroll: true,
            onSuccess: () => pertanyaanForm.reset(),
        });
    }
};

const deletePertanyaan = (q) => {
    if (!confirm("Hapus pertanyaan seleksi ini?")) return;
    router.delete(`/admin/pemberdayaan/seleksi/pertanyaan/${q.id}`, { preserveScroll: true });
};

const statusBadge = (st) => {
    if (st === "selesai") return "bg-emerald-100 text-emerald-700";
    if (st === "dipanggil" || st === "sedang_seleksi") return "bg-blue-100 text-blue-700";
    if (st === "tidak_hadir") return "bg-rose-100 text-rose-700";
    return "bg-amber-100 text-amber-700";
};

const statusLabel = (st) => {
    const map = {
        menunggu: "Menunggu",
        dipanggil: "Dipanggil",
        sedang_seleksi: "Sedang Seleksi",
        selesai: "Selesai",
        tidak_hadir: "Tidak Hadir",
    };
    return map[st] || st;
};
</script>

<template>
    <Head title="Seleksi - Bidang Pemberdayaan" />

    <DashboardLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        Seleksi Bidang Pemberdayaan
                    </h1>
                    <p class="text-sm text-slate-500">
                        Kelola peserta seleksi, import SIAPKerja Kemnaker, tim seleksi, dan bank pertanyaan (Total Skor 100).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="timSeleksiDashboardUrl"
                        class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3.5 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100"
                    >
                        <UserCheck class="h-4 w-4" />
                        Dashboard Tim Seleksi
                    </Link>
                    <a
                        :href="liveTvUrl"
                        target="_blank"
                        class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800"
                    >
                        <Tv class="h-4 w-4" />
                        Buka Live TV Antrian
                    </a>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 gap-4 md:grid-cols-5">
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-xs font-medium text-slate-500">Total Peserta</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ stats.total }}</div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 shadow-sm">
                    <div class="text-xs font-medium text-amber-700">Menunggu</div>
                    <div class="mt-1 text-2xl font-bold text-amber-800">{{ stats.menunggu }}</div>
                </div>
                <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-4 shadow-sm">
                    <div class="text-xs font-medium text-blue-700">Dipanggil / Seleksi</div>
                    <div class="mt-1 text-2xl font-bold text-blue-800">{{ stats.sedang_seleksi }}</div>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-sm">
                    <div class="text-xs font-medium text-emerald-700">Selesai</div>
                    <div class="mt-1 text-2xl font-bold text-emerald-800">{{ stats.selesai }}</div>
                </div>
                <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-4 shadow-sm">
                    <div class="text-xs font-medium text-rose-700">Tidak Hadir</div>
                    <div class="mt-1 text-2xl font-bold text-rose-800">{{ stats.tidak_hadir }}</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="border-b border-slate-200">
                <nav class="-mb-px flex gap-6">
                    <button
                        @click="activeTab = 'peserta'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'peserta'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-slate-500 hover:text-slate-700',
                        ]"
                    >
                        <ClipboardList class="h-4 w-4" />
                        Data Peserta ({{ stats.total }})
                    </button>
                    <button
                        @click="activeTab = 'tim'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'tim'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-slate-500 hover:text-slate-700',
                        ]"
                    >
                        <Users class="h-4 w-4" />
                        Tim Seleksi ({{ timSeleksi.length }})
                    </button>
                    <button
                        @click="activeTab = 'pertanyaan'"
                        :class="[
                            'inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors',
                            activeTab === 'pertanyaan'
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-slate-500 hover:text-slate-700',
                        ]"
                    >
                        <HelpCircle class="h-4 w-4" />
                        Bank Pertanyaan
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-xs font-semibold',
                                totalMaxScore === 100
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-amber-100 text-amber-700',
                            ]"
                        >
                            {{ totalMaxScore }}/100
                        </span>
                    </button>
                </nav>
            </div>

            <!-- TAB 1: DATA PESERTA -->
            <div v-if="activeTab === 'peserta'" class="space-y-4">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div class="flex flex-1 flex-wrap items-center gap-2">
                        <div class="relative w-full sm:w-72">
                            <Search class="absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari nama, NIK, no antrian, program..."
                                class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                        <select
                            v-model="statusFilter"
                            @change="applyFilter"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                        >
                            <option value="">Semua Status</option>
                            <option value="menunggu">Menunggu</option>
                            <option value="dipanggil">Dipanggil</option>
                            <option value="sedang_seleksi">Sedang Seleksi</option>
                            <option value="selesai">Selesai</option>
                            <option value="tidak_hadir">Tidak Hadir</option>
                        </select>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            :href="`/admin/pemberdayaan/seleksi/peserta/export${statusFilter ? `?status=${statusFilter}` : ''}`"
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            <Download class="h-4 w-4" />
                            Download SIAPKerja
                        </a>
                        <button
                            v-if="canManage"
                            @click="showImportModal = true"
                            class="inline-flex items-center gap-2 rounded-lg border border-emerald-600 bg-emerald-50 px-3.5 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100"
                        >
                            <Upload class="h-4 w-4" />
                            Import SIAPKerja
                        </button>
                        <button
                            v-if="canManage"
                            @click="openCreatePeserta"
                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-blue-700"
                        >
                            <Plus class="h-4 w-4" />
                            Tambah Peserta
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Antrian</th>
                                <th class="px-4 py-3">Peserta & NIK</th>
                                <th class="px-4 py-3">Kontak</th>
                                <th class="px-4 py-3">Program / Kejuruan</th>
                                <th class="px-4 py-3">Status & Meja</th>
                                <th class="px-4 py-3">Skor</th>
                                <th v-if="canManage" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="!peserta.data.length">
                                <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                                    Belum ada data peserta seleksi. Silakan tambah manual atau import file SIAPKerja.
                                </td>
                            </tr>
                            <tr v-for="item in peserta.data" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 font-mono font-bold text-slate-900">
                                    {{ item.nomor_antrian }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ item.nama }}</div>
                                    <div class="text-xs text-slate-500">
                                        NIK: {{ item.nik || "-" }}
                                        <span v-if="item.kode_transaksi"> &middot; {{ item.kode_transaksi }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div>{{ item.no_hp || "-" }}</div>
                                    <div class="text-slate-400">{{ item.email || "-" }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-medium text-slate-800">{{ item.program_pelatihan || "-" }}</div>
                                    <div class="text-slate-500">{{ item.kejuruan || "-" }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="[
                                            'inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                            statusBadge(item.status),
                                        ]"
                                    >
                                        {{ statusLabel(item.status) }}
                                    </span>
                                    <div v-if="item.meja" class="mt-1 text-xs text-slate-500">
                                        {{ item.meja.nama_meja }} ({{ item.meja.lokasi }})
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">
                                    {{ item.total_skor !== null ? `${item.total_skor} / 100` : "-" }}
                                </td>
                                <td v-if="canManage" class="whitespace-nowrap px-4 py-3 text-right">
                                    <button
                                        @click="openEditPeserta(item)"
                                        class="mr-2 rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-blue-600"
                                        title="Edit"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </button>
                                    <button
                                        @click="deletePeserta(item)"
                                        class="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                                        title="Hapus"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="peserta.links && peserta.links.length > 3" class="flex flex-wrap justify-end gap-1">
                    <Link
                        v-for="(link, idx) in peserta.links"
                        :key="idx"
                        :href="link.url || '#'"
                        v-html="link.label"
                        :class="[
                            'rounded-md border px-3 py-1.5 text-xs font-medium',
                            link.active
                                ? 'border-blue-600 bg-blue-600 text-white'
                                : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
                            !link.url ? 'pointer-events-none opacity-50' : '',
                        ]"
                    />
                </div>
            </div>

            <!-- TAB 2: TIM SELEKSI -->
            <div v-if="activeTab === 'tim'" class="space-y-4">
                <div v-if="canManage" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-900">Tambah Pegawai ke Tim Seleksi</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Pegawai yang ditambahkan otomatis mendapatkan akses role <code>tim_seleksi_pemberdayaan</code> untuk membuka Dashboard Tim Seleksi & membuat meja seleksi.
                    </p>
                    <form @submit.prevent="submitTim" class="mt-3 flex flex-col gap-3 sm:flex-row">
                        <select
                            v-model="timForm.user_id"
                            required
                            class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                        >
                            <option value="">-- Pilih Pegawai --</option>
                            <option v-for="u in pegawaiOptions" :key="u.id" :value="u.id">
                                {{ u.name }} ({{ u.email }})
                            </option>
                        </select>
                        <button
                            type="submit"
                            :disabled="timForm.processing"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            <Plus class="h-4 w-4" />
                            Tambahkan
                        </button>
                    </form>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Nama Pegawai</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">Status</th>
                                <th v-if="canManage" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="!timSeleksi.length">
                                <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada pegawai yang ditugaskan sebagai Tim Seleksi.
                                </td>
                            </tr>
                            <tr v-for="t in timSeleksi" :key="t.id">
                                <td class="px-4 py-3 font-medium text-slate-900">{{ t.user?.name }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ t.user?.email }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                        Aktif
                                    </span>
                                </td>
                                <td v-if="canManage" class="px-4 py-3 text-right">
                                    <button
                                        @click="removeTim(t)"
                                        class="rounded p-1.5 text-rose-600 hover:bg-rose-50"
                                        title="Hapus dari Tim Seleksi"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: BANK PERTANYAAN -->
            <div v-if="activeTab === 'pertanyaan'" class="space-y-4">
                <!-- Total Score Indicator -->
                <div
                    :class="[
                        'flex items-center justify-between rounded-xl border p-4',
                        totalMaxScore === 100
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                            : 'border-amber-200 bg-amber-50 text-amber-800',
                    ]"
                >
                    <div class="flex items-center gap-3">
                        <CheckCircle2 v-if="totalMaxScore === 100" class="h-5 w-5 text-emerald-600" />
                        <AlertTriangle v-else class="h-5 w-5 text-amber-600" />
                        <div>
                            <div class="text-sm font-semibold">
                                Total Bobot Skor Pertanyaan Aktif: {{ totalMaxScore }} / 100
                            </div>
                            <div class="text-xs opacity-90">
                                <template v-if="totalMaxScore === 100">
                                    Bobot sudah tepat 100. Tim Seleksi siap melakukan penilaian.
                                </template>
                                <template v-else>
                                    Pastikan total bobot pertanyaan aktif tepat <strong>100</strong> (sisa: {{ 100 - totalMaxScore }} poin) agar tidak terjadi skor ganjil/tidak bulat.
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Tambah/Edit Pertanyaan -->
                <div v-if="canManage" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-900">
                        {{ editingPertanyaan ? "Edit Pertanyaan Seleksi" : "Tambah Pertanyaan Seleksi" }}
                    </h3>
                    <form @submit.prevent="submitPertanyaan" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
                        <div class="md:col-span-7">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Pertanyaan</label>
                            <input
                                v-model="pertanyaanForm.pertanyaan"
                                type="text"
                                required
                                placeholder="Contoh: Motivasi mengikuti pelatihan dan rencana setelah lulus"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Bobot Maks (1-100)</label>
                            <input
                                v-model.number="pertanyaanForm.max_score"
                                type="number"
                                min="1"
                                max="100"
                                required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                            />
                        </div>
                        <div class="md:col-span-3 flex items-end gap-2">
                            <button
                                type="submit"
                                :disabled="pertanyaanForm.processing"
                                class="flex-1 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                            >
                                {{ editingPertanyaan ? "Simpan" : "Tambah" }}
                            </button>
                            <button
                                v-if="editingPertanyaan"
                                type="button"
                                @click="cancelEditPertanyaan"
                                class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Daftar Pertanyaan -->
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                            <tr>
                                <th class="px-4 py-3 w-16">No</th>
                                <th class="px-4 py-3">Pertanyaan</th>
                                <th class="px-4 py-3 w-32">Bobot Maks</th>
                                <th v-if="canManage" class="px-4 py-3 w-28 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="!pertanyaan.length">
                                <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada pertanyaan seleksi. Tambahkan pertanyaan dengan total bobot tepat 100.
                                </td>
                            </tr>
                            <tr v-for="(q, idx) in pertanyaan" :key="q.id">
                                <td class="px-4 py-3 font-medium text-slate-500">{{ idx + 1 }}</td>
                                <td class="px-4 py-3 text-slate-900">{{ q.pertanyaan }}</td>
                                <td class="px-4 py-3 font-semibold text-blue-700">{{ q.max_score }} poin</td>
                                <td v-if="canManage" class="px-4 py-3 text-right">
                                    <button
                                        @click="startEditPertanyaan(q)"
                                        class="mr-2 rounded p-1.5 text-slate-500 hover:bg-slate-100 hover:text-blue-600"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </button>
                                    <button
                                        @click="deletePertanyaan(q)"
                                        class="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH / EDIT PESERTA -->
        <div
            v-if="showPesertaModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
        >
            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-lg font-semibold text-slate-900">
                        {{ editingPeserta ? "Edit Peserta Seleksi" : "Tambah Peserta Seleksi" }}
                    </h3>
                    <button @click="showPesertaModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form @submit.prevent="submitPeserta" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Nama Lengkap *</label>
                        <input
                            v-model="pesertaForm.nama"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">NIK</label>
                        <input
                            v-model="pesertaForm.nik"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Kode Transaksi SIAPKerja</label>
                        <input
                            v-model="pesertaForm.kode_transaksi"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">No HP</label>
                        <input
                            v-model="pesertaForm.no_hp"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Email</label>
                        <input
                            v-model="pesertaForm.email"
                            type="email"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Jenis Kelamin</label>
                        <select
                            v-model="pesertaForm.gender"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Kejuruan</label>
                        <input
                            v-model="pesertaForm.kejuruan"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Program Pelatihan</label>
                        <input
                            v-model="pesertaForm.program_pelatihan"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Alamat</label>
                        <textarea
                            v-model="pesertaForm.alamat"
                            rows="2"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="sm:col-span-2 mt-2 flex justify-end gap-2">
                        <button
                            type="button"
                            @click="showPesertaModal = false"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="pesertaForm.processing"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL IMPORT SIAPKERJA -->
        <div
            v-if="showImportModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-lg font-semibold text-slate-900">Import Data SIAPKerja Kemnaker</h3>
                    <button @click="showImportModal = false" class="text-slate-400 hover:text-slate-600">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form @submit.prevent="submitImport" class="mt-4 space-y-4">
                    <p class="text-xs text-slate-600">
                        Unggah file hasil export transaksi SIAPKerja (<code>.xlsx</code> atau <code>.csv</code>). Sistem otomatis membaca isi formula (<code>="..."</code>) dan membersihkan tanda petik (<code>'</code>) agar NIK, No HP, dan Kode Transaksi tidak menjadi 0/kosong.
                    </p>
                    <input
                        type="file"
                        accept=".xlsx,.csv,.txt"
                        required
                        @change="handleFileChange"
                        class="w-full rounded-lg border border-slate-300 p-2 text-sm"
                    />
                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            @click="showImportModal = false"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="importForm.processing || !importForm.file"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50"
                        >
                            {{ importForm.processing ? "Mengimpor..." : "Import Sekarang" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </DashboardLayout>
</template>
