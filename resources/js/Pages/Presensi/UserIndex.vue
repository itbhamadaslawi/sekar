<script setup>
import { computed, reactive, watch } from "vue";
import { Head, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
  CalendarDays,
  Clock,
  ClipboardCheck,
  Search,
  RefreshCw,
  ChevronLeft,
  ChevronRight,
  CalendarCheck,
  CalendarX,
  UserRound,
  CheckCircle2,
} from "lucide-vue-next";

const props = defineProps({
  absensi: {
    type: Object,
    default: () => ({
      data: [],
      links: [],
      current_page: 1,
      last_page: 1,
      total: 0,
      from: 0,
      to: 0,
    }),
  },
  summary: {
    type: Object,
    default: () => ({
      total: 0,
      total_rekaman: 0,
      hari_lengkap: 0,
      tanggal_terakhir: null,
    }),
  },
  filters: {
    type: Object,
    default: () => ({
      tanggal: "",
      tanggal_mulai: "",
      tanggal_akhir: "",
      per_page: 10,
    }),
  },
});

const filter = reactive({
  tanggal: props.filters.tanggal || "",
  tanggal_mulai: props.filters.tanggal_mulai || "",
  tanggal_akhir: props.filters.tanggal_akhir || "",
  per_page: Number(props.filters.per_page || 10),
});

watch(
  () => props.filters,
  (value) => {
    filter.tanggal = value.tanggal || "";
    filter.tanggal_mulai = value.tanggal_mulai || "";
    filter.tanggal_akhir = value.tanggal_akhir || "";
    filter.per_page = Number(value.per_page || 10);
  },
  { deep: true }
);

const formatTanggal = (tanggal) => {
  if (!tanggal) return "-";

  const date = new Date(`${String(tanggal).substring(0, 10)}T00:00:00`);

  return new Intl.DateTimeFormat("id-ID", {
    weekday: "long",
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(date);
};

const formatJam = (jam) => {
  if (!jam) return "-";
  return String(jam).substring(0, 8);
};

const formatAngka = (angka) => {
  return new Intl.NumberFormat("id-ID").format(Number(angka || 0));
};

const formatDurasi = (detik) => {
  const total = Number(detik || 0);
  const jam = Math.floor(total / 3600);
  const menit = Math.floor((total % 3600) / 60);

  return `${jam} jam ${menit} menit`;
};

const tanggalTerakhir = computed(() => {
  return props.summary.tanggal_terakhir
    ? formatTanggal(props.summary.tanggal_terakhir)
    : "-";
});

const terapkanFilter = () => {
  router.get(
    "/kepegawaian/presensi",
    {
      tanggal: filter.tanggal || undefined,
      tanggal_mulai: filter.tanggal_mulai || undefined,
      tanggal_akhir: filter.tanggal_akhir || undefined,
      per_page: filter.per_page,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  );
};

const resetFilter = () => {
  filter.tanggal = "";
  filter.tanggal_mulai = "";
  filter.tanggal_akhir = "";
  filter.per_page = 10;

  router.get(
    "/presensi",
    {},
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  );
};

const gantiHalaman = (url) => {
  if (!url) return;

  router.visit(url, {
    preserveScroll: true,
    preserveState: true,
  });
};

const statusWaktu = (item) => {
  const masuk = item.waktu_terlama;
  const pulang = item.waktu_terbaru;

  if (!masuk && !pulang) {
    return {
      label: "Tidak Ada Rekaman",
      class: "bg-red-50 text-red-700 ring-red-200",
    };
  }

  if (!masuk || !pulang) {
    return {
      label: "Satu Kali Presensi",
      class: "bg-amber-50 text-amber-700 ring-amber-200",
    };
  }

  return {
    label: "Dua Kali Presensi",
    class: "bg-green-50 text-green-700 ring-green-200",
  };
};
</script>

<template>
  <Head title="Presensi Saya" />

  <DashboardLayout>
    <div class="space-y-6 pb-8">
      <!-- Header -->
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <div class="flex items-center gap-2 text-sm font-medium text-green-700">
            <ClipboardCheck class="h-4 w-4" />
            Presensi
          </div>

          <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-900">
            Presensi Saya
          </h1>

          <p class="mt-1 text-sm text-gray-500">
            Riwayat kehadiran dan rekaman presensi Anda.
          </p>
        </div>

        <div
          class="flex items-center gap-2 rounded-xl border border-green-100 bg-green-50 px-4 py-3"
        >
          <UserRound class="h-5 w-5 text-green-700" />
          <div>
            <p class="text-xs text-green-700">Akun Presensi</p>
            <p class="text-sm font-semibold text-green-900">Data Saya</p>
          </div>
        </div>
      </div>

      <!-- Statistik Pribadi -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">Total Hari Presensi</p>
              <p class="mt-2 text-2xl font-bold text-gray-900">
                {{ formatAngka(summary.total) }}
              </p>
              <p class="mt-1 text-xs text-gray-400">Hari dengan rekaman</p>
            </div>

            <div class="rounded-xl bg-green-50 p-3">
              <CalendarCheck class="h-6 w-6 text-green-700" />
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">Total Rekaman</p>
              <p class="mt-2 text-2xl font-bold text-gray-900">
                {{ formatAngka(summary.total_rekaman) }}
              </p>
              <p class="mt-1 text-xs text-gray-400">Jumlah rekaman presensi</p>
            </div>

            <div class="rounded-xl bg-yellow-50 p-3">
              <ClipboardCheck class="h-6 w-6 text-yellow-600" />
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">Presensi Lengkap</p>
              <p class="mt-2 text-2xl font-bold text-gray-900">
                {{ formatAngka(summary.hari_lengkap) }}
              </p>
              <p class="mt-1 text-xs text-gray-400">Memiliki rekaman masuk dan pulang</p>
            </div>

            <div class="rounded-xl bg-blue-50 p-3">
              <CheckCircle2 class="h-6 w-6 text-blue-700" />
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-500">Presensi Terakhir</p>
              <p class="mt-2 text-sm font-bold text-gray-900">
                {{ tanggalTerakhir }}
              </p>
              <p class="mt-1 text-xs text-gray-400">Tanggal rekaman terbaru</p>
            </div>

            <div class="rounded-xl bg-purple-50 p-3">
              <CalendarDays class="h-6 w-6 text-purple-700" />
            </div>
          </div>
        </div>
      </div>

      <!-- Filter -->
      <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <Search class="h-5 w-5 text-green-700" />
          <h2 class="font-semibold text-gray-900">Filter Presensi</h2>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
          <div>
            <label class="mb-2 block text-sm font-medium text-gray-700">
              Tanggal Tertentu
            </label>

            <input
              v-model="filter.tanggal"
              type="date"
              class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
            />
          </div>

          <div>
            <label class="mb-2 block text-sm font-medium text-gray-700">
              Tanggal Mulai
            </label>

            <input
              v-model="filter.tanggal_mulai"
              type="date"
              class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
            />
          </div>

          <div>
            <label class="mb-2 block text-sm font-medium text-gray-700">
              Tanggal Akhir
            </label>

            <input
              v-model="filter.tanggal_akhir"
              type="date"
              class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
            />
          </div>

          <div>
            <label class="mb-2 block text-sm font-medium text-gray-700">
              Jumlah Data
            </label>

            <select
              v-model.number="filter.per_page"
              class="w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none transition focus:border-green-600 focus:ring-2 focus:ring-green-100"
            >
              <option :value="10">10 Data</option>
              <option :value="25">25 Data</option>
              <option :value="50">50 Data</option>
              <option :value="100">100 Data</option>
            </select>
          </div>
        </div>

        <div class="mt-4 flex flex-wrap justify-end gap-2">
          <button
            type="button"
            @click="resetFilter"
            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-medium text-gray-600 transition hover:bg-gray-50"
          >
            <RefreshCw class="h-4 w-4" />
            Reset
          </button>

          <button
            type="button"
            @click="terapkanFilter"
            class="inline-flex items-center gap-2 rounded-xl bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800"
          >
            <Search class="h-4 w-4" />
            Terapkan Filter
          </button>
        </div>
      </div>

      <!-- Tabel -->
      <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div
          class="flex flex-col gap-2 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <div>
            <h2 class="font-semibold text-gray-900">Riwayat Presensi</h2>
            <p class="mt-1 text-xs text-gray-500">Daftar rekaman kehadiran Anda.</p>
          </div>

          <div class="text-sm text-gray-500">
            Menampilkan
            <span class="font-semibold text-gray-900">
              {{ absensi.from || 0 }}–{{ absensi.to || 0 }}
            </span>
            dari
            <span class="font-semibold text-gray-900">
              {{ formatAngka(absensi.total) }}
            </span>
            data
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full min-w-[850px] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
              <tr>
                <th class="px-5 py-4 font-semibold">No.</th>
                <th class="px-5 py-4 font-semibold">Tanggal</th>
                <th class="px-5 py-4 font-semibold">Nama</th>
                <th class="px-5 py-4 font-semibold">Departemen</th>
                <th class="px-5 py-4 font-semibold">Jam Masuk</th>
                <th class="px-5 py-4 font-semibold">Jam Pulang</th>
                <th class="px-5 py-4 font-semibold">Rekaman</th>
                <th class="px-5 py-4 font-semibold">Keterangan</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="(item, index) in absensi.data"
                :key="item.id || item.id_absensi || `${item.kode}-${item.tanggal_rekam}`"
                class="transition hover:bg-green-50/40"
              >
                <td class="px-5 py-4 text-gray-500">
                  {{ (absensi.from || 1) + index }}
                </td>

                <td class="whitespace-nowrap px-5 py-4">
                  <div class="font-medium text-gray-900">
                    {{ formatTanggal(item.tanggal_rekam) }}
                  </div>
                </td>

                <td class="px-5 py-4">
                  <div class="font-semibold text-gray-900">
                    {{ item.nama || "-" }}
                    {{ item.nama_belakang || "" }}
                  </div>
                </td>

                <td class="px-5 py-4">
                  <span
                    class="rounded-lg bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700"
                  >
                    {{ item.nama_departemen || "-" }}
                  </span>
                </td>

                <td class="whitespace-nowrap px-5 py-4 font-medium text-gray-700">
                  <div class="flex items-center gap-2">
                    <Clock class="h-4 w-4 text-green-600" />
                    {{ formatJam(item.waktu_terlama) }}
                  </div>
                </td>

                <td class="whitespace-nowrap px-5 py-4 font-medium text-gray-700">
                  <div class="flex items-center gap-2">
                    <Clock class="h-4 w-4 text-yellow-600" />
                    {{ formatJam(item.waktu_terbaru) }}
                  </div>
                </td>

                <td class="px-5 py-4">
                  <span
                    class="inline-flex whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                    :class="statusWaktu(item).class"
                  >
                    {{ statusWaktu(item).label }}
                  </span>
                </td>

                <td class="max-w-[200px] px-5 py-4 text-gray-600">
                  <span class="line-clamp-2">
                    {{ item.keterangan || "-" }}
                  </span>
                </td>
              </tr>

              <tr v-if="!absensi.data || absensi.data.length === 0">
                <td colspan="8" class="px-5 py-16 text-center">
                  <div class="mx-auto flex max-w-sm flex-col items-center">
                    <div class="rounded-2xl bg-gray-100 p-4">
                      <CalendarX class="h-8 w-8 text-gray-400" />
                    </div>

                    <h3 class="mt-4 font-semibold text-gray-800">
                      Belum Ada Data Presensi
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                      Belum ditemukan rekaman presensi pada periode yang dipilih.
                    </p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div
          v-if="absensi.links && absensi.links.length > 3"
          class="flex flex-col gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-sm text-gray-500">
            Halaman
            <span class="font-semibold text-gray-900">
              {{ absensi.current_page }}
            </span>
            dari
            <span class="font-semibold text-gray-900">
              {{ absensi.last_page }}
            </span>
          </p>

          <div class="flex flex-wrap items-center gap-1">
            <button
              v-for="(link, index) in absensi.links"
              :key="index"
              type="button"
              @click="gantiHalaman(link.url)"
              :disabled="!link.url"
              class="flex h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-sm transition"
              :class="[
                link.active
                  ? 'border-green-700 bg-green-700 font-semibold text-white'
                  : 'border-gray-200 text-gray-600 hover:bg-green-50 hover:text-green-700',
                !link.url ? 'cursor-not-allowed opacity-40' : '',
              ]"
            >
              <span v-if="index === 0">
                <ChevronLeft class="h-4 w-4" />
              </span>

              <span v-else-if="index === absensi.links.length - 1">
                <ChevronRight class="h-4 w-4" />
              </span>

              <span v-else v-html="link.label"></span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>
