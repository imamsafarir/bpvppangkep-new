<script setup>
import { ref } from "vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import { Button } from "@/Components/ui/button";
import { Input } from "@/Components/ui/input";
import {
    Award,
    CheckCircle2,
    AlertCircle,
    LogOut,
    Download,
    Camera,
    Clock,
} from "lucide-vue-next";

const props = defineProps({
    kelas: { type: Object, required: true },
    peserta: { type: Object, required: true },
    sertifikat: { type: Object, required: true },
});

const page = usePage();
const buktiPreview = ref(null);

const form = useForm({
    ambil_penyelenggara: !props.sertifikat.penyelenggara_diambil_at,
    ambil_lsp: Boolean(props.sertifikat.lsp_ready && !props.sertifikat.lsp_diambil_at),
    nama_penerima: props.peserta.nama || "",
    bukti_foto: null,
    catatan: "",
});

const onFileChange = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    form.bukti_foto = file;
    if (file.type.startsWith("image/")) {
        buktiPreview.value = URL.createObjectURL(file);
    } else {
        buktiPreview.value = "PDF";
    }
};

const submitKonfirmasi = () => {
    form.post("/pemberdayaan/sertifikat/simpan", {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.bukti_foto = null;
            buktiPreview.value = null;
        },
    });
};

const logout = () => {
    router.post("/pemberdayaan/sertifikat/keluar");
};

const formatDateTimeId = (val) => {
    if (!val) return "";
    try {
        return new Date(val).toLocaleString("id-ID", {
            day: "2-digit",
            month: "short",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
        });
    } catch {
        return val;
    }
};
</script>

<template>
    <Head :title="`Pengambilan Sertifikat - ${peserta.nama}`" />

    <div class="min-h-screen bg-zinc-50 pb-14">
        <header class="sticky top-0 z-20 border-b border-zinc-200 bg-white/95 backdrop-blur-xs">
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                        <Award class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-extrabold text-zinc-900">
                            Konfirmasi Pengambilan Sertifikat
                        </h1>
                        <p class="truncate text-[11px] text-zinc-500">
                            {{ peserta.nama }} &middot; NIK: {{ peserta.nik }}
                        </p>
                    </div>
                </div>

                <Button type="button" variant="outline" size="sm" @click="logout" class="h-8 text-xs border-zinc-200 text-zinc-700">
                    <LogOut class="w-3.5 h-3.5 mr-1.5" />
                    Keluar
                </Button>
            </div>
        </header>

        <main class="mx-auto max-w-3xl px-4 pt-5 space-y-5">
            <!-- Info Kelas -->
            <div class="rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-600 to-teal-600 p-5 text-white shadow-md">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-100">
                    {{ kelas.nama_kelas }} {{ kelas.batch ? `· ${kelas.batch}` : "" }}
                </div>
                <h2 class="mt-1 text-lg sm:text-xl font-extrabold">{{ kelas.program_pelatihan }}</h2>
                <p class="mt-1 text-xs text-emerald-50">Peserta: <strong>{{ peserta.nama }}</strong></p>
            </div>

            <!-- Flash -->
            <div
                v-if="page.props.flash?.success"
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-800"
            >
                <CheckCircle2 class="h-4 w-4 text-emerald-600 shrink-0 mt-0.5" />
                <span class="font-semibold">{{ page.props.flash.success }}</span>
            </div>

            <!-- Status 2 Jenis Sertifikat -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- 1. Sertifikat Penyelenggara -->
                <div class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-zinc-900">1. Sertifikat Penyelenggara</span>
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                sertifikat.penyelenggara_diambil_at
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : sertifikat.penyelenggara_ready
                                      ? 'bg-blue-100 text-blue-800'
                                      : 'bg-zinc-100 text-zinc-600',
                            ]"
                        >
                            {{
                                sertifikat.penyelenggara_diambil_at
                                    ? "Sudah Diambil ✓"
                                    : sertifikat.penyelenggara_ready
                                      ? "Siap Diambil"
                                      : "Dalam Proses"
                            }}
                        </span>
                    </div>
                    <div class="text-xs text-zinc-600">
                        No. Sertifikat: <strong class="font-mono text-zinc-900">{{ sertifikat.penyelenggara_nomor || "-" }}</strong>
                    </div>
                    <div v-if="sertifikat.penyelenggara_diambil_at" class="rounded-lg bg-emerald-50 border border-emerald-200 p-2.5 text-[11px] text-emerald-800 space-y-1">
                        <div class="flex items-center gap-1 font-bold">
                            <Clock class="w-3 h-3" />
                            Diambil: {{ formatDateTimeId(sertifikat.penyelenggara_diambil_at) }}
                        </div>
                        <div>Penerima: <strong>{{ sertifikat.penyelenggara_penerima || peserta.nama }}</strong></div>
                        <a
                            v-if="sertifikat.penyelenggara_bukti_url"
                            :href="sertifikat.penyelenggara_bukti_url"
                            target="_blank"
                            class="inline-block text-emerald-700 font-bold underline"
                        >
                            Lihat Bukti Pengambilan
                        </a>
                    </div>
                    <a
                        v-if="sertifikat.penyelenggara_file_url"
                        :href="sertifikat.penyelenggara_file_url"
                        target="_blank"
                        download
                        class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700 hover:bg-blue-100"
                    >
                        <Download class="w-3.5 h-3.5" />
                        Unduh Softfile Sertifikat Penyelenggara
                    </a>
                </div>

                <!-- 2. Sertifikat LSP -->
                <div class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-zinc-900">2. Sertifikat LSP (Kompetensi)</span>
                        <span
                            :class="[
                                'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                sertifikat.lsp_diambil_at
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : sertifikat.lsp_ready
                                      ? 'bg-blue-100 text-blue-800'
                                      : 'bg-zinc-100 text-zinc-600',
                            ]"
                        >
                            {{
                                sertifikat.lsp_diambil_at
                                    ? "Sudah Diambil ✓"
                                    : sertifikat.lsp_ready
                                      ? "Siap Diambil"
                                      : "Belum / Menunggu LSP"
                            }}
                        </span>
                    </div>
                    <div class="text-xs text-zinc-600">
                        No. Sertifikat LSP: <strong class="font-mono text-zinc-900">{{ sertifikat.lsp_nomor || "-" }}</strong>
                    </div>
                    <div v-if="sertifikat.lsp_diambil_at" class="rounded-lg bg-emerald-50 border border-emerald-200 p-2.5 text-[11px] text-emerald-800 space-y-1">
                        <div class="flex items-center gap-1 font-bold">
                            <Clock class="w-3 h-3" />
                            Diambil: {{ formatDateTimeId(sertifikat.lsp_diambil_at) }}
                        </div>
                        <div>Penerima: <strong>{{ sertifikat.lsp_penerima || peserta.nama }}</strong></div>
                        <a
                            v-if="sertifikat.lsp_bukti_url"
                            :href="sertifikat.lsp_bukti_url"
                            target="_blank"
                            class="inline-block text-emerald-700 font-bold underline"
                        >
                            Lihat Bukti Pengambilan
                        </a>
                    </div>
                    <a
                        v-if="sertifikat.lsp_file_url"
                        :href="sertifikat.lsp_file_url"
                        target="_blank"
                        download
                        class="inline-flex items-center gap-1.5 rounded-lg border border-purple-200 bg-purple-50 px-3 py-1.5 text-xs font-bold text-purple-700 hover:bg-purple-100"
                    >
                        <Download class="w-3.5 h-3.5" />
                        Unduh Softfile Sertifikat LSP
                    </a>
                </div>
            </div>

            <!-- Form Konfirmasi Pengambilan + Bukti Foto -->
            <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xs space-y-4">
                <div class="border-b border-zinc-100 pb-3">
                    <h3 class="text-sm font-bold text-zinc-900 flex items-center gap-2">
                        <Camera class="w-4 h-4 text-emerald-600" />
                        Formulir Konfirmasi Pengambilan &amp; Upload Bukti Foto
                    </h3>
                    <p class="mt-0.5 text-[11px] text-zinc-500">
                        Centang sertifikat yang Anda ambil hari ini dan lampirkan foto bukti pengambilan (foto saat menerima/memegang sertifikat atau tanda terima).
                    </p>
                </div>

                <form @submit.prevent="submitKonfirmasi" class="space-y-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-zinc-700">Jenis Sertifikat yang Diambil *</label>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <label class="flex items-center gap-2.5 rounded-xl border border-zinc-200 p-3 cursor-pointer hover:bg-zinc-50">
                                <input v-model="form.ambil_penyelenggara" type="checkbox" class="h-4 w-4 rounded accent-emerald-600" />
                                <div class="text-xs">
                                    <div class="font-bold text-zinc-900">Sertifikat Penyelenggara</div>
                                    <div class="text-[11px] text-zinc-500">
                                        {{ sertifikat.penyelenggara_diambil_at ? "Perbarui bukti pengambilan" : "Konfirmasi pengambilan baru" }}
                                    </div>
                                </div>
                            </label>
                            <label class="flex items-center gap-2.5 rounded-xl border border-zinc-200 p-3 cursor-pointer hover:bg-zinc-50">
                                <input v-model="form.ambil_lsp" type="checkbox" class="h-4 w-4 rounded accent-emerald-600" />
                                <div class="text-xs">
                                    <div class="font-bold text-zinc-900">Sertifikat LSP (Kompetensi)</div>
                                    <div class="text-[11px] text-zinc-500">
                                        {{ sertifikat.lsp_diambil_at ? "Perbarui bukti pengambilan" : "Konfirmasi pengambilan baru" }}
                                    </div>
                                </div>
                            </label>
                        </div>
                        <p v-if="form.errors.ambil_penyelenggara" class="mt-1 text-xs text-rose-600">
                            {{ form.errors.ambil_penyelenggara }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Nama Penerima / Pengambil *</label>
                            <Input v-model="form.nama_penerima" required placeholder="Nama pengambil sertifikat" class="h-10 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-zinc-700">Catatan (Opsional)</label>
                            <Input v-model="form.catatan" placeholder="Misal: Diambil langsung di loket BPVP" class="h-10 text-sm" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-zinc-700">
                            Foto Bukti Pengambilan Sertifikat * <span class="font-normal text-emerald-700">(Otomatis dikompres ringan)</span>
                        </label>
                        <input
                            type="file"
                            accept="image/*,.pdf"
                            required
                            @change="onFileChange"
                            class="w-full rounded-xl border border-zinc-200 bg-zinc-50 p-2.5 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-100 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-emerald-900"
                        />
                        <p v-if="form.errors.bukti_foto" class="mt-1 text-xs text-rose-600">{{ form.errors.bukti_foto }}</p>

                        <div v-if="buktiPreview && buktiPreview !== 'PDF'" class="mt-3 h-48 rounded-xl border border-zinc-200 bg-zinc-900 p-2 flex items-center justify-center">
                            <img :src="buktiPreview" alt="Preview Bukti Pengambilan" class="max-h-full max-w-full object-contain rounded" />
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            :disabled="form.processing || !form.bukti_foto"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 text-sm font-extrabold text-white shadow-lg shadow-emerald-600/20 hover:bg-emerald-500 disabled:opacity-50 transition-colors"
                        >
                            <CheckCircle2 class="w-4 h-4" />
                            <span>{{ form.processing ? "Menyimpan Bukti..." : "Simpan Konfirmasi & Bukti Pengambilan" }}</span>
                        </button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</template>
