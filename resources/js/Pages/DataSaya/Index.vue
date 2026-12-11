<script setup>
import { computed } from "vue";
import { Head } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
  UserRound,
  BriefcaseBusiness,
  IdCard,
  Building2,
  Mail,
  Phone,
  MapPin,
  CalendarDays,
  ShieldCheck,
  ClipboardList,
  Info,
} from "lucide-vue-next";

const props = defineProps({
  pegawai: {
    type: Object,
    default: () => ({}),
  },
});

const data = computed(() => props.pegawai || {});

const namaLengkap = computed(() => {
  return [data.value.nama, data.value.nama_belakang].filter(Boolean).join(" ") || "-";
});

const formatTanggal = (tanggal) => {
  if (!tanggal) return "-";

  const date = new Date(`${String(tanggal).substring(0, 10)}T00:00:00`);

  if (Number.isNaN(date.getTime())) return tanggal;

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(date);
};

const formatNilai = (value) => {
  if (value === null || value === undefined || value === "") {
    return "-";
  }

  return value;
};

const identitas = computed(() => [
  { label: "NIK", value: data.value.nik },
  { label: "NIPY", value: data.value.nipy },
  { label: "NIDN", value: data.value.nidn },
  { label: "Nama Lengkap", value: namaLengkap.value },
  { label: "Tempat Lahir", value: data.value.tempat_lahir },
  {
    label: "Tanggal Lahir",
    value: formatTanggal(data.value.tanggal_lahir),
  },
  { label: "Jenis Kelamin", value: data.value.jenis_kelamin },
  { label: "Agama", value: data.value.agama },
  { label: "Alamat", value: data.value.alamat },
]);

const kepegawaian = computed(() => [
  { label: "Status Pegawai", value: data.value.status_pegawai },
  { label: "Kepegawaian", value: data.value.kepegawaian },
  { label: "Jenis Pegawai", value: data.value.jenis_pegawai },
  { label: "Departemen", value: data.value.departemen },
  { label: "Unit Kerja", value: data.value.unit_kerja },
  { label: "Jabatan", value: data.value.jabatan },
  { label: "Pendidikan Terakhir", value: data.value.pendidikan_terakhir },
]);

const kontak = computed(() => [
  { label: "Email", value: data.value.email, icon: Mail },
  { label: "Nomor HP", value: data.value.no_hp, icon: Phone },
  { label: "Alamat", value: data.value.alamat, icon: MapPin },
]);

const sections = [
  {
    title: "Identitas Pribadi",
    description: "Informasi identitas diri pegawai.",
    icon: UserRound,
  },
  {
    title: "Informasi Kepegawaian",
    description: "Informasi status dan penempatan pegawai.",
    icon: BriefcaseBusiness,
  },
];
</script>

<template>
  <Head title="Data Saya" />

  <DashboardLayout>
    <div class="space-y-6 pb-8">
      <!-- Header -->
      <div>
        <div class="flex items-center gap-2 text-sm font-medium text-green-700">
          <IdCard class="h-4 w-4" />
          Profil Pegawai
        </div>

        <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-900">Data Saya</h1>

        <p class="mt-1 text-sm text-gray-500">
          Informasi data pribadi dan kepegawaian Anda.
        </p>
      </div>

      <!-- Profil Utama -->
      <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div
          class="h-2 bg-gradient-to-r from-green-800 via-green-600 to-yellow-400"
        ></div>

        <div class="flex flex-col gap-5 p-6 sm:flex-row sm:items-center">
          <div
            class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-green-50"
          >
            <UserRound class="h-10 w-10 text-green-700" />
          </div>

          <div class="min-w-0 flex-1">
            <h2 class="text-xl font-bold text-gray-900">
              {{ namaLengkap }}
            </h2>

            <p class="mt-1 text-sm text-gray-500">
              {{ formatNilai(data.jenis_pegawai) }}
            </p>

            <div class="mt-3 flex flex-wrap gap-2">
              <span
                class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700"
              >
                <ShieldCheck class="h-3.5 w-3.5" />
                {{ formatNilai(data.status_pegawai) }}
              </span>

              <span
                class="inline-flex items-center gap-1.5 rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700"
              >
                <BriefcaseBusiness class="h-3.5 w-3.5" />
                {{ formatNilai(data.kepegawaian) }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Identitas -->
      <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-gray-100 px-5 py-4">
          <div class="rounded-xl bg-green-50 p-2">
            <UserRound class="h-5 w-5 text-green-700" />
          </div>

          <div>
            <h2 class="font-semibold text-gray-900">Identitas Pribadi</h2>
            <p class="text-xs text-gray-500">Informasi identitas diri pegawai.</p>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-x-8 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
          <div v-for="item in identitas" :key="item.label" class="min-w-0">
            <p class="text-xs font-medium text-gray-500">
              {{ item.label }}
            </p>
            <p class="mt-1 break-words text-sm font-semibold text-gray-800">
              {{ formatNilai(item.value) }}
            </p>
          </div>
        </div>
      </div>

      <!-- Kepegawaian -->
      <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-gray-100 px-5 py-4">
          <div class="rounded-xl bg-yellow-50 p-2">
            <BriefcaseBusiness class="h-5 w-5 text-yellow-700" />
          </div>

          <div>
            <h2 class="font-semibold text-gray-900">Informasi Kepegawaian</h2>
            <p class="text-xs text-gray-500">Informasi status dan penempatan pegawai.</p>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-x-8 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
          <div v-for="item in kepegawaian" :key="item.label" class="min-w-0">
            <p class="text-xs font-medium text-gray-500">
              {{ item.label }}
            </p>
            <p class="mt-1 break-words text-sm font-semibold text-gray-800">
              {{ formatNilai(item.value) }}
            </p>
          </div>
        </div>
      </div>

      <!-- Kontak -->
      <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex items-center gap-3 border-b border-gray-100 px-5 py-4">
          <div class="rounded-xl bg-blue-50 p-2">
            <Phone class="h-5 w-5 text-blue-700" />
          </div>

          <div>
            <h2 class="font-semibold text-gray-900">Informasi Kontak</h2>
            <p class="text-xs text-gray-500">Informasi komunikasi dan alamat.</p>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
          <div
            v-for="item in kontak"
            :key="item.label"
            class="flex min-w-0 items-start gap-3"
          >
            <component :is="item.icon" class="mt-0.5 h-4 w-4 shrink-0 text-green-700" />

            <div class="min-w-0">
              <p class="text-xs font-medium text-gray-500">
                {{ item.label }}
              </p>
              <p class="mt-1 break-words text-sm font-semibold text-gray-800">
                {{ formatNilai(item.value) }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Informasi -->
      <div
        class="flex items-start gap-3 rounded-xl border border-green-100 bg-green-50 p-4"
      >
        <Info class="mt-0.5 h-5 w-5 shrink-0 text-green-700" />
        <div>
          <p class="text-sm font-semibold text-green-900">Informasi Data Pegawai</p>
          <p class="mt-1 text-sm text-green-800">
            Data ini bersumber dari sistem kepegawaian. Jika terdapat informasi yang tidak
            sesuai, silakan hubungi administrator.
          </p>
        </div>
      </div>
    </div>
  </DashboardLayout>
</template>
