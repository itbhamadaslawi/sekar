
<script setup>
import { Head, Link } from "@inertiajs/vue3";
</script>

<template>
  <Head title="Halaman Tidak Ditemukan" />

  <div
    class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#F8FAF6] px-5 py-12"
  >
    <!-- Decorative Background -->
    <div
      class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-green-100/60 blur-3xl"
    ></div>
    <div
      class="absolute -bottom-32 -left-32 h-96 w-96 rounded-full bg-yellow-100/60 blur-3xl"
    ></div>

    <div class="relative z-10 w-full max-w-xl text-center">
      <!-- Logo -->
      <div class="mb-10 flex justify-center">
        <img
          src="/images/logo/logo-bhamada-sm.png"
          alt="Logo Universitas Bhamada"
          class="h-16 w-auto object-contain"
        />
      </div>

      <!-- 404 Illustration -->
      <div class="relative mb-7">
        <h1
          class="select-none text-[130px] font-black leading-none tracking-tighter text-[#14532D] sm:text-[180px]"
        >
          404
        </h1>

        <div
          class="absolute -right-1 top-0 flex h-12 w-12 rotate-12 items-center justify-center rounded-2xl bg-[#EAB308] shadow-lg shadow-yellow-900/10 sm:right-12 sm:h-16 sm:w-16"
        >
          <svg
            class="h-7 w-7 text-[#14532D] sm:h-9 sm:w-9"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
          >
            <circle cx="11" cy="11" r="7" />
            <path d="m16 16 5 5M11 8v4M11 15h.01" />
          </svg>
        </div>
      </div>

      <!-- Message -->
      <div class="mx-auto max-w-md">
        <p
          class="mb-3 text-xs font-bold uppercase tracking-[0.25em] text-[#B38A00]"
        >
          Page Not Found
        </p>

        <h2 class="text-2xl font-bold text-slate-800 sm:text-3xl">
          Halaman Tidak Ditemukan
        </h2>

        <p class="mt-4 text-sm leading-7 text-slate-500 sm:text-base">
          Maaf, halaman yang Anda cari tidak tersedia, mungkin telah dipindahkan
          atau alamat yang dimasukkan tidak benar.
        </p>
      </div>

      <!-- Actions -->
      <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
        <button
          type="button"
          @click="$inertia.visit('/dashboard')"
          class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#14532D] px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-green-900/15 transition hover:-translate-y-0.5 hover:bg-[#166534] sm:w-auto"
        >
          <svg
            class="h-4 w-4"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
          >
            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z" />
          </svg>
          Kembali ke Dashboard
        </button>

        
      </div>

      <!-- Footer -->
      <div class="mt-16 border-t border-slate-200/80 pt-6">
        <p class="text-[10px] font-semibold tracking-[0.15em] text-slate-400">
          SISEKAR
        </p>
        <p class="mt-1 text-[10px] text-slate-400">
          Sistem Informasi Kepegawaian
        </p>
        <p class="mt-2 text-[10px] text-slate-400">
          © {{ new Date().getFullYear() }} Universitas Bhamada Slawi
        </p>
      </div>
    </div>
  </div>
</template>
