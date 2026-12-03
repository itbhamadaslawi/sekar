
<script setup>
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

import {
    Users,
    UserCheck,
    UserX,
    GraduationCap,
    BriefcaseBusiness,
    Building2,
    Megaphone,
    CalendarDays,
    UserRound,
    Quote,
    ArrowRight,
} from 'lucide-vue-next';

defineOptions({
    layout: DashboardLayout,
});

const props = defineProps({
    ringkasan: {
        type: Object,
        default: () => ({}),
    },
    pengumuman: {
        type: Array,
        default: () => [],
    },
});

const formatAngka = (value) => {
    return Number(value || 0).toLocaleString('id-ID');
};

// Salam berdasarkan waktu
const jam = new Date().getHours();

const salam = computed(() => {
    if (jam >= 4 && jam < 11) return 'Selamat Pagi';
    if (jam >= 11 && jam < 15) return 'Selamat Siang';
    if (jam >= 15 && jam < 18) return 'Selamat Sore';
    return 'Selamat Malam';
});

const tanggalHariIni = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
}).format(new Date());

// Kata-kata mutiara
const kataMutiara = 'Keberhasilan sebuah institusi tidak hanya ditentukan oleh sistem yang baik, tetapi juga oleh sumber daya manusia yang berdedikasi, berintegritas, dan terus berkembang.';

// Statistik kepegawaian
const kartuStatistik = computed(() => [
    {
        label: 'Total Pegawai',
        value: props.ringkasan.total_pegawai,
        icon: Users,
        color: 'green',
    },
    {
        label: 'Pegawai Aktif',
        value: props.ringkasan.pegawai_aktif,
        icon: UserCheck,
        color: 'blue',
    },
    {
        label: 'Pegawai Nonaktif',
        value: props.ringkasan.pegawai_nonaktif,
        icon: UserX,
        color: 'red',
    },
    {
        label: 'Dosen',
        value: props.ringkasan.dosen,
        icon: GraduationCap,
        color: 'purple',
    },
    {
        label: 'Tendik',
        value: props.ringkasan.tendik,
        icon: BriefcaseBusiness,
        color: 'yellow',
    },
    {
        label: 'Tenaga Penunjang',
        value: props.ringkasan.tenaga_penunjang,
        icon: Building2,
        color: 'cyan',
    },
]);

const warnaKartu = {
    green: 'bg-green-50 text-green-700',
    blue: 'bg-blue-50 text-blue-700',
    red: 'bg-red-50 text-red-700',
    purple: 'bg-purple-50 text-purple-700',
    yellow: 'bg-yellow-50 text-yellow-700',
    cyan: 'bg-cyan-50 text-cyan-700',
};

// Format tanggal pengumuman
const formatTanggal = (tanggal) => {
    if (!tanggal) return '-';

    const date = new Date(`${String(tanggal).substring(0, 10)}T00:00:00`);

    if (Number.isNaN(date.getTime())) return tanggal;

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);
};
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-7 pb-10">

        <!-- SALAM PEMBUKA -->
        <section class="relative overflow-hidden rounded-2xl bg-[#14532D] p-7 text-white sm:p-9">
            <div class="absolute -right-16 -top-20 h-64 w-64 rounded-full border-[35px] border-white/5"></div>
            <div class="absolute -bottom-24 right-40 h-56 w-56 rounded-full bg-yellow-400/10 blur-3xl"></div>

            <div class="relative z-10 max-w-3xl">
                <div class="mb-5 flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-[#EAB308]"></span>
                    <span class="text-xs font-semibold uppercase tracking-widest text-green-100">
                        Sistem Informasi Kepegawaian
                    </span>
                </div>

                <h1 class="text-2xl font-bold sm:text-3xl">
                    {{ salam }},
                    <span class="text-[#FDE68A]">
                        {{ $page.props.auth?.user?.name || 'Selamat Datang' }}
                    </span>
                </h1>

                <p class="mt-3 text-sm text-green-100">
                    Selamat datang di SISEKAR Universitas Bhamada Slawi.
                    Semoga hari ini menjadi hari yang produktif dan penuh keberhasilan.
                </p>

                <div class="mt-6 flex items-center gap-2 text-xs text-green-100/80">
                    <CalendarDays class="h-4 w-4" />
                    {{ tanggalHariIni }}
                </div>

                <div class="mt-7 max-w-2xl border-l-2 border-[#EAB308] pl-4">
                    <Quote class="mb-2 h-5 w-5 text-[#FDE68A]" />

                    <p class="text-sm italic leading-relaxed text-green-50">
                        "{{ kataMutiara }}"
                    </p>
                </div>
            </div>
        </section>

        <!-- RINGKASAN KEPEGAWAIAN -->
        <section>
            <div class="mb-4">
                <h2 class="text-base font-bold text-slate-800">
                    Ringkasan Kepegawaian
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Informasi jumlah sumber daya manusia Universitas Bhamada Slawi.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="item in kartuStatistik"
                    :key="item.label"
                    class="rounded-2xl border border-[#E8EDE5] bg-white p-5 transition hover:-translate-y-1 hover:shadow-lg hover:shadow-green-900/5"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                {{ item.label }}
                            </p>

                            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-800">
                                {{ formatAngka(item.value) }}
                            </p>
                        </div>

                        <div
                            class="flex h-12 w-12 items-center justify-center rounded-xl"
                            :class="warnaKartu[item.color]"
                        >
                            <component :is="item.icon" class="h-6 w-6" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PENGUMUMAN TERBARU -->
        <section>
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-800">
                        Pengumuman Terbaru
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Informasi dan pemberitahuan terbaru dari institusi.
                    </p>
                </div>

                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-50 text-green-700">
                    <Megaphone class="h-5 w-5" />
                </div>
            </div>

            <div
                v-if="pengumuman.length"
                class="space-y-3"
            >
                <article
                    v-for="item in pengumuman"
                    :key="item.id || item.id_pengumuman || item.judul"
                    class="rounded-2xl border border-[#E8EDE5] bg-white p-5 transition hover:border-green-200 hover:shadow-md"
                >
                    <div class="flex items-start gap-4">
                        <div class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-700 sm:flex">
                            <Megaphone class="h-5 w-5" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-green-50 px-2.5 py-1 text-[10px] font-semibold text-green-700">
                                    Pengumuman
                                </span>

                                <span class="flex items-center gap-1 text-xs text-slate-400">
                                    <CalendarDays class="h-3.5 w-3.5" />
                                    {{ formatTanggal(item.tanggal) }}
                                </span>
                            </div>

                            <h3 class="mt-3 text-sm font-bold text-slate-800">
                                {{ item.judul }}
                            </h3>

                            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">
                                {{ item.pengumuman }}
                            </p>

                            <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3 text-xs text-slate-400">
                                <UserRound class="h-3.5 w-3.5" />
                                <span>
                                    Diterbitkan oleh:
                                    <span class="font-medium text-slate-600">
                                        {{ item.oleh || 'Administrator' }}
                                    </span>
                                </span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>

            <div
                v-else
                class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-12 text-center"
            >
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-green-50 text-green-700">
                    <Megaphone class="h-7 w-7" />
                </div>

                <h3 class="mt-4 text-sm font-semibold text-slate-700">
                    Belum Ada Pengumuman
                </h3>

                <p class="mt-1 text-xs text-slate-400">
                    Pengumuman terbaru akan ditampilkan di bagian ini.
                </p>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="border-t border-slate-100 pt-5 text-center">
            <p class="text-xs text-slate-400">
                © {{ new Date().getFullYear() }} SEKAR · UNIVERSITAS BHAMADA SLAWI
            </p>
        </footer>

    </div>
</template>
