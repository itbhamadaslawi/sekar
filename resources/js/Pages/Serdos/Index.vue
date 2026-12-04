<script setup>
import { ref, watch, onBeforeUnmount, computed } from "vue";
import { Head, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import * as XLSX from "xlsx";
import jsPDF from "jspdf";
import autoTable from "jspdf-autotable";

import {
  Search,
  RefreshCcw,
  Award,
  Users,
  CheckCircle2,
  AlertCircle,
  GraduationCap,
  FileSpreadsheet,
  FileText,
  Download,
} from "lucide-vue-next";

const props = defineProps({
  serdos: {
    type: Object,
    default: () => ({
      data: [],
      links: [],
      total: 0,
    }),
  },
  exportData: {
    type: Array,
    default: () => [],
  },
  summary: {
    type: Object,
    default: () => ({}),
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

/*
|--------------------------------------------------------------------------
| FILTER
|--------------------------------------------------------------------------
*/

const search = ref(props.filters?.search || "");
const serdosFilter = ref(props.filters?.serdos || "");
const statusFilter = ref(props.filters?.status ?? "");
const perPage = ref(Number(props.filters?.per_page || 10));

let searchTimer = null;

function applyFilter() {
  router.get(
    "/pegawai/dosen/sertifikasi",
    {
      search: search.value,
      serdos: serdosFilter.value,
      status: statusFilter.value,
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

watch([serdosFilter, statusFilter, perPage], applyFilter);

onBeforeUnmount(() => {
  clearTimeout(searchTimer);
});

function resetFilter() {
  search.value = "";
  serdosFilter.value = "";
  statusFilter.value = "";
  perPage.value = 10;
}

function goToPage(url) {
  if (!url) return;

  router.visit(url, {
    preserveState: true,
    preserveScroll: true,
  });
}

/*
|--------------------------------------------------------------------------
| DATA
|--------------------------------------------------------------------------
*/

const rows = computed(() => props.serdos?.data || []);

function latestSerdos(item) {
  const histories = item.serdos || [];

  if (!histories.length) return null;

  return [...histories].sort((a, b) => {
    return Number(b.tahun || 0) - Number(a.tahun || 0);
  })[0];
}

function latestHistory(item, relationName) {
  const histories = item[relationName] || [];

  if (!histories.length) return null;

  return histories[0];
}

function formatValue(value) {
  if (value === null || value === undefined || value === "") {
    return "-";
  }

  if (typeof value === "object") {
    return (
      value.nama ||
      value.name ||
      value.jabatan ||
      value.pangkat ||
      value.pendidikan ||
      value.penempatan ||
      value.agama ||
      "-"
    );
  }

  return String(value);
}

function getNestedValue(object, fields) {
  if (!object) return "-";

  for (const field of fields) {
    const value = object[field];

    if (value !== null && value !== undefined && value !== "") {
      return formatValue(value);
    }
  }

  return "-";
}

function getHistoryValue(
  item,
  relationName,
  referenceName,
  referenceFields,
  historyFields
) {
  const history = latestHistory(item, relationName);

  if (!history) return "-";

  const reference = history[referenceName] || {};

  let value = getNestedValue(reference, referenceFields);

  if (value !== "-") return value;

  value = getNestedValue(history, historyFields);

  return value;
}

/*
|--------------------------------------------------------------------------
| PENDIDIKAN TERAKHIR
|--------------------------------------------------------------------------
*/

function getPendidikan(item) {
  return getHistoryValue(
    item,
    "riwayat_pendidikan",
    "pendidikan",
    ["nama_pendidikan", "pendidikan", "jenjang", "tingkat", "nama"],
    ["nama_pendidikan", "pendidikan", "jenjang", "tingkat"]
  );
}

/*
|--------------------------------------------------------------------------
| JABATAN FUNGSIONAL
|--------------------------------------------------------------------------
*/

function getFungsional(item) {
  return getHistoryValue(
    item,
    "riwayat_fungsional",
    "fungsional",
    ["nama_fungsional", "fungsional", "jabatan_fungsional", "jabatan", "nama"],
    ["nama_fungsional", "fungsional", "jabatan_fungsional", "jabatan"]
  );
}

/*
|--------------------------------------------------------------------------
| KEPANGKATAN
|--------------------------------------------------------------------------
*/

function getKepangkatan(item) {
  return getHistoryValue(
    item,
    "riwayat_kepangkatan",
    "pangkat",
    ["nama_pangkat", "pangkat", "golongan", "nama_golongan", "nama"],
    ["nama_pangkat", "pangkat", "golongan", "nama_golongan"]
  );
}

/*
|--------------------------------------------------------------------------
| PENEMPATAN
|--------------------------------------------------------------------------
*/

function getPenempatan(item) {
  const data = item?.riwayat_penempatan;
  const riwayat = Array.isArray(data) ? data[0] : data;

  if (!riwayat || typeof riwayat !== "object") return "-";

  const rawPenempatan = riwayat.penempatan;

  // Jika penempatan berupa object, ambil teks di dalamnya.
  const penempatan =
    typeof rawPenempatan === "object" && rawPenempatan !== null
      ? rawPenempatan.penempatan ??
        rawPenempatan.nama_penempatan ??
        rawPenempatan.nama ??
        ""
      : rawPenempatan ?? "";

  const rawKeterangan =
    riwayat.keterangan ??
    (typeof rawPenempatan === "object" && rawPenempatan !== null
      ? rawPenempatan.keterangan
      : "");

  const keterangan =
    typeof rawKeterangan === "object" && rawKeterangan !== null
      ? rawKeterangan.keterangan ?? rawKeterangan.nama ?? ""
      : rawKeterangan ?? "";

  const nama = String(penempatan).trim();
  const detail = String(keterangan).trim();

  if (nama && detail) return `${nama} (${detail})`;

  return nama || detail || "-";
}

/*
|--------------------------------------------------------------------------
| STATUS SERDOS
|--------------------------------------------------------------------------
*/

function statusSerdos(item) {
  const data = latestSerdos(item);

  if (!data) return "Belum Tersertifikasi";

  return data.tahun ? `Sertifikasi Dosen (${data.tahun})` : "Sudah Tersertifikasi";
}

function statusSerdosClass(item) {
  return latestSerdos(item) ? "bg-green-50 text-green-700" : "bg-amber-50 text-amber-700";
}

/*
|--------------------------------------------------------------------------
| STATUS AKTIVITAS
|--------------------------------------------------------------------------
*/

function statusAktivitas(item) {
  return Number(item.is_active) === 1 ? "Aktif" : "Tidak Aktif";
}

function statusAktivitasClass(item) {
  return Number(item.is_active) === 1
    ? "bg-green-50 text-green-700"
    : "bg-red-50 text-red-700";
}

function statusPegawai(item) {
  return (
    item.status_pegawai ||
    item.kepegawaian ||
    item.status_kepegawaian ||
    item.jenis_kepegawaian ||
    "-"
  );
}

/*
|--------------------------------------------------------------------------
| DATA EXPORT
|--------------------------------------------------------------------------
*/

function getExportRows() {
  return (props.exportData || []).map((item, index) => {
    const serdos = latestSerdos(item);

    return {
      No: index + 1,

      "Nomor Registrasi": item.nomor_registrasi || item.nidn || "-",

      Nama: item.nama || "-",

      NIP: item.nip || item.nipy || item.nik || "-",

      "Jabatan Fungsional": getFungsional(item),

      Kepangkatan: getKepangkatan(item),

      "Pendidikan Terakhir": getPendidikan(item),

      "Status Serdos": serdos
        ? `Sertifikasi Dosen (${serdos.tahun || "-"})`
        : "Belum Tersertifikasi",

      "Status Pegawai": statusPegawai(item),

      "Status Aktivitas": statusAktivitas(item),

      Penempatan: getPenempatan(item),
    };
  });
}

/*
|--------------------------------------------------------------------------
| EXPORT EXCEL
|--------------------------------------------------------------------------
*/

function exportExcel() {
  const data = getExportRows();

  if (!data.length) {
    alert("Tidak ada data untuk diekspor.");
    return;
  }

  const worksheet = XLSX.utils.json_to_sheet(data);

  worksheet["!cols"] = [
    { wch: 6 },
    { wch: 20 },
    { wch: 32 },
    { wch: 20 },
    { wch: 25 },
    { wch: 25 },
    { wch: 25 },
    { wch: 28 },
    { wch: 20 },
    { wch: 18 },
    { wch: 25 },
  ];

  const workbook = XLSX.utils.book_new();

  XLSX.utils.book_append_sheet(workbook, worksheet, "Data Serdos");

  XLSX.writeFile(workbook, `Data-Serdos-${new Date().toISOString().slice(0, 10)}.xlsx`);
}

/*
|--------------------------------------------------------------------------
| EXPORT PDF
|--------------------------------------------------------------------------
*/

function exportPDF() {
  const data = getExportRows();

  if (!data.length) {
    alert("Tidak ada data untuk diekspor.");
    return;
  }

  const doc = new jsPDF({
    orientation: "landscape",
    unit: "mm",
    format: "a3",
  });

  doc.setFont("helvetica", "bold");
  doc.setFontSize(16);

  doc.text("DATA SERTIFIKASI DOSEN", 14, 15);

  doc.setFont("helvetica", "normal");
  doc.setFontSize(9);

  doc.text(`Tanggal Cetak: ${new Date().toLocaleDateString("id-ID")}`, 14, 22);

  autoTable(doc, {
    startY: 28,

    head: [
      [
        "No",
        "Nomor Registrasi",
        "Nama",
        "NIP",
        "Jabatan Fungsional",
        "Kepangkatan",
        "Pendidikan Terakhir",
        "Status Serdos",
        "Status Pegawai",
        "Status Aktivitas",
        "Penempatan",
      ],
    ],

    body: data.map((row) => Object.values(row)),

    theme: "grid",

    styles: {
      font: "helvetica",
      fontSize: 7,
      cellPadding: 2,
      overflow: "linebreak",
      valign: "middle",
    },

    headStyles: {
      fillColor: [20, 83, 45],
      textColor: 255,
      fontStyle: "bold",
    },

    alternateRowStyles: {
      fillColor: [245, 250, 246],
    },

    margin: {
      left: 10,
      right: 10,
      bottom: 15,
    },

    didDrawPage: () => {
      const pageNumber = doc.internal.getCurrentPageInfo().pageNumber;

      const pageHeight = doc.internal.pageSize.getHeight();

      const pageWidth = doc.internal.pageSize.getWidth();

      doc.setFontSize(8);

      doc.text(`Halaman ${pageNumber}`, pageWidth - 25, pageHeight - 7);
    },
  });

  doc.save(`Data-Serdos-${new Date().toISOString().slice(0, 10)}.pdf`);
}

function nomorUrut(index) {
  return (props.serdos?.from || 1) + index;
}
</script>

<template>
  <Head title="Sertifikasi Dosen" />

  <DashboardLayout>
    <div class="space-y-6">
      <!-- HEADER -->
      <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div class="flex items-center gap-3">
          <div class="rounded-xl bg-green-100 p-3 text-green-800">
            <Award class="h-6 w-6" />
          </div>

          <div>
            <h1 class="text-xl font-bold text-gray-800">Sertifikasi Dosen</h1>

            <p class="mt-1 text-sm text-gray-500">
              Data dosen dan status sertifikasi pendidik
            </p>
          </div>
        </div>
      </div>

      <!-- SUMMARY -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Total Dosen</p>

              <p class="mt-2 text-2xl font-bold text-gray-800">
                {{ summary.total_dosen || 0 }}
              </p>
            </div>

            <div class="rounded-xl bg-blue-50 p-3 text-blue-700">
              <Users class="h-6 w-6" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Sudah Serdos</p>

              <p class="mt-2 text-2xl font-bold text-green-700">
                {{ summary.sudah_serdos || 0 }}
              </p>
            </div>

            <div class="rounded-xl bg-green-50 p-3 text-green-700">
              <CheckCircle2 class="h-6 w-6" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Belum Serdos</p>

              <p class="mt-2 text-2xl font-bold text-amber-600">
                {{ summary.belum_serdos || 0 }}
              </p>
            </div>

            <div class="rounded-xl bg-amber-50 p-3 text-amber-600">
              <AlertCircle class="h-6 w-6" />
            </div>
          </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-500">Dosen Aktif</p>

              <p class="mt-2 text-2xl font-bold text-green-700">
                {{ summary.aktif || 0 }}
              </p>
            </div>

            <div class="rounded-xl bg-green-50 p-3 text-green-700">
              <GraduationCap class="h-6 w-6" />
            </div>
          </div>
        </div>
      </div>

      <!-- FILTER -->
      <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
          <div class="relative md:col-span-2">
            <Search
              class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
            />

            <input
              v-model="search"
              type="text"
              placeholder="Cari nama, NIP, NIDN, nomor registrasi..."
              class="w-full rounded-lg border border-gray-300 py-2.5 pl-10 pr-4 text-sm outline-none transition focus:border-green-700 focus:ring-2 focus:ring-green-100"
            />
          </div>

          <select
            v-model="serdosFilter"
            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm outline-none focus:border-green-700 focus:ring-2 focus:ring-green-100"
          >
            <option value="">Semua Status Serdos</option>

            <option value="sudah">Sudah Serdos</option>

            <option value="belum">Belum Serdos</option>
          </select>

          <select
            v-model="statusFilter"
            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm outline-none focus:border-green-700 focus:ring-2 focus:ring-green-100"
          >
            <option value="">Semua Status Aktivitas</option>

            <option value="1">Aktif</option>

            <option value="0">Tidak Aktif</option>
          </select>
        </div>

        <div class="mt-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
          <div class="flex items-center gap-2">
            <span class="text-sm text-gray-500"> Tampilkan </span>

            <select
              v-model="perPage"
              class="rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-green-700"
            >
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
              <option :value="1000">1000</option>
            </select>

            <span class="text-sm text-gray-500"> data </span>
          </div>

          <button
            type="button"
            @click="resetFilter"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-50"
          >
            <RefreshCcw class="h-4 w-4" />
            Reset Filter
          </button>
        </div>
      </div>

      <!-- TABLE -->
      <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <!-- TABLE HEADER -->
        <div
          class="flex flex-col justify-between gap-3 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center"
        >
          <div>
            <h2 class="font-semibold text-gray-800">Daftar Dosen dan Status Serdos</h2>

            <p class="mt-1 text-xs text-gray-500">
              Informasi sertifikasi dan data kepegawaian dosen
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <span
              class="rounded-full bg-green-50 px-3 py-2 text-xs font-semibold text-green-700"
            >
              {{ serdos.total || 0 }} Dosen
            </span>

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
          </div>
        </div>

        <!-- TABLE CONTENT -->
        <div class="overflow-x-auto">
          <table class="w-full min-w-[1450px] text-left text-sm">
            <thead
              class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500"
            >
              <tr>
                <th class="w-12 px-4 py-4">No.</th>
                <th class="px-4 py-4">Nomor Registrasi</th>
                <th class="px-4 py-4">Nama</th>
                <th class="px-4 py-4">NIP</th>
                <th class="px-4 py-4">Jabatan Fungsional</th>
                <th class="px-4 py-4">Kepangkatan</th>
                <th class="px-4 py-4">Pendidikan Terakhir</th>
                <th class="px-4 py-4">Status Serdos</th>
                <th class="px-4 py-4">Status Pegawai</th>
                <th class="px-4 py-4">Status Aktivitas</th>
                <th class="px-4 py-4">Penempatan</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="(item, index) in rows"
                :key="item.id_pegawai"
                class="transition hover:bg-green-50/40"
              >
                <td class="px-4 py-4 text-gray-500">
                  {{ nomorUrut(index) }}
                </td>

                <td class="whitespace-nowrap px-4 py-4 text-gray-600">
                  {{ item.nomor_registrasi || item.nidn || "-" }}
                </td>

                <td class="min-w-[220px] px-4 py-4">
                  <p class="font-semibold text-gray-800">
                    {{ item.nama || "-" }}
                  </p>

                  <p class="mt-1 text-xs text-gray-400">
                    {{ item.jenis_pegawai || "Dosen" }}
                  </p>
                </td>

                <td class="whitespace-nowrap px-4 py-4 text-gray-600">
                  {{ item.nip || item.nipy || item.nik || "-" }}
                </td>

                <td class="px-4 py-4 text-gray-600">
                  {{ getFungsional(item) }}
                </td>

                <td class="px-4 py-4 text-gray-600">
                  {{ getKepangkatan(item) }}
                </td>

                <td class="px-4 py-4 text-gray-600">
                  {{ getPendidikan(item) }}
                </td>

                <td class="px-4 py-4">
                  <span
                    :class="statusSerdosClass(item)"
                    class="inline-flex whitespace-nowrap rounded-md px-2.5 py-1.5 text-xs font-semibold"
                  >
                    {{ statusSerdos(item) }}
                  </span>
                </td>

                <td class="whitespace-nowrap px-4 py-4 text-gray-600">
                  {{ statusPegawai(item) }}
                </td>

                <td class="px-4 py-4">
                  <span
                    :class="statusAktivitasClass(item)"
                    class="inline-flex whitespace-nowrap rounded-md px-2.5 py-1.5 text-xs font-semibold"
                  >
                    {{ statusAktivitas(item) }}
                  </span>
                </td>

                <td class="px-4 py-4 text-gray-600">
                  {{ getPenempatan(item) }}
                </td>
              </tr>

              <!-- EMPTY STATE -->
              <tr v-if="!rows.length">
                <td colspan="11" class="px-5 py-16 text-center">
                  <div class="flex flex-col items-center">
                    <Award class="mb-3 h-10 w-10 text-gray-300" />

                    <p class="font-semibold text-gray-600">Data dosen tidak ditemukan</p>

                    <p class="mt-1 text-xs text-gray-400">
                      Coba ubah kata kunci atau filter pencarian.
                    </p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div
          v-if="serdos.links?.length"
          class="flex flex-col items-center justify-between gap-4 border-t border-gray-100 px-5 py-4 sm:flex-row"
        >
          <p class="text-xs text-gray-500">
            Menampilkan

            <span class="font-semibold text-gray-700">
              {{ serdos.from || 0 }}–{{ serdos.to || 0 }}
            </span>

            dari

            <span class="font-semibold text-gray-700">
              {{ serdos.total || 0 }}
            </span>

            data
          </p>

          <div class="flex flex-wrap items-center gap-1">
            <button
              v-for="(link, index) in serdos.links"
              :key="index"
              type="button"
              @click="goToPage(link.url)"
              :disabled="!link.url"
              v-html="link.label"
              :class="[
                'min-w-9 rounded-lg border px-3 py-2 text-xs transition',
                link.active
                  ? 'border-green-700 bg-green-700 font-semibold text-white'
                  : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                !link.url ? 'cursor-not-allowed opacity-40' : '',
              ]"
            />
          </div>
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>
