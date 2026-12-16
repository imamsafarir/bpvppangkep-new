<script setup>
import { Head } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import { GraduationCap } from "lucide-vue-next";

defineProps({
    canManage: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <Head title="Kelas - Bidang Pemberdayaan" />

    <DashboardLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Kelas
                </h1>
                <p class="text-sm text-slate-500">
                    Bidang Pemberdayaan &middot; Tahap 3 (Data Peserta Lulus) dari alur Seleksi &rarr; Pleno &rarr; Kelas
                </p>
            </div>

            <div
                class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center shadow-sm"
            >
                <div
                    class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500"
                >
                    <GraduationCap class="h-6 w-6" />
                </div>
                <h2 class="text-base font-semibold text-slate-900">
                    Halaman Kelas Belum Diisi
                </h2>
                <p class="mt-1 max-w-md text-sm text-slate-500">
                    Data peserta yang dinyatakan lulus akan ditampilkan di sini pada tahap pengembangan berikutnya.
                </p>
            </div>
        </div>
    </DashboardLayout>
</template>
