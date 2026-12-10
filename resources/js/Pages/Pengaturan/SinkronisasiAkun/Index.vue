<script setup>
import { ref, watch, onBeforeUnmount } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import axios from "axios";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";

import {
  Search,
  RefreshCw,
  Link2,
  Unlink,
  CheckCircle2,
  Clock,
  Users,
  ShieldCheck,
  X,
  Save,
  AlertCircle,
  ChevronDown,
  LoaderCircle,
  Check,
} from "lucide-vue-next";

const props = defineProps({
  accounts: {
    type: Object,
    default: () => ({ data: [], links: [] }),
  },
  filters: {
    type: Object,
    default: () => ({ search: "", status: "semua" }),
  },
  statistik: {
    type: Object,
    default: () => ({
      total: 0,
      belum_sinkron: 0,
      tersinkron: 0,
    }),
  },
});

const search = ref(props.filters.search || "");
const status = ref(props.filters.status || "semua");

const showModal = ref(false);
const selectedAccount = ref(null);

const form = useForm({
  id_pegawai: "",
  kode_absensi: "",
});

// DROPDOWN PEGAWAI
const employeeSearch = ref("");
const employeeOptions = ref([]);
const employeeDropdown = ref(false);
const loadingEmployee = ref(false);
const selectedEmployeeLabel = ref("");

// DROPDOWN ABSENSI
const attendanceSearch = ref("");
const attendanceOptions = ref([]);
const attendanceDropdown = ref(false);
const loadingAttendance = ref(false);
const selectedAttendanceLabel = ref("");

let searchTimer = null;
let employeeTimer = null;
let attendanceTimer = null;

let employeeRequest = 0;
let attendanceRequest = 0;

// FILTER TABEL
watch([search, status], () => {
  clearTimeout(searchTimer);

  searchTimer = setTimeout(() => {
    router.get(
      "/pengaturan/sinkronisasi-akun",
      {
        search: search.value || undefined,
        status: status.value,
      },
      {
        preserveState: true,
        preserveScroll: true,
        replace: true,
      }
    );
  }, 400);
});

// PENCARIAN DATA SERVER
async function cariData(jenis, keyword = "") {
  const response = await axios.get("/pengaturan/sinkronisasi-akun/pencarian", {
    params: {
      jenis,
      search: keyword,
    },
  });

  return response.data;
}

// DROPDOWN PEGAWAI
async function bukaDropdownPegawai() {
  employeeDropdown.value = true;
  attendanceDropdown.value = false;

  await muatPegawai(employeeSearch.value);
}

async function muatPegawai(keyword = "") {
  const requestId = ++employeeRequest;

  loadingEmployee.value = true;

  try {
    const data = await cariData("pegawai", keyword);

    if (requestId === employeeRequest) {
      employeeOptions.value = data;
    }
  } catch (error) {
    console.error("Gagal mengambil data pegawai:", error);

    if (requestId === employeeRequest) {
      employeeOptions.value = [];
    }
  } finally {
    if (requestId === employeeRequest) {
      loadingEmployee.value = false;
    }
  }
}

watch(employeeSearch, (value) => {
  if (!employeeDropdown.value) return;

  clearTimeout(employeeTimer);

  employeeTimer = setTimeout(() => {
    muatPegawai(value);
  }, 300);
});

function pilihPegawai(item) {
  form.id_pegawai = String(item.value);
  selectedEmployeeLabel.value = item.label;

  employeeSearch.value = "";
  employeeDropdown.value = false;

  form.clearErrors("id_pegawai");
}

// DROPDOWN ABSENSI
async function bukaDropdownAbsensi() {
  attendanceDropdown.value = true;
  employeeDropdown.value = false;

  await muatAbsensi(attendanceSearch.value);
}

async function muatAbsensi(keyword = "") {
  const requestId = ++attendanceRequest;

  loadingAttendance.value = true;

  try {
    const data = await cariData("absensi", keyword);

    if (requestId === attendanceRequest) {
      attendanceOptions.value = data;
    }
  } catch (error) {
    console.error("Gagal mengambil data absensi:", error);

    if (requestId === attendanceRequest) {
      attendanceOptions.value = [];
    }
  } finally {
    if (requestId === attendanceRequest) {
      loadingAttendance.value = false;
    }
  }
}

watch(attendanceSearch, (value) => {
  if (!attendanceDropdown.value) return;

  clearTimeout(attendanceTimer);

  attendanceTimer = setTimeout(() => {
    muatAbsensi(value);
  }, 300);
});

function pilihAbsensi(item) {
  form.kode_absensi = String(item.value);
  selectedAttendanceLabel.value = item.label;

  attendanceSearch.value = "";
  attendanceDropdown.value = false;

  form.clearErrors("kode_absensi");
}

// LABEL PEGAWAI TERSIMPAN
async function isiLabelPegawai(account) {
  if (!account.id_pegawai) {
    selectedEmployeeLabel.value = "";
    return;
  }

  const idPegawai = String(account.id_pegawai);
  const nama = account.pegawai?.nama;

  if (nama) {
    selectedEmployeeLabel.value = `${idPegawai} - ${nama}`;
    return;
  }

  try {
    const data = await cariData("pegawai", idPegawai);

    const item = data.find((row) => String(row.value) === idPegawai);

    selectedEmployeeLabel.value = item?.label || idPegawai;
  } catch {
    selectedEmployeeLabel.value = idPegawai;
  }
}

// LABEL ABSENSI TERSIMPAN
async function isiLabelAbsensi(account) {
  if (!account.kode_absensi) {
    selectedAttendanceLabel.value = "";
    return;
  }

  const kodeAbsensi = String(account.kode_absensi);

  try {
    const data = await cariData("absensi", kodeAbsensi);

    const item = data.find((row) => String(row.value) === kodeAbsensi);

    selectedAttendanceLabel.value = item?.label || kodeAbsensi;
  } catch {
    selectedAttendanceLabel.value = kodeAbsensi;
  }
}

// MODAL
async function bukaSinkronisasi(account) {
  selectedAccount.value = account;

  form.reset();
  form.clearErrors();

  form.id_pegawai = account.id_pegawai ? String(account.id_pegawai) : "";

  form.kode_absensi = account.kode_absensi ? String(account.kode_absensi) : "";

  employeeSearch.value = "";
  attendanceSearch.value = "";

  employeeOptions.value = [];
  attendanceOptions.value = [];

  employeeDropdown.value = false;
  attendanceDropdown.value = false;

  selectedEmployeeLabel.value = "";
  selectedAttendanceLabel.value = "";

  showModal.value = true;

  await Promise.all([isiLabelPegawai(account), isiLabelAbsensi(account)]);
}

function tutupModal() {
  showModal.value = false;
  selectedAccount.value = null;

  employeeDropdown.value = false;
  attendanceDropdown.value = false;

  employeeSearch.value = "";
  attendanceSearch.value = "";

  selectedEmployeeLabel.value = "";
  selectedAttendanceLabel.value = "";

  form.reset();
  form.clearErrors();
}

// SIMPAN SINKRONISASI
function simpanSinkronisasi() {
  if (!selectedAccount.value) return;

  if (!form.id_pegawai || !form.kode_absensi) {
    return;
  }

  form.id_pegawai = String(form.id_pegawai);
  form.kode_absensi = String(form.kode_absensi);

  form.put(
    `/pengaturan/sinkronisasi-akun/${selectedAccount.value.id_sso_account}/sinkronisasi`,
    {
      preserveScroll: true,
      onSuccess: () => tutupModal(),
    }
  );
}

// BATALKAN SINKRONISASI
function batalkanSinkronisasi(account) {
  if (!confirm(`Batalkan sinkronisasi akun ${account.nama || account.email}?`)) {
    return;
  }

  router.put(
    `/pengaturan/sinkronisasi-akun/${account.id_sso_account}/batalkan`,
    {},
    {
      preserveScroll: true,
    }
  );
}

// FORMAT TANGGAL
function formatTanggal(value) {
  if (!value) return "-";

  return new Date(value).toLocaleString("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

onBeforeUnmount(() => {
  clearTimeout(searchTimer);
  clearTimeout(employeeTimer);
  clearTimeout(attendanceTimer);

  employeeRequest++;
  attendanceRequest++;
});
</script>

<template>
  <Head title="Sinkronisasi Akun SSO" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- HEADER -->
      <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
          <h1 class="text-xl font-bold text-green-900">Sinkronisasi Akun SSO</h1>
          <p class="mt-1 text-sm text-gray-500">
            Kelola hubungan akun SSO dengan data pegawai dan kode absensi.
          </p>
        </div>

        <button
          type="button"
          @click="router.reload({ preserveScroll: true })"
          class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
        >
          <RefreshCw class="h-4 w-4" />
          Refresh
        </button>
      </div>

      <!-- STATISTIK -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-5">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Total Akun SSO</p>
              <p class="mt-2 text-2xl font-bold text-gray-900">
                {{ statistik.total }}
              </p>
            </div>
            <div class="rounded-xl bg-blue-50 p-3 text-blue-700">
              <Users class="h-6 w-6" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Belum Sinkron</p>
              <p class="mt-2 text-2xl font-bold text-amber-600">
                {{ statistik.belum_sinkron }}
              </p>
            </div>
            <div class="rounded-xl bg-amber-50 p-3 text-amber-600">
              <Clock class="h-6 w-6" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Sudah Sinkron</p>
              <p class="mt-2 text-2xl font-bold text-green-700">
                {{ statistik.tersinkron }}
              </p>
            </div>
            <div class="rounded-xl bg-green-50 p-3 text-green-700">
              <ShieldCheck class="h-6 w-6" />
            </div>
          </div>
        </div>
      </div>

      <!-- TABEL -->
      <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <!-- FILTER -->
        <div
          class="flex flex-col gap-3 border-b border-gray-200 p-4 md:flex-row md:items-center md:justify-between"
        >
          <div class="relative w-full md:max-w-sm">
            <Search
              class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
            />

            <input
              v-model="search"
              type="text"
              placeholder="Cari nama, email, username..."
              class="w-full rounded-lg border border-gray-300 py-2.5 pl-10 pr-3 text-sm focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
            />
          </div>

          <select
            v-model="status"
            class="rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-green-600 focus:outline-none"
          >
            <option value="semua">Semua Status</option>
            <option value="belum_sinkron">Belum Sinkron</option>
            <option value="tersinkron">Sudah Sinkron</option>
          </select>
        </div>

        <!-- DESKTOP TABLE -->
        <div class="overflow-x-auto">
          <table class="w-full min-w-[1000px] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600">
              <tr>
                <th class="px-5 py-4">Akun SSO</th>
                <th class="px-5 py-4">ID Pegawai</th>
                <th class="px-5 py-4">Kode Absensi</th>
                <th class="px-5 py-4">Login Terakhir</th>
                <th class="px-5 py-4">Status</th>
                <th class="px-5 py-4 text-center">Aksi</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="account in accounts.data"
                :key="account.id_sso_account"
                class="hover:bg-gray-50"
              >
                <td class="px-5 py-4">
                  <div class="font-semibold text-gray-900">
                    {{ account.nama || account.username || "-" }}
                  </div>
                  <div class="mt-1 text-xs text-gray-500">
                    {{ account.email || "-" }}
                  </div>
                  <div class="mt-1 text-xs text-gray-400">
                    {{ account.username || "-" }}
                  </div>
                </td>

                <td class="px-5 py-4">
                  <span class="font-medium text-gray-800">
                    {{ account.id_pegawai || "-" }}
                  </span>
                </td>

                <td class="px-5 py-4">
                  {{ account.kode_absensi || "-" }}
                </td>

                <td class="px-5 py-4 text-gray-600">
                  {{ formatTanggal(account.terakhir_login) }}
                </td>

                <td class="px-5 py-4">
                  <span
                    v-if="account.status_sinkronisasi === 'tersinkron'"
                    class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700"
                  >
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    Tersinkron
                  </span>

                  <span
                    v-else
                    class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700"
                  >
                    <Clock class="h-3.5 w-3.5" />
                    Belum Sinkron
                  </span>
                </td>

                <td class="px-5 py-4">
                  <div class="flex items-center justify-center gap-2">
                    <button
                      type="button"
                      @click="bukaSinkronisasi(account)"
                      class="inline-flex items-center gap-1.5 rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white hover:bg-green-800"
                    >
                      <Link2 class="h-3.5 w-3.5" />
                      Sinkronisasi
                    </button>

                    <button
                      v-if="account.status_sinkronisasi === 'tersinkron'"
                      type="button"
                      @click="batalkanSinkronisasi(account)"
                      class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50"
                    >
                      <Unlink class="h-3.5 w-3.5" />
                      Batalkan
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!accounts.data?.length">
                <td colspan="6" class="px-5 py-12 text-center">
                  <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400"
                  >
                    <Users class="h-6 w-6" />
                  </div>
                  <p class="mt-3 font-semibold text-gray-700">Belum ada akun SSO</p>
                  <p class="mt-1 text-sm text-gray-500">
                    Akun yang login melalui SSO akan muncul di sini.
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div
          v-if="accounts.links?.length > 3"
          class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-5 py-4"
        >
          <p class="text-xs text-gray-500">
            Menampilkan {{ accounts.from || 0 }} - {{ accounts.to || 0 }} dari
            {{ accounts.total || 0 }} akun
          </p>

          <div class="flex flex-wrap gap-1">
            <template v-for="(link, index) in accounts.links" :key="index">
              <button
                v-if="link.url"
                type="button"
                @click="
                  router.visit(link.url, {
                    preserveScroll: true,
                    preserveState: true,
                  })
                "
                v-html="link.label"
                class="rounded-lg border px-3 py-1.5 text-xs"
                :class="
                  link.active
                    ? 'border-green-700 bg-green-700 text-white'
                    : 'border-gray-200 text-gray-600 hover:bg-gray-50'
                "
              />

              <span
                v-else
                v-html="link.label"
                class="rounded-lg border border-gray-100 px-3 py-1.5 text-xs text-gray-300"
              />
            </template>
          </div>
        </div>
      </div>

      <!-- KETERANGAN -->
      <div class="flex gap-3 rounded-xl border border-blue-100 bg-blue-50 p-4">
        <AlertCircle class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" />
        <div class="text-sm text-blue-900">
          <p class="font-semibold">Informasi Sinkronisasi</p>
          <p class="mt-1 leading-relaxed text-blue-800">
            Akun SSO yang belum disinkronisasi belum dapat menggunakan SEKAR. Superadmin
            harus menghubungkan akun dengan ID pegawai dan kode absensi terlebih dahulu.
          </p>
        </div>
      </div>
    </div>

    <!-- MODAL SINKRONISASI -->
    <div
      v-if="showModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
      @click.self="tutupModal"
    >
      <div class="w-full max-w-lg overflow-visible rounded-2xl bg-white shadow-xl">
        <!-- MODAL HEADER -->
        <div
          class="flex items-center justify-between rounded-t-2xl border-b border-gray-200 px-6 py-4"
        >
          <div>
            <h2 class="text-lg font-bold text-gray-900">Sinkronisasi Akun SSO</h2>
            <p class="mt-1 text-xs text-gray-500">
              Hubungkan akun SSO dengan data pegawai.
            </p>
          </div>

          <button
            type="button"
            @click="tutupModal"
            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"
          >
            <X class="h-5 w-5" />
          </button>
        </div>

        <form @submit.prevent="simpanSinkronisasi" class="space-y-5 p-6">
          <!-- IDENTITAS SSO -->
          <div class="rounded-xl bg-gray-50 p-4">
            <p class="text-xs font-semibold uppercase text-gray-500">
              Identitas Akun SSO
            </p>

            <p class="mt-2 font-semibold text-gray-900">
              {{ selectedAccount?.nama || selectedAccount?.username || "-" }}
            </p>

            <p class="mt-1 text-sm text-gray-600">
              {{ selectedAccount?.email || "-" }}
            </p>

            <p class="mt-2 break-all text-xs text-gray-400">
              SUB: {{ selectedAccount?.sso_sub || "-" }}
            </p>
          </div>

          <!-- DROPDOWN ID PEGAWAI -->
          <div class="relative">
            <label class="mb-2 block text-sm font-semibold text-gray-700">
              ID Pegawai
              <span class="text-red-500">*</span>
            </label>

            <button
              type="button"
              @click="bukaDropdownPegawai"
              class="flex w-full items-center justify-between rounded-lg border bg-white px-3 py-3 text-left text-sm transition focus:outline-none focus:ring-2 focus:ring-green-100"
              :class="
                form.errors.id_pegawai
                  ? 'border-red-500'
                  : 'border-gray-300 focus:border-green-600'
              "
            >
              <span
                class="truncate"
                :class="
                  selectedEmployeeLabel ? 'font-medium text-gray-800' : 'text-gray-400'
                "
              >
                {{ selectedEmployeeLabel || "Pilih ID Pegawai..." }}
              </span>

              <ChevronDown class="ml-2 h-4 w-4 shrink-0 text-gray-400" />
            </button>

            <div
              v-if="employeeDropdown"
              class="absolute left-0 right-0 z-40 mt-1 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl"
            >
              <div class="border-b border-gray-100 p-2">
                <div class="relative">
                  <Search
                    class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  />

                  <input
                    v-model="employeeSearch"
                    type="text"
                    autofocus
                    placeholder="Cari ID pegawai atau nama..."
                    class="w-full rounded-lg border border-gray-300 py-2.5 pl-9 pr-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                  />
                </div>
              </div>

              <div class="max-h-56 overflow-y-auto">
                <div
                  v-if="loadingEmployee"
                  class="flex items-center justify-center gap-2 p-5 text-sm text-gray-500"
                >
                  <LoaderCircle class="h-4 w-4 animate-spin" />
                  Memuat data pegawai...
                </div>

                <template v-else>
                  <button
                    v-for="item in employeeOptions"
                    :key="item.value"
                    type="button"
                    @click="pilihPegawai(item)"
                    class="flex w-full items-center justify-between gap-3 border-b border-gray-50 px-3 py-3 text-left text-sm hover:bg-green-50"
                  >
                    <div class="min-w-0">
                      <p class="font-semibold text-gray-800">
                        {{ item.value }}
                      </p>
                      <p class="mt-0.5 truncate text-xs text-gray-500">
                        {{ item.label.split(" - ").slice(1).join(" - ") }}
                      </p>
                    </div>

                    <Check
                      v-if="String(form.id_pegawai) === String(item.value)"
                      class="h-4 w-4 shrink-0 text-green-700"
                    />
                  </button>

                  <div
                    v-if="!employeeOptions.length"
                    class="p-5 text-center text-sm text-gray-500"
                  >
                    Data pegawai tidak ditemukan.
                  </div>
                </template>
              </div>
            </div>

            <p v-if="form.errors.id_pegawai" class="mt-1 text-xs text-red-600">
              {{ form.errors.id_pegawai }}
            </p>
          </div>

          <!-- DROPDOWN KODE ABSENSI -->
          <div class="relative">
            <label class="mb-2 block text-sm font-semibold text-gray-700">
              Kode Absensi
              <span class="text-red-500">*</span>
            </label>

            <button
              type="button"
              @click="bukaDropdownAbsensi"
              class="flex w-full items-center justify-between rounded-lg border bg-white px-3 py-3 text-left text-sm transition focus:outline-none focus:ring-2 focus:ring-green-100"
              :class="
                form.errors.kode_absensi
                  ? 'border-red-500'
                  : 'border-gray-300 focus:border-green-600'
              "
            >
              <span
                class="truncate"
                :class="
                  selectedAttendanceLabel ? 'font-medium text-gray-800' : 'text-gray-400'
                "
              >
                {{ selectedAttendanceLabel || "Pilih Kode Absensi..." }}
              </span>

              <ChevronDown class="ml-2 h-4 w-4 shrink-0 text-gray-400" />
            </button>

            <div
              v-if="attendanceDropdown"
              class="absolute left-0 right-0 z-40 mt-1 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl"
            >
              <div class="border-b border-gray-100 p-2">
                <div class="relative">
                  <Search
                    class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  />

                  <input
                    v-model="attendanceSearch"
                    type="text"
                    autofocus
                    placeholder="Cari kode absensi atau nama..."
                    class="w-full rounded-lg border border-gray-300 py-2.5 pl-9 pr-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                  />
                </div>
              </div>

              <div class="max-h-56 overflow-y-auto">
                <div
                  v-if="loadingAttendance"
                  class="flex items-center justify-center gap-2 p-5 text-sm text-gray-500"
                >
                  <LoaderCircle class="h-4 w-4 animate-spin" />
                  Memuat data absensi...
                </div>

                <template v-else>
                  <button
                    v-for="item in attendanceOptions"
                    :key="item.value"
                    type="button"
                    @click="pilihAbsensi(item)"
                    class="flex w-full items-center justify-between gap-3 border-b border-gray-50 px-3 py-3 text-left text-sm hover:bg-green-50"
                  >
                    <div class="min-w-0">
                      <p class="font-semibold text-gray-800">
                        {{ item.value }}
                      </p>
                      <p class="mt-0.5 truncate text-xs text-gray-600">
                        {{ item.label.split(" - ").slice(1).join(" - ") }}
                      </p>
                      <p
                        v-if="item.departemen"
                        class="mt-1 truncate text-xs text-gray-400"
                      >
                        {{ item.departemen }}
                      </p>
                    </div>

                    <Check
                      v-if="String(form.kode_absensi) === String(item.value)"
                      class="h-4 w-4 shrink-0 text-green-700"
                    />
                  </button>

                  <div
                    v-if="!attendanceOptions.length"
                    class="p-5 text-center text-sm text-gray-500"
                  >
                    Data absensi tidak ditemukan.
                  </div>
                </template>
              </div>
            </div>

            <p v-if="form.errors.kode_absensi" class="mt-1 text-xs text-red-600">
              {{ form.errors.kode_absensi }}
            </p>
          </div>

          <!-- KETERANGAN -->
          <div
            class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-800"
          >
            Pastikan ID pegawai dan kode absensi yang dipilih benar. Setelah disimpan,
            akun akan berstatus Tersinkron dan dapat digunakan untuk login SSO.
          </div>

          <!-- BUTTON -->
          <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
            <button
              type="button"
              @click="tutupModal"
              class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
            >
              Batal
            </button>

            <button
              type="submit"
              :disabled="form.processing || !form.id_pegawai || !form.kode_absensi"
              class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-60"
            >
              <Save class="h-4 w-4" />
              {{ form.processing ? "Menyimpan..." : "Simpan Sinkronisasi" }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </DashboardLayout>
</template>
