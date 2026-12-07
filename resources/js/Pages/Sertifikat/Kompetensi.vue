<script setup>
import { ref, computed, watch, onBeforeUnmount } from "vue";
import { Head, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";

import {
  Search,
  RefreshCw,
  FileSpreadsheet,
  FileText,
  Award,
  Users,
  Eye,
  Download,
  X,
} from "lucide-vue-next";

import * as XLSX from "xlsx";
import jsPDF from "jspdf";
import autoTable from "jspdf-autotable";

const props = defineProps({
  sertifikat: {
    type: Object,
    default: () => ({
      data: [],
      links: [],
      current_page: 1,
      last_page: 1,
      total: 0,
      per_page: 10,
    }),
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

// ==========================================
// STATE
// ==========================================

const search = ref(props.filters.search ?? "");
const perPage = ref(String(props.filters.per_page ?? 10));
const selectedSertifikat = ref(null);

let searchTimer = null;

const URL_INDEX = "/pegawai/sertifikat/kompetensi";

// ==========================================
// DATA
// ==========================================

const rows = computed(() => props.sertifikat?.data ?? []);

const totalData = computed(() => props.sertifikat?.total ?? rows.value.length);

const jumlahPegawai = computed(() => {
  return new Set(rows.value.map((item) => item.pegawai?.id_pegawai).filter(Boolean)).size;
});

// ==========================================
// FILTER
// ==========================================

const applyFilter = () => {
  router.get(
    URL_INDEX,
    {
      search: search.value,
      per_page: perPage.value,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  );
};

watch(search, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(applyFilter, 400);
});

watch(perPage, applyFilter);

onBeforeUnmount(() => {
  clearTimeout(searchTimer);
});

const resetFilter = () => {
  clearTimeout(searchTimer);

  search.value = "";
  perPage.value = "10";

  router.get(
    URL_INDEX,
    {},
    {
      preserveState: true,
      preserveScroll: true,
    }
  );
};

// ==========================================
// FORMAT DATA
// ==========================================

const getNama = (item) => {
  return item.pegawai?.nama ?? "-";
};

const getNip = (item) => {
  return item.pegawai?.nip ?? item.pegawai?.nik ?? item.pegawai?.nipy ?? "-";
};

const getJenis = (item) => {
  return (
    item.jenis_dokumen?.dokumen ?? item.jenisDokumen?.dokumen ?? "Sertifikat Kompetensi"
  );
};

const getKeterangan = (item) => {
  return (
    item.jenis_dokumen?.keterangan ??
    item.jenisDokumen?.keterangan ??
    item.keterangan ??
    "-"
  );
};

const getNamaDokumen = (item) => {
  return item.nama_dokumen ?? "-";
};

const getTanggal = (item) => {
  const tanggal = item.created_at;

  if (!tanggal) return "-";

  return new Date(tanggal).toLocaleDateString("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  });
};

// ==========================================
// FILE LAMPIRAN
// Database menyimpan nama file pada kolom nama_dokumen
// Lokasi fisik: public/storage/dokumen/
// ==========================================

const getLampiranUrl = (item) => {
  const namaFile = item?.nama_dokumen;

  if (!namaFile || namaFile === "-") {
    return null;
  }

  const filename = String(namaFile).trim();

  if (!filename) {
    return null;
  }

  // Jika ternyata berupa URL lengkap
  if (/^https?:\/\//i.test(filename)) {
    return filename;
  }

  // Jika database hanya menyimpan nama file
  // Contoh: Sertifikat Kompetensi.pdf
  return `/storage/dokumen/${encodeURIComponent(filename)}`;
};

const openLampiran = (item) => {
  const url = getLampiranUrl(item);

  if (!url) return;

  window.open(url, "_blank", "noopener,noreferrer");
};

const downloadLampiran = (item) => {
  const url = getLampiranUrl(item);

  if (!url) return;

  const link = document.createElement("a");

  link.href = url;
  link.download = item.nama_dokumen;
  link.target = "_blank";
  link.rel = "noopener noreferrer";

  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
};

// ==========================================
// EXPORT EXCEL
// ==========================================

const getExportRows = () => {
  return rows.value.map((item, index) => ({
    No: index + 1,
    "Nama Pegawai": getNama(item),
    NIP: getNip(item),
    "Jenis Sertifikat": getJenis(item),
    "Nama Dokumen": getNamaDokumen(item),
    Keterangan: getKeterangan(item),
    "Tanggal Upload": getTanggal(item),
  }));
};

const exportExcel = () => {
  const data = getExportRows();

  if (!data.length) return;

  const worksheet = XLSX.utils.json_to_sheet(data);
  const workbook = XLSX.utils.book_new();

  XLSX.utils.book_append_sheet(workbook, worksheet, "Sertifikat Kompetensi");

  XLSX.writeFile(workbook, "Laporan-Sertifikat-Kompetensi.xlsx");
};

// ==========================================
// EXPORT PDF
// ==========================================

const exportPDF = () => {
  const data = getExportRows();

  if (!data.length) return;

  const doc = new jsPDF({
    orientation: "landscape",
    unit: "mm",
    format: "a4",
  });

  doc.setFontSize(15);
  doc.text("LAPORAN SERTIFIKAT KOMPETENSI DOSEN", 14, 15);

  doc.setFontSize(9);
  doc.text(`Tanggal cetak: ${new Date().toLocaleDateString("id-ID")}`, 14, 22);

  autoTable(doc, {
    startY: 28,
    head: [
      [
        "No",
        "Nama Pegawai",
        "NIP",
        "Jenis Sertifikat",
        "Nama Dokumen",
        "Keterangan",
        "Tanggal Upload",
      ],
    ],
    body: data.map((item) => [
      item.No,
      item["Nama Pegawai"],
      item.NIP,
      item["Jenis Sertifikat"],
      item["Nama Dokumen"],
      item.Keterangan,
      item["Tanggal Upload"],
    ]),
    styles: {
      fontSize: 8,
      cellPadding: 3,
      overflow: "linebreak",
    },
    headStyles: {
      fillColor: [20, 83, 45],
    },
    alternateRowStyles: {
      fillColor: [245, 250, 246],
    },
  });

  doc.save("Laporan-Sertifikat-Kompetensi.pdf");
};

// ==========================================
// MODAL DETAIL
// ==========================================

const openDetail = (item) => {
  selectedSertifikat.value = item;
};

const closeDetail = () => {
  selectedSertifikat.value = null;
};
</script>

<template>
  <Head title="Sertifikat Kompetensi" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- HEADER -->
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <div class="flex items-center gap-2">
            <div
              class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-800"
            >
              <Award :size="22" />
            </div>

            <div>
              <h1 class="text-xl font-bold text-gray-800">Sertifikat Kompetensi</h1>

              <p class="text-sm text-gray-500">Data sertifikat kompetensi dosen</p>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap gap-2">
          <button
            @click="exportExcel"
            :disabled="!rows.length"
            class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-50"
          >
            <FileSpreadsheet :size="17" />
            Excel
          </button>

          <button
            @click="exportPDF"
            :disabled="!rows.length"
            class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50"
          >
            <FileText :size="17" />
            PDF
          </button>
        </div>
      </div>

      <!-- STATISTIK -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Total Sertifikat</p>

              <p class="mt-1 text-2xl font-bold text-gray-800">
                {{ totalData }}
              </p>
            </div>

            <div class="rounded-xl bg-green-100 p-3 text-green-700">
              <Award :size="23" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Pegawai Terdata</p>

              <p class="mt-1 text-2xl font-bold text-gray-800">
                {{ jumlahPegawai }}
              </p>
            </div>

            <div class="rounded-xl bg-yellow-100 p-3 text-yellow-700">
              <Users :size="23" />
            </div>
          </div>
        </div>
      </div>

      <!-- TABEL -->
      <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <!-- FILTER -->
        <div
          class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <div>
            <h2 class="font-semibold text-gray-800">Daftar Sertifikat Kompetensi</h2>

            <p class="text-xs text-gray-500">Seluruh data sertifikat kompetensi dosen</p>
          </div>

          <div class="flex flex-col gap-2 sm:flex-row">
            <div class="relative">
              <Search
                :size="17"
                class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"
              />

              <input
                v-model="search"
                type="text"
                placeholder="Cari nama, NIP, dokumen..."
                class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100 sm:w-72"
              />
            </div>

            <select
              v-model="perPage"
              class="rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-green-600"
            >
              <option value="10">10 data</option>
              <option value="25">25 data</option>
              <option value="50">50 data</option>
              <option value="100">100 data</option>
            </select>

            <button
              @click="resetFilter"
              title="Reset filter"
              class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50"
            >
              <RefreshCw :size="16" />
              Reset
            </button>
          </div>
        </div>

        <!-- TABLE -->
        <div class="overflow-x-auto">
          <table class="w-full min-w-[1000px] text-left text-sm">
            <thead class="bg-green-900 text-white">
              <tr>
                <th class="w-14 px-4 py-3 text-center font-semibold">No</th>

                <th class="px-4 py-3 font-semibold">Nama Pegawai</th>

                <th class="px-4 py-3 font-semibold">NIP / Identitas</th>

                <th class="px-4 py-3 font-semibold">Jenis Sertifikat</th>

                <th class="px-4 py-3 font-semibold">Nama Dokumen</th>

                <th class="px-4 py-3 font-semibold">Keterangan</th>

                <th class="px-4 py-3 font-semibold">Tanggal Upload</th>

                <th class="w-20 px-4 py-3 text-center font-semibold">Detail</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="(item, index) in rows"
                :key="item.id_ryt_dokumen ?? index"
                class="transition hover:bg-green-50/50"
              >
                <td class="px-4 py-3 text-center text-gray-500">
                  {{ (sertifikat.current_page - 1) * sertifikat.per_page + index + 1 }}
                </td>

                <td class="px-4 py-3">
                  <p class="font-semibold text-gray-800">
                    {{ getNama(item) }}
                  </p>
                </td>

                <td class="px-4 py-3 text-gray-600">
                  {{ getNip(item) }}
                </td>

                <td class="px-4 py-3">
                  <span
                    class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800"
                  >
                    {{ getJenis(item) }}
                  </span>
                </td>

                <td class="px-4 py-3 text-gray-700">
                  {{ getNamaDokumen(item) }}
                </td>

                <td class="max-w-xs px-4 py-3 text-gray-600">
                  {{ getKeterangan(item) }}
                </td>

                <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                  {{ getTanggal(item) }}
                </td>

                <td class="px-4 py-3 text-center">
                  <button
                    @click="openDetail(item)"
                    title="Lihat detail"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-green-200 text-green-700 hover:bg-green-100"
                  >
                    <Eye :size="17" />
                  </button>
                </td>
              </tr>

              <tr v-if="!rows.length">
                <td colspan="8" class="px-4 py-14 text-center">
                  <div class="flex flex-col items-center">
                    <div class="mb-3 rounded-full bg-gray-100 p-4 text-gray-400">
                      <Award :size="28" />
                    </div>

                    <p class="font-semibold text-gray-700">
                      Data sertifikat tidak ditemukan
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                      Belum ada data atau kata kunci pencarian tidak cocok.
                    </p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div
          class="flex flex-col gap-3 border-t border-gray-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-xs text-gray-500">
            Menampilkan
            <span class="font-semibold text-gray-700">
              {{ sertifikat.from ?? 0 }}
            </span>

            sampai

            <span class="font-semibold text-gray-700">
              {{ sertifikat.to ?? 0 }}
            </span>

            dari

            <span class="font-semibold text-gray-700">
              {{ totalData }}
            </span>

            data
          </p>

          <div class="flex flex-wrap items-center gap-1">
            <template v-for="(link, index) in sertifikat.links ?? []" :key="index">
              <button
                v-if="link.url"
                @click="
                  router.visit(link.url, {
                    preserveScroll: true,
                    preserveState: true,
                  })
                "
                v-html="link.label"
                class="min-w-9 rounded-lg border px-3 py-2 text-xs font-medium"
                :class="
                  link.active
                    ? 'border-green-700 bg-green-700 text-white'
                    : 'border-gray-200 text-gray-600 hover:bg-green-50'
                "
              />

              <span
                v-else
                v-html="link.label"
                class="min-w-9 rounded-lg border border-gray-100 px-3 py-2 text-center text-xs text-gray-300"
              />
            </template>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL DETAIL -->
    <div
      v-if="selectedSertifikat"
      class="fixed inset-0 z-[100] flex items-center justify-center bg-black/30 p-4 backdrop-blur-sm"
      @click.self="closeDetail"
    >
      <div class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">
        <!-- HEADER MODAL -->
        <div class="flex items-center justify-between bg-green-900 px-5 py-4 text-white">
          <div class="flex items-center gap-3">
            <div class="rounded-lg bg-white/15 p-2">
              <Award :size="21" />
            </div>

            <div>
              <h3 class="font-bold">Detail Sertifikat</h3>

              <p class="text-xs text-green-100">Informasi sertifikat kompetensi</p>
            </div>
          </div>

          <button @click="closeDetail" class="rounded-lg p-2 hover:bg-white/15">
            <X :size="19" />
          </button>
        </div>

        <!-- ISI MODAL -->
        <div class="space-y-4 p-5">
          <div>
            <p class="text-xs text-gray-500">Nama Pegawai</p>

            <p class="mt-1 font-semibold text-gray-800">
              {{ getNama(selectedSertifikat) }}
            </p>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <p class="text-xs text-gray-500">NIP / Identitas</p>

              <p class="mt-1 text-sm font-medium text-gray-800">
                {{ getNip(selectedSertifikat) }}
              </p>
            </div>

            <div>
              <p class="text-xs text-gray-500">Jenis Sertifikat</p>

              <p class="mt-1 text-sm font-medium text-gray-800">
                {{ getJenis(selectedSertifikat) }}
              </p>
            </div>
          </div>

          <div>
            <p class="text-xs text-gray-500">Nama Dokumen</p>

            <p class="mt-1 break-all text-sm font-medium text-gray-800">
              {{ getNamaDokumen(selectedSertifikat) }}
            </p>
          </div>

          <div>
            <p class="text-xs text-gray-500">Keterangan</p>

            <p class="mt-1 text-sm text-gray-700">
              {{ getKeterangan(selectedSertifikat) }}
            </p>
          </div>

          <div>
            <p class="text-xs text-gray-500">Tanggal Upload</p>

            <p class="mt-1 text-sm text-gray-700">
              {{ getTanggal(selectedSertifikat) }}
            </p>
          </div>

          <!-- LAMPIRAN -->
          <div class="border-t border-gray-100 pt-4">
            <button
              v-if="getLampiranUrl(selectedSertifikat)"
              @click="openLampiran(selectedSertifikat)"
              class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-green-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-800"
            >
              <Download :size="17" />
              Buka Lampiran
            </button>

            <p
              v-else
              class="rounded-lg bg-gray-50 px-4 py-3 text-center text-sm text-gray-500"
            >
              Tidak ada lampiran dokumen.
            </p>
          </div>
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>
