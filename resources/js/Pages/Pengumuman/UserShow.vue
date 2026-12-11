<script setup>
import { Head, Link } from "@inertiajs/vue3";
import DashboardLayout from "../../Layouts/DashboardLayout.vue";
import {
  ArrowLeft,
  CalendarDays,
  Megaphone,
  UserRound,
  Paperclip,
  Download,
  FileText,
} from "lucide-vue-next";

defineOptions({
  layout: DashboardLayout,
});

defineProps({
  pengumuman: {
    type: Object,
    required: true,
  },
});

const formatTanggal = (tanggal) => {
  if (!tanggal) return "-";

  const date = new Date(`${String(tanggal).substring(0, 10)}T00:00:00`);

  if (Number.isNaN(date.getTime())) return tanggal;

  return new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(date);
};

const formatUkuran = (bytes) => {
  if (!bytes) return "";

  return (bytes / 1024 / 1024).toFixed(2) + " MB";
};
</script>

<template>
  <Head :title="pengumuman.judul || 'Detail Pengumuman'" />

  <div class="space-y-6 pb-10">
    <!-- HEADER -->
    <section
      class="relative overflow-hidden rounded-2xl bg-[#14532D] p-6 text-white sm:p-8"
    >
      <div
        class="absolute -right-12 -top-16 h-56 w-56 rounded-full border-[30px] border-white/5"
      ></div>

      <div class="relative z-10">
        <Link
          href="/pengumuman"
          class="mb-5 inline-flex items-center gap-2 text-xs font-medium text-green-100 transition hover:text-white"
        >
          <ArrowLeft class="h-4 w-4" />
          Kembali ke Pengumuman
        </Link>

        <div class="flex items-center gap-3">
          <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/10">
            <Megaphone class="h-6 w-6 text-[#FDE68A]" />
          </div>

          <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-green-100">
              Informasi Institusi
            </p>
            <h1 class="mt-1 text-xl font-bold sm:text-2xl">Detail Pengumuman</h1>
          </div>
        </div>
      </div>
    </section>

    <!-- ISI PENGUMUMAN -->
    <article class="overflow-hidden rounded-2xl border border-[#E8EDE5] bg-white">
      <div class="border-b border-slate-100 p-5 sm:p-8">
        <div class="flex flex-wrap items-center gap-2">
          <span
            class="rounded-full bg-green-50 px-3 py-1 text-[10px] font-bold text-green-700"
          >
            PENGUMUMAN
          </span>

          <span class="flex items-center gap-1 text-xs text-slate-400">
            <CalendarDays class="h-4 w-4" />
            {{ formatTanggal(pengumuman.tanggal) }}
          </span>
        </div>

        <h2 class="mt-5 text-xl font-bold leading-snug text-slate-800 sm:text-2xl">
          {{ pengumuman.judul }}
        </h2>

        <div class="mt-4 flex items-center gap-2 text-xs text-slate-500">
          <div
            class="flex h-8 w-8 items-center justify-center rounded-full bg-green-50 text-green-700"
          >
            <UserRound class="h-4 w-4" />
          </div>

          <div>
            <p class="text-[10px] text-slate-400">Diterbitkan oleh</p>
            <p class="font-semibold text-slate-700">
              {{ pengumuman.oleh || "Administrator" }}
            </p>
          </div>
        </div>
      </div>

      <div class="p-5 sm:p-8">
        <div class="whitespace-pre-line break-words text-sm leading-8 text-slate-700">
          {{ pengumuman.pengumuman }}
        </div>

        <!-- LAMPIRAN -->
        <div v-if="pengumuman.lampiran" class="mt-8 border-t border-slate-100 pt-6">
          <h3 class="mb-4 flex items-center gap-2 text-sm font-bold text-slate-800">
            <Paperclip class="h-4 w-4 text-green-700" />
            Lampiran Pengumuman
          </h3>

          <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4"
          >
            <div class="flex min-w-0 items-center gap-3">
              <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-green-700"
              >
                <FileText class="h-6 w-6" />
              </div>

              <div class="min-w-0">
                <p class="break-all text-sm font-semibold text-slate-700">
                  {{ pengumuman.lampiran_nama || "Lampiran" }}
                </p>
                <p class="text-xs text-slate-400">File lampiran pengumuman</p>
              </div>
            </div>

            <a
              :href="`/storage/${pengumuman.lampiran}`"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-[#14532D] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-green-800"
            >
              <Download class="h-4 w-4" />
              Unduh Lampiran
            </a>
          </div>
        </div>
      </div>
    </article>

    <!-- TOMBOL KEMBALI -->
    <div>
      <Link
        href="/pengumuman"
        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-xs font-semibold text-slate-600 transition hover:border-green-600 hover:bg-green-50 hover:text-green-700"
      >
        <ArrowLeft class="h-4 w-4" />
        Kembali ke Daftar Pengumuman
      </Link>
    </div>

    <!-- FOOTER -->
    <footer class="border-t border-slate-100 pt-5 text-center">
      <p class="text-xs text-slate-400">
        © {{ new Date().getFullYear() }} SEKAR · UNIVERSITAS BHAMADA SLAWI
      </p>
    </footer>
  </div>
</template>
