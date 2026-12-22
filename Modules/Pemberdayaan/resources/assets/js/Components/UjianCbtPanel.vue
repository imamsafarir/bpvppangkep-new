<script setup>
import { ref } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import { Button } from "@/Components/ui/button";
import { Input } from "@/Components/ui/input";
import { Badge } from "@/Components/ui/badge";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogFooter,
} from "@/Components/ui/dialog";
import {
    KeyRound,
    RefreshCw,
    Plus,
    Trash2,
    Pencil,
    ExternalLink,
    CheckCircle2,
    AlertTriangle,
    Unlock,
    FileCheck2,
    Copy,
    Check,
} from "lucide-vue-next";

const props = defineProps({
    canManage: { type: Boolean, default: false },
    kegiatan: { type: Object, required: true },
    soalUjian: { type: Array, default: () => [] },
    totalBobotUjian: { type: Number, default: 0 },
    sesiUjianList: { type: Array, default: () => [] },
    portalUjianUrl: { type: String, required: true },
});

// --- PENGATURAN UJIAN ---
const settingsForm = useForm({
    enable_wawancara: Boolean(props.kegiatan.enable_wawancara),
    enable_ujian: Boolean(props.kegiatan.enable_ujian),
    durasi_ujian_menit: props.kegiatan.durasi_ujian_menit || 60,
    acak_soal: Boolean(props.kegiatan.acak_soal),
    max_pelanggaran: props.kegiatan.max_pelanggaran || 3,
});

const saveSettings = () => {
    settingsForm.put(`/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}/ujian/settings`, {
        preserveScroll: true,
    });
};

// --- TOKEN ---
const copiedToken = ref(false);
const copyToken = () => {
    if (!props.kegiatan.ujian_token) return;
    navigator.clipboard?.writeText(props.kegiatan.ujian_token);
    copiedToken.value = true;
    setTimeout(() => (copiedToken.value = false), 2000);
};

const generateNewToken = () => {
    if (!confirm("Generate kode token baru? Token lama tidak akan bisa dipakai untuk login/resume baru.")) return;
    router.post(`/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}/ujian/token`, {}, { preserveScroll: true });
};

// --- MODAL SOAL (PG / ESSAY + GAMBAR) ---
const showSoalDialog = ref(false);
const editingSoal = ref(null);
const soalForm = useForm({
    tipe: "pg",
    pertanyaan: "",
    gambar_pertanyaan: null,
    opsi_a: "",
    gambar_a: null,
    opsi_b: "",
    gambar_b: null,
    opsi_c: "",
    gambar_c: null,
    opsi_d: "",
    gambar_d: null,
    kunci_jawaban: "A",
    bobot: 10,
});

const openCreateSoal = () => {
    editingSoal.value = null;
    soalForm.reset();
    soalForm.tipe = "pg";
    soalForm.kunci_jawaban = "A";
    soalForm.bobot = 10;
    showSoalDialog.value = true;
};

const openEditSoal = (s) => {
    editingSoal.value = s;
    soalForm.tipe = s.tipe;
    soalForm.pertanyaan = s.pertanyaan || "";
    soalForm.gambar_pertanyaan = null;
    soalForm.opsi_a = s.opsi_a || "";
    soalForm.gambar_a = null;
    soalForm.opsi_b = s.opsi_b || "";
    soalForm.gambar_b = null;
    soalForm.opsi_c = s.opsi_c || "";
    soalForm.gambar_c = null;
    soalForm.opsi_d = s.opsi_d || "";
    soalForm.gambar_d = null;
    soalForm.kunci_jawaban = s.kunci_jawaban || "A";
    soalForm.bobot = s.bobot || 10;
    showSoalDialog.value = true;
};

const submitSoal = () => {
    const url = editingSoal.value
        ? `/admin/pemberdayaan/seleksi/ujian/soal/${editingSoal.value.id}`
        : `/admin/pemberdayaan/seleksi/kegiatan/${props.kegiatan.id}/ujian/soal`;

    soalForm.post(url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showSoalDialog.value = false;
            soalForm.reset();
        },
    });
};

const deleteSoal = (s) => {
    if (!confirm("Hapus soal ujian ini?")) return;
    router.delete(`/admin/pemberdayaan/seleksi/ujian/soal/${s.id}`, { preserveScroll: true });
};

// --- KOREKSI ESSAY MODAL ---
const gradingSesi = ref(null);
const essayGrades = ref([]);

const openGradeEssay = (sesi) => {
    gradingSesi.value = sesi;
    essayGrades.value = (sesi.jawaban || [])
        .filter((j) => j.soal?.tipe === "essay")
        .map((j) => ({
            jawaban_id: j.id,
            pertanyaan: j.soal?.pertanyaan,
            bobot: j.soal?.bobot || 0,
            jawaban_essay: j.jawaban_essay || "(Tidak dijawab)",
            skor: j.skor !== null ? Number(j.skor) : 0,
            catatan_penilai: j.catatan_penilai || "",
        }));
};

const submitEssayGrades = () => {
    if (!gradingSesi.value || !essayGrades.value.length) return;
    router.post(
        `/admin/pemberdayaan/seleksi/ujian/sesi/${gradingSesi.value.id}/grade-essay`,
        { grades: essayGrades.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                gradingSesi.value = null;
            },
        }
    );
};

const unlockSesi = (sesi) => {
    router.post(`/admin/pemberdayaan/seleksi/ujian/sesi/${sesi.id}/unlock`, {}, { preserveScroll: true });
};

const formatSec = (s) => {
    const m = Math.floor((s || 0) / 60);
    const r = (s || 0) % 60;
    return `${m}m ${r}d`;
};
</script>

<template>
    <div class="space-y-5">
        <!-- Row 1: Pengaturan Ujian & Token Akses -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <!-- Pengaturan Mode & Durasi -->
            <div class="lg:col-span-7 rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs">
                <h3 class="text-sm font-bold text-zinc-900">Pengaturan Ujian CBT & Keamanan</h3>
                <form @submit.prevent="saveSettings" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <label class="flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 text-xs font-medium text-zinc-700">
                        <input type="checkbox" v-model="settingsForm.enable_ujian" :disabled="!canManage" class="rounded border-zinc-300 text-blue-600" />
                        Aktifkan Ujian CBT
                    </label>
                    <label class="flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 text-xs font-medium text-zinc-700">
                        <input type="checkbox" v-model="settingsForm.enable_wawancara" :disabled="!canManage" class="rounded border-zinc-300 text-blue-600" />
                        Aktifkan Wawancara
                    </label>
                    <label class="flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 text-xs font-medium text-zinc-700">
                        <input type="checkbox" v-model="settingsForm.acak_soal" :disabled="!canManage" class="rounded border-zinc-300 text-blue-600" />
                        Acak Urutan Soal
                    </label>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-zinc-600">Durasi (Menit)</label>
                        <Input v-model.number="settingsForm.durasi_ujian_menit" type="number" min="5" max="300" :disabled="!canManage" class="h-9 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-zinc-600">Maks Pelanggaran</label>
                        <Input v-model.number="settingsForm.max_pelanggaran" type="number" min="1" max="20" :disabled="!canManage" class="h-9 text-sm" />
                    </div>
                    <div class="flex items-end">
                        <Button v-if="canManage" type="submit" :disabled="settingsForm.processing" class="w-full h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                            Simpan Pengaturan
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Token Ujian & Link Portal -->
            <div class="lg:col-span-5 rounded-2xl border border-blue-200 bg-blue-50/40 p-5 shadow-2xs flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 text-sm font-bold text-zinc-900">
                        <KeyRound class="h-4 w-4 text-blue-600" />
                        Token Akses & Lanjut Ujian
                    </div>
                    <a :href="portalUjianUrl" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 hover:underline">
                        Buka Portal Peserta
                        <ExternalLink class="h-3.5 w-3.5" />
                    </a>
                </div>

                <div class="my-3 flex items-center justify-between rounded-xl border border-blue-200 bg-white px-4 py-3">
                    <span class="font-mono text-2xl font-black tracking-widest text-blue-700">
                        {{ kegiatan.ujian_token || "BELUM ADA" }}
                    </span>
                    <button
                        v-if="kegiatan.ujian_token"
                        type="button"
                        @click="copyToken"
                        class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs font-medium text-zinc-600 hover:bg-zinc-50"
                    >
                        <Check v-if="copiedToken" class="h-3.5 w-3.5 text-emerald-600" />
                        <Copy v-else class="h-3.5 w-3.5" />
                        {{ copiedToken ? "Disalin" : "Salin" }}
                    </button>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] text-zinc-500">
                        Dipakai untuk masuk baru atau lanjut setelah mati lampu/terkunci.
                    </span>
                    <Button
                        v-if="canManage"
                        size="sm"
                        @click="generateNewToken"
                        class="shrink-0 h-8 text-xs bg-zinc-900 hover:bg-zinc-800 text-white font-semibold"
                    >
                        <RefreshCw class="w-3.5 h-3.5 mr-1.5" />
                        Generate Token Baru
                    </Button>
                </div>
            </div>
        </div>

        <!-- Bobot Indicator & Header Bank Soal -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div
                :class="[
                    'flex items-center gap-2.5 rounded-xl border px-4 py-2.5 text-xs font-semibold',
                    totalBobotUjian === 100
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                        : 'border-amber-200 bg-amber-50 text-amber-800',
                ]"
            >
                <CheckCircle2 v-if="totalBobotUjian === 100" class="h-4 w-4 text-emerald-600" />
                <AlertTriangle v-else class="h-4 w-4 text-amber-600" />
                Total Bobot Soal Ujian: {{ totalBobotUjian }} / 100
            </div>

            <Button
                v-if="canManage"
                size="sm"
                @click="openCreateSoal"
                class="h-9 text-xs bg-blue-600 hover:bg-blue-700 text-white font-semibold"
            >
                <Plus class="w-4 h-4 mr-1.5" />
                Tambah Soal PG / Essay
            </Button>
        </div>

        <!-- Daftar Soal Ujian -->
        <div class="rounded-2xl border border-zinc-200 bg-white shadow-2xs overflow-hidden">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-600">
                    <tr>
                        <th class="px-4 py-3 w-12">No</th>
                        <th class="px-4 py-3 w-28">Tipe</th>
                        <th class="px-4 py-3">Pertanyaan & Media</th>
                        <th class="px-4 py-3 w-24">Kunci</th>
                        <th class="px-4 py-3 w-24">Bobot</th>
                        <th v-if="canManage" class="px-4 py-3 w-28 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr v-if="!soalUjian.length">
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-zinc-500">
                            Belum ada soal ujian CBT. Klik "Tambah Soal PG / Essay" untuk membuat soal teks atau gambar.
                        </td>
                    </tr>
                    <tr v-for="(s, idx) in soalUjian" :key="s.id">
                        <td class="px-4 py-3 font-medium text-zinc-500">{{ idx + 1 }}</td>
                        <td class="px-4 py-3">
                            <Badge :variant="s.tipe === 'pg' ? 'info' : 'secondary'" class="text-[11px] uppercase">
                                {{ s.tipe === "pg" ? "Pilihan Ganda" : "Essay" }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-zinc-900 font-medium line-clamp-2">{{ s.pertanyaan }}</div>
                            <img
                                v-if="s.gambar_pertanyaan_url"
                                :src="s.gambar_pertanyaan_url"
                                class="mt-1.5 h-14 rounded border border-zinc-200 object-contain"
                            />
                        </td>
                        <td class="px-4 py-3 font-mono font-bold text-emerald-700">
                            {{ s.tipe === "pg" ? s.kunci_jawaban : "-" }}
                        </td>
                        <td class="px-4 py-3 font-semibold text-blue-700">{{ s.bobot }}</td>
                        <td v-if="canManage" class="px-4 py-3 text-right">
                            <button @click="openEditSoal(s)" class="mr-2 rounded p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-blue-600">
                                <Pencil class="h-4 w-4" />
                            </button>
                            <button @click="deleteSoal(s)" class="rounded p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600">
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Monitoring Sesi Peserta & Koreksi Essay -->
        <div class="rounded-2xl border border-zinc-200 bg-white shadow-2xs overflow-hidden">
            <div class="border-b border-zinc-100 px-4 py-3 bg-zinc-50/50">
                <h3 class="text-sm font-bold text-zinc-900">
                    Monitoring Sesi Ujian Peserta & Koreksi Essay ({{ sesiUjianList.length }})
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase text-zinc-600">
                        <tr>
                            <th class="px-4 py-3">Peserta</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Sisa Waktu</th>
                            <th class="px-4 py-3">Pelanggaran</th>
                            <th class="px-4 py-3">Skor PG / Essay / Total</th>
                            <th v-if="canManage" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <tr v-if="!sesiUjianList.length">
                            <td colspan="6" class="px-4 py-8 text-center text-xs text-zinc-500">
                                Belum ada peserta yang masuk ke ruang ujian CBT.
                            </td>
                        </tr>
                        <tr v-for="sesi in sesiUjianList" :key="sesi.id">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-zinc-900">{{ sesi.peserta?.nama }}</div>
                                <div class="text-xs text-zinc-500">{{ sesi.peserta?.nomor_antrian }} &middot; NIK: {{ sesi.peserta?.nik || "-" }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :variant="sesi.status === 'selesai' ? 'success' : sesi.status === 'locked' ? 'destructive' : 'secondary'"
                                    class="text-[11px] uppercase"
                                >
                                    {{ sesi.status }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-zinc-700">{{ formatSec(sesi.remaining_seconds) }}</td>
                            <td class="px-4 py-3 text-xs font-bold" :class="sesi.violation_count > 0 ? 'text-rose-600' : 'text-zinc-500'">
                                {{ sesi.violation_count }}x
                            </td>
                            <td class="px-4 py-3 text-xs">
                                PG: <strong>{{ sesi.skor_pg }}</strong> &middot; Essay: <strong>{{ sesi.skor_essay }}</strong> &middot;
                                Total: <strong class="text-blue-700">{{ sesi.total_skor_ujian }}</strong>
                            </td>
                            <td v-if="canManage" class="px-4 py-3 text-right space-x-1.5">
                                <Button
                                    v-if="sesi.status === 'locked'"
                                    size="sm"
                                    variant="outline"
                                    @click="unlockSesi(sesi)"
                                    class="h-7 text-xs border-amber-300 text-amber-700"
                                >
                                    <Unlock class="w-3.5 h-3.5 mr-1" />
                                    Buka Kunci
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    @click="openGradeEssay(sesi)"
                                    class="h-7 text-xs border-blue-200 text-blue-700"
                                >
                                    <FileCheck2 class="w-3.5 h-3.5 mr-1" />
                                    Koreksi Essay
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- DIALOG TAMBAH / EDIT SOAL PG & ESSAY -->
        <Dialog :open="showSoalDialog" @update:open="showSoalDialog = $event">
            <DialogContent class="sm:max-w-[680px] max-h-[90vh] flex flex-col p-6">
                <DialogHeader>
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        {{ editingSoal ? "Edit Soal Ujian CBT" : "Tambah Soal Ujian CBT (PG / Essay)" }}
                    </DialogTitle>
                </DialogHeader>

                <form @submit.prevent="submitSoal" class="flex-1 min-h-0 flex flex-col gap-3 mt-2">
                    <div class="flex-1 min-h-0 overflow-y-auto pr-1 space-y-3">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Tipe Soal *</label>
                                <select v-model="soalForm.tipe" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm">
                                    <option value="pg">Pilihan Ganda (A/B/C/D)</option>
                                    <option value="essay">Essay</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Bobot Skor *</label>
                                <Input v-model.number="soalForm.bobot" type="number" min="1" max="100" required class="h-9 text-sm" />
                            </div>
                            <div v-if="soalForm.tipe === 'pg'">
                                <label class="mb-1 block text-xs font-semibold text-zinc-700">Kunci Jawaban *</label>
                                <select v-model="soalForm.kunci_jawaban" class="h-9 w-full rounded-md border border-zinc-200 px-3 text-sm font-bold">
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                    <option value="D">D</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Pertanyaan *</label>
                            <textarea v-model="soalForm.pertanyaan" rows="3" required class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Gambar Pertanyaan (Opsional)</label>
                            <input type="file" accept="image/*" @change="(e) => (soalForm.gambar_pertanyaan = e.target.files[0] || null)" class="w-full rounded-lg border border-zinc-200 p-1.5 text-xs" />
                        </div>

                        <!-- Opsi A, B, C, D (Teks + Gambar) -->
                        <div v-if="soalForm.tipe === 'pg'" class="space-y-3 border-t border-zinc-100 pt-3">
                            <div v-for="opt in ['a', 'b', 'c', 'd']" :key="opt" class="rounded-xl border border-zinc-200 p-3 space-y-2 bg-zinc-50/40">
                                <label class="block text-xs font-bold uppercase text-zinc-700">Opsi {{ opt.toUpperCase() }}</label>
                                <Input v-model="soalForm[`opsi_${opt}`]" :placeholder="`Teks pilihan ${opt.toUpperCase()} (opsional jika pakai gambar)`" class="h-8 text-sm bg-white" />
                                <input type="file" accept="image/*" @change="(e) => (soalForm[`gambar_${opt}`] = e.target.files[0] || null)" class="w-full rounded border border-zinc-200 bg-white p-1 text-xs" />
                            </div>
                        </div>
                    </div>

                    <DialogFooter class="shrink-0 pt-2 border-t border-zinc-100">
                        <Button type="button" variant="outline" @click="showSoalDialog = false">Batal</Button>
                        <Button type="submit" :disabled="soalForm.processing" class="bg-blue-600 hover:bg-blue-700 text-white">
                            Simpan Soal
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- DIALOG KOREKSI ESSAY -->
        <Dialog :open="Boolean(gradingSesi)" @update:open="(val) => { if (!val) gradingSesi = null; }">
            <DialogContent class="sm:max-w-[640px] max-h-[90vh] flex flex-col p-6">
                <DialogHeader v-if="gradingSesi">
                    <DialogTitle class="text-base font-bold text-zinc-900">
                        Koreksi Jawaban Essay: {{ gradingSesi.peserta?.nama }}
                    </DialogTitle>
                </DialogHeader>

                <div v-if="!essayGrades.length" class="py-8 text-center text-xs text-zinc-500">
                    Peserta ini tidak memiliki jawaban essay untuk dikoreksi.
                </div>
                <form v-else @submit.prevent="submitEssayGrades" class="flex-1 min-h-0 flex flex-col gap-3 mt-2">
                    <div class="flex-1 min-h-0 overflow-y-auto space-y-3 pr-1">
                        <div v-for="(g, i) in essayGrades" :key="g.jawaban_id" class="rounded-xl border border-zinc-200 p-3.5 space-y-2">
                            <div class="flex items-start justify-between gap-2 text-xs font-bold text-zinc-800">
                                <span>{{ i + 1 }}. {{ g.pertanyaan }}</span>
                                <span class="shrink-0 rounded bg-blue-50 px-2 py-0.5 text-blue-700">Maks {{ g.bobot }}</span>
                            </div>
                            <div class="rounded-lg bg-zinc-50 p-2.5 text-xs text-zinc-700 whitespace-pre-line">
                                {{ g.jawaban_essay }}
                            </div>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                                <div class="sm:col-span-3">
                                    <Input v-model.number="g.skor" type="number" min="0" :max="g.bobot" step="0.5" required class="h-8 text-sm font-bold" />
                                </div>
                                <div class="sm:col-span-9">
                                    <Input v-model="g.catatan_penilai" placeholder="Catatan penilai (opsional)" class="h-8 text-xs" />
                                </div>
                            </div>
                        </div>
                    </div>
                    <DialogFooter class="shrink-0 border-t border-zinc-100 pt-2">
                        <Button type="button" variant="outline" @click="gradingSesi = null">Batal</Button>
                        <Button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white">Simpan Nilai Essay</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
