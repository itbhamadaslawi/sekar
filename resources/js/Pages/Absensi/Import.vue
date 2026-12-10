<script setup>
import { ref, computed } from "vue";
import { Head } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import * as XLSX from "xlsx";
import {
  ArrowLeft,
  FileUp,
  FileSpreadsheet,
  Trash2,
  Save,
  AlertCircle,
  CheckCircle2,
  LoaderCircle,
  RotateCcw,
} from "lucide-vue-next";

const URL_ABSENSI = "/kepegawaian/presensi";
const CHUNK_SIZE = 100;

const fileInput = ref(null);
const fileName = ref("");
const preview = ref([]);
const errorMessage = ref("");

const processing = ref(false);
const finished = ref(false);

const progress = ref(0);
const processed = ref(0);
const total = ref(0);
const successCount = ref(0);
const failedCount = ref(0);

const resultByRow = ref({});

const validCount = computed(
  () =>
    preview.value.filter((item) => item.kode && item.nama && item.tanggal_rekam).length
);

const invalidCount = computed(() => preview.value.length - validCount.value);

// Normalisasi nama kolom Excel
const normalizeHeader = (value) =>
  String(value ?? "")
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]/g, "");

// Konversi tanggal Excel
const excelDate = (value) => {
  if (value === null || value === undefined || value === "") return "";

  if (value instanceof Date && !isNaN(value)) {
    const year = value.getFullYear();
    const month = String(value.getMonth() + 1).padStart(2, "0");
    const day = String(value.getDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
  }

  if (typeof value === "number") {
    const date = XLSX.SSF.parse_date_code(value);

    if (date) {
      return `${date.y}-${String(date.m).padStart(2, "0")}-${String(date.d).padStart(
        2,
        "0"
      )}`;
    }
  }

  const text = String(value).trim();

  let match = text.match(/^(\d{4})[-/](\d{1,2})[-/](\d{1,2})$/);

  if (match) {
    return `${match[1]}-${match[2].padStart(2, "0")}-${match[3].padStart(2, "0")}`;
  }

  match = text.match(/^(\d{1,2})[-/](\d{1,2})[-/](\d{4})$/);

  if (match) {
    return `${match[3]}-${match[2].padStart(2, "0")}-${match[1].padStart(2, "0")}`;
  }

  return "";
};

// Konversi waktu Excel
const excelTime = (value) => {
  if (value === null || value === undefined || value === "") return "";

  if (typeof value === "number") {
    const totalSeconds = Math.round(value * 86400);
    const hours = Math.floor(totalSeconds / 3600) % 24;
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;

    return [
      String(hours).padStart(2, "0"),
      String(minutes).padStart(2, "0"),
      String(seconds).padStart(2, "0"),
    ].join(":");
  }

  const text = String(value).trim();
  const match = text.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);

  if (!match) return "";

  return `${match[1].padStart(2, "0")}:${match[2]}:${match[3] ?? "00"}`;
};

// Membaca file Excel / CSV
async function readFile(event) {
  const file = event?.target?.files?.[0];

  if (!file) return;

  errorMessage.value = "";
  preview.value = [];
  resultByRow.value = {};
  finished.value = false;
  fileName.value = file.name;

  try {
    const buffer = await file.arrayBuffer();

    const workbook = XLSX.read(buffer, {
      type: "array",
      cellDates: true,
    });

    if (!workbook.SheetNames.length) {
      throw new Error("File tidak memiliki sheet.");
    }

    const worksheet = workbook.Sheets[workbook.SheetNames[0]];

    const rows = XLSX.utils.sheet_to_json(worksheet, {
      header: 1,
      defval: "",
      raw: true,
    });

    // Cari baris header sebenarnya
    const headerIndex = rows.findIndex((row) => {
      const headers = row.map(normalizeHeader);

      return (
        headers.includes("jumlahpersonil") &&
        headers.includes("nama") &&
        headers.includes("namadepartemen") &&
        headers.includes("tanggalrekam")
      );
    });

    if (headerIndex === -1) {
      throw new Error(
        "Header tidak ditemukan. Pastikan terdapat kolom jumlah personil, Nama, Nama Departemen, dan Tanggal Rekam."
      );
    }

    const headers = rows[headerIndex].map(normalizeHeader);

    const getColumn = (row, columnName) => {
      const index = headers.indexOf(normalizeHeader(columnName));
      return index >= 0 ? row[index] ?? "" : "";
    };

    const parsed = [];

    rows.slice(headerIndex + 1).forEach((row, index) => {
      // Lewati baris kosong
      if (!row.some((value) => String(value ?? "").trim() !== "")) {
        return;
      }

      const nama = String(getColumn(row, "Nama")).trim().replace(/\s+/g, " ");

      const item = {
        row_number: headerIndex + index + 2,
        kode: String(getColumn(row, "jumlah personil")).trim(),
        nama,
        nama_belakang: String(getColumn(row, "Nama belakang")).trim(),
        nama_departemen: String(getColumn(row, "Nama Departemen")).trim(),
        tanggal_rekam: excelDate(getColumn(row, "Tanggal Rekam")),
        rekam_waktu: Number(getColumn(row, "Rekam Waktu")) || 0,
        waktu_terlama: excelTime(getColumn(row, "Waktu Terlama")),
        waktu_terbaru: excelTime(getColumn(row, "Waktu Terbaru")),
        waktu_pukulan: String(getColumn(row, "Waktu Pukulan")).trim(),
      };

      parsed.push(item);
    });

    preview.value = parsed;

    if (!parsed.length) {
      throw new Error("Header ditemukan, tetapi tidak ada data presensi.");
    }
  } catch (error) {
    console.error("Gagal membaca file:", error);
    errorMessage.value = error.message || "Gagal membaca file Excel.";
    preview.value = [];
  }
}

// Token CSRF
const getXsrfToken = () => {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : "";
};

// Simpan satu kelompok data
const saveChunk = async (items) => {
  const response = await fetch(`${URL_ABSENSI}/simpan-import`, {
    method: "POST",
    credentials: "same-origin",
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      "X-XSRF-TOKEN": getXsrfToken(),
    },
    body: JSON.stringify({
      data: items,
    }),
  });

  const result = await response.json().catch(() => ({}));

  if (!response.ok) {
    throw new Error(result.message || `Server memberikan respons ${response.status}.`);
  }

  return result;
};

// Proses import
const submitImport = async () => {
  if (processing.value || !preview.value.length) return;

  if (invalidCount.value > 0) {
    const lanjut = confirm(
      `Ada ${invalidCount.value} baris yang tidak valid. Tetap lanjutkan import?`
    );

    if (!lanjut) return;
  }

  processing.value = true;
  finished.value = false;
  errorMessage.value = "";

  progress.value = 0;
  processed.value = 0;
  total.value = preview.value.length;
  successCount.value = 0;
  failedCount.value = 0;
  resultByRow.value = {};

  const chunks = [];

  for (let i = 0; i < preview.value.length; i += CHUNK_SIZE) {
    chunks.push(
      preview.value.slice(i, i + CHUNK_SIZE).map((item, index) => ({
        ...item,
        row_number: i + index + 1,
      }))
    );
  }

  for (const chunk of chunks) {
    try {
      const result = await saveChunk(chunk);

      successCount.value += Number(result.success_count || 0);
      failedCount.value += Number(result.failed_count || 0);

      (result.results || []).forEach((item) => {
        resultByRow.value[item.row_number] = item;
      });

      // Jika server tidak mengembalikan seluruh hasil baris
      const returnedRows = new Set((result.results || []).map((item) => item.row_number));

      chunk.forEach((item) => {
        if (!returnedRows.has(item.row_number)) {
          resultByRow.value[item.row_number] = {
            status: "failed",
            message: "Hasil penyimpanan tidak diterima dari server.",
          };
        }
      });
    } catch (error) {
      console.error("Import gagal:", error);

      failedCount.value += chunk.length;

      chunk.forEach((item) => {
        resultByRow.value[item.row_number] = {
          status: "failed",
          message: error.message || "Gagal menghubungi server.",
        };
      });
    }

    processed.value += chunk.length;
    progress.value = Math.round((processed.value / total.value) * 100);
  }

  processing.value = false;
  finished.value = true;
};

// Hapus file dan reset
const removeFile = () => {
  if (processing.value) return;

  preview.value = [];
  fileName.value = "";
  errorMessage.value = "";
  resultByRow.value = {};
  finished.value = false;

  progress.value = 0;
  processed.value = 0;
  total.value = 0;
  successCount.value = 0;
  failedCount.value = 0;

  if (fileInput.value) {
    fileInput.value.value = "";
  }
};

const formatDate = (value) => {
  if (!value) return "-";

  const date = new Date(`${value}T00:00:00`);

  if (isNaN(date)) return value;

  return date.toLocaleDateString("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  });
};

const rowStatus = (item, index) => {
  const result = resultByRow.value[index + 1];

  if (result) return result.status;

  return item.kode && item.nama && item.tanggal_rekam ? "valid" : "invalid";
};

const rowMessage = (item, index) => {
  const result = resultByRow.value[index + 1];

  if (result) return result.message || "";

  if (!item.kode) return "Kode kosong";
  if (!item.nama) return "Nama kosong";
  if (!item.tanggal_rekam) return "Tanggal rekam tidak valid";

  return "Siap disimpan";
};
</script>

<template>
  <Head title="Import Presensi - SEKAR" />

  <DashboardLayout>
    <div class="space-y-6 pb-10">
      <!-- HEADER -->
      <div>
        <div class="mb-3 flex items-center gap-2 text-sm text-gray-500">
          <a :href="URL_ABSENSI" class="hover:text-green-700"> Presensi </a>
          <span>/</span>
          <span class="font-medium text-green-800">Import Data</span>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h1 class="text-2xl font-bold text-gray-900">Import Data Presensi</h1>
            <p class="mt-1 text-sm text-gray-500">
              Baca, periksa, dan simpan data presensi dari Excel atau CSV.
            </p>
          </div>

          <a
            :href="URL_ABSENSI"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
          >
            <ArrowLeft :size="17" />
            Kembali
          </a>
        </div>
      </div>

      <!-- UPLOAD -->
      <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center gap-2">
          <FileSpreadsheet class="text-green-700" :size="20" />
          <h2 class="font-semibold text-gray-900">Pilih File Excel / CSV</h2>
        </div>

        <div
          class="rounded-xl border-2 border-dashed border-green-200 bg-green-50/40 p-8 text-center"
        >
          <div
            class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-green-100 text-green-700"
          >
            <FileUp :size="27" />
          </div>

          <p class="font-semibold text-gray-800">Pilih file untuk dibaca</p>

          <p class="mt-1 text-sm text-gray-500">Format yang didukung: XLSX, XLS, CSV</p>

          <input
            ref="fileInput"
            type="file"
            accept=".xlsx,.xls,.csv"
            class="hidden"
            :disabled="processing"
            @change="readFile"
          />

          <button
            type="button"
            @click="fileInput?.click()"
            :disabled="processing"
            class="mt-5 inline-flex items-center gap-2 rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800 disabled:opacity-50"
          >
            <FileUp :size="17" />
            Pilih File
          </button>
        </div>

        <div
          v-if="fileName"
          class="mt-4 flex flex-col gap-3 rounded-lg border border-green-200 bg-green-50 p-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <div class="flex min-w-0 items-center gap-3">
            <FileSpreadsheet class="shrink-0 text-green-700" :size="23" />
            <div class="min-w-0">
              <p class="truncate text-sm font-semibold text-gray-800">
                {{ fileName }}
              </p>
              <p class="text-xs text-gray-500">
                {{ preview.length }} baris berhasil dibaca
              </p>
            </div>
          </div>

          <button
            type="button"
            @click="removeFile"
            :disabled="processing"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 disabled:opacity-50"
          >
            <Trash2 :size="15" />
            Hapus File
          </button>
        </div>

        <div
          v-if="errorMessage"
          class="mt-4 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800"
        >
          <AlertCircle class="mt-0.5 shrink-0" :size="17" />
          <span>{{ errorMessage }}</span>
        </div>

        <div class="mt-5 rounded-lg bg-blue-50 p-4 text-sm text-blue-800">
          <p class="font-semibold">Format kolom file</p>
          <p class="mt-1">
            jumlah personil, Nama, Nama belakang, Nama Departemen, Tanggal Rekam, Rekam
            Waktu, Waktu Terlama, Waktu Terbaru, dan Waktu Pukulan.
          </p>
        </div>
      </div>

      <!-- PROGRESS -->
      <div
        v-if="processing || finished"
        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
      >
        <div class="flex items-center justify-between gap-3">
          <div>
            <h2 class="font-semibold text-gray-900">
              {{ finished ? "Import Selesai" : "Menyimpan Data Presensi" }}
            </h2>
            <p class="mt-1 text-sm text-gray-500">
              {{ processed }} dari {{ total }} baris diproses
            </p>
          </div>

          <LoaderCircle
            v-if="processing"
            class="animate-spin text-green-700"
            :size="25"
          />
          <CheckCircle2 v-else class="text-green-700" :size="25" />
        </div>

        <div class="mt-4 h-3 overflow-hidden rounded-full bg-gray-100">
          <div
            class="h-full rounded-full bg-green-600 transition-all duration-300"
            :style="{ width: `${progress}%` }"
          ></div>
        </div>

        <div class="mt-2 text-right text-sm font-semibold text-green-700">
          {{ progress }}%
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
          <div class="rounded-lg border border-gray-200 p-4">
            <p class="text-sm text-gray-500">Total Diproses</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">
              {{ processed }}
            </p>
          </div>

          <div class="rounded-lg border border-green-200 bg-green-50 p-4">
            <p class="text-sm text-green-700">Berhasil</p>
            <p class="mt-1 text-2xl font-bold text-green-700">
              {{ successCount }}
            </p>
          </div>

          <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="text-sm text-red-700">Gagal</p>
            <p class="mt-1 text-2xl font-bold text-red-700">
              {{ failedCount }}
            </p>
          </div>
        </div>

        <div
          v-if="finished"
          class="mt-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800"
        >
          Proses import selesai. {{ successCount }} data berhasil disimpan dan
          {{ failedCount }} data gagal disimpan.

          <a :href="URL_ABSENSI" class="ml-1 font-semibold underline">
            Kembali ke Presensi
          </a>
        </div>
      </div>

      <!-- PREVIEW -->
      <div
        v-if="preview.length"
        class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
      >
        <div
          class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <div>
            <h2 class="font-semibold text-gray-900">Hasil Pembacaan File</h2>
            <p class="mt-1 text-xs text-gray-500">
              Periksa data terlebih dahulu sebelum menyimpan.
            </p>
          </div>

          <div class="flex flex-wrap gap-2 text-xs font-semibold">
            <span class="rounded-full bg-green-50 px-3 py-1.5 text-green-700">
              {{ validCount }} Data Valid
            </span>
            <span class="rounded-full bg-red-50 px-3 py-1.5 text-red-700">
              {{ invalidCount }} Data Tidak Valid
            </span>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full min-w-[1250px] text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-600">
              <tr>
                <th class="px-4 py-3">No.</th>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Nama</th>
                <th class="px-4 py-3">Departemen</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3 text-center">Rekam</th>
                <th class="px-4 py-3">Terlama</th>
                <th class="px-4 py-3">Terbaru</th>
                <th class="px-4 py-3">Waktu Pukulan</th>
                <th class="px-4 py-3">Status</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="(item, index) in preview"
                :key="index"
                class="hover:bg-green-50/30"
              >
                <td class="px-4 py-3 text-gray-500">
                  {{ index + 1 }}
                </td>

                <td class="px-4 py-3 font-medium">
                  {{ item.kode || "-" }}
                </td>

                <td class="px-4 py-3">{{ item.nama }} {{ item.nama_belakang }}</td>

                <td class="px-4 py-3">
                  {{ item.nama_departemen || "-" }}
                </td>

                <td class="whitespace-nowrap px-4 py-3">
                  {{ formatDate(item.tanggal_rekam) }}
                </td>

                <td class="px-4 py-3 text-center">
                  {{ item.rekam_waktu }}
                </td>

                <td class="px-4 py-3">
                  {{ item.waktu_terlama || "-" }}
                </td>

                <td class="px-4 py-3">
                  {{ item.waktu_terbaru || "-" }}
                </td>

                <td class="max-w-[200px] whitespace-normal break-words px-4 py-3 text-xs">
                  {{ item.waktu_pukulan || "-" }}
                </td>

                <td class="px-4 py-3">
                  <span
                    v-if="rowStatus(item, index) === 'success'"
                    class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700"
                  >
                    <CheckCircle2 :size="13" />
                    Berhasil
                  </span>

                  <span
                    v-else-if="rowStatus(item, index) === 'failed'"
                    class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700"
                    :title="rowMessage(item, index)"
                  >
                    <AlertCircle :size="13" />
                    Gagal
                  </span>

                  <span
                    v-else-if="rowStatus(item, index) === 'invalid'"
                    class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700"
                    :title="rowMessage(item, index)"
                  >
                    <AlertCircle :size="13" />
                    Tidak Valid
                  </span>

                  <span
                    v-else
                    class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700"
                  >
                    Belum Disimpan
                  </span>

                  <p
                    v-if="finished && rowStatus(item, index) === 'failed'"
                    class="mt-1 max-w-[180px] whitespace-normal text-xs text-red-600"
                  >
                    {{ rowMessage(item, index) }}
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- FOOTER -->
        <div
          class="flex flex-col gap-3 border-t border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
          <p class="text-sm text-gray-500">
            {{ preview.length }} baris terbaca dari file.
          </p>

          <button
            v-if="!finished"
            type="button"
            @click="submitImport"
            :disabled="processing || !preview.length"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-50"
          >
            <LoaderCircle v-if="processing" class="animate-spin" :size="17" />
            <Save v-else :size="17" />

            {{ processing ? "Sedang Menyimpan..." : "Simpan Import" }}
          </button>

          <button
            v-else
            type="button"
            @click="removeFile"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
          >
            <RotateCcw :size="17" />
            Import File Lain
          </button>
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>
