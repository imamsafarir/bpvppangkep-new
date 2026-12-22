<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { Head, router } from "@inertiajs/vue3";
import {
    Clock,
    ShieldAlert,
    Maximize2,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Lock,
    WifiOff,
    KeyRound,
    Send,
    Save,
} from "lucide-vue-next";

const props = defineProps({
    kegiatan: { type: Object, required: true },
    peserta: { type: Object, required: true },
    sesi: { type: Object, required: true },
    soalList: { type: Array, default: () => [] },
    jawabanAwal: { type: Object, default: () => ({}) },
});

const currentIndex = ref(0);
const status = ref(props.sesi.status); // berlangsung | paused | locked | selesai | kicked
const remainingSeconds = ref(props.sesi.remaining_seconds);
const violationCount = ref(props.sesi.violation_count);
const isOffline = ref(false);
const savingState = ref("");
const resumeToken = ref("");
const resumeError = ref("");
const resuming = ref(false);
const warningToast = ref("");

// Local answers map: { [soal_id]: { jawaban_pg, jawaban_essay } }
const answers = ref({});
props.soalList.forEach((s) => {
    const init = props.jawabanAwal[s.id] || {};
    answers.value[s.id] = {
        jawaban_pg: init.jawaban_pg || null,
        jawaban_essay: init.jawaban_essay || "",
    };
});

const currentSoal = computed(() => props.soalList[currentIndex.value] || null);

const answeredCount = computed(() => {
    return props.soalList.filter((s) => {
        const a = answers.value[s.id];
        if (!a) return false;
        return s.tipe === "pg" ? Boolean(a.jawaban_pg) : Boolean((a.jawaban_essay || "").trim());
    }).length;
});

const formattedTime = computed(() => {
    const sec = Math.max(0, remainingSeconds.value);
    const h = Math.floor(sec / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    const pad = (n) => String(n).padStart(2, "0");
    return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
});

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

// --- AUTO-SAVE ANSWER ---
let essayTimer = null;
const saveAnswer = async (soalId) => {
    if (status.value !== "berlangsung") return;
    savingState.value = "Menyimpan...";
    const payload = {
        soal_id: soalId,
        jawaban_pg: answers.value[soalId]?.jawaban_pg || null,
        jawaban_essay: answers.value[soalId]?.jawaban_essay || null,
    };

    try {
        const res = await fetch("/pemberdayaan/ujian/jawab", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
            body: JSON.stringify(payload),
        });
        if (res.ok) {
            const data = await res.json();
            savingState.value = `Tersimpan ${data.saved_at}`;
            isOffline.value = false;
        } else if (res.status === 403) {
            const data = await res.json().catch(() => ({}));
            if (data.status) status.value = data.status;
        }
    } catch {
        isOffline.value = true;
        savingState.value = "Offline (menunggu koneksi)";
    }
};

const selectPg = (soalId, opt) => {
    if (status.value !== "berlangsung") return;
    answers.value[soalId].jawaban_pg = opt;
    saveAnswer(soalId);
};

const onEssayInput = (soalId) => {
    clearTimeout(essayTimer);
    savingState.value = "Mengetik...";
    essayTimer = setTimeout(() => saveAnswer(soalId), 600);
};

// --- HEARTBEAT & LOCAL COUNTDOWN ---
let tickTimer = null;
let heartbeatTimer = null;

const sendHeartbeat = async () => {
    if (status.value !== "berlangsung") return;
    try {
        const res = await fetch("/pemberdayaan/ujian/heartbeat", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
        });
        if (res.status === 401) {
            status.value = "kicked";
            return;
        }
        if (!res.ok) return;
        const data = await res.json();
        isOffline.value = false;
        remainingSeconds.value = data.remaining_seconds;
        status.value = data.status;
        if (data.status === "selesai") {
            router.visit("/pemberdayaan/ujian");
        }
    } catch {
        isOffline.value = true;
    }
};

// --- SECURITY: VIOLATION LOGGING, TAB SWITCH, COPY/PASTE, CONTEXT MENU ---
const reportViolation = async (type) => {
    if (status.value !== "berlangsung") return;
    warningToast.value = `Peringatan keamanan terdeteksi (${type}). Jangan meninggalkan layar ujian!`;
    setTimeout(() => {
        warningToast.value = "";
    }, 4500);

    try {
        const res = await fetch("/pemberdayaan/ujian/pelanggaran", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
            body: JSON.stringify({ type }),
        });
        if (!res.ok) return;
        const data = await res.json();
        violationCount.value = data.violation_count ?? violationCount.value;
        if (data.status === "locked") {
            status.value = "locked";
        }
    } catch {
        // ignore
    }
};

const handleVisibilityChange = () => {
    if (document.hidden && status.value === "berlangsung") {
        reportViolation("Pindah Tab / Minimize");
    }
};

const handleContextMenu = (e) => e.preventDefault();
const handleCopyPaste = (e) => {
    if (e.target.tagName !== "TEXTAREA") {
        e.preventDefault();
    }
};
const handleKeyDown = (e) => {
    if (
        e.key === "F12" ||
        (e.ctrlKey && e.shiftKey && ["I", "J", "C"].includes(e.key.toUpperCase())) ||
        (e.ctrlKey && ["U", "C"].includes(e.key.toUpperCase()) && e.target.tagName !== "TEXTAREA")
    ) {
        e.preventDefault();
    }
};

const handleOffline = () => {
    isOffline.value = true;
};
const handleOnline = () => {
    isOffline.value = false;
    sendHeartbeat();
};

const enterFullscreen = () => {
    if (document.documentElement.requestFullscreen) {
        document.documentElement.requestFullscreen().catch(() => {});
    }
};

// --- RESUME WITH TOKEN (AFTER POWER OUTAGE OR LOCK) ---
const submitResume = async () => {
    if (!resumeToken.value.trim()) return;
    resuming.value = true;
    resumeError.value = "";
    try {
        const res = await fetch("/pemberdayaan/ujian/resume", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken(),
            },
            body: JSON.stringify({ token: resumeToken.value }),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            resumeError.value = data.message || "Kode token tidak valid.";
        } else {
            status.value = "berlangsung";
            remainingSeconds.value = data.remaining_seconds;
            resumeToken.value = "";
            enterFullscreen();
        }
    } catch {
        resumeError.value = "Gagal terhubung ke server. Periksa koneksi internet.";
    } finally {
        resuming.value = false;
    }
};

const finishExam = () => {
    const belum = props.soalList.length - answeredCount.value;
    const msg =
        belum > 0
            ? `Masih ada ${belum} soal yang belum dijawab. Yakin ingin mengakhiri dan mengumpulkan ujian sekarang?`
            : "Yakin ingin mengakhiri dan mengumpulkan seluruh jawaban ujian Anda?";
    if (!confirm(msg)) return;
    router.post("/pemberdayaan/ujian/selesai");
};

onMounted(() => {
    tickTimer = setInterval(() => {
        if (status.value === "berlangsung" && !isOffline.value && remainingSeconds.value > 0) {
            remainingSeconds.value -= 1;
        }
    }, 1000);

    heartbeatTimer = setInterval(sendHeartbeat, 10000);

    document.addEventListener("visibilitychange", handleVisibilityChange);
    document.addEventListener("contextmenu", handleContextMenu);
    document.addEventListener("copy", handleCopyPaste);
    document.addEventListener("cut", handleCopyPaste);
    document.addEventListener("keydown", handleKeyDown);
    window.addEventListener("offline", handleOffline);
    window.addEventListener("online", handleOnline);
});

onUnmounted(() => {
    if (tickTimer) clearInterval(tickTimer);
    if (heartbeatTimer) clearInterval(heartbeatTimer);
    document.removeEventListener("visibilitychange", handleVisibilityChange);
    document.removeEventListener("contextmenu", handleContextMenu);
    document.removeEventListener("copy", handleCopyPaste);
    document.removeEventListener("cut", handleCopyPaste);
    document.removeEventListener("keydown", handleKeyDown);
    window.removeEventListener("offline", handleOffline);
    window.removeEventListener("online", handleOnline);
});
</script>

<template>
    <Head :title="`Ujian - ${kegiatan.nama_kegiatan}`" />

    <div class="min-h-screen bg-slate-100 flex flex-col select-none">
        <!-- Top Exam Bar -->
        <header class="sticky top-0 z-30 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-3 shadow-xs">
            <div>
                <h1 class="text-sm font-extrabold text-slate-900">
                    {{ kegiatan.nama_kegiatan }}
                </h1>
                <p class="text-xs text-slate-500">
                    {{ peserta.nama }} &middot; <span class="font-mono font-bold">{{ peserta.nomor_antrian }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <span v-if="savingState" class="inline-flex items-center gap-1 text-xs text-slate-500">
                    <Save class="h-3.5 w-3.5 text-emerald-600" />
                    {{ savingState }}
                </span>

                <span
                    :class="[
                        'inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold',
                        violationCount > 0 ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600',
                    ]"
                >
                    <ShieldAlert class="h-3.5 w-3.5" />
                    Pelanggaran: {{ violationCount }}/{{ kegiatan.max_pelanggaran }}
                </span>

                <div
                    :class="[
                        'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-1.5 font-mono text-base font-black',
                        remainingSeconds <= 300
                            ? 'bg-rose-600 text-white animate-pulse'
                            : 'bg-slate-900 text-blue-300',
                    ]"
                >
                    <Clock class="h-4 w-4" />
                    {{ formattedTime }}
                </div>

                <button
                    @click="enterFullscreen"
                    class="rounded-lg border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50"
                    title="Mode Layar Penuh"
                >
                    <Maximize2 class="h-4 w-4" />
                </button>

                <button
                    @click="finishExam"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-700"
                >
                    <Send class="h-3.5 w-3.5" />
                    Selesai Ujian
                </button>
            </div>
        </header>

        <!-- Security Warning Toast -->
        <div
            v-if="warningToast"
            class="bg-rose-600 px-4 py-2 text-center text-xs font-bold text-white"
        >
            {{ warningToast }}
        </div>

        <!-- Offline Banner (Timer Automatically Paused) -->
        <div
            v-if="isOffline"
            class="flex items-center justify-center gap-2 bg-amber-500 px-4 py-2 text-xs font-bold text-slate-950"
        >
            <WifiOff class="h-4 w-4" />
            Koneksi terputus / mati lampu terdeteksi. Waktu ujian dijeda otomatis hingga koneksi kembali.
        </div>

        <!-- Main Workspace -->
        <main class="mx-auto grid w-full max-w-6xl flex-1 grid-cols-1 gap-5 p-5 lg:grid-cols-12">
            <!-- Soal Aktif -->
            <section class="lg:col-span-8 flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div v-if="currentSoal" class="space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <span class="rounded-lg bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700">
                            Soal Nomor {{ currentIndex + 1 }} dari {{ soalList.length }}
                        </span>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                            {{ currentSoal.tipe === "pg" ? "Pilihan Ganda" : "Essay" }} &middot; Bobot {{ currentSoal.bobot }}
                        </span>
                    </div>

                    <!-- Teks & Gambar Pertanyaan -->
                    <div class="space-y-3">
                        <div class="whitespace-pre-line text-base font-medium leading-relaxed text-slate-900">
                            {{ currentSoal.pertanyaan }}
                        </div>
                        <img
                            v-if="currentSoal.gambar_pertanyaan"
                            :src="currentSoal.gambar_pertanyaan"
                            alt="Gambar Soal"
                            class="max-h-72 rounded-xl border border-slate-200 object-contain"
                        />
                    </div>

                    <!-- Opsi Pilihan Ganda (A, B, C, D) -->
                    <div v-if="currentSoal.tipe === 'pg'" class="space-y-2.5 pt-2">
                        <button
                            v-for="opt in ['A', 'B', 'C', 'D']"
                            :key="opt"
                            type="button"
                            @click="selectPg(currentSoal.id, opt)"
                            :class="[
                                'flex w-full items-start gap-3 rounded-xl border p-3.5 text-left transition-all',
                                answers[currentSoal.id]?.jawaban_pg === opt
                                    ? 'border-blue-600 bg-blue-50/70 ring-1 ring-blue-600'
                                    : 'border-slate-200 bg-white hover:border-blue-300 hover:bg-slate-50',
                            ]"
                        >
                            <span
                                :class="[
                                    'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-black',
                                    answers[currentSoal.id]?.jawaban_pg === opt
                                        ? 'bg-blue-600 text-white'
                                        : 'bg-slate-100 text-slate-700',
                                ]"
                            >
                                {{ opt }}
                            </span>
                            <div class="min-w-0 flex-1 space-y-2">
                                <div
                                    v-if="currentSoal[`opsi_${opt.toLowerCase()}`]"
                                    class="text-sm text-slate-800 whitespace-pre-line"
                                >
                                    {{ currentSoal[`opsi_${opt.toLowerCase()}`] }}
                                </div>
                                <img
                                    v-if="currentSoal[`gambar_${opt.toLowerCase()}`]"
                                    :src="currentSoal[`gambar_${opt.toLowerCase()}`]"
                                    :alt="`Gambar Opsi ${opt}`"
                                    class="max-h-44 rounded-lg border border-slate-200 object-contain"
                                />
                            </div>
                        </button>
                    </div>

                    <!-- Input Essay -->
                    <div v-else class="pt-2">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-600">
                            Jawaban Essay Anda (Tersimpan Otomatis)
                        </label>
                        <textarea
                            v-model="answers[currentSoal.id].jawaban_essay"
                            @input="onEssayInput(currentSoal.id)"
                            rows="7"
                            placeholder="Ketik jawaban essay Anda di sini..."
                            class="w-full select-text rounded-xl border border-slate-300 p-3.5 text-sm text-slate-900 focus:border-blue-500 focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Navigasi Prev / Next -->
                <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        @click="currentIndex = Math.max(0, currentIndex - 1)"
                        :disabled="currentIndex === 0"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40"
                    >
                        <ChevronLeft class="h-4 w-4" />
                        Sebelumnya
                    </button>
                    <button
                        v-if="currentIndex < soalList.length - 1"
                        type="button"
                        @click="currentIndex = Math.min(soalList.length - 1, currentIndex + 1)"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
                    >
                        Berikutnya
                        <ChevronRight class="h-4 w-4" />
                    </button>
                    <button
                        v-else
                        type="button"
                        @click="finishExam"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        Kumpulkan Ujian
                    </button>
                </div>
            </section>

            <!-- Navigasi Nomor Soal -->
            <aside class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs h-fit">
                <h2 class="text-sm font-bold text-slate-900">Navigasi Nomor Soal</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Terjawab: <strong class="text-emerald-600">{{ answeredCount }}</strong> / {{ soalList.length }}
                </p>

                <div class="mt-4 grid grid-cols-5 gap-2">
                    <button
                        v-for="(s, idx) in soalList"
                        :key="s.id"
                        type="button"
                        @click="currentIndex = idx"
                        :class="[
                            'h-10 rounded-lg text-xs font-bold transition-all',
                            idx === currentIndex
                                ? 'bg-blue-600 text-white ring-2 ring-blue-300'
                                : (s.tipe === 'pg' ? answers[s.id]?.jawaban_pg : (answers[s.id]?.jawaban_essay || '').trim())
                                    ? 'bg-emerald-100 text-emerald-800 border border-emerald-300'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200',
                        ]"
                    >
                        {{ idx + 1 }}
                    </button>
                </div>
            </aside>
        </main>

        <!-- OVERLAY: PAUSED (MATI LAMPU / TERPUTUS) ATAU LOCKED (PELANGGARAN) -> WAJIB TOKEN -->
        <div
            v-if="status === 'paused' || status === 'locked' || status === 'kicked'"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/90 backdrop-blur-sm p-4"
        >
            <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-6 text-white shadow-2xl">
                <div class="flex flex-col items-center text-center">
                    <div
                        :class="[
                            'mb-3 flex h-14 w-14 items-center justify-center rounded-2xl',
                            status === 'paused' ? 'bg-amber-500/20 text-amber-400' : 'bg-rose-500/20 text-rose-400',
                        ]"
                    >
                        <Lock class="h-7 w-7" />
                    </div>
                    <h2 class="text-lg font-extrabold">
                        <template v-if="status === 'paused'">Ujian Dijeda (Waktu Berhenti)</template>
                        <template v-else-if="status === 'locked'">Ujian Terkunci (Pelanggaran Keamanan)</template>
                        <template v-else>Sesi Dibuka di Perangkat Lain</template>
                    </h2>
                    <p class="mt-1.5 text-xs text-slate-400">
                        <template v-if="status === 'paused'">
                            Sesi terhenti karena mati lampu / terputus. Sisa waktu Anda aman di <strong class="text-amber-300 font-mono">{{ formattedTime }}</strong>. Masukkan <strong>Kode Token</strong> dari pengawas untuk melanjutkan.
                        </template>
                        <template v-else-if="status === 'locked'">
                            Anda melebihi batas pelanggaran keamanan. Hubungi pengawas untuk memasukkan <strong>Kode Token</strong> agar dapat melanjutkan.
                        </template>
                        <template v-else>
                            Akun ujian Anda telah dibuka dari perangkat lain. Silakan kembali ke halaman login ujian.
                        </template>
                    </p>
                </div>

                <form v-if="status !== 'kicked'" @submit.prevent="submitResume" class="mt-5 space-y-3">
                    <div class="relative">
                        <KeyRound class="h-4 w-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="resumeToken"
                            type="text"
                            required
                            maxlength="12"
                            placeholder="Masukkan Kode Token Pengawas"
                            class="w-full rounded-xl border border-slate-700 bg-slate-800 py-2.5 pl-10 pr-3 font-mono text-base font-bold uppercase tracking-widest text-blue-300 focus:border-blue-500 focus:outline-none"
                        />
                    </div>
                    <p v-if="resumeError" class="text-xs text-rose-400">{{ resumeError }}</p>
                    <button
                        type="submit"
                        :disabled="resuming"
                        class="w-full rounded-xl bg-blue-600 py-2.5 text-sm font-bold text-white hover:bg-blue-500 disabled:opacity-50"
                    >
                        {{ resuming ? "Memverifikasi Token..." : "Lanjutkan Ujian" }}
                    </button>
                </form>

                <button
                    v-else
                    @click="router.visit('/pemberdayaan/ujian')"
                    class="mt-5 w-full rounded-xl bg-blue-600 py-2.5 text-sm font-bold text-white hover:bg-blue-500"
                >
                    Kembali ke Halaman Login Ujian
                </button>
            </div>
        </div>
    </div>
</template>
