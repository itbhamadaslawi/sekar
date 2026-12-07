<script setup>
import { computed } from "vue";
import {
  X,
  UserRound,
  CalendarDays,
  GraduationCap,
  Award,
  BriefcaseBusiness,
  FileText,
  MapPin,
  Building2,
  UserCheck,
  Clock,
  Users,
  ShieldCheck,
  Download,
  BadgeCheck,
} from "lucide-vue-next";

const props = defineProps({
  show: { type: Boolean, default: false },
  pegawai: { type: Object, default: null },
  riwayat: {
    type: Object,
    default: () => ({
      pendidikan: [],
      kepangkatan: [],
      fungsional: [],
      struktural: [],
      penempatan: [],
      dokumen: [],
      serdos: [],
    }),
  },
  loading: { type: Boolean, default: false },
});

const emit = defineEmits(["close", "edit"]);

/*
|--------------------------------------------------------------------------
| KONFIGURASI FOLDER PUBLIC/STORAGE
|--------------------------------------------------------------------------
*/

const folderStorage = {
  foto: "foto",
  pendidikan: "pendidikan",
  kepangkatan: "kepangkatan",
  fungsional: "fungsional",
  struktural: "struktural",
  penempatan: "sk_penempatan",
  dokumen: "dokumen",
};

/*
|--------------------------------------------------------------------------
| URL FILE
|--------------------------------------------------------------------------
*/

function linkStorage(value, jenis = null) {
  if (!value) return null;

  const path = String(value).trim();

  if (!path || path === "-") return null;

  if (/^https?:\/\//i.test(path)) {
    return path;
  }

  let cleanPath = path
    .replace(/\\/g, "/")
    .replace(/^\/+/, "")
    .replace(/^public\//i, "")
    .replace(/^storage\//i, "")
    .replace(/^pegawai\//i, "");

  const folder = folderStorage[jenis];

  const folderSudahAda = Object.values(folderStorage).some((namaFolder) => {
    return (
      cleanPath.toLowerCase() === namaFolder.toLowerCase() ||
      cleanPath.toLowerCase().startsWith(`${namaFolder.toLowerCase()}/`)
    );
  });

  if (!folderSudahAda && folder) {
    cleanPath = `${folder}/${cleanPath}`;
  }

  const encodedPath = cleanPath
    .split("/")
    .map((bagian) => encodeURIComponent(bagian))
    .join("/");

  return `/storage/${encodedPath}`;
}

/*
|--------------------------------------------------------------------------
| FOTO PEGAWAI
|--------------------------------------------------------------------------
*/

const fotoUrl = computed(() => {
  return linkStorage(props.pegawai?.foto, "foto");
});

/*
|--------------------------------------------------------------------------
| FORMAT TANGGAL
|--------------------------------------------------------------------------
*/

function parseTanggal(value) {
  if (!value) return null;

  const dateOnly = String(value).substring(0, 10);
  const parts = dateOnly.split("-");

  if (parts.length === 3) {
    const date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));

    return isNaN(date.getTime()) ? null : date;
  }

  const date = new Date(value);

  return isNaN(date.getTime()) ? null : date;
}

function formatTanggal(value) {
  if (!value) return "-";

  const date = parseTanggal(value);

  if (!date) return value;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(date);
}

/*
|--------------------------------------------------------------------------
| USIA PEGAWAI
|--------------------------------------------------------------------------
*/

const usia = computed(() => {
  if (!props.pegawai?.tgl_lahir) return "-";

  const lahir = parseTanggal(props.pegawai.tgl_lahir);

  if (!lahir) return "-";

  const sekarang = new Date();

  let tahun = sekarang.getFullYear() - lahir.getFullYear();
  let bulan = sekarang.getMonth() - lahir.getMonth();

  if (sekarang.getDate() < lahir.getDate()) {
    bulan--;
  }

  if (bulan < 0) {
    tahun--;
    bulan += 12;
  }

  if (tahun < 0) return "-";

  return `${tahun} tahun ${bulan} bulan`;
});

const tanggalLahir = computed(() => {
  return formatTanggal(props.pegawai?.tgl_lahir);
});

/*
|--------------------------------------------------------------------------
| MASA KERJA
|--------------------------------------------------------------------------
*/

const masaKerja = computed(() => {
  const tahunMasuk = Number(props.pegawai?.tahun_masuk);

  if (!tahunMasuk || tahunMasuk > new Date().getFullYear()) {
    return "-";
  }

  return `${new Date().getFullYear() - tahunMasuk} tahun`;
});

/*
|--------------------------------------------------------------------------
| NAMA LENGKAP
|--------------------------------------------------------------------------
*/

function namaLengkap(item) {
  if (!item) return "-";

  return [item.gelar_depan, item.nama, item.gelar_belakang].filter(Boolean).join(" ");
}

/*
|--------------------------------------------------------------------------
| DATA RIWAYAT
|--------------------------------------------------------------------------
*/

function dataRiwayat(jenis) {
  return props.riwayat?.[jenis] ?? [];
}

/*
|--------------------------------------------------------------------------
| MENENTUKAN DATA TERAKHIR
|--------------------------------------------------------------------------
*/

function nilaiUrutan(item, keys) {
  for (const key of keys) {
    const value = item?.[key];

    if (value === null || value === undefined || value === "") {
      continue;
    }

    const tanggal = parseTanggal(value);

    if (tanggal) {
      return tanggal.getTime();
    }

    const angka = Number(value);

    if (!Number.isNaN(angka) && angka > 0) {
      return angka;
    }
  }

  return 0;
}

function dataTerakhir(data, keys) {
  if (!Array.isArray(data) || data.length === 0) {
    return null;
  }

  return [...data].sort((a, b) => {
    return nilaiUrutan(b, keys) - nilaiUrutan(a, keys);
  })[0];
}

/*
|--------------------------------------------------------------------------
| PENDIDIKAN TERAKHIR
|--------------------------------------------------------------------------
*/

const pendidikanTerakhir = computed(() => {
  return dataTerakhir(dataRiwayat("pendidikan"), [
    "tahun_lulus",
    "tahun_masuk",
    "tgl_ijazah",
    "created_at",
  ]);
});

const labelPendidikanTerakhir = computed(() => {
  const item = pendidikanTerakhir.value;

  if (!item) return "-";

  return (
    item.nama_pendidikan ||
    item.jenjang_pendidikan ||
    item.pendidikan ||
    item.jenjang ||
    item.nama ||
    item.nama_sekolah ||
    "-"
  );
});

const infoPendidikanTerakhir = computed(() => {
  const item = pendidikanTerakhir.value;

  if (!item) return "Belum ada data pendidikan";

  return (
    [
      item.nama_sekolah,
      item.jurusan,
      item.tahun_lulus ? `Lulus tahun ${item.tahun_lulus}` : null,
    ]
      .filter(Boolean)
      .join(" • ") || "Belum ada data pendidikan"
  );
});

/*
|--------------------------------------------------------------------------
| PANGKAT TERAKHIR
|--------------------------------------------------------------------------
*/

const pangkatTerakhir = computed(() => {
  return dataTerakhir(dataRiwayat("kepangkatan"), ["tmt_sk", "tgl_sk", "created_at"]);
});

const labelPangkatTerakhir = computed(() => {
  const item = pangkatTerakhir.value;

  if (!item) return "-";

  return item.nama_pangkat || item.pangkat || item.golongan || item.nama || "-";
});

/*
|--------------------------------------------------------------------------
| PENEMPATAN TERAKHIR
|--------------------------------------------------------------------------
*/

const penempatanTerakhir = computed(() => {
  return dataRiwayat("penempatan")?.[0] || null;
});

const labelPenempatanTerakhir = computed(() => {
  const item = penempatanTerakhir.value;

  return item?.penempatan || item?.nama_penempatan || item?.penempatan_nama || "-";
});

const keteranganPenempatanTerakhir = computed(() => {
  const item = penempatanTerakhir.value;

  return item?.keterangan || item?.keterangan_penempatan || "";
});

const infoPenempatanTerakhir = computed(() => {
  const nama = labelPenempatanTerakhir.value;
  const keterangan = keteranganPenempatanTerakhir.value;

  if (nama === "-" && !keterangan) return "-";

  return keterangan ? `${nama} (${keterangan})` : nama;
});

/*
|--------------------------------------------------------------------------
| FILTER FIELD RIWAYAT
|--------------------------------------------------------------------------
*/

function entries(item, sectionKey = null) {
  let result = Object.entries(item || {}).filter(([key, value]) => {
    const field = key.toLowerCase();

    if (
      field === "id" ||
      field.endsWith("_id") ||
      field.startsWith("id_") ||
      field === "created_at" ||
      field === "updated_at"
    ) {
      return false;
    }

    return value !== null && value !== "";
  });

  /*
   * KHUSUS RIWAYAT PENEMPATAN
   * Gabungkan keterangan ke dalam field penempatan.
   */

  if (sectionKey === "penempatan") {
    const penempatanKey = ["penempatan", "nama_penempatan", "penempatan_nama"].find(
      (key) => {
        return item?.[key] !== null && item?.[key] !== undefined && item?.[key] !== "";
      }
    );

    const keteranganKey = ["keterangan", "keterangan_penempatan"].find((key) => {
      return item?.[key] !== null && item?.[key] !== undefined && item?.[key] !== "";
    });

    if (penempatanKey && keteranganKey) {
      result = result
        .filter(([key]) => key !== keteranganKey)
        .map(([key, value]) => {
          if (key === penempatanKey) {
            return [key, `${value} (${item[keteranganKey]})`];
          }

          return [key, value];
        });
    }
  }

  return result;
}

/*
|--------------------------------------------------------------------------
| LABEL FIELD
|--------------------------------------------------------------------------
*/

const labelMap = {
  nama_pendidikan: "Pendidikan",
  jenjang_pendidikan: "Jenjang",
  pendidikan: "Pendidikan",
  nama_sekolah: "Nama Sekolah / Perguruan Tinggi",
  jurusan: "Jurusan",
  nim: "NIM",
  tahun_masuk: "Tahun Masuk",
  tahun_lulus: "Tahun Lulus",
  nomor_ijazah: "Nomor Ijazah",

  nama_pangkat: "Pangkat",
  pangkat: "Pangkat",
  no_sk: "Nomor SK",
  tgl_sk: "Tanggal SK",
  tmt_sk: "TMT SK",
  lama_tahun: "Masa Kerja (Tahun)",
  lama_bulan: "Masa Kerja (Bulan)",

  nama_fungsional: "Jabatan Fungsional",
  fungsional: "Jabatan Fungsional",
  skor: "Angka Kredit / Skor",

  nama_struktural: "Jabatan Struktural",
  struktural: "Jabatan Struktural",

  // PENEMPATAN
  penempatan: "Penempatan",
  nama_penempatan: "Penempatan",
  penempatan_nama: "Penempatan",
  keterangan_penempatan: "Keterangan",
  bagian: "Bagian",

  jenis_dokumen: "Jenis Dokumen",
  nama_dokumen: "Lampiran Dokumen",
  nama_file: "Lampiran Dokumen",
  file_dokumen: "Lampiran Dokumen",
  lampiran: "Lampiran Dokumen",
  dokumen: "Lampiran Dokumen",

  keterangan: "Keterangan",
  is_active: "Status",

  // SERDOS
  tahun: "Tahun Sertifikasi",
  sk_serdos: "Nomor SK Serdos",
  tunjangan: "Tunjangan",
  status: "Status Sertifikasi",
};

/*
|--------------------------------------------------------------------------
| LABEL FIELD OTOMATIS
|--------------------------------------------------------------------------
*/

function labelField(key) {
  return (
    labelMap[key] || key.replace(/_/g, " ").replace(/\b\w/g, (char) => char.toUpperCase())
  );
}

/*
|--------------------------------------------------------------------------
| NILAI FIELD
|--------------------------------------------------------------------------
*/

function nilaiField(key, value) {
  if (value === null || value === undefined || value === "") {
    return "-";
  }

  if (key === "is_active") {
    return Number(value) === 1 ? "Aktif" : "Tidak Aktif";
  }

  if (["tgl_sk", "tmt_sk"].includes(key)) {
    return formatTanggal(value);
  }

  return value;
}

/*
|--------------------------------------------------------------------------
| DETEKSI FIELD FILE
|--------------------------------------------------------------------------
*/

function isFileField(key, sectionKey) {
  const field = key.toLowerCase();

  if (sectionKey === "dokumen" && field === "nama_dokumen") {
    return true;
  }

  return ["dokumen", "lampiran", "nama_file", "file", "file_dokumen"].includes(field);
}

/*
|--------------------------------------------------------------------------
| URL FILE RIWAYAT
|--------------------------------------------------------------------------
*/

function getFileUrl(value, sectionKey) {
  if (!value || value === "-") return null;

  return linkStorage(value, sectionKey);
}

/*
|--------------------------------------------------------------------------
| NAMA FILE
|--------------------------------------------------------------------------
*/

function namaFile(value) {
  if (!value) return "-";

  return String(value).replace(/\\/g, "/").split("/").pop();
}

/*
|--------------------------------------------------------------------------
| SECTIONS RIWAYAT
|--------------------------------------------------------------------------
*/

const sections = computed(() => [
  {
    key: "pendidikan",
    title: "Riwayat Pendidikan",
    subtitle: "Pendidikan formal yang pernah ditempuh",
    icon: GraduationCap,
    color: "blue",
    data: dataRiwayat("pendidikan"),
  },
  {
    key: "kepangkatan",
    title: "Riwayat Kepangkatan",
    subtitle: "Pangkat dan surat keputusan",
    icon: Award,
    color: "amber",
    data: dataRiwayat("kepangkatan"),
  },
  {
    key: "fungsional",
    title: "Riwayat Fungsional",
    subtitle: "Jabatan fungsional pegawai",
    icon: BriefcaseBusiness,
    color: "violet",
    data: dataRiwayat("fungsional"),
  },
  {
    key: "struktural",
    title: "Riwayat Struktural",
    subtitle: "Jabatan struktural pegawai",
    icon: Building2,
    color: "indigo",
    data: dataRiwayat("struktural"),
  },
  {
    key: "penempatan",
    title: "Riwayat Penempatan",
    subtitle: "Unit kerja dan bagian penempatan",
    icon: MapPin,
    color: "green",
    data: dataRiwayat("penempatan"),
  },
  {
    key: "dokumen",
    title: "Riwayat Dokumen",
    subtitle: "Dokumen administrasi kepegawaian",
    icon: FileText,
    color: "rose",
    data: dataRiwayat("dokumen"),
  },
  {
    key: "serdos",
    title: "Sertifikasi Dosen",
    subtitle: "Riwayat sertifikasi dan tunjangan profesi dosen",
    icon: BadgeCheck,
    color: "teal",
    data: dataRiwayat("serdos"),
  },
]);

/*
|--------------------------------------------------------------------------
| WARNA ICON
|--------------------------------------------------------------------------
*/

function warnaIcon(color) {
  const colors = {
    blue: "bg-blue-50 text-blue-700 border-blue-100",
    amber: "bg-amber-50 text-amber-700 border-amber-100",
    violet: "bg-violet-50 text-violet-700 border-violet-100",
    indigo: "bg-indigo-50 text-indigo-700 border-indigo-100",
    green: "bg-green-50 text-green-700 border-green-100",
    rose: "bg-rose-50 text-rose-700 border-rose-100",
    teal: "bg-teal-50 text-teal-700 border-teal-100",
  };

  return colors[color] || colors.green;
}

/*
|--------------------------------------------------------------------------
| WARNA HEADER
|--------------------------------------------------------------------------
*/

function warnaHeader(color) {
  const colors = {
    blue: "bg-blue-50/60",
    amber: "bg-amber-50/60",
    violet: "bg-violet-50/60",
    indigo: "bg-indigo-50/60",
    green: "bg-green-50/60",
    rose: "bg-rose-50/60",
    teal: "bg-teal-50/60",
  };

  return colors[color] || colors.green;
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="show"
      class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/55 p-2 backdrop-blur-[3px] sm:p-5"
      @click.self="emit('close')"
    >
      <div
        class="flex max-h-[96vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 shadow-2xl"
      >
        <!-- HEADER -->
        <div
          class="flex shrink-0 items-center justify-between border-b border-slate-200 bg-white px-5 py-4 sm:px-7"
        >
          <div class="flex items-center gap-3">
            <div
              class="flex h-10 w-10 items-center justify-center rounded-xl border border-green-100 bg-green-50 text-green-800"
            >
              <Users class="h-5 w-5" />
            </div>

            <div>
              <h2 class="text-base font-bold text-slate-800 sm:text-lg">
                Detail Data Pegawai
              </h2>

              <p class="mt-0.5 text-xs text-slate-500">
                Informasi lengkap dan riwayat kepegawaian
              </p>
            </div>
          </div>

          <button
            type="button"
            @click="emit('close')"
            class="rounded-xl border border-slate-200 p-2 text-slate-400 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
          >
            <X class="h-5 w-5" />
          </button>
        </div>

        <!-- CONTENT -->
        <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
          <!-- LOADING -->
          <div v-if="loading" class="space-y-5">
            <div
              class="h-52 animate-pulse rounded-2xl border border-slate-200 bg-white"
            ></div>

            <div
              class="h-64 animate-pulse rounded-2xl border border-slate-200 bg-white"
            ></div>

            <div
              class="h-48 animate-pulse rounded-2xl border border-slate-200 bg-white"
            ></div>
          </div>

          <template v-else-if="pegawai">
            <!-- PROFIL PEGAWAI -->
            <section
              class="mb-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >
              <div
                class="relative overflow-hidden bg-gradient-to-r from-green-950 via-green-900 to-green-800 px-5 py-6 sm:px-7"
              >
                <div
                  class="pointer-events-none absolute -right-10 -top-20 h-56 w-56 rounded-full border-[28px] border-white/5"
                ></div>

                <div
                  class="pointer-events-none absolute -bottom-24 right-36 h-48 w-48 rounded-full border-[22px] border-white/5"
                ></div>

                <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center">
                  <!-- FOTO -->
                  <div
                    class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-[3px] border-white/80 bg-white shadow-lg"
                  >
                    <img
                      v-if="fotoUrl"
                      :src="fotoUrl"
                      alt="Foto pegawai"
                      class="h-full w-full object-cover"
                    />

                    <UserRound v-else class="h-11 w-11 text-green-800" />
                  </div>

                  <!-- IDENTITAS -->
                  <div class="min-w-0 flex-1">
                    <p
                      class="mb-1 text-xs font-semibold uppercase tracking-[0.15em] text-green-200"
                    >
                      Profil Pegawai
                    </p>

                    <h3
                      class="break-words text-xl font-bold leading-snug text-white sm:text-2xl"
                    >
                      {{ namaLengkap(pegawai) }}
                    </h3>

                    <p class="mt-1 text-sm text-green-100">
                      {{ pegawai.jenis_pegawai || "Jenis pegawai belum diisi" }}
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                      <span
                        class="rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium text-white"
                      >
                        NIK: {{ pegawai.nik || "-" }}
                      </span>

                      <span
                        class="rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium text-white"
                      >
                        NIPY: {{ pegawai.nipy || "-" }}
                      </span>
                    </div>
                  </div>

                  <!-- STATUS -->
                  <div class="flex shrink-0 sm:justify-end">
                    <div
                      class="inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 shadow-sm"
                      :class="
                        Number(pegawai.is_active) === 1
                          ? 'border-green-200 bg-white text-green-800'
                          : 'border-red-200 bg-white text-red-700'
                      "
                    >
                      <span
                        class="h-2.5 w-2.5 rounded-full"
                        :class="
                          Number(pegawai.is_active) === 1 ? 'bg-green-500' : 'bg-red-500'
                        "
                      ></span>

                      <span class="text-xs font-bold">
                        {{
                          Number(pegawai.is_active) === 1
                            ? "Pegawai Aktif"
                            : "Tidak Aktif"
                        }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- RINGKASAN UTAMA -->
              <div
                class="grid grid-cols-1 gap-3 bg-slate-50/70 p-4 sm:grid-cols-2 lg:grid-cols-3 sm:p-5"
              >
                <!-- USIA -->
                <div
                  class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-700"
                  >
                    <CalendarDays class="h-5 w-5" />
                  </div>

                  <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-400">Usia</p>

                    <p class="mt-1 truncate text-base font-bold text-slate-800">
                      {{ usia }}
                    </p>

                    <p class="mt-0.5 text-xs text-slate-500">
                      {{ tanggalLahir }}
                    </p>
                  </div>
                </div>

                <!-- MASA KERJA -->
                <div
                  class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700"
                  >
                    <Clock class="h-5 w-5" />
                  </div>

                  <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-400">Masa Kerja</p>

                    <p class="mt-1 truncate text-base font-bold text-slate-800">
                      {{ masaKerja }}
                    </p>

                    <p class="mt-0.5 text-xs text-slate-500">
                      Sejak tahun {{ pegawai.tahun_masuk || "-" }}
                    </p>
                  </div>
                </div>

                <!-- STATUS KEPEGAWAIAN -->
                <div
                  class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"
                  >
                    <UserCheck class="h-5 w-5" />
                  </div>

                  <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-400">Status Kepegawaian</p>

                    <p class="mt-1 truncate text-base font-bold text-slate-800">
                      {{ pegawai.kepegawaian || "-" }}
                    </p>

                    <p class="mt-0.5 truncate text-xs text-slate-500">
                      {{ pegawai.status_pegawai || "-" }}
                    </p>
                  </div>
                </div>

                <!-- PENEMPATAN TERAKHIR -->
                <div
                  class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-700"
                  >
                    <MapPin class="h-5 w-5" />
                  </div>

                  <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-400">Penempatan Terakhir</p>

                    <p class="mt-1 break-words text-base font-bold text-slate-800">
                      {{ infoPenempatanTerakhir }}
                    </p>
                  </div>
                </div>

                <!-- PANGKAT TERAKHIR -->
                <div
                  class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700"
                  >
                    <Award class="h-5 w-5" />
                  </div>

                  <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-400">Pangkat Terakhir</p>

                    <p class="mt-1 truncate text-base font-bold text-slate-800">
                      {{ labelPangkatTerakhir }}
                    </p>

                    <p class="mt-0.5 truncate text-xs text-slate-500">
                      {{
                        pangkatTerakhir?.tmt_sk
                          ? "TMT " + formatTanggal(pangkatTerakhir.tmt_sk)
                          : "Belum ada data pangkat"
                      }}
                    </p>
                  </div>
                </div>

                <!-- PENDIDIKAN TERAKHIR -->
                <div
                  class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"
                  >
                    <GraduationCap class="h-5 w-5" />
                  </div>

                  <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-400">Pendidikan Terakhir</p>

                    <p class="mt-1 truncate text-base font-bold text-slate-800">
                      {{ labelPendidikanTerakhir }}
                    </p>

                    <p class="mt-0.5 break-words text-xs text-slate-500">
                      {{ infoPendidikanTerakhir }}
                    </p>
                  </div>
                </div>
              </div>
            </section>

            <!-- IDENTITAS PRIBADI -->
            <section
              class="mb-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >
              <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <div
                  class="rounded-xl border border-green-100 bg-green-50 p-2 text-green-800"
                >
                  <Users class="h-5 w-5" />
                </div>

                <div>
                  <h3 class="text-sm font-bold text-slate-800">Identitas Pribadi</h3>

                  <p class="mt-0.5 text-xs text-slate-400">Informasi data diri pegawai</p>
                </div>
              </div>

              <div
                class="grid grid-cols-1 gap-x-8 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3"
              >
                <div
                  v-for="field in [
                    ['Nama Lengkap', namaLengkap(pegawai)],
                    ['NIK', pegawai.nik],
                    ['Jenis Kelamin', pegawai.jk],
                    ['Tempat Lahir', pegawai.tmp_lahir],
                    ['Tanggal Lahir', tanggalLahir],
                    ['Usia', usia],
                    ['Nama Ibu Kandung', pegawai.ibu_kandung],
                    ['Agama', pegawai.agama?.agama],
                    ['Kewarganegaraan', pegawai.warganegara],
                    ['Status Perkawinan', pegawai.perkawinan],
                    ['Disabilitas', pegawai.disabilitas],
                  ]"
                  :key="field[0]"
                >
                  <div>
                    <p class="text-xs font-medium text-slate-400">
                      {{ field[0] }}
                    </p>

                    <p class="mt-1.5 break-words text-sm font-semibold text-slate-700">
                      {{ field[1] || "-" }}
                    </p>
                  </div>
                </div>
              </div>
            </section>

            <!-- INFORMASI KEPEGAWAIAN -->
            <section
              class="mb-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >
              <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <div
                  class="rounded-xl border border-blue-100 bg-blue-50 p-2 text-blue-800"
                >
                  <BriefcaseBusiness class="h-5 w-5" />
                </div>

                <div>
                  <h3 class="text-sm font-bold text-slate-800">Informasi Kepegawaian</h3>

                  <p class="mt-0.5 text-xs text-slate-400">
                    Status dan administrasi pekerjaan
                  </p>
                </div>
              </div>

              <div
                class="grid grid-cols-1 gap-x-8 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3"
              >
                <div
                  v-for="field in [
                    ['Jenis Pegawai', pegawai.jenis_pegawai],
                    ['Status Pegawai', pegawai.status_pegawai],
                    ['Kepegawaian', pegawai.kepegawaian],
                    ['NIPY', pegawai.nipy],
                    ['NIDN', pegawai.nidn],
                    ['Tahun Masuk', pegawai.tahun_masuk],
                    ['Status Dosen', Number(pegawai.is_dosen) === 1 ? 'Ya' : 'Tidak'],
                    [
                      'Status Aktif',
                      Number(pegawai.is_active) === 1 ? 'Aktif' : 'Tidak Aktif',
                    ],
                  ]"
                  :key="field[0]"
                >
                  <div>
                    <p class="text-xs font-medium text-slate-400">
                      {{ field[0] }}
                    </p>

                    <p class="mt-1.5 break-words text-sm font-semibold text-slate-700">
                      {{ field[1] || "-" }}
                    </p>
                  </div>
                </div>
              </div>
            </section>

            <!-- ALAMAT -->
            <section
              class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >
              <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                <div
                  class="rounded-xl border border-amber-100 bg-amber-50 p-2 text-amber-800"
                >
                  <MapPin class="h-5 w-5" />
                </div>

                <div>
                  <h3 class="text-sm font-bold text-slate-800">Alamat</h3>

                  <p class="mt-0.5 text-xs text-slate-400">
                    Alamat tempat tinggal pegawai
                  </p>
                </div>
              </div>

              <div class="grid gap-5 p-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                  <p class="text-xs font-medium text-slate-400">Alamat Lengkap</p>

                  <p
                    class="mt-1.5 whitespace-pre-line text-sm font-semibold leading-relaxed text-slate-700"
                  >
                    {{ pegawai.alamat || "-" }}
                  </p>
                </div>

                <div>
                  <p class="text-xs font-medium text-slate-400">Kabupaten / Kota</p>

                  <p class="mt-1.5 text-sm font-semibold text-slate-700">
                    {{ pegawai.kabupaten || "-" }}
                  </p>
                </div>
              </div>
            </section>

            <!-- JUDUL RIWAYAT -->
            <div class="mb-4 flex items-center gap-3">
              <div
                class="rounded-xl border border-green-100 bg-green-50 p-2 text-green-800"
              >
                <ShieldCheck class="h-5 w-5" />
              </div>

              <div>
                <h3 class="text-base font-bold text-slate-800">Riwayat Kepegawaian</h3>

                <p class="mt-0.5 text-xs text-slate-400">
                  Seluruh riwayat dan dokumen pegawai
                </p>
              </div>
            </div>

            <!-- DAFTAR RIWAYAT -->
            <section
              v-for="section in sections"
              :key="section.key"
              class="mb-4 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >
              <!-- HEADER RIWAYAT -->
              <div
                class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                :class="warnaHeader(section.color)"
              >
                <div class="flex items-center gap-3">
                  <div class="rounded-xl border p-2.5" :class="warnaIcon(section.color)">
                    <component :is="section.icon" class="h-5 w-5" />
                  </div>

                  <div>
                    <h4 class="text-sm font-bold text-slate-800">
                      {{ section.title }}
                    </h4>

                    <p class="mt-0.5 text-xs text-slate-500">
                      {{ section.subtitle }}
                    </p>
                  </div>
                </div>

                <span
                  class="w-fit rounded-lg border border-white bg-white/80 px-3 py-1.5 text-xs font-semibold text-slate-600"
                >
                  {{ section.data.length }} Data
                </span>
              </div>

              <!-- DATA RIWAYAT -->
              <div v-if="section.data.length" class="divide-y divide-slate-100">
                <div
                  v-for="(record, index) in section.data"
                  :key="
                    record.id ||
                    record.id_ryt_pendidikan ||
                    record.id_ryt_kepangkatan ||
                    record.id_ryt_fungsional ||
                    record.id_ryt_struktural ||
                    record.id_ryt_penempatan ||
                    record.id_ryt_dokumen ||
                    record.id_serdos ||
                    index
                  "
                  class="p-5 transition hover:bg-slate-50/60"
                >
                  <div class="mb-4 flex items-center gap-2.5">
                    <span
                      class="flex h-7 w-7 items-center justify-center rounded-lg bg-green-100 text-xs font-bold text-green-800"
                    >
                      {{ index + 1 }}
                    </span>

                    <span class="text-xs font-semibold text-slate-500">
                      {{ section.key === "serdos" ? "Data Sertifikasi" : "Data Riwayat" }}
                      {{ index + 1 }}
                    </span>
                  </div>

                  <div
                    class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3"
                  >
                    <div
                      v-for="[key, value] in entries(record, section.key)"
                      :key="key"
                      :class="[
                        key === 'nama_sekolah' ||
                        key === 'keterangan' ||
                        key === 'keterangan_penempatan'
                          ? 'sm:col-span-2'
                          : '',
                      ]"
                    >
                      <p class="text-xs font-medium text-slate-400">
                        {{ labelField(key) }}
                      </p>

                      <!-- LINK FILE / LAMPIRAN -->
                      <template v-if="isFileField(key, section.key)">
                        <a
                          v-if="getFileUrl(value, section.key)"
                          :href="getFileUrl(value, section.key)"
                          target="_blank"
                          rel="noopener noreferrer"
                          class="mt-1.5 inline-flex max-w-full items-center gap-2 break-all text-sm font-semibold text-green-700 hover:text-green-900 hover:underline"
                        >
                          <FileText class="h-4 w-4 shrink-0" />

                          <span class="break-all">
                            {{ namaFile(value) }}
                          </span>

                          <Download class="h-3.5 w-3.5 shrink-0" />
                        </a>

                        <p v-else class="mt-1.5 text-sm text-slate-500">-</p>
                      </template>

                      <!-- FIELD BIASA -->
                      <p
                        v-else
                        class="mt-1.5 break-words text-sm font-semibold text-slate-700"
                      >
                        {{ nilaiField(key, value) }}
                      </p>
                    </div>
                  </div>
                </div>
              </div>

              <!-- KOSONG -->
              <div v-else class="px-5 py-9 text-center">
                <div
                  class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                >
                  <FileText class="h-5 w-5" />
                </div>

                <p class="text-sm font-medium text-slate-500">
                  Belum ada data {{ section.title.toLowerCase() }}.
                </p>
              </div>
            </section>
          </template>

          <!-- DATA TIDAK DITEMUKAN -->
          <div
            v-else
            class="rounded-2xl border border-slate-200 bg-white px-5 py-16 text-center"
          >
            <UserRound class="mx-auto mb-3 h-10 w-10 text-slate-300" />

            <p class="text-sm font-semibold text-slate-600">
              Data pegawai tidak ditemukan.
            </p>
          </div>
        </div>

        <!-- FOOTER -->
        <div
          class="flex shrink-0 flex-col-reverse gap-3 border-t border-slate-200 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7"
        >
          <p class="text-xs text-slate-400">
            <ShieldCheck class="mr-1 inline h-3.5 w-3.5" />
            Data pegawai ditampilkan dalam mode hanya-baca.
          </p>

          <div class="flex justify-end gap-2">
            <button
              type="button"
              @click="emit('close')"
              class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50"
            >
              Tutup
            </button>

            <button
              v-if="pegawai"
              type="button"
              @click="emit('edit', pegawai)"
              class="inline-flex items-center gap-2 rounded-xl bg-green-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-green-900 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2"
            >
              <UserRound class="h-4 w-4" />
              Edit Data
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
