<script setup>
import { ref, computed } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
    MapPin,
    Megaphone,
    CheckCircle2,
    AlertTriangle,
    Tv,
    UserX,
    RotateCcw,
    ClipboardCheck,
} from "lucide-vue-next";

const props = defineProps({
    myMeja: { type: Array, default: () => [] },
    activeMeja: { type: Object, default: null },
    pesertaDiMeja: { type: Array, default: () => [] },
    antrianMenunggu: { type: Array, default: () => [] },
    riwayatSelesai: { type: Array, default: () => [] },
    pertanyaan: { type: Array, default: () => [] },
    totalMaxScore: { type: Number, default: 0 },
    liveTvUrl: { type: String, required: true },
});

// --- SETUP MEJA ---
const mejaForm = useForm({
    nama_meja: props.activeMeja?.nama_meja || "",
    lokasi: props.activeMeja?.lokasi || "",
});

const submitMeja = () => {
    if (props.activeMeja) {
        mejaForm.put(`/admin/pemberdayaan/tim-seleksi/meja/${props.activeMeja.id}`, {
            preserveScroll: true,
        });
    } else {
        mejaForm.post("/admin/pemberdayaan/tim-seleksi/meja", {
            preserveScroll: true,
        });
    }
};

// --- PANGGIL 1 ATAU LEBIH PESERTA ---
const selectedIds = ref([]);
const callForm = useForm({
    meja_id: props.activeMeja?.id || null,
    peserta_ids: [],
});

const callSelected = () => {
    if (!props.activeMeja || !selectedIds.value.length) return;
    callForm.meja_id = props.activeMeja.id;
    callForm.peserta_ids = selectedIds.value;
    callForm.post("/admin/pemberdayaan/tim-seleksi/panggil", {
        preserveScroll: true,
        onSuccess: () => {
            selectedIds.value = [];
        },
    });
};

// --- PENILAIAN PESERTA ---
const scoringPeserta = ref(null);
const scoreInputs = ref({});
const catatanSeleksi = ref("");

const openScoring = (peserta) => {
    scoringPeserta.value = peserta;
    catatanSeleksi.value = peserta.catatan_seleksi || "";
    const map = {};
    props.pertanyaan.forEach((q) => {
        const existing = peserta.nilai?.find((n) => n.pertanyaan_id === q.id);
        map[q.id] = {
            pertanyaan_id: q.id,
            skor: existing ? Number(existing.skor) : 0,
            catatan: existing?.catatan || "",
        };
    });
    scoreInputs.value = map;
};

const liveTotalScore = computed(() => {
    return Object.values(scoreInputs.value).reduce((sum, item) => sum + (Number(item.skor) || 0), 0);
});

const submitNilai = () => {
    if (!scoringPeserta.value) return;
    router.post(
        `/admin/pemberdayaan/tim-seleksi/peserta/${scoringPeserta.value.id}/nilai`,
        {
            scores: Object.values(scoreInputs.value),
            catatan_seleksi: catatanSeleksi.value,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                scoringPeserta.value = null;
            },
        }
    );
};

const changeStatus = (peserta, status) => {
    router.patch(
        `/admin/pemberdayaan/tim-seleksi/peserta/${peserta.id}/status`,
        { status },
        { preserveScroll: true }
    );
};
</script>

<template>
    <Head title="Dashboard Tim Seleksi - Bidang Pemberdayaan" />

    <DashboardLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        Dashboard Tim Seleksi
                    </h1>
                    <p class="text-sm text-slate-500">
                        Setup meja seleksi Anda, panggil 1 atau lebih peserta dari antrian, lalu input penilaian.
                    </p>
                </div>
                <a
                    :href="liveTvUrl"
                    target="_blank"
                    class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800"
                >
                    <Tv class="h-4 w-4" />
                    Lihat Live TV Antrian
                </a>
            </div>

            <!-- Warning if totalMaxScore != 100 -->
            <div
                v-if="totalMaxScore !== 100"
                class="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"
            >
                <AlertTriangle class="h-5 w-5 shrink-0 text-amber-600" />
                <div>
                    Total bobot pertanyaan aktif saat ini <strong>{{ totalMaxScore }} / 100</strong>. Minta Admin Pemberdayaan menyetel total bobot tepat <strong>100</strong> sebelum menyimpan nilai.
                </div>
            </div>

            <!-- Setup Meja Seleksi -->
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                    <MapPin class="h-4 w-4 text-blue-600" />
                    {{ activeMeja ? "Pengaturan Meja Seleksi Aktif" : "Buat Meja Seleksi Anda" }}
                </div>
                <form @submit.prevent="submitMeja" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
                    <div class="md:col-span-4">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Nama Meja</label>
                        <input
                            v-model="mejaForm.nama_meja"
                            required
                            placeholder="Contoh: Meja 1"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="md:col-span-6">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Lokasi Meja</label>
                        <input
                            v-model="mejaForm.lokasi"
                            required
                            placeholder="Contoh: Aula Utama Lt. 1 / Ruang Wawancara A"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="md:col-span-2 flex items-end">
                        <button
                            type="submit"
                            :disabled="mejaForm.processing"
                            class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            {{ activeMeja ? "Update Meja" : "Aktifkan Meja" }}
                        </button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Kiri: Antrian Menunggu (Multi-Select Panggil) -->
                <div class="lg:col-span-5 space-y-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">
                                    Antrian Menunggu ({{ antrianMenunggu.length }})
                                </h2>
                                <p class="text-xs text-slate-500">Centang 1 atau lebih peserta untuk dipanggil</p>
                            </div>
                            <button
                                @click="callSelected"
                                :disabled="!activeMeja || !selectedIds.length || callForm.processing"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                            >
                                <Megaphone class="h-3.5 w-3.5" />
                                Panggil ({{ selectedIds.length }})
                            </button>
                        </div>

                        <div class="mt-3 max-h-[420px] space-y-2 overflow-y-auto pr-1">
                            <div
                                v-if="!antrianMenunggu.length"
                                class="py-8 text-center text-xs text-slate-500"
                            >
                                Tidak ada peserta dalam antrian menunggu.
                            </div>
                            <label
                                v-for="p in antrianMenunggu"
                                :key="p.id"
                                class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3 hover:bg-slate-50"
                            >
                                <input
                                    type="checkbox"
                                    :value="p.id"
                                    v-model="selectedIds"
                                    class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600"
                                />
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate text-sm font-semibold text-slate-900">
                                            {{ p.nama }}
                                        </span>
                                        <span class="rounded bg-amber-100 px-2 py-0.5 font-mono text-xs font-bold text-amber-800">
                                            {{ p.nomor_antrian }}
                                        </span>
                                    </div>
                                    <div class="mt-0.5 truncate text-xs text-slate-500">
                                        {{ p.program_pelatihan || p.kejuruan || "-" }}
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Kanan: Peserta Sedang di Meja Saya -->
                <div class="lg:col-span-7 space-y-4">
                    <div class="rounded-xl border border-blue-200 bg-white p-4 shadow-sm">
                        <h2 class="border-b border-slate-100 pb-3 text-sm font-semibold text-slate-900">
                            Peserta di Meja Saya ({{ pesertaDiMeja.length }})
                        </h2>

                        <div
                            v-if="!pesertaDiMeja.length"
                            class="py-10 text-center text-sm text-slate-500"
                        >
                            Belum ada peserta yang dipanggil ke meja Anda. Pilih peserta dari daftar antrian di sebelah kiri.
                        </div>

                        <div v-else class="mt-3 space-y-3">
                            <div
                                v-for="p in pesertaDiMeja"
                                :key="p.id"
                                class="rounded-xl border border-slate-200 bg-slate-50/70 p-4"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="rounded bg-blue-600 px-2 py-0.5 font-mono text-xs font-bold text-white">
                                                {{ p.nomor_antrian }}
                                            </span>
                                            <span class="text-base font-bold text-slate-900">{{ p.nama }}</span>
                                        </div>
                                        <div class="mt-1 text-xs text-slate-600">
                                            NIK: {{ p.nik || "-" }} &middot; HP: {{ p.no_hp || "-" }}
                                        </div>
                                        <div class="text-xs text-slate-500">
                                            {{ p.program_pelatihan || "-" }} ({{ p.kejuruan || "-" }})
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button
                                            @click="openScoring(p)"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                        >
                                            <ClipboardCheck class="h-3.5 w-3.5" />
                                            Nilai Peserta
                                        </button>
                                        <button
                                            @click="changeStatus(p, 'tidak_hadir')"
                                            class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100"
                                        >
                                            <UserX class="h-3.5 w-3.5" />
                                            Tidak Hadir
                                        </button>
                                        <button
                                            @click="changeStatus(p, 'menunggu')"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100"
                                        >
                                            <RotateCcw class="h-3.5 w-3.5" />
                                            Kembalikan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Riwayat Selesai -->
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <h2 class="border-b border-slate-100 pb-3 text-sm font-semibold text-slate-900">
                            Riwayat Penilaian Terbaru ({{ riwayatSelesai.length }})
                        </h2>
                        <div v-if="!riwayatSelesai.length" class="py-6 text-center text-xs text-slate-500">
                            Belum ada peserta yang selesai dinilai.
                        </div>
                        <div v-else class="mt-2 divide-y divide-slate-100">
                            <div
                                v-for="r in riwayatSelesai"
                                :key="r.id"
                                class="flex items-center justify-between py-2.5 text-sm"
                            >
                                <div>
                                    <span class="mr-2 font-mono text-xs font-bold text-slate-500">{{ r.nomor_antrian }}</span>
                                    <span class="font-medium text-slate-900">{{ r.nama }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                    <CheckCircle2 class="h-3.5 w-3.5" />
                                    {{ r.total_skor }} / 100
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL PENILAIAN PESERTA -->
        <div
            v-if="scoringPeserta"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
        >
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">
                            Penilaian: {{ scoringPeserta.nama }}
                        </h3>
                        <p class="text-xs text-slate-500">
                            Antrian {{ scoringPeserta.nomor_antrian }} &middot; Total Skor Saat Ini:
                            <strong class="text-blue-700">{{ liveTotalScore }} / 100</strong>
                        </p>
                    </div>
                </div>

                <form @submit.prevent="submitNilai" class="mt-4 space-y-4">
                    <div
                        v-for="(q, idx) in pertanyaan"
                        :key="q.id"
                        class="rounded-xl border border-slate-200 p-3.5"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="text-sm font-medium text-slate-900">
                                {{ idx + 1 }}. {{ q.pertanyaan }}
                            </div>
                            <span class="shrink-0 rounded bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700">
                                Maks {{ q.max_score }}
                            </span>
                        </div>
                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-12">
                            <div class="sm:col-span-3">
                                <input
                                    v-model.number="scoreInputs[q.id].skor"
                                    type="number"
                                    min="0"
                                    :max="q.max_score"
                                    step="0.5"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold"
                                />
                            </div>
                            <div class="sm:col-span-9">
                                <input
                                    v-model="scoreInputs[q.id].catatan"
                                    type="text"
                                    placeholder="Catatan singkat (opsional)"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                                />
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Catatan Umum Seleksi</label>
                        <textarea
                            v-model="catatanSeleksi"
                            rows="2"
                            placeholder="Kesimpulan / rekomendasi pewawancara..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-100 pt-4">
                        <div class="text-sm font-bold text-slate-900">
                            Total Skor: <span class="text-blue-600">{{ liveTotalScore }}</span> / 100
                        </div>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="scoringPeserta = null"
                                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="totalMaxScore !== 100"
                                class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                            >
                                Simpan Nilai & Selesai
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </DashboardLayout>
</template>
