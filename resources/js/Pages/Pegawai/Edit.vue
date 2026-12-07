<script setup>
import { ref, computed, watch } from "vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";

import {
  ArrowLeft,
  Save,
  UserRound,
  BriefcaseBusiness,
  GraduationCap,
  Award,
  BadgeCheck,
  Building2,
  MapPin,
  Files,
  Plus,
  Pencil,
  Trash2,
  X,
  Camera,
  FileText,
  Upload,
  Eye,
} from "lucide-vue-next";

const props = defineProps({
  pegawai: Object,
  agama: Array,
  refPendidikan: Array,
  refKepangkatan: Array,
  refFungsional: Array,
  refStruktural: Array,
  refPenempatan: Array,
  refDokumen: Array,
  riwayatPendidikan: Array,
  riwayatKepangkatan: Array,
  riwayatFungsional: Array,
  riwayatStruktural: Array,
  riwayatPenempatan: Array,
  riwayatDokumen: Array,
  riwayatSerdos: Array,
});

const activeTab = ref("pribadi");
const fotoPreview = ref(props.pegawai.foto ? `/storage/${props.pegawai.foto}` : null);

const toast = ref({ show: false, message: "", type: "success" });
let toastTimer = null;

function showToast(message, type = "success") {
  toast.value = { show: true, message, type };
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => {
    toast.value.show = false;
  }, 3000);
}

// =====================================================
// FORM DATA PEGAWAI
// =====================================================

const form = useForm({
  foto: null,
  nama: props.pegawai.nama ?? "",
  gelar_depan: props.pegawai.gelar_depan ?? "",
  gelar_belakang: props.pegawai.gelar_belakang ?? "",
  tmp_lahir: props.pegawai.tmp_lahir ?? "",
  tgl_lahir: props.pegawai.tgl_lahir?.substring(0, 10) ?? "",
  ibu_kandung: props.pegawai.ibu_kandung ?? "",
  jk: props.pegawai.jk ?? "Laki-laki",
  warganegara: props.pegawai.warganegara ?? "Indonesia",
  agama_id: props.pegawai.agama_id ?? "",
  nik: props.pegawai.nik ?? "",
  alamat: props.pegawai.alamat ?? "",
  kabupaten: props.pegawai.kabupaten ?? "",
  status_pegawai: props.pegawai.status_pegawai ?? "NON PNS",
  kepegawaian: props.pegawai.kepegawaian ?? "KONTRAK",
  jenis_pegawai: props.pegawai.jenis_pegawai ?? "TENDIK",
  nipy: props.pegawai.nipy ?? "",
  nidn: props.pegawai.nidn ?? "",
  tahun_masuk: props.pegawai.tahun_masuk ?? "",
  disabilitas: props.pegawai.disabilitas ?? "NON DISABILITAS",
  perkawinan: props.pegawai.perkawinan ?? "Lajang",
  is_active: Number(props.pegawai.is_active) === 1,
  is_dosen: Number(props.pegawai.is_dosen) === 1,
});

const pegawaiDosen = computed(() =>
  ["DOSEN TETAP", "DOSEN TIDAK TETAP"].includes(
    String(form.jenis_pegawai ?? "").toUpperCase()
  )
);

watch(
  () => form.jenis_pegawai,
  () => {
    if (!pegawaiDosen.value && activeTab.value === "serdos") {
      activeTab.value = "kepegawaian";
    }
  }
);

// =====================================================
// FOTO PEGAWAI
// =====================================================

function pilihFoto(event) {
  const file = event.target.files?.[0];
  if (!file) return;

  if (!["image/jpeg", "image/png"].includes(file.type)) {
    showToast("Foto harus JPG atau PNG.", "error");
    event.target.value = "";
    return;
  }

  if (file.size > 2 * 1024 * 1024) {
    showToast("Ukuran foto maksimal 2 MB.", "error");
    event.target.value = "";
    return;
  }

  form.foto = file;
  fotoPreview.value = URL.createObjectURL(file);
}

// =====================================================
// SIMPAN PEGAWAI
// =====================================================

function simpanPegawai() {
  form
    .transform((data) => ({
      ...data,
      is_active: data.is_active ? 1 : 0,
      is_dosen: data.is_dosen ? 1 : 0,
      _method: "PUT",
    }))
    .post(`/pegawai/${props.pegawai.id_pegawai}`, {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        form.foto = null;
        showToast("Data pegawai berhasil diperbarui.");
      },
      onError: () => showToast("Periksa kembali data pegawai.", "error"),
    });
}

// =====================================================
// TAB
// =====================================================

const tabs = computed(() => {
  const daftar = [
    { id: "pribadi", label: "Data Pribadi", icon: UserRound },
    { id: "kepegawaian", label: "Kepegawaian", icon: BriefcaseBusiness },
    { id: "pendidikan", label: "Pendidikan", icon: GraduationCap },
    { id: "kepangkatan", label: "Kepangkatan", icon: Award },
    { id: "fungsional", label: "Fungsional", icon: BadgeCheck },
    { id: "struktural", label: "Struktural", icon: Building2 },
    { id: "penempatan", label: "Penempatan", icon: MapPin },
    { id: "dokumen", label: "Dokumen", icon: Files },
  ];

  if (pegawaiDosen.value) {
    daftar.push({ id: "serdos", label: "Serdos", icon: BadgeCheck });
  }

  return daftar;
});

const riwayatSections = computed(() => ({
  pendidikan: props.riwayatPendidikan ?? [],
  kepangkatan: props.riwayatKepangkatan ?? [],
  fungsional: props.riwayatFungsional ?? [],
  struktural: props.riwayatStruktural ?? [],
  penempatan: props.riwayatPenempatan ?? [],
  dokumen: props.riwayatDokumen ?? [],
  serdos: props.riwayatSerdos ?? [],
}));

const daftarRiwayat = computed(() => riwayatSections.value[activeTab.value] ?? []);

const jumlahRiwayat = computed(() => ({
  pendidikan: riwayatSections.value.pendidikan.length,
  kepangkatan: riwayatSections.value.kepangkatan.length,
  fungsional: riwayatSections.value.fungsional.length,
  struktural: riwayatSections.value.struktural.length,
  penempatan: riwayatSections.value.penempatan.length,
  dokumen: riwayatSections.value.dokumen.length,
  serdos: riwayatSections.value.serdos.length,
}));

function judulTab(id) {
  return tabs.value.find((tab) => tab.id === id)?.label ?? "";
}

// =====================================================
// REFERENSI
// =====================================================

const referensiMap = {
  pendidikan: {
    data: props.refPendidikan ?? [],
    id: ["id_pendidikan", "pendidikan_id", "id"],
  },
  kepangkatan: {
    data: props.refKepangkatan ?? [],
    id: ["id_kepangkatan", "id_pangkat", "pangkat_id", "id"],
  },
  fungsional: {
    data: props.refFungsional ?? [],
    id: ["id_fungsional", "fungsional_id", "id"],
  },
  struktural: {
    data: props.refStruktural ?? [],
    id: ["id_struktural", "struktural_id", "id"],
  },
  penempatan: {
    data: props.refPenempatan ?? [],
    id: ["id_penempatan", "penempatan_id", "id"],
  },
  dokumen: {
    data: props.refDokumen ?? [],
    id: ["id_dokumen", "dokumen_id", "id"],
  },
};

function referensiValue(item, jenis) {
  if (!item) return "";
  const keys = referensiMap[jenis]?.id ?? [];

  for (const key of keys) {
    if (item[key] !== undefined) return item[key];
  }

  const key = Object.keys(item).find((k) => k.startsWith("id_") || k.endsWith("_id"));

  return key ? item[key] : "";
}

function referensiLabel(item, jenis) {
  if (!item) return "-";

  const idKey = referensiMap[jenis]?.id ?? [];
  const candidates = [
    "pendidikan",
    "nama_pendidikan",
    "jenjang",
    "pangkat",
    "nama_pangkat",
    "fungsional",
    "nama_fungsional",
    "struktural",
    "nama_struktural",
    "penempatan",
    "nama_penempatan",
    "dokumen",
    "nama_dokumen",
    "nama",
    "keterangan",
    "jenis",
  ];

  for (const key of candidates) {
    if (
      item[key] !== undefined &&
      !idKey.includes(key) &&
      typeof item[key] === "string" &&
      item[key].trim() !== ""
    ) {
      return item[key];
    }
  }

  const entry = Object.entries(item).find(
    ([key, value]) =>
      !idKey.includes(key) &&
      !key.startsWith("id_") &&
      !key.endsWith("_id") &&
      typeof value === "string" &&
      value.trim() !== ""
  );

  return entry?.[1] ?? referensiValue(item, jenis);
}

function dataReferensi(jenis, id) {
  if (id === undefined || id === null || id === "") return null;

  return (
    referensiMap[jenis]?.data.find(
      (row) => String(referensiValue(row, jenis)) === String(id)
    ) ?? null
  );
}

function namaReferensi(jenis, id) {
  const item = dataReferensi(jenis, id);
  return item ? referensiLabel(item, jenis) : id ?? "-";
}

// =====================================================
// KONFIGURASI RIWAYAT
// =====================================================

const konfigurasi = {
  pendidikan: {
    primary: "id_ryt_pendidikan",
    fields: [
      {
        key: "pendidikan_id",
        label: "Jenjang Pendidikan",
        type: "select",
        ref: "pendidikan",
      },
      {
        key: "nama_sekolah",
        label: "Nama Sekolah / Universitas",
        type: "text",
        required: true,
      },
      { key: "jurusan", label: "Jurusan", type: "text", required: true },
      { key: "nim", label: "NIM", type: "text", required: true },
      { key: "tahun_masuk", label: "Tahun Masuk", type: "number", required: true },
      { key: "tahun_lulus", label: "Tahun Lulus", type: "number", required: true },
      { key: "nomor_ijazah", label: "Nomor Ijazah", type: "text", required: true },
      { key: "dokumen", label: "File Ijazah", type: "file" },
    ],
    columns: [
      { key: "pendidikan_id", label: "Jenjang", ref: "pendidikan" },
      { key: "nama_sekolah", label: "Sekolah / Universitas" },
      { key: "jurusan", label: "Jurusan" },
      { key: "tahun", label: "Tahun" },
      { key: "nomor_ijazah", label: "Nomor Ijazah" },
      { key: "dokumen", label: "Dokumen", file: true },
    ],
  },

  kepangkatan: {
    primary: "id_ryt_kepangkatan",
    fields: [
      { key: "pangkat_id", label: "Pangkat", type: "select", ref: "kepangkatan" },
      { key: "no_sk", label: "Nomor SK", type: "text", required: true },
      { key: "tgl_sk", label: "Tanggal SK", type: "date", required: true },
      { key: "tmt_sk", label: "TMT SK", type: "date", required: true },
      { key: "lama_tahun", label: "Masa Kerja (Tahun)", type: "number", required: true },
      { key: "lama_bulan", label: "Masa Kerja (Bulan)", type: "number", required: true },
      { key: "dokumen", label: "Dokumen SK", type: "file" },
    ],
    columns: [
      { key: "pangkat_id", label: "Pangkat", ref: "kepangkatan" },
      { key: "no_sk", label: "Nomor SK" },
      { key: "tgl_sk", label: "Tanggal SK", date: true },
      { key: "tmt_sk", label: "TMT SK", date: true },
      { key: "masa_kerja", label: "Masa Kerja" },
      { key: "dokumen", label: "Dokumen", file: true },
    ],
  },

  fungsional: {
    primary: "id_ryt_fungsional",
    fields: [
      {
        key: "fungsional_id",
        label: "Jabatan Fungsional",
        type: "select",
        ref: "fungsional",
      },
      { key: "no_sk", label: "Nomor SK", type: "text", required: true },
      { key: "skor", label: "Skor", type: "number" },
      { key: "tmt_sk", label: "TMT SK", type: "date", required: true },
      { key: "dokumen", label: "Dokumen SK", type: "file" },
    ],
    columns: [
      { key: "fungsional_id", label: "Jabatan Fungsional", ref: "fungsional" },
      { key: "no_sk", label: "Nomor SK" },
      { key: "skor", label: "Skor" },
      { key: "tmt_sk", label: "TMT SK", date: true },
      { key: "dokumen", label: "Dokumen", file: true },
    ],
  },

  struktural: {
    primary: "id_ryt_struktural",
    fields: [
      {
        key: "struktural_id",
        label: "Jabatan Struktural",
        type: "select",
        ref: "struktural",
      },
      { key: "penempatan_id", label: "Penempatan", type: "select", ref: "penempatan" },
      { key: "no_sk", label: "Nomor SK", type: "text", required: true },
      { key: "tmt_sk", label: "TMT SK", type: "date", required: true },
      { key: "dokumen", label: "Dokumen SK", type: "file" },
    ],
    columns: [
      { key: "struktural_id", label: "Jabatan", ref: "struktural" },
      { key: "penempatan_id", label: "Penempatan", ref: "penempatan" },
      { key: "no_sk", label: "Nomor SK" },
      { key: "tmt_sk", label: "TMT SK", date: true },
      { key: "dokumen", label: "Dokumen", file: true },
    ],
  },

  penempatan: {
    primary: "id_ryt_penempatan",
    fields: [
      { key: "penempatan_id", label: "Penempatan", type: "select", ref: "penempatan" },
      { key: "bagian", label: "Bagian", type: "text", required: true },
      { key: "no_sk", label: "Nomor SK", type: "text", required: true },
      { key: "tgl_sk", label: "Tanggal SK", type: "date", required: true },
      {
        key: "is_active",
        label: "Status Penempatan",
        type: "select",
        options: [
          { value: "1", label: "Aktif" },
          { value: "0", label: "Tidak Aktif" },
        ],
      },
      { key: "dokumen", label: "Dokumen SK", type: "file" },
    ],
    columns: [
      { key: "penempatan_id", label: "Penempatan", ref: "penempatan" },
      { key: "bagian", label: "Bagian" },
      { key: "no_sk", label: "Nomor SK" },
      { key: "tgl_sk", label: "Tanggal SK", date: true },
      { key: "is_active", label: "Status", status: true },
      { key: "dokumen", label: "Dokumen", file: true },
    ],
  },

  // DOKUMEN:
  // nama_dokumen menyimpan NAMA FILE saja.
  // Jenis dokumen disimpan pada dokumen_id.
  dokumen: {
    primary: "id_ryt_dokumen",
    fields: [
      { key: "dokumen_id", label: "Jenis Dokumen", type: "select", ref: "dokumen" },
      { key: "nama_dokumen", label: "File Dokumen", type: "file" },
      { key: "keterangan", label: "Keterangan", type: "textarea" },
    ],
    columns: [
      { key: "dokumen_id", label: "Jenis Dokumen", ref: "dokumen" },
      { key: "nama_dokumen", label: "File Dokumen", file: true },
      { key: "keterangan", label: "Keterangan" },
      { key: "created_at", label: "Tanggal", date: true },
    ],
  },

  serdos: {
    primary: "id_serdos",
    fields: [
      { key: "tahun", label: "Tahun Sertifikasi", type: "number", required: true },
      { key: "sk_serdos", label: "Nomor SK Serdos", type: "text", required: true },
      { key: "tunjangan", label: "Tunjangan", type: "text" },
      {
        key: "status",
        label: "Status Serdos",
        type: "select",
        options: [
          { value: "Aktif", label: "Aktif" },
          { value: "Tidak Aktif", label: "Tidak Aktif" },
        ],
      },
    ],
    columns: [
      { key: "tahun", label: "Tahun Sertifikasi" },
      { key: "sk_serdos", label: "Nomor SK Serdos" },
      { key: "tunjangan", label: "Tunjangan" },
      { key: "status", label: "Status", serdosStatus: true },
    ],
  },
};

const configAktif = computed(() => konfigurasi[activeTab.value] ?? null);
const kolomAktif = computed(() => configAktif.value?.columns ?? []);

// =====================================================
// MODAL TAMBAH / EDIT
// =====================================================

const modalRiwayat = ref(false);
const modeRiwayat = ref("create");
const itemEdit = ref(null);
const riwayatForm = useForm({});

function pastikanAksesRiwayat() {
  if (activeTab.value === "serdos" && !pegawaiDosen.value) {
    showToast("Data Serdos hanya tersedia untuk dosen.", "error");
    activeTab.value = "kepegawaian";
    return false;
  }
  return true;
}

function dataKosong(jenis) {
  const config = konfigurasi[jenis];
  if (!config) return {};

  const data = {};

  for (const field of config.fields) {
    if (field.type === "file") {
      data[field.key] = null;
    } else if (field.key === "is_active") {
      data[field.key] = "1";
    } else if (field.key === "status") {
      data[field.key] = "Aktif";
    } else {
      data[field.key] = "";
    }
  }

  return data;
}

function bukaTambah() {
  if (!pastikanAksesRiwayat()) return;

  modeRiwayat.value = "create";
  itemEdit.value = null;
  riwayatForm.clearErrors();
  riwayatForm.defaults(dataKosong(activeTab.value));
  riwayatForm.reset();
  modalRiwayat.value = true;
}

function bukaEdit(item) {
  if (!pastikanAksesRiwayat()) return;

  modeRiwayat.value = "edit";
  itemEdit.value = item;

  const data = dataKosong(activeTab.value);

  for (const field of konfigurasi[activeTab.value].fields) {
    if (field.type === "file") {
      // File lama tidak dikirim ulang.
      data[field.key] = null;
    } else {
      data[field.key] = item[field.key] ?? "";
    }
  }

  riwayatForm.clearErrors();
  riwayatForm.defaults(data);
  riwayatForm.reset();
  modalRiwayat.value = true;
}

function tutupModal() {
  if (riwayatForm.processing) return;
  modalRiwayat.value = false;
  itemEdit.value = null;
  riwayatForm.clearErrors();
}

function simpanRiwayat() {
  if (!pastikanAksesRiwayat()) return;

  const jenis = activeTab.value;
  const pegawaiId = props.pegawai.id_pegawai;
  const url = `/pegawai/${pegawaiId}/riwayat/${jenis}`;

  const options = {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      modalRiwayat.value = false;
      itemEdit.value = null;
      showToast(
        modeRiwayat.value === "create"
          ? "Riwayat berhasil ditambahkan."
          : "Riwayat berhasil diperbarui."
      );
    },
    onError: () => showToast("Periksa kembali data riwayat.", "error"),
  };

  if (modeRiwayat.value === "create") {
    riwayatForm.post(url, options);
  } else {
    riwayatForm
      .transform((data) => ({ ...data, _method: "PUT" }))
      .post(`${url}/${itemEdit.value[configAktif.value.primary]}`, options);
  }
}

// =====================================================
// HAPUS RIWAYAT
// =====================================================

const modalHapus = ref(false);
const itemHapus = ref(null);
const hapusProcessing = ref(false);

function bukaKonfirmasiHapus(item) {
  if (!pastikanAksesRiwayat()) return;
  itemHapus.value = item;
  modalHapus.value = true;
}

function tutupKonfirmasiHapus() {
  if (hapusProcessing.value) return;
  modalHapus.value = false;
  itemHapus.value = null;
}

function hapusRiwayat(item) {
  bukaKonfirmasiHapus(item);
}

function prosesHapusRiwayat() {
  if (!itemHapus.value || hapusProcessing.value) return;

  const jenis = activeTab.value;
  const primary = konfigurasi[jenis].primary;
  const id = itemHapus.value[primary];

  if (!id) {
    showToast("ID riwayat tidak ditemukan.", "error");
    return;
  }

  hapusProcessing.value = true;

  router.delete(`/pegawai/${props.pegawai.id_pegawai}/riwayat/${jenis}/${id}`, {
    preserveScroll: true,
    onSuccess: () => {
      modalHapus.value = false;
      itemHapus.value = null;
      showToast("Riwayat berhasil dihapus.");
    },
    onError: () => showToast("Riwayat gagal dihapus.", "error"),
    onFinish: () => {
      hapusProcessing.value = false;
    },
  });
}

// =====================================================
// TAMPILAN DATA
// =====================================================

function formatTanggal(value) {
  if (!value) return "-";

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return value;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(date);
}

function nilaiKolom(item, column) {
  if (column.key === "tahun") {
    if (activeTab.value === "serdos") return item.tahun ?? "-";
    return `${item.tahun_masuk ?? "-"} - ${item.tahun_lulus ?? "-"}`;
  }

  if (column.key === "masa_kerja") {
    return `${item.lama_tahun ?? 0} Tahun ${item.lama_bulan ?? 0} Bulan`;
  }

  if (activeTab.value === "penempatan" && column.key === "penempatan_id") {
    const referensi = dataReferensi("penempatan", item.penempatan_id);
    const namaPenempatan =
      referensi?.penempatan ??
      referensi?.nama_penempatan ??
      namaReferensi("penempatan", item.penempatan_id);
    const keterangan = referensi?.keterangan;

    return keterangan && String(keterangan).trim() !== ""
      ? `${namaPenempatan} (${keterangan})`
      : namaPenempatan ?? "-";
  }

  if (column.ref) {
    return namaReferensi(column.ref, item[column.key]);
  }

  return item[column.key] ?? "-";
}

// =====================================================
// AKSES DOKUMEN
// =====================================================

const folderDokumen = {
  pendidikan: "pendidikan",
  kepangkatan: "kepangkatan",
  fungsional: "fungsional",
  struktural: "struktural",
  penempatan: "sk_penempatan",
  dokumen: "dokumen",
};

function urlDokumen(path, jenis = activeTab.value) {
  if (!path) return null;

  let filePath = String(path).trim();
  if (!filePath) return null;

  if (/^(https?:)?\/\//i.test(filePath)) {
    return filePath;
  }

  filePath = filePath.replace(/\\/g, "/");
  filePath = filePath.replace(/^\/+/, "");

  // Tab Dokumen menggunakan folder public/dokumen.
  // Database hanya menyimpan nama file, bukan path.
  if (jenis === "dokumen") {
    const namaFile = filePath.split("/").pop();
    return `/storage/dokumen/${encodeURIComponent(namaFile)}`;
  }

  filePath = filePath.replace(
    /^(storage\/app\/public\/|app\/public\/|public\/storage\/|public\/|storage\/)/i,
    ""
  );

  if (!filePath.includes("/") && folderDokumen[jenis]) {
    filePath = `${folderDokumen[jenis]}/${filePath}`;
  }

  const encodedPath = filePath
    .split("/")
    .filter(Boolean)
    .map((segment) => encodeURIComponent(segment))
    .join("/");

  return `/storage/${encodedPath}`;
}

function bukaDokumen(path, jenis = activeTab.value) {
  const url = urlDokumen(path, jenis);

  if (!url) {
    showToast("Lokasi dokumen tidak ditemukan.", "error");
    return;
  }

  const tab = window.open(url, "_blank");

  if (!tab) {
    showToast("Dokumen tidak dapat dibuka. Izinkan pop-up browser.", "error");
    return;
  }

  tab.opener = null;
}
</script>

<template>
  <Head :title="`Edit ${pegawai.nama} - SEKAR`" />

  <DashboardLayout>
    <div class="min-h-screen space-y-6 bg-slate-50/70 p-4 md:p-6">
      <!-- HEADER -->
      <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
          <div class="mb-2 flex items-center gap-2 text-sm text-slate-500">
            <Link href="/pegawai" class="hover:text-green-700">Data Pegawai</Link>
            <span>/</span>
            <span class="font-medium text-green-800">Edit Pegawai</span>
          </div>
          <h1 class="text-2xl font-bold tracking-tight text-slate-800">
            Edit Data Pegawai
          </h1>
          <p class="mt-1 text-sm text-slate-500">
            Kelola informasi pribadi, kepegawaian, dan riwayat pegawai.
          </p>
        </div>

        <div class="flex gap-2">
          <Link
            href="/pegawai"
            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm hover:bg-slate-50"
          >
            <ArrowLeft :size="17" />
            Kembali
          </Link>
          <button
            type="button"
            @click="simpanPegawai"
            :disabled="form.processing"
            class="inline-flex items-center gap-2 rounded-xl bg-green-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-green-900 disabled:opacity-50"
          >
            <Save :size="17" />
            {{ form.processing ? "Menyimpan..." : "Simpan Perubahan" }}
          </button>
        </div>
      </div>

      <!-- PROFILE -->
      <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div
          class="h-2 bg-gradient-to-r from-green-800 via-green-600 to-yellow-400"
        ></div>
        <div class="flex flex-col gap-5 p-5 md:flex-row md:items-center">
          <div class="relative h-24 w-24 shrink-0">
            <img
              v-if="fotoPreview"
              :src="fotoPreview"
              class="h-24 w-24 rounded-2xl border-4 border-white object-cover shadow-md"
              alt="Foto pegawai"
            />
            <div
              v-else
              class="flex h-24 w-24 items-center justify-center rounded-2xl bg-green-50 text-green-800"
            >
              <UserRound :size="40" />
            </div>
            <label
              for="foto"
              class="absolute -bottom-2 -right-2 flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border-2 border-white bg-yellow-400 text-green-950 shadow"
            >
              <Camera :size="17" />
            </label>
            <input
              id="foto"
              type="file"
              accept=".jpg,.jpeg,.png"
              class="hidden"
              @change="pilihFoto"
            />
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="text-xl font-bold text-slate-800">
                {{ form.gelar_depan ? form.gelar_depan + " " : "" }}
                {{ form.nama }}
                {{ form.gelar_belakang ? ", " + form.gelar_belakang : "" }}
              </h2>
              <span
                :class="
                  form.is_active
                    ? 'bg-green-100 text-green-700'
                    : 'bg-red-100 text-red-700'
                "
                class="rounded-full px-3 py-1 text-xs font-bold"
              >
                {{ form.is_active ? "Aktif" : "Tidak Aktif" }}
              </span>
              <span
                v-if="pegawaiDosen"
                class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-700"
              >
                Dosen
              </span>
            </div>
            <p class="mt-1 text-sm text-slate-500">{{ form.jenis_pegawai || "-" }}</p>
            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-xs text-slate-500">
              <span>NIK: {{ form.nik || "-" }}</span>
              <span>NIPY: {{ form.nipy || "-" }}</span>
              <span>NIDN: {{ form.nidn || "-" }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB -->
      <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto border-b border-slate-100">
          <div class="flex min-w-max gap-1 px-3 pt-3">
            <button
              v-for="tab in tabs"
              :key="tab.id"
              type="button"
              @click="activeTab = tab.id"
              :class="
                activeTab === tab.id
                  ? 'border-green-800 bg-green-50 text-green-900'
                  : 'border-transparent text-slate-500 hover:bg-slate-50 hover:text-slate-800'
              "
              class="flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
            >
              <component :is="tab.icon" :size="17" />
              {{ tab.label }}
              <span
                v-if="jumlahRiwayat[tab.id] !== undefined"
                class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600"
              >
                {{ jumlahRiwayat[tab.id] }}
              </span>
            </button>
          </div>
        </div>

        <div class="p-5 md:p-7">
          <!-- DATA PRIBADI -->
          <section v-if="activeTab === 'pribadi'">
            <div class="mb-6">
              <h3 class="text-lg font-bold text-slate-800">Informasi Pribadi</h3>
              <p class="text-sm text-slate-500">
                Lengkapi identitas dan informasi pribadi pegawai.
              </p>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
              <div>
                <label class="label">Gelar Depan</label>
                <input
                  v-model="form.gelar_depan"
                  class="field"
                  placeholder="Contoh: Dr., Ir."
                />
                <p v-if="form.errors.gelar_depan" class="error">
                  {{ form.errors.gelar_depan }}
                </p>
              </div>
              <div class="md:col-span-2">
                <label class="label">Nama Lengkap *</label>
                <input v-model="form.nama" class="field" />
                <p v-if="form.errors.nama" class="error">{{ form.errors.nama }}</p>
              </div>
              <div>
                <label class="label">Gelar Belakang</label>
                <input v-model="form.gelar_belakang" class="field" />
              </div>
              <div>
                <label class="label">Tempat Lahir *</label>
                <input v-model="form.tmp_lahir" class="field" />
                <p v-if="form.errors.tmp_lahir" class="error">
                  {{ form.errors.tmp_lahir }}
                </p>
              </div>
              <div>
                <label class="label">Tanggal Lahir *</label>
                <input v-model="form.tgl_lahir" type="date" class="field" />
                <p v-if="form.errors.tgl_lahir" class="error">
                  {{ form.errors.tgl_lahir }}
                </p>
              </div>
              <div>
                <label class="label">Jenis Kelamin *</label>
                <select v-model="form.jk" class="field">
                  <option value="Laki-laki">Laki-laki</option>
                  <option value="Perempuan">Perempuan</option>
                </select>
              </div>
              <div>
                <label class="label">Nama Ibu Kandung *</label>
                <input v-model="form.ibu_kandung" class="field" />
                <p v-if="form.errors.ibu_kandung" class="error">
                  {{ form.errors.ibu_kandung }}
                </p>
              </div>
              <div>
                <label class="label">Kewarganegaraan *</label>
                <input v-model="form.warganegara" class="field" />
              </div>
              <div>
                <label class="label">Agama *</label>
                <select v-model="form.agama_id" class="field">
                  <option value="">Pilih Agama</option>
                  <option
                    v-for="item in agama"
                    :key="item.id_agama"
                    :value="item.id_agama"
                  >
                    {{ item.agama }}
                  </option>
                </select>
                <p v-if="form.errors.agama_id" class="error">
                  {{ form.errors.agama_id }}
                </p>
              </div>
              <div>
                <label class="label">NIK *</label>
                <input v-model="form.nik" maxlength="16" class="field" />
                <p v-if="form.errors.nik" class="error">{{ form.errors.nik }}</p>
              </div>
              <div>
                <label class="label">Status Perkawinan *</label>
                <select v-model="form.perkawinan" class="field">
                  <option value="Lajang">Lajang</option>
                  <option value="Kawin">Kawin</option>
                </select>
              </div>
              <div>
                <label class="label">Disabilitas *</label>
                <select v-model="form.disabilitas" class="field">
                  <option value="NON DISABILITAS">Non Disabilitas</option>
                  <option value="DISABILITAS">Disabilitas</option>
                </select>
              </div>
              <div class="md:col-span-2 lg:col-span-3">
                <label class="label">Alamat Lengkap *</label>
                <textarea v-model="form.alamat" rows="3" class="field"></textarea>
                <p v-if="form.errors.alamat" class="error">{{ form.errors.alamat }}</p>
              </div>
              <div>
                <label class="label">Kabupaten/Kota *</label>
                <input v-model="form.kabupaten" class="field" />
                <p v-if="form.errors.kabupaten" class="error">
                  {{ form.errors.kabupaten }}
                </p>
              </div>
            </div>
          </section>

          <!-- KEPEGAWAIAN -->
          <section v-else-if="activeTab === 'kepegawaian'">
            <div class="mb-6">
              <h3 class="text-lg font-bold text-slate-800">Informasi Kepegawaian</h3>
              <p class="text-sm text-slate-500">
                Atur status dan informasi pekerjaan pegawai.
              </p>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
              <div>
                <label class="label">Status Pegawai *</label>
                <select v-model="form.status_pegawai" class="field">
                  <option value="NON PNS">NON PNS</option>
                  <option value="PNS">PNS</option>
                </select>
              </div>
              <div>
                <label class="label">Kepegawaian *</label>
                <select v-model="form.kepegawaian" class="field">
                  <option value="KONTRAK">KONTRAK</option>
                  <option value="CALON PEGAWAI">CALON PEGAWAI</option>
                  <option value="PEGAWAI TETAP">PEGAWAI TETAP</option>
                </select>
              </div>
              <div>
                <label class="label">Jenis Pegawai *</label>
                <select v-model="form.jenis_pegawai" class="field">
                  <option value="TENDIK">TENDIK</option>
                  <option value="DOSEN TETAP">DOSEN TETAP</option>
                  <option value="TENAGA PENUNJANG">TENAGA PENUNJANG</option>
                  <option value="DOSEN TIDAK TETAP">DOSEN TIDAK TETAP</option>
                </select>
              </div>
              <div>
                <label class="label">NIPY</label>
                <input v-model="form.nipy" class="field" />
              </div>
              <div>
                <label class="label">NIDN</label>
                <input v-model="form.nidn" maxlength="12" class="field" />
              </div>
              <div>
                <label class="label">Tahun Masuk *</label>
                <input v-model="form.tahun_masuk" maxlength="4" class="field" />
                <p v-if="form.errors.tahun_masuk" class="error">
                  {{ form.errors.tahun_masuk }}
                </p>
              </div>

              <div
                class="flex items-center justify-between rounded-xl border border-slate-200 p-4"
              >
                <div>
                  <p class="text-sm font-semibold text-slate-700">Status Aktif</p>
                  <p class="text-xs text-slate-500">Pegawai masih aktif bekerja</p>
                </div>
                <button
                  type="button"
                  @click="form.is_active = !form.is_active"
                  :class="form.is_active ? 'bg-green-700' : 'bg-slate-300'"
                  class="relative h-6 w-11 rounded-full transition"
                >
                  <span
                    :class="form.is_active ? 'translate-x-5' : 'translate-x-1'"
                    class="absolute left-0 top-1 h-4 w-4 rounded-full bg-white transition"
                  ></span>
                </button>
              </div>

              <div
                class="flex items-center justify-between rounded-xl border border-slate-200 p-4"
              >
                <div>
                  <p class="text-sm font-semibold text-slate-700">Status Dosen</p>
                  <p class="text-xs text-slate-500">Penanda pegawai dosen</p>
                </div>
                <button
                  type="button"
                  @click="form.is_dosen = !form.is_dosen"
                  :class="form.is_dosen ? 'bg-green-700' : 'bg-slate-300'"
                  class="relative h-6 w-11 rounded-full transition"
                >
                  <span
                    :class="form.is_dosen ? 'translate-x-5' : 'translate-x-1'"
                    class="absolute left-0 top-1 h-4 w-4 rounded-full bg-white transition"
                  ></span>
                </button>
              </div>
            </div>
          </section>

          <!-- RIWAYAT -->
          <section v-else>
            <div
              class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
            >
              <div>
                <h3 class="text-lg font-bold text-slate-800">
                  Riwayat {{ judulTab(activeTab) }}
                </h3>
                <p class="text-sm text-slate-500">
                  Kelola data riwayat {{ judulTab(activeTab).toLowerCase() }} pegawai.
                </p>
              </div>
              <button
                type="button"
                @click="bukaTambah"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-900"
              >
                <Plus :size="17" />
                Tambah {{ judulTab(activeTab) }}
              </button>
            </div>

            <div
              v-if="activeTab === 'serdos'"
              class="mb-5 flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50 p-4"
            >
              <BadgeCheck :size="22" class="mt-0.5 shrink-0 text-blue-700" />
              <div>
                <p class="text-sm font-semibold text-blue-900">Data Sertifikasi Dosen</p>
                <p class="mt-1 text-xs leading-relaxed text-blue-700">
                  Bagian ini khusus untuk dosen tetap dan dosen tidak tetap. Kelola tahun
                  sertifikasi, nomor SK Serdos, tunjangan, dan status sertifikasi dosen.
                </p>
              </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
              <table class="w-full min-w-[750px] text-left text-sm">
                <thead class="bg-green-50 text-xs uppercase tracking-wide text-green-900">
                  <tr>
                    <th v-for="column in kolomAktif" :key="column.key" class="px-4 py-3">
                      {{ column.label }}
                    </th>
                    <th class="px-4 py-3 text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr
                    v-for="item in daftarRiwayat"
                    :key="item[configAktif.primary]"
                    class="hover:bg-slate-50"
                  >
                    <td
                      v-for="column in kolomAktif"
                      :key="column.key"
                      class="px-4 py-3 text-slate-600"
                    >
                      <template v-if="column.file">
                        <button
                          v-if="item[column.key]"
                          type="button"
                          @click="bukaDokumen(item[column.key], activeTab)"
                          class="inline-flex items-center gap-2 rounded-lg bg-green-50 px-3 py-2 text-xs font-semibold text-green-700 transition hover:bg-green-100"
                        >
                          <Eye :size="15" />
                          Lihat Berkas
                        </button>
                        <span v-else class="text-slate-400">-</span>
                      </template>

                      <template v-else-if="column.status">
                        <span
                          :class="
                            Number(item[column.key]) === 1
                              ? 'bg-green-100 text-green-700'
                              : 'bg-red-100 text-red-700'
                          "
                          class="rounded-full px-2 py-1 text-xs font-semibold"
                        >
                          {{ Number(item[column.key]) === 1 ? "Aktif" : "Tidak Aktif" }}
                        </span>
                      </template>

                      <template v-else-if="column.serdosStatus">
                        <span
                          :class="
                            item.status === 'Aktif'
                              ? 'bg-green-100 text-green-700'
                              : 'bg-red-100 text-red-700'
                          "
                          class="rounded-full px-2 py-1 text-xs font-semibold"
                        >
                          {{ item.status ?? "-" }}
                        </span>
                      </template>

                      <template v-else-if="column.date">
                        {{ formatTanggal(item[column.key]) }}
                      </template>

                      <template v-else>
                        {{ nilaiKolom(item, column) }}
                      </template>
                    </td>

                    <td class="px-4 py-3 text-center">
                      <div class="flex justify-center gap-2">
                        <button
                          type="button"
                          @click="bukaEdit(item)"
                          class="rounded-lg p-2 text-blue-600 hover:bg-blue-50"
                          title="Edit"
                        >
                          <Pencil :size="16" />
                        </button>
                        <button
                          type="button"
                          @click="hapusRiwayat(item)"
                          class="rounded-lg p-2 text-red-600 hover:bg-red-50"
                          title="Hapus"
                        >
                          <Trash2 :size="16" />
                        </button>
                      </div>
                    </td>
                  </tr>

                  <tr v-if="daftarRiwayat.length === 0">
                    <td :colspan="kolomAktif.length + 1" class="px-4 py-12 text-center">
                      <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-50 text-green-700"
                      >
                        <Files :size="23" />
                      </div>
                      <p class="mt-3 font-semibold text-slate-700">
                        Belum ada riwayat {{ judulTab(activeTab).toLowerCase() }}
                      </p>
                      <p class="mt-1 text-sm text-slate-400">
                        Klik tombol Tambah untuk memasukkan data.
                      </p>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>
        </div>
      </div>

      <!-- FOOTER -->
      <div
        class="flex flex-col-reverse justify-between gap-3 sm:flex-row sm:items-center"
      >
        <Link
          href="/pegawai"
          class="text-sm font-medium text-slate-500 hover:text-green-800"
        >
          <span class="inline-flex items-center gap-2">
            <ArrowLeft :size="16" />
            Kembali ke daftar pegawai
          </span>
        </Link>
        <button
          type="button"
          @click="simpanPegawai"
          :disabled="form.processing"
          class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-800 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-green-900 disabled:opacity-50"
        >
          <Save :size="17" />
          {{ form.processing ? "Menyimpan..." : "Simpan Perubahan Pegawai" }}
        </button>
      </div>
    </div>

    <!-- MODAL RIWAYAT -->
    <div
      v-if="modalRiwayat"
      class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4 backdrop-blur-sm"
      @click.self="tutupModal"
    >
      <div
        class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl"
      >
        <div
          class="flex items-center justify-between border-b border-slate-100 px-6 py-5"
        >
          <div>
            <h3 class="text-lg font-bold text-slate-800">
              {{ modeRiwayat === "create" ? "Tambah" : "Edit" }}
              Riwayat {{ judulTab(activeTab) }}
            </h3>
            <p class="mt-1 text-xs text-slate-500">Lengkapi informasi riwayat pegawai.</p>
          </div>
          <button
            type="button"
            @click="tutupModal"
            class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
          >
            <X :size="20" />
          </button>
        </div>

        <form @submit.prevent="simpanRiwayat">
          <div class="max-h-[65vh] space-y-5 overflow-y-auto p-6">
            <div v-for="field in configAktif.fields" :key="field.key">
              <label class="label">
                {{ field.label }}
                <span v-if="field.required" class="text-red-500">*</span>
              </label>

              <select
                v-if="field.type === 'select' && field.ref"
                v-model="riwayatForm[field.key]"
                class="field"
              >
                <option value="">Pilih {{ field.label }}</option>
                <option
                  v-for="item in referensiMap[field.ref].data"
                  :key="referensiValue(item, field.ref)"
                  :value="referensiValue(item, field.ref)"
                >
                  {{ referensiLabel(item, field.ref) }}
                </option>
              </select>

              <select
                v-else-if="field.type === 'select'"
                v-model="riwayatForm[field.key]"
                class="field"
              >
                <option
                  v-for="option in field.options"
                  :key="option.value"
                  :value="option.value"
                >
                  {{ option.label }}
                </option>
              </select>

              <textarea
                v-else-if="field.type === 'textarea'"
                v-model="riwayatForm[field.key]"
                rows="3"
                class="field"
              ></textarea>

              <!-- INPUT FILE -->
              <div v-else-if="field.type === 'file'">
                <div class="space-y-3">
                  <label
                    class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-green-300 bg-green-50/50 p-4 hover:bg-green-50"
                  >
                    <Upload class="shrink-0 text-green-700" :size="22" />
                    <div class="min-w-0 flex-1">
                      <p class="text-sm font-semibold text-green-800">
                        Pilih file dokumen
                      </p>
                      <p class="text-xs text-slate-500">
                        PDF, JPG, JPEG atau PNG. Maksimal 5 MB.
                      </p>
                      <p
                        v-if="riwayatForm[field.key]"
                        class="mt-1 truncate text-xs font-semibold text-green-700"
                      >
                        {{ riwayatForm[field.key].name }}
                      </p>
                    </div>
                    <input
                      type="file"
                      accept=".pdf,.jpg,.jpeg,.png"
                      class="hidden"
                      @change="
                        (event) => {
                          const file = event.target.files?.[0] ?? null;
                          if (file && file.size > 5 * 1024 * 1024) {
                            showToast('Ukuran file maksimal 5 MB.', 'error');
                            event.target.value = '';
                            return;
                          }
                          riwayatForm[field.key] = file;
                        }
                      "
                    />
                  </label>

                  <!-- FILE LAMA -->
                  <div
                    v-if="modeRiwayat === 'edit' && itemEdit?.[field.key]"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3"
                  >
                    <div class="flex min-w-0 items-center gap-2">
                      <FileText :size="18" class="shrink-0 text-green-700" />
                      <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-700">
                          Dokumen saat ini
                        </p>
                        <p class="truncate text-xs text-slate-500">
                          {{ itemEdit[field.key] }}
                        </p>
                      </div>
                    </div>
                    <button
                      type="button"
                      @click="bukaDokumen(itemEdit[field.key], activeTab)"
                      class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-green-700 px-3 py-2 text-xs font-semibold text-white hover:bg-green-800"
                    >
                      <Eye :size="14" />
                      Lihat Berkas
                    </button>
                  </div>
                </div>
              </div>

              <input
                v-else
                v-model="riwayatForm[field.key]"
                :type="field.type"
                :required="field.required ?? false"
                :min="field.type === 'number' ? 0 : undefined"
                class="field"
              />

              <p v-if="riwayatForm.errors[field.key]" class="error">
                {{ riwayatForm.errors[field.key] }}
              </p>
            </div>
          </div>

          <div
            class="flex flex-col-reverse justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row"
          >
            <button
              type="button"
              @click="tutupModal"
              class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="riwayatForm.processing"
              class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-900 disabled:opacity-50"
            >
              <Save :size="16" />
              {{ riwayatForm.processing ? "Menyimpan..." : "Simpan Riwayat" }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="modalHapus"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
        @click.self="tutupKonfirmasiHapus"
      >
        <Transition
          appear
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="translate-y-3 scale-95 opacity-0"
          enter-to-class="translate-y-0 scale-100 opacity-100"
        >
          <div
            v-if="modalHapus"
            class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
          >
            <div class="flex items-start gap-4 p-6">
              <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-red-50 text-red-600"
              >
                <Trash2 :size="24" />
              </div>
              <div class="min-w-0 flex-1">
                <h3 class="text-lg font-bold text-slate-800">
                  Hapus Riwayat {{ judulTab(activeTab) }}?
                </h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-500">
                  Anda akan menghapus data riwayat ini secara permanen. Tindakan ini tidak
                  dapat dibatalkan.
                </p>
              </div>
              <button
                type="button"
                @click="tutupKonfirmasiHapus"
                :disabled="hapusProcessing"
                class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 disabled:opacity-50"
              >
                <X :size="19" />
              </button>
            </div>

            <div
              v-if="itemHapus"
              class="mx-6 rounded-xl border border-red-100 bg-red-50/60 p-4"
            >
              <div
                class="mb-2 flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-red-700"
              >
                <Files :size="15" />
                Data yang akan dihapus
              </div>

              <template v-if="activeTab === 'serdos'">
                <p class="text-sm font-semibold text-slate-800">
                  Sertifikasi Dosen Tahun {{ itemHapus.tahun ?? "-" }}
                </p>
                <p class="mt-1 break-words text-xs text-slate-600">
                  Nomor SK: {{ itemHapus.sk_serdos ?? "-" }}
                </p>
              </template>

              <template v-else-if="activeTab === 'pendidikan'">
                <p class="text-sm font-semibold text-slate-800">
                  {{ itemHapus.nama_sekolah ?? "-" }}
                </p>
                <p class="mt-1 text-xs text-slate-600">{{ itemHapus.jurusan ?? "-" }}</p>
              </template>

              <template v-else-if="activeTab === 'dokumen'">
                <p class="text-sm font-semibold text-slate-800">
                  {{ namaReferensi("dokumen", itemHapus.dokumen_id) }}
                </p>
                <p class="mt-1 break-all text-xs text-slate-600">
                  {{ itemHapus.nama_dokumen ?? "Tidak ada file" }}
                </p>
                <p class="mt-1 text-xs text-slate-600">
                  {{ itemHapus.keterangan ?? "-" }}
                </p>
              </template>

              <template v-else>
                <p class="text-sm font-semibold text-slate-800">
                  {{
                    itemHapus.no_sk ??
                    itemHapus.bagian ??
                    itemHapus.nama ??
                    judulTab(activeTab)
                  }}
                </p>
                <p class="mt-1 text-xs text-slate-600">
                  {{
                    itemHapus.tgl_sk
                      ? formatTanggal(itemHapus.tgl_sk)
                      : itemHapus.tmt_sk
                      ? formatTanggal(itemHapus.tmt_sk)
                      : "Data riwayat pegawai"
                  }}
                </p>
              </template>
            </div>

            <div
              class="mt-6 flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end"
            >
              <button
                type="button"
                @click="tutupKonfirmasiHapus"
                :disabled="hapusProcessing"
                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50"
              >
                Batal
              </button>
              <button
                type="button"
                @click="prosesHapusRiwayat"
                :disabled="hapusProcessing"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60"
              >
                <Trash2 v-if="!hapusProcessing" :size="16" />
                <span
                  v-else
                  class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                ></span>
                {{ hapusProcessing ? "Menghapus..." : "Ya, Hapus Data" }}
              </button>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>

    <!-- TOAST -->
    <Transition
      enter-active-class="transition duration-300"
      enter-from-class="translate-y-3 opacity-0"
      enter-to-class="translate-y-0 opacity-100"
      leave-active-class="transition duration-200"
      leave-from-class="opacity-100"
      leave-to-class="translate-y-3 opacity-0"
    >
      <div
        v-if="toast.show"
        class="fixed right-5 top-5 z-[110] flex max-w-sm items-center gap-3 rounded-xl px-5 py-4 text-sm font-semibold text-white shadow-xl"
        :class="toast.type === 'success' ? 'bg-green-700' : 'bg-red-600'"
      >
        <span>{{ toast.message }}</span>
        <button type="button" @click="toast.show = false">
          <X :size="17" />
        </button>
      </div>
    </Transition>
  </DashboardLayout>
</template>

<style scoped>
.label {
  display: block;
  margin-bottom: 7px;
  font-size: 13px;
  font-weight: 600;
  color: #475569;
}

.field {
  width: 100%;
  min-height: 43px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: white;
  padding: 10px 12px;
  font-size: 13px;
  color: #334155;
  outline: none;
  transition: border-color 0.2s, box-shadow 0.2s;
}

.field:focus {
  border-color: #15803d;
  box-shadow: 0 0 0 3px rgba(21, 128, 61, 0.1);
}

.field::placeholder {
  color: #94a3b8;
}

.error {
  margin-top: 5px;
  font-size: 12px;
  color: #dc2626;
}
</style>
