<script setup>
import { ref, watch, onUnmounted } from "vue";
import * as XLSX from "xlsx";
import { jsPDF } from "jspdf";
import autoTable from "jspdf-autotable";
import { Head, Link, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import DetailPegawaiModal from "@/Components/Pegawai/DetailPegawaiModal.vue";

import {
  Search,
  Users,
  UserRound,
  Eye,
  Pencil,
  FileSpreadsheet,
  FileText,
  GraduationCap,
  UserCheck,
  X,
} from "lucide-vue-next";

const props = defineProps({
  pegawai: Object,
  exportData: Array,
  filters: Object,
  summary: Object,
});

const search = ref(props.filters?.search || "");
const statusFilter = ref(props.filters?.status ?? "");
// Filter berdasarkan kolom jenis_pegawai: DOSEN TETAP / DOSEN TIDAK TETAP
const jenisFilter = ref(props.filters?.jenis_pegawai ?? "");
const perPage = ref(Number(props.filters?.per_page || props.pegawai?.per_page || 10));

const detailModal = ref(false);
const detailPegawai = ref(null);
const detailRiwayat = ref({});
const detailLoading = ref(false);

const toast = ref({
  show: false,
  message: "",
  type: "success",
});

let searchTimer = null;
let toastTimer = null;

function showToast(message, type = "success") {
  toast.value = { show: true, message, type };

  clearTimeout(toastTimer);

  toastTimer = setTimeout(() => {
    toast.value.show = false;
  }, 3000);
}

function applyFilter() {
  router.get(
    "/pegawai/dosen",
    {
      search: search.value,
      status: statusFilter.value,
      jenis_pegawai: jenisFilter.value,
      per_page: perPage.value,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  );
}

watch(search, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(applyFilter, 400);
});

watch([statusFilter, jenisFilter, perPage], applyFilter);

function resetFilter() {
  search.value = "";
  statusFilter.value = "";
  jenisFilter.value = "";
  perPage.value = 10;
}

function namaLengkap(item) {
  return [item?.gelar_depan, item?.nama, item?.gelar_belakang].filter(Boolean).join(" ");
}

function fotoUrl(item) {
  return item?.foto ? `/storage/${item.foto}` : null;
}

function isAktif(item) {
  return Number(item?.is_active) === 1 || item?.is_active === true;
}

function openEdit(item) {
  router.visit(`/pegawai/${item.id_pegawai}/edit`);
}

async function openDetail(item) {
  detailPegawai.value = item;
  detailRiwayat.value = {};
  detailModal.value = true;
  detailLoading.value = true;

  try {
    const response = await fetch(`/pegawai/${item.id_pegawai}/detail`, {
      headers: {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
      },
    });

    if (!response.ok) {
      throw new Error("Gagal mengambil detail dosen.");
    }

    const result = await response.json();
    const data = result.data ?? result;

    detailPegawai.value = data.pegawai ?? item;
    detailRiwayat.value = data.riwayat ?? {};
  } catch (error) {
    showToast(error.message || "Gagal memuat detail dosen.", "error");
  } finally {
    detailLoading.value = false;
  }
}

function closeDetail() {
  detailModal.value = false;
  detailPegawai.value = null;
  detailRiwayat.value = {};
}

// Data export mengambil seluruh hasil filter dari controller,
// bukan hanya data pada halaman pagination.
function dataExport() {
  return (props.exportData || []).map((item, index) => ({
    no: index + 1,
    nama: namaLengkap(item) || "-",
    nik: item.nik || "-",
    nipy: item.nipy || "-",
    nidn: item.nidn || "-",
    jenis_pegawai: item.jenis_pegawai || "-",
    status_pegawai: item.status_pegawai || "-",
    kepegawaian: item.kepegawaian || "-",
    status: isAktif(item) ? "Aktif" : "Tidak Aktif",
    tahun_masuk: item.tahun_masuk || "-",
  }));
}

function exportExcel() {
  const rows = dataExport();

  if (!rows.length) {
    showToast("Tidak ada data dosen untuk diekspor.", "error");
    return;
  }

  const data = [
    ["LAPORAN DATA DOSEN"],
    [`Tanggal Export: ${new Date().toLocaleDateString("id-ID")}`],
    [`Jumlah Data: ${rows.length}`],
    [],
    [
      "No",
      "Nama Dosen",
      "NIK",
      "NIPY",
      "NIDN",
      "Jenis Pegawai",
      "Status Pegawai",
      "Kepegawaian",
      "Status",
      "Tahun Masuk",
    ],
    ...rows.map((item) => [
      item.no,
      item.nama,
      item.nik,
      item.nipy,
      item.nidn,
      item.jenis_pegawai,
      item.status_pegawai,
      item.kepegawaian,
      item.status,
      item.tahun_masuk,
    ]),
  ];

  const worksheet = XLSX.utils.aoa_to_sheet(data);

  worksheet["!cols"] = [
    { wch: 6 },
    { wch: 32 },
    { wch: 20 },
    { wch: 18 },
    { wch: 18 },
    { wch: 22 },
    { wch: 18 },
    { wch: 20 },
    { wch: 15 },
    { wch: 14 },
  ];

  const workbook = XLSX.utils.book_new();

  XLSX.utils.book_append_sheet(workbook, worksheet, "Data Dosen");

  const tanggal = new Date().toISOString().slice(0, 10);

  XLSX.writeFile(workbook, `Laporan-Data-Dosen-${tanggal}.xlsx`);

  showToast("Laporan Excel berhasil dibuat.");
}

function exportPDF() {
  const rows = dataExport();

  if (!rows.length) {
    showToast("Tidak ada data dosen untuk diekspor.", "error");
    return;
  }

  const doc = new jsPDF({
    orientation: "landscape",
    unit: "mm",
    format: "a4",
  });

  doc.setFont("helvetica", "bold");
  doc.setFontSize(16);
  doc.text("LAPORAN DATA DOSEN", 14, 16);

  doc.setFont("helvetica", "normal");
  doc.setFontSize(9);

  doc.text(
    `Tanggal Export: ${new Date().toLocaleDateString("id-ID")} | Jumlah Data: ${
      rows.length
    }`,
    14,
    23
  );

  autoTable(doc, {
    startY: 29,
    head: [
      [
        "No",
        "Nama Dosen",
        "NIK",
        "NIPY",
        "NIDN",
        "Jenis Pegawai",
        "Status Pegawai",
        "Kepegawaian",
        "Status",
        "Tahun Masuk",
      ],
    ],
    body: rows.map((item) => [
      item.no,
      item.nama,
      item.nik,
      item.nipy,
      item.nidn,
      item.jenis_pegawai,
      item.status_pegawai,
      item.kepegawaian,
      item.status,
      item.tahun_masuk,
    ]),
    theme: "grid",
    styles: {
      font: "helvetica",
      fontSize: 7,
      cellPadding: 2,
      overflow: "linebreak",
    },
    headStyles: {
      fillColor: [20, 83, 45],
      textColor: [255, 255, 255],
      fontStyle: "bold",
    },
    alternateRowStyles: {
      fillColor: [240, 253, 244],
    },
    margin: {
      top: 29,
      right: 10,
      bottom: 15,
      left: 10,
    },
  });

  const tanggal = new Date().toISOString().slice(0, 10);

  doc.save(`Laporan-Data-Dosen-${tanggal}.pdf`);

  showToast("Laporan PDF berhasil dibuat.");
}

onUnmounted(() => {
  clearTimeout(searchTimer);
  clearTimeout(toastTimer);
});
</script>

<template>
  <Head title="Seluruh Dosen" />

  <DashboardLayout>
    <div class="space-y-6 pb-10">
      <!-- HEADER -->
      <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <div class="flex items-center gap-2">
            <GraduationCap class="h-6 w-6 text-green-800" />

            <h1 class="text-2xl font-bold text-gray-800">Seluruh Dosen</h1>
          </div>

          <p class="mt-1 text-sm text-gray-500">
            Pengelolaan dan informasi seluruh data dosen Bhamada
          </p>
        </div>

        <Link
          href="/pegawai/dosen/sertifikasi"
          class="inline-flex items-center justify-center gap-2 rounded-lg border border-green-800 px-4 py-2.5 text-sm font-semibold text-green-800 transition hover:bg-green-50"
        >
          <GraduationCap class="h-4 w-4" />
          Sertifikasi Dosen
        </Link>
      </div>

      <!-- RINGKASAN -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs font-medium text-gray-500">Total Dosen</p>

              <p class="mt-2 text-2xl font-bold text-gray-800">
                {{ summary?.total ?? 0 }}
              </p>
            </div>

            <div class="rounded-xl bg-green-100 p-3 text-green-800">
              <Users class="h-5 w-5" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs font-medium text-gray-500">Dosen Tetap</p>

              <p class="mt-2 text-2xl font-bold text-gray-800">
                {{ summary?.dosen_tetap ?? 0 }}
              </p>
            </div>

            <div class="rounded-xl bg-blue-100 p-3 text-blue-700">
              <GraduationCap class="h-5 w-5" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs font-medium text-gray-500">Dosen Tidak Tetap</p>

              <p class="mt-2 text-2xl font-bold text-gray-800">
                {{ summary?.dosen_tidak_tetap ?? 0 }}
              </p>
            </div>

            <div class="rounded-xl bg-yellow-100 p-3 text-yellow-700">
              <UserRound class="h-5 w-5" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs font-medium text-gray-500">Dosen Aktif</p>

              <p class="mt-2 text-2xl font-bold text-green-700">
                {{ summary?.aktif ?? 0 }}
              </p>
            </div>

            <div class="rounded-xl bg-green-100 p-3 text-green-700">
              <UserCheck class="h-5 w-5" />
            </div>
          </div>
        </div>
      </div>

      <!-- FILTER -->
      <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
          <div class="relative md:col-span-2">
            <Search class="absolute left-3 top-3 h-4 w-4 text-gray-400" />

            <input
              v-model="search"
              type="text"
              placeholder="Cari nama, NIK, NIPY, atau NIDN dosen..."
              class="w-full rounded-lg border border-gray-200 py-2.5 pl-10 pr-3 text-sm focus:border-green-700 focus:outline-none focus:ring-1 focus:ring-green-700"
            />
          </div>

          <select
            v-model="jenisFilter"
            aria-label="Filter jenis dosen"
            class="rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:border-green-700 focus:outline-none"
          >
            <option value="">Semua Jenis Dosen</option>
            <option value="DOSEN TETAP">Dosen Tetap</option>
            <option value="DOSEN TIDAK TETAP">Dosen Tidak Tetap</option>
          </select>

          <select
            v-model="statusFilter"
            aria-label="Filter status dosen"
            class="rounded-lg border border-gray-200 px-3 py-2.5 text-sm focus:border-green-700 focus:outline-none"
          >
            <option value="">Semua Status</option>
            <option value="1">Aktif</option>
            <option value="0">Tidak Aktif</option>
          </select>
        </div>

        <div class="mt-3 flex justify-end">
          <button
            type="button"
            @click="resetFilter"
            class="text-xs font-medium text-gray-500 hover:text-green-800"
          >
            Reset filter
          </button>
        </div>
      </div>

      <!-- TABEL -->
      <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
        <div
          class="flex flex-col gap-3 border-b border-gray-100 px-5 py-4 lg:flex-row lg:items-center lg:justify-between"
        >
          <div>
            <h2 class="font-semibold text-gray-800">Daftar Dosen</h2>

            <p class="mt-1 text-xs text-gray-500">
              Data dosen tetap dan dosen tidak tetap
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button
              type="button"
              @click="exportExcel"
              class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-green-800"
            >
              <FileSpreadsheet class="h-4 w-4" />
              Export Excel
            </button>

            <button
              type="button"
              @click="exportPDF"
              class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-red-700"
            >
              <FileText class="h-4 w-4" />
              Export PDF
            </button>

            <div class="flex items-center gap-2 text-xs text-gray-600">
              <label for="perPage">Tampilkan</label>

              <select
                id="perPage"
                v-model.number="perPage"
                class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs focus:border-green-700 focus:outline-none"
              >
                <option :value="10">10</option>
                <option :value="25">25</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
                <option :value="1000">1000</option>
              </select>

              <span> dari {{ pegawai?.total ?? 0 }} dosen </span>
            </div>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
              <tr>
                <th class="px-5 py-4">Dosen</th>
                <th class="px-5 py-4">NIPY / NIDN</th>
                <th class="px-5 py-4">Jenis Dosen</th>
                <th class="px-5 py-4">Status</th>
                <th class="px-5 py-4">Tahun Masuk</th>
                <th class="px-5 py-4 text-right">Aksi</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="item in pegawai?.data || []"
                :key="item.id_pegawai"
                class="transition hover:bg-green-50/40"
              >
                <td class="px-5 py-4">
                  <div class="flex items-center gap-3">
                    <img
                      v-if="fotoUrl(item)"
                      :src="fotoUrl(item)"
                      class="h-10 w-10 rounded-full border border-gray-200 object-cover"
                      alt="Foto dosen"
                    />

                    <div
                      v-else
                      class="flex h-10 w-10 items-center justify-center rounded-full bg-green-100 text-green-800"
                    >
                      <UserRound class="h-5 w-5" />
                    </div>

                    <div>
                      <p class="font-semibold text-gray-800">
                        {{ namaLengkap(item) }}
                      </p>

                      <p class="mt-1 text-xs text-gray-500">NIK: {{ item.nik || "-" }}</p>
                    </div>
                  </div>
                </td>

                <td class="px-5 py-4 text-gray-600">
                  <p v-if="item.nipy">NIPY: {{ item.nipy }}</p>

                  <p v-if="item.nidn">NIDN: {{ item.nidn }}</p>

                  <span v-if="!item.nipy && !item.nidn"> - </span>
                </td>

                <td class="px-5 py-4">
                  <span
                    class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700"
                  >
                    {{ item.jenis_pegawai || "-" }}
                  </span>
                </td>

                <td class="px-5 py-4">
                  <span
                    :class="
                      isAktif(item)
                        ? 'bg-green-100 text-green-700'
                        : 'bg-red-100 text-red-700'
                    "
                    class="rounded-full px-2.5 py-1 text-xs font-medium"
                  >
                    {{ isAktif(item) ? "Aktif" : "Tidak Aktif" }}
                  </span>
                </td>

                <td class="px-5 py-4 text-gray-600">
                  {{ item.tahun_masuk || "-" }}
                </td>

                <td class="px-5 py-4">
                  <div class="flex justify-end gap-2">
                    <button
                      type="button"
                      @click="openDetail(item)"
                      title="Detail"
                      class="rounded-lg p-2 text-green-700 transition hover:bg-green-50"
                    >
                      <Eye class="h-4 w-4" />
                    </button>

                    <button
                      type="button"
                      @click="openEdit(item)"
                      title="Edit"
                      class="rounded-lg p-2 text-blue-600 transition hover:bg-blue-50"
                    >
                      <Pencil class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!pegawai?.data?.length">
                <td colspan="6" class="px-5 py-12 text-center text-gray-500">
                  <Users class="mx-auto mb-3 h-8 w-8 text-gray-300" />

                  <p class="font-medium">Data dosen tidak ditemukan.</p>

                  <p class="mt-1 text-xs">
                    Silakan ubah kata kunci atau filter pencarian.
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div
          class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row"
        >
          <p class="text-xs text-gray-500">
            Menampilkan {{ pegawai?.from || 0 }}–{{ pegawai?.to || 0 }} dari
            {{ pegawai?.total || 0 }} dosen
          </p>

          <div class="flex flex-wrap gap-1">
            <template v-for="(link, index) in pegawai?.links || []" :key="index">
              <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="rounded-lg border px-3 py-1.5 text-xs"
                :class="
                  link.active
                    ? 'border-green-800 bg-green-800 text-white'
                    : 'border-gray-200 text-gray-600 hover:bg-gray-50'
                "
                v-html="link.label"
              />

              <span
                v-else
                class="rounded-lg border border-gray-100 px-3 py-1.5 text-xs text-gray-300"
                v-html="link.label"
              />
            </template>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL DETAIL -->
    <DetailPegawaiModal
      :show="detailModal"
      :pegawai="detailPegawai"
      :riwayat="detailRiwayat"
      :loading="detailLoading"
      @close="closeDetail"
      @edit="openEdit"
    />

    <!-- TOAST -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="translate-y-2 opacity-0"
      enter-to-class="translate-y-0 opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="translate-y-0 opacity-100"
      leave-to-class="translate-y-2 opacity-0"
    >
      <div
        v-if="toast.show"
        class="fixed bottom-6 right-6 z-[100] flex items-center gap-3 rounded-xl px-5 py-3 text-sm font-medium text-white shadow-xl"
        :class="toast.type === 'error' ? 'bg-red-600' : 'bg-green-700'"
      >
        <span>{{ toast.message }}</span>

        <button
          type="button"
          @click="toast.show = false"
          class="rounded p-1 hover:bg-white/20"
        >
          <X class="h-4 w-4" />
        </button>
      </div>
    </Transition>
  </DashboardLayout>
</template>
