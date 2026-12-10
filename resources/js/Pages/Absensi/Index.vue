<script setup>
import { ref, watch, onUnmounted } from "vue";
import { Head, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
  Search,
  Filter,
  RotateCcw,
  FileSpreadsheet,
  Trash2,
  Pencil,
  Save,
  X,
  ChevronLeft,
  ChevronRight,
  Users,
  Clock,
  AlertCircle,
  Download,
  Settings,
} from "lucide-vue-next";

const props = defineProps({
  absensi: Object,
  filters: Object,
  departemen: Array,
  summary: Object,
});

const URL_ABSENSI = "/kepegawaian/presensi";

const search = ref(props.filters?.search ?? "");
const departemenFilter = ref(props.filters?.departemen ?? "");
const tanggal = ref(props.filters?.tanggal ?? "");
const tanggalMulai = ref(props.filters?.tanggal_mulai ?? "");
const tanggalAkhir = ref(props.filters?.tanggal_akhir ?? "");
const perPage = ref(String(props.filters?.per_page ?? 10));

const selectedAbsensi = ref(null);
const editModal = ref(false);
const deleteModal = ref(false);
const processing = ref(false);
const errors = ref({});

const editForm = ref({
  rekam_waktu: 0,
  waktu_terlama: "",
  waktu_terbaru: "",
  waktu_pukulan: "",
  keterangan: "",
});

let searchTimeout = null;

const applyFilter = () => {
  const params = {
    search: search.value || undefined,
    departemen: departemenFilter.value || undefined,
    per_page: perPage.value,
  };

  if (tanggalMulai.value || tanggalAkhir.value) {
    params.tanggal_mulai = tanggalMulai.value || undefined;
    params.tanggal_akhir = tanggalAkhir.value || undefined;
  } else {
    params.tanggal = tanggal.value || undefined;
  }

  router.get(URL_ABSENSI, params, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
};

const resetFilter = () => {
  search.value = "";
  departemenFilter.value = "";
  tanggal.value = "";
  tanggalMulai.value = "";
  tanggalAkhir.value = "";
  perPage.value = "10";

  router.get(
    URL_ABSENSI,
    {},
    {
      preserveState: true,
      preserveScroll: true,
    }
  );
};

watch([departemenFilter, tanggal, tanggalMulai, tanggalAkhir, perPage], () =>
  applyFilter()
);

watch(search, () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => applyFilter(), 400);
});

onUnmounted(() => clearTimeout(searchTimeout));

const goToPage = (url) => {
  if (!url) return;

  router.visit(url, {
    preserveState: true,
    preserveScroll: true,
  });
};

const paginationInfo = () => {
  const data = props.absensi;

  if (!data || !data.total) return "Tidak ada data";

  return `Menampilkan ${data.from} - ${data.to} dari ${data.total} data`;
};

const exportUrl = () => {
  return `${URL_ABSENSI}/export`;
};

const formatTanggal = (value) => {
  if (!value) return "-";

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return value;

  return date.toLocaleDateString("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  });
};

const formatNumber = (value) => Number(value ?? 0).toLocaleString("id-ID");

const departmentClass = (department) => {
  const value = String(department ?? "").toUpperCase();

  if (value.includes("DOSEN")) {
    return "bg-blue-100 text-blue-700";
  }

  if (value.includes("TENDIK")) {
    return "bg-emerald-100 text-emerald-700";
  }

  return "bg-gray-100 text-gray-700";
};

// =========================
// EDIT DATA
// =========================

const openEditModal = (item) => {
  selectedAbsensi.value = item;

  editForm.value = {
    rekam_waktu: item.rekam_waktu ?? 0,
    waktu_terlama: item.waktu_terlama ?? "",
    waktu_terbaru: item.waktu_terbaru ?? "",
    waktu_pukulan: item.waktu_pukulan ?? "",
    keterangan: item.keterangan ?? "",
  };

  errors.value = {};
  editModal.value = true;
};

const closeEditModal = () => {
  if (processing.value) return;

  editModal.value = false;
  selectedAbsensi.value = null;
  errors.value = {};
};

const updateAbsensi = () => {
  if (!selectedAbsensi.value) return;

  processing.value = true;
  errors.value = {};

  router.put(`${URL_ABSENSI}/${selectedAbsensi.value.id_absensi}`, editForm.value, {
    preserveScroll: true,

    onSuccess: () => {
      editModal.value = false;
      selectedAbsensi.value = null;
    },

    onError: (validationErrors) => {
      errors.value = validationErrors;
    },

    onFinish: () => {
      processing.value = false;
    },
  });
};

// =========================
// HAPUS DATA
// =========================

const openDeleteModal = (item) => {
  selectedAbsensi.value = item;
  deleteModal.value = true;
};

const closeDeleteModal = () => {
  if (processing.value) return;

  deleteModal.value = false;
  selectedAbsensi.value = null;
};

const deleteAbsensi = () => {
  if (!selectedAbsensi.value) return;

  processing.value = true;

  router.delete(`${URL_ABSENSI}/${selectedAbsensi.value.id_absensi}`, {
    preserveScroll: true,

    onSuccess: () => {
      deleteModal.value = false;
      selectedAbsensi.value = null;
    },

    onFinish: () => {
      processing.value = false;
    },
  });
};
</script>

<template>
  <Head title="Data Presensi" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- HEADER -->
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-bold text-green-900">Data Presensi</h1>
          <p class="mt-1 text-sm text-gray-500">
            Kelola dan pantau data presensi personil.
          </p>
        </div>

        <div class="flex flex-wrap gap-2">
          <a
            :href="exportUrl()"
            class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-800"
          >
            <Download class="h-4 w-4" />
            Export
          </a>

          <a
            :href="`${URL_ABSENSI}/import`"
            class="inline-flex items-center gap-2 rounded-lg bg-yellow-500 px-4 py-2.5 text-sm font-semibold text-green-950 hover:bg-yellow-400"
          >
            <FileSpreadsheet class="h-4 w-4" />
            Import
          </a>

          <a
            :href="`${URL_ABSENSI}/setting`"
            class="inline-flex items-center gap-2 rounded-lg border border-green-700 bg-white px-4 py-2.5 text-sm font-semibold text-green-800 hover:bg-green-50"
          >
            <Settings class="h-4 w-4" />
            Setting
          </a>
        </div>
      </div>

      <!-- SUMMARY -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-green-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Total Data</p>
              <p class="mt-2 text-2xl font-bold text-green-900">
                {{ formatNumber(summary?.total) }}
              </p>
            </div>
            <div class="rounded-lg bg-green-100 p-3 text-green-700">
              <Users class="h-6 w-6" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-blue-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Dosen</p>
              <p class="mt-2 text-2xl font-bold text-blue-700">
                {{ formatNumber(summary?.dosen) }}
              </p>
            </div>
            <div class="rounded-lg bg-blue-100 p-3 text-blue-700">
              <Users class="h-6 w-6" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-yellow-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Tendik</p>
              <p class="mt-2 text-2xl font-bold text-yellow-700">
                {{ formatNumber(summary?.tendik) }}
              </p>
            </div>
            <div class="rounded-lg bg-yellow-100 p-3 text-yellow-700">
              <Users class="h-6 w-6" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-purple-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Total Rekam Waktu</p>
              <p class="mt-2 text-2xl font-bold text-purple-700">
                {{ formatNumber(summary?.total_rekaman) }}
              </p>
            </div>
            <div class="rounded-lg bg-purple-100 p-3 text-purple-700">
              <Clock class="h-6 w-6" />
            </div>
          </div>
        </div>
      </div>

      <!-- FILTER -->
      <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <Filter class="h-5 w-5 text-green-700" />
          <h2 class="font-semibold text-gray-800">Filter Data</h2>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
              Pencarian
            </label>
            <div class="relative">
              <Search
                class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />
              <input
                v-model="search"
                type="text"
                placeholder="Cari kode atau nama..."
                class="w-full rounded-lg border border-gray-300 py-2.5 pl-10 pr-3 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
              />
            </div>
          </div>

          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
              Departemen
            </label>
            <select
              v-model="departemenFilter"
              class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
            >
              <option value="">Semua Departemen</option>
              <option
                v-for="department in departemen ?? []"
                :key="department"
                :value="department"
              >
                {{ department }}
              </option>
            </select>
          </div>

          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
              Tanggal
            </label>
            <input
              v-model="tanggal"
              type="date"
              :disabled="!!tanggalMulai || !!tanggalAkhir"
              class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100 disabled:bg-gray-100"
            />
          </div>

          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
              Data Per Halaman
            </label>
            <select
              v-model="perPage"
              class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
            >
              <option value="10">10 Data</option>
              <option value="25">25 Data</option>
              <option value="50">50 Data</option>
              <option value="100">100 Data</option>
              <option value="1000">1000 Data</option>
            </select>
          </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
              Tanggal Mulai
            </label>
            <input
              v-model="tanggalMulai"
              type="date"
              class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
            />
          </div>

          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700">
              Tanggal Akhir
            </label>
            <input
              v-model="tanggalAkhir"
              type="date"
              :min="tanggalMulai || undefined"
              class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
            />
          </div>
        </div>

        <div class="mt-4 flex justify-end">
          <button
            type="button"
            @click="resetFilter"
            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
          >
            <RotateCcw class="h-4 w-4" />
            Reset Filter
          </button>
        </div>
      </div>

      <!-- TABLE -->
      <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-5 py-4">
          <h2 class="font-semibold text-gray-800">Daftar Presensi</h2>
          <p class="mt-1 text-xs text-gray-500">
            {{ paginationInfo() }}
          </p>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full min-w-[1400px] text-left text-sm">
            <thead class="bg-green-50 text-xs uppercase text-green-900">
              <tr>
                <th class="px-4 py-3 text-center">No</th>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Nama Personil</th>
                <th class="px-4 py-3">Departemen</th>
                <th class="px-4 py-3">Tanggal Rekam</th>
                <th class="px-4 py-3 text-center">Rekam Waktu</th>
                <th class="px-4 py-3">Waktu Terlama</th>
                <th class="px-4 py-3">Waktu Terbaru</th>
                <th class="px-4 py-3">Waktu Pukulan</th>
                <th class="px-4 py-3">Keterangan</th>
                <th class="px-4 py-3 text-center">Aksi</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="(item, index) in absensi?.data ?? []"
                :key="item.id_absensi"
                class="transition hover:bg-green-50/40"
              >
                <td class="px-4 py-3 text-center text-gray-500">
                  {{ (absensi.from ?? 1) + index }}
                </td>

                <td class="px-4 py-3 font-medium text-gray-800">
                  {{ item.kode ?? "-" }}
                </td>

                <td class="px-4 py-3 font-medium text-gray-800">
                  {{ item.nama ?? "" }}
                  {{ item.nama_belakang ?? "" }}
                </td>

                <td class="px-4 py-3">
                  <span
                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                    :class="departmentClass(item.nama_departemen)"
                  >
                    {{ item.nama_departemen ?? "-" }}
                  </span>
                </td>

                <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                  {{ formatTanggal(item.tanggal_rekam) }}
                </td>

                <td class="px-4 py-3 text-center font-semibold text-gray-800">
                  {{ formatNumber(item.rekam_waktu) }}
                </td>

                <td class="px-4 py-3 text-gray-600">
                  {{ item.waktu_terlama ?? "-" }}
                </td>

                <td class="px-4 py-3 text-gray-600">
                  {{ item.waktu_terbaru ?? "-" }}
                </td>

                <td class="max-w-xs whitespace-pre-line px-4 py-3 text-gray-600">
                  {{ item.waktu_pukulan ?? "-" }}
                </td>

                <td class="max-w-xs whitespace-pre-line px-4 py-3 text-gray-600">
                  {{ item.keterangan ?? "-" }}
                </td>

                <td class="px-4 py-3">
                  <div class="flex items-center justify-center gap-2">
                    <button
                      type="button"
                      @click="openEditModal(item)"
                      title="Edit data"
                      class="rounded-lg bg-blue-50 p-2 text-blue-700 hover:bg-blue-100"
                    >
                      <Pencil class="h-4 w-4" />
                    </button>

                    <button
                      type="button"
                      @click="openDeleteModal(item)"
                      title="Hapus data"
                      class="rounded-lg bg-red-50 p-2 text-red-600 hover:bg-red-100"
                    >
                      <Trash2 class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!absensi?.data?.length">
                <td colspan="11" class="px-4 py-12 text-center">
                  <div class="flex flex-col items-center text-gray-400">
                    <AlertCircle class="mb-2 h-8 w-8" />
                    <p class="font-medium">Data presensi tidak ditemukan</p>
                    <p class="mt-1 text-xs">Silakan ubah filter atau kata pencarian.</p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div
          class="flex flex-col gap-3 border-t border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-xs text-gray-500">
            {{ paginationInfo() }}
          </p>

          <div class="flex flex-wrap items-center gap-1">
            <button
              type="button"
              @click="goToPage(absensi?.prev_page_url)"
              :disabled="!absensi?.prev_page_url"
              class="rounded-lg border border-gray-300 p-2 text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
            >
              <ChevronLeft class="h-4 w-4" />
            </button>

            <button
              v-for="link in absensi?.links ?? []"
              :key="link.label"
              type="button"
              @click="goToPage(link.url)"
              :disabled="!link.url"
              v-html="link.label"
              class="min-w-9 rounded-lg border px-3 py-2 text-xs"
              :class="
                link.active
                  ? 'border-green-700 bg-green-700 text-white'
                  : 'border-gray-300 text-gray-600 hover:bg-gray-50 disabled:opacity-40'
              "
            />

            <button
              type="button"
              @click="goToPage(absensi?.next_page_url)"
              :disabled="!absensi?.next_page_url"
              class="rounded-lg border border-gray-300 p-2 text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
            >
              <ChevronRight class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL EDIT -->
    <div
      v-if="editModal"
      class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4"
      @click.self="closeEditModal"
    >
      <div class="my-auto w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
          <div>
            <h3 class="text-lg font-bold text-green-900">Edit Data Presensi</h3>
            <p class="mt-1 text-xs text-gray-500">
              Perbarui informasi rekam presensi personil.
            </p>
          </div>

          <button
            type="button"
            @click="closeEditModal"
            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100"
          >
            <X class="h-5 w-5" />
          </button>
        </div>

        <form @submit.prevent="updateAbsensi" class="space-y-5 p-6">
          <!-- IDENTITAS READ ONLY -->
          <div class="rounded-lg bg-gray-50 p-4">
            <h4 class="mb-3 text-sm font-semibold text-gray-700">
              Identitas Personil (Tidak dapat diubah)
            </h4>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div>
                <label class="mb-1 block text-xs text-gray-500">Kode</label>
                <input
                  :value="selectedAbsensi?.kode"
                  readonly
                  class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm"
                />
              </div>

              <div>
                <label class="mb-1 block text-xs text-gray-500">Nama</label>
                <input
                  :value="`${selectedAbsensi?.nama ?? ''} ${
                    selectedAbsensi?.nama_belakang ?? ''
                  }`"
                  readonly
                  class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm"
                />
              </div>

              <div>
                <label class="mb-1 block text-xs text-gray-500">Departemen</label>
                <input
                  :value="selectedAbsensi?.nama_departemen"
                  readonly
                  class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm"
                />
              </div>

              <div>
                <label class="mb-1 block text-xs text-gray-500">Tanggal Rekam</label>
                <input
                  :value="formatTanggal(selectedAbsensi?.tanggal_rekam)"
                  readonly
                  class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm"
                />
              </div>
            </div>
          </div>

          <!-- FIELD EDIT -->
          <div class="space-y-4">
            <h4 class="text-sm font-semibold text-gray-800">Informasi Presensi</h4>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700">
                Rekam Waktu
              </label>
              <input
                v-model.number="editForm.rekam_waktu"
                type="number"
                min="0"
                required
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
              />
              <p v-if="errors.rekam_waktu" class="mt-1 text-xs text-red-600">
                {{ errors.rekam_waktu }}
              </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700">
                  Waktu Terlama
                </label>
                <input
                  v-model="editForm.waktu_terlama"
                  type="text"
                  class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
                />
                <p v-if="errors.waktu_terlama" class="mt-1 text-xs text-red-600">
                  {{ errors.waktu_terlama }}
                </p>
              </div>

              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700">
                  Waktu Terbaru
                </label>
                <input
                  v-model="editForm.waktu_terbaru"
                  type="text"
                  class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
                />
                <p v-if="errors.waktu_terbaru" class="mt-1 text-xs text-red-600">
                  {{ errors.waktu_terbaru }}
                </p>
              </div>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700">
                Waktu Pukulan
              </label>
              <textarea
                v-model="editForm.waktu_pukulan"
                rows="4"
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
              ></textarea>
              <p v-if="errors.waktu_pukulan" class="mt-1 text-xs text-red-600">
                {{ errors.waktu_pukulan }}
              </p>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700">
                Keterangan
              </label>
              <textarea
                v-model="editForm.keterangan"
                rows="3"
                placeholder="Tambahkan keterangan..."
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
              ></textarea>
              <p v-if="errors.keterangan" class="mt-1 text-xs text-red-600">
                {{ errors.keterangan }}
              </p>
            </div>
          </div>

          <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
            <button
              type="button"
              @click="closeEditModal"
              :disabled="processing"
              class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
            >
              Batal
            </button>

            <button
              type="submit"
              :disabled="processing"
              class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800 disabled:opacity-50"
            >
              <Save class="h-4 w-4" />
              {{ processing ? "Menyimpan..." : "Simpan Perubahan" }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL HAPUS -->
    <div
      v-if="deleteModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
      @click.self="closeDeleteModal"
    >
      <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center gap-3">
          <div class="rounded-full bg-red-100 p-3 text-red-600">
            <Trash2 class="h-6 w-6" />
          </div>
          <div>
            <h3 class="font-bold text-gray-900">Hapus Data Presensi</h3>
            <p class="text-xs text-gray-500">Konfirmasi penghapusan data.</p>
          </div>
        </div>

        <p class="text-sm leading-relaxed text-gray-600">
          Apakah Anda yakin ingin menghapus data presensi
          <strong>
            {{ selectedAbsensi?.nama }}
            {{ selectedAbsensi?.nama_belakang }} </strong
          >? Tindakan ini tidak dapat dibatalkan.
        </p>

        <div class="mt-6 flex justify-end gap-2">
          <button
            type="button"
            @click="closeDeleteModal"
            :disabled="processing"
            class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
          >
            Batal
          </button>

          <button
            type="button"
            @click="deleteAbsensi"
            :disabled="processing"
            class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50"
          >
            {{ processing ? "Menghapus..." : "Ya, Hapus" }}
          </button>
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>
