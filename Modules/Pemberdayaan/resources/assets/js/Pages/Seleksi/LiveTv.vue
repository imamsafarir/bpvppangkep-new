<script setup>
import { ref, onMounted, onUnmounted } from "vue";
import { Head } from "@inertiajs/vue3";
import { Tv, MapPin, Users, Clock } from "lucide-vue-next";

const props = defineProps({
    mejaAktif: { type: Array, default: () => [] },
    antrianBerikutnya: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({ menunggu: 0, dipanggil: 0, selesai: 0 }) },
    updatedAt: { type: String, default: "" },
});

const mejaList = ref(props.mejaAktif);
const nextQueue = ref(props.antrianBerikutnya);
const queueStats = ref(props.stats);
const lastUpdated = ref(props.updatedAt);
const nowClock = ref("");

let pollTimer = null;
let clockTimer = null;

const updateClock = () => {
    const d = new Date();
    nowClock.value = d.toLocaleTimeString("id-ID", {
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
    });
};

const fetchQueue = async () => {
    try {
        const res = await fetch("/pemberdayaan/live-tv/data", {
            headers: { Accept: "application/json" },
        });
        if (!res.ok) return;
        const data = await res.json();
        mejaList.value = data.mejaAktif || [];
        nextQueue.value = data.antrianBerikutnya || [];
        queueStats.value = data.stats || queueStats.value;
        lastUpdated.value = data.updatedAt || "";
    } catch {
        // Ignore transient network errors during TV polling
    }
};

onMounted(() => {
    updateClock();
    clockTimer = setInterval(updateClock, 1000);
    pollTimer = setInterval(fetchQueue, 5000);
});

onUnmounted(() => {
    if (clockTimer) clearInterval(clockTimer);
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <Head title="Live TV Antrian Seleksi - Bidang Pemberdayaan" />

    <div class="min-h-screen bg-slate-950 text-white flex flex-col">
        <!-- Top Bar -->
        <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 bg-slate-900/90 px-8 py-5">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-600 text-white shadow-lg shadow-blue-600/30">
                    <Tv class="h-6 w-6" />
                </div>
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight">
                        ANTRIAN SELEKSI &mdash; BIDANG PEMBERDAYAAN
                    </h1>
                    <p class="text-sm text-slate-400">
                        BPVP Pangkep &middot; Pembaruan otomatis setiap 5 detik (Update: {{ lastUpdated }})
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-6">
                <div class="flex items-center gap-3 text-sm">
                    <span class="rounded-lg bg-amber-500/20 px-3 py-1.5 font-semibold text-amber-300">
                        Menunggu: {{ queueStats.menunggu }}
                    </span>
                    <span class="rounded-lg bg-blue-500/20 px-3 py-1.5 font-semibold text-blue-300">
                        Sedang Seleksi: {{ queueStats.dipanggil }}
                    </span>
                    <span class="rounded-lg bg-emerald-500/20 px-3 py-1.5 font-semibold text-emerald-300">
                        Selesai: {{ queueStats.selesai }}
                    </span>
                </div>
                <div class="flex items-center gap-2 rounded-xl bg-slate-800 px-4 py-2 font-mono text-xl font-bold text-blue-400">
                    <Clock class="h-5 w-5" />
                    {{ nowClock }}
                </div>
            </div>
        </header>

        <!-- Main Grid -->
        <main class="grid flex-1 grid-cols-1 gap-6 p-8 lg:grid-cols-12">
            <!-- Meja Seleksi Aktif -->
            <section class="lg:col-span-8 space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400">
                    Panggilan Meja Seleksi Aktif
                </h2>

                <div
                    v-if="!mejaList.length"
                    class="flex h-64 items-center justify-center rounded-2xl border border-dashed border-slate-800 bg-slate-900/50 text-slate-400"
                >
                    Belum ada meja seleksi yang aktif saat ini.
                </div>

                <div v-else class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div
                        v-for="meja in mejaList"
                        :key="meja.id"
                        class="flex flex-col justify-between rounded-2xl border border-slate-800 bg-slate-900 p-6 shadow-xl"
                    >
                        <div class="flex items-start justify-between border-b border-slate-800 pb-4">
                            <div>
                                <div class="text-xl font-extrabold text-blue-400">
                                    {{ meja.nama_meja }}
                                </div>
                                <div class="mt-1 flex items-center gap-1.5 text-sm text-slate-400">
                                    <MapPin class="h-4 w-4 text-slate-500" />
                                    {{ meja.lokasi }}
                                </div>
                            </div>
                            <span class="rounded-full bg-slate-800 px-3 py-1 text-xs font-medium text-slate-300">
                                {{ meja.user?.name }}
                            </span>
                        </div>

                        <div class="mt-5 space-y-3">
                            <div
                                v-if="!meja.peserta_aktif || !meja.peserta_aktif.length"
                                class="rounded-xl bg-slate-800/50 py-6 text-center text-sm text-slate-500"
                            >
                                Menunggu panggilan peserta berikutnya...
                            </div>
                            <div
                                v-for="p in meja.peserta_aktif"
                                :key="p.id"
                                class="flex items-center justify-between rounded-xl border border-blue-500/30 bg-blue-600/15 px-4 py-3.5"
                            >
                                <div class="min-w-0 pr-3">
                                    <div class="truncate text-lg font-bold text-white">
                                        {{ p.nama }}
                                    </div>
                                    <div class="truncate text-xs text-blue-200/80">
                                        {{ p.program_pelatihan || p.kejuruan || "Peserta Seleksi" }}
                                    </div>
                                </div>
                                <div class="shrink-0 rounded-lg bg-blue-600 px-3.5 py-2 font-mono text-2xl font-black text-white shadow">
                                    {{ p.nomor_antrian }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Antrian Berikutnya -->
            <aside class="lg:col-span-4 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-slate-400">
                        <Users class="h-4 w-4" />
                        Antrian Berikutnya
                    </h2>
                </div>

                <div class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                    <div v-if="!nextQueue.length" class="py-12 text-center text-sm text-slate-500">
                        Tidak ada antrian menunggu.
                    </div>
                    <div v-else class="divide-y divide-slate-800">
                        <div
                            v-for="p in nextQueue"
                            :key="p.id"
                            class="flex items-center justify-between py-3"
                        >
                            <div class="min-w-0 pr-3">
                                <div class="truncate text-base font-semibold text-slate-100">
                                    {{ p.nama }}
                                </div>
                                <div class="truncate text-xs text-slate-400">
                                    {{ p.program_pelatihan || p.kejuruan || "-" }}
                                </div>
                            </div>
                            <span class="shrink-0 rounded-md bg-amber-500/20 px-2.5 py-1 font-mono text-sm font-bold text-amber-300">
                                {{ p.nomor_antrian }}
                            </span>
                        </div>
                    </div>
                </div>
            </aside>
        </main>
    </div>
</template>
