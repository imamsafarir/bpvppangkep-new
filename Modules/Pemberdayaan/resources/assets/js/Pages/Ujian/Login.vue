<script setup>
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { ShieldCheck, KeyRound, User, AlertCircle, CheckCircle2, WifiOff } from "lucide-vue-next";

const page = usePage();
const form = useForm({
    identifier: "",
    token: "",
});

const submit = () => {
    form.post("/pemberdayaan/ujian/masuk");
};
</script>

<template>
    <Head title="Portal Ujian Seleksi - Bidang Pemberdayaan" />

    <div class="min-h-screen bg-slate-950 flex flex-col items-center justify-center p-4">
        <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-7 shadow-2xl text-white">
            <div class="flex flex-col items-center text-center">
                <div class="h-14 w-14 rounded-2xl bg-blue-600/20 border border-blue-500/30 flex items-center justify-center text-blue-400 mb-3">
                    <ShieldCheck class="h-7 w-7" />
                </div>
                <h1 class="text-xl font-extrabold tracking-tight">
                    Portal Ujian Seleksi CBT
                </h1>
                <p class="mt-1 text-xs text-slate-400">
                    Bidang Pemberdayaan &middot; BPVP Pangkep
                </p>
            </div>

            <!-- Flash Messages -->
            <div
                v-if="page.props.flash?.success"
                class="mt-4 flex items-center gap-2 rounded-xl border border-emerald-500/30 bg-emerald-500/15 px-3.5 py-2.5 text-xs text-emerald-300"
            >
                <CheckCircle2 class="h-4 w-4 shrink-0" />
                <span>{{ page.props.flash.success }}</span>
            </div>
            <div
                v-if="page.props.flash?.error"
                class="mt-4 flex items-center gap-2 rounded-xl border border-rose-500/30 bg-rose-500/15 px-3.5 py-2.5 text-xs text-rose-300"
            >
                <AlertCircle class="h-4 w-4 shrink-0" />
                <span>{{ page.props.flash.error }}</span>
            </div>

            <form @submit.prevent="submit" class="mt-6 space-y-4">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-300">
                        NIK / Nomor Antrian / Email Peserta
                    </label>
                    <div class="relative">
                        <User class="h-4 w-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="form.identifier"
                            type="text"
                            required
                            autocomplete="off"
                            placeholder="Masukkan NIK atau S-001"
                            class="w-full rounded-xl border border-slate-700 bg-slate-800/80 py-2.5 pl-10 pr-3 text-sm text-white placeholder-slate-500 focus:border-blue-500 focus:outline-none"
                        />
                    </div>
                    <p v-if="form.errors.identifier" class="mt-1 text-xs text-rose-400">
                        {{ form.errors.identifier }}
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-300">
                        Kode Token Ujian (6 Karakter)
                    </label>
                    <div class="relative">
                        <KeyRound class="h-4 w-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="form.token"
                            type="text"
                            required
                            maxlength="12"
                            autocomplete="off"
                            placeholder="Contoh: AB7K9M"
                            class="w-full rounded-xl border border-slate-700 bg-slate-800/80 py-2.5 pl-10 pr-3 font-mono text-base font-bold uppercase tracking-widest text-blue-300 placeholder-slate-500 focus:border-blue-500 focus:outline-none"
                        />
                    </div>
                    <p v-if="form.errors.token" class="mt-1 text-xs text-rose-400">
                        {{ form.errors.token }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded-xl bg-blue-600 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/20 hover:bg-blue-500 disabled:opacity-50 transition-colors"
                >
                    {{ form.processing ? "Memverifikasi..." : "Masuk / Lanjutkan Ujian" }}
                </button>
            </form>

            <div class="mt-6 space-y-2 rounded-xl border border-slate-800 bg-slate-950/60 p-3.5 text-[11px] text-slate-400">
                <div class="flex items-start gap-2">
                    <ShieldCheck class="h-3.5 w-3.5 text-blue-400 shrink-0 mt-0.5" />
                    <span>Jangan berpindah tab atau keluar dari layar penuh selama ujian berlangsung.</span>
                </div>
                <div class="flex items-start gap-2">
                    <WifiOff class="h-3.5 w-3.5 text-amber-400 shrink-0 mt-0.5" />
                    <span>Jika terjadi mati lampu atau internet putus, waktu otomatis berhenti dan jawaban tersimpan. Masuk kembali dengan <strong>Kode Token</strong> dari pengawas untuk melanjutkan.</span>
                </div>
            </div>
        </div>
    </div>
</template>
