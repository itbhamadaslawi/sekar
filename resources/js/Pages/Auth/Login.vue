
<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import Spinner from '../../Components/Spinner.vue';


const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Login SEKAR" />

    <SplashScreen />

  <main class="min-h-screen bg-[#FFFDF2] lg:grid lg:grid-cols-2">

        <!-- LEFT: ILLUSTRATION PANEL -->
        <section
    class="relative hidden min-h-screen flex-col items-center justify-center
           overflow-hidden bg-gradient-to-br from-[#EAF5E9]
           via-[#F1F8E8] to-[#FFF6D8]
           px-6 py-10
           lg:sticky lg:top-0 lg:flex lg:h-screen
           lg:border-r lg:border-[#F1E7BD] lg:px-12 lg:py-12"
>
            <!-- Decorative background -->
            <div
                class="pointer-events-none absolute -left-28 -top-28
                       h-80 w-80 rounded-full bg-green-300/20 blur-3xl"
            ></div>

            <div
                class="pointer-events-none absolute -bottom-32 -right-24
                       h-96 w-96 rounded-full bg-yellow-300/25 blur-3xl"
            ></div>

            <div
                class="pointer-events-none absolute right-10 top-12
                       h-24 w-24 rounded-full border border-green-700/10
                       sm:right-20 sm:top-16 sm:h-36 sm:w-36"
            ></div>

            <div
                class="pointer-events-none absolute bottom-12 left-10
                       h-16 w-16 rounded-full border border-yellow-600/20
                       sm:bottom-20 sm:left-20 sm:h-24 sm:w-24"
            ></div>

            <!-- Illustration -->
            <div class="relative z-10 mx-auto flex w-full max-w-xl flex-col items-center">

                <img
                    src="/images/logo/login.png"
                    alt="Ilustrasi Sistem Kepegawaian SEKAR"
                    class="h-auto w-full max-h-[250px] object-contain
                           drop-shadow-[0_15px_20px_rgba(22,101,52,0.08)]
                           sm:max-h-[340px]
                           lg:max-h-[500px]
                           xl:max-h-[570px]"
                />

                <!-- Branding -->
                
            </div>

          

        </section>

        <!-- RIGHT: LOGIN PANEL -->
        <section
            class="relative flex min-h-screen flex-col justify-center
                   border-t border-[#F1E7BD]
                   bg-[#FFFDF2]
                   px-6 py-10
                   sm:px-12 sm:py-14
                   lg:border-l lg:border-t-0
                   lg:border-[#F1E7BD]
                   lg:px-12
                   xl:px-20 2xl:px-28"
        >
            <div class="mx-auto w-full max-w-md">

                <!-- Heading -->
                <div class="mb-8 sm:mb-10">

                    <p class="mb-3 flex items-center text-xs font-semibold tracking-[0.2em] text-green-800">
                        SELAMAT DATANG
                        <span class="ml-2 inline-block h-1.5 w-1.5 rounded-full bg-yellow-500"></span>
                    </p>

                    <h1 class="text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">
                        Masuk ke akun Anda
                    </h1>

                    <p class="mt-3 text-sm leading-6 text-gray-600">
                        Gunakan akun kepegawaian Anda untuk mengakses
                        sistem SEKAR.
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-5 sm:space-y-6">

                    <!-- Email -->
                    <div>
                        <label
                            for="email"
                            class="mb-2 block text-sm font-medium text-gray-700"
                        >
                            Email
                        </label>

                        <div class="relative">
                            <svg
                                class="absolute left-4 top-1/2 h-5 w-5
                                       -translate-y-1/2 text-gray-400"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <path d="m3 7 9 6 9-6"/>
                            </svg>

                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                autocomplete="username"
                                required
                                placeholder="nama@institusi.ac.id"
                                class="h-12 w-full rounded-lg border border-[#E8DFC2]
                                       bg-white pl-12 pr-4 text-sm text-gray-800
                                       outline-none transition
                                       placeholder:text-gray-400
                                       focus:border-green-600 focus:ring-4
                                       focus:ring-green-600/10"
                                :class="{
                                    'border-red-500 focus:border-red-500 focus:ring-red-500/10':
                                        form.errors.email
                                }"
                            />
                        </div>

                        <p
                            v-if="form.errors.email"
                            class="mt-2 text-xs text-red-600"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Password -->
                    <div>
                        <label
                            for="password"
                            class="mb-2 block text-sm font-medium text-gray-700"
                        >
                            Password
                        </label>

                        <div class="relative">
                            <svg
                                class="absolute left-4 top-1/2 h-5 w-5
                                       -translate-y-1/2 text-gray-400"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <rect x="4" y="10" width="16" height="11" rx="2"/>
                                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                                <path d="M12 14v3"/>
                            </svg>

                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                required
                                placeholder="Masukkan password"
                                class="h-12 w-full rounded-lg border border-[#E8DFC2]
                                       bg-white pl-12 pr-12 text-sm text-gray-800
                                       outline-none transition
                                       placeholder:text-gray-400
                                       focus:border-green-600 focus:ring-4
                                       focus:ring-green-600/10"
                                :class="{
                                    'border-red-500 focus:border-red-500 focus:ring-red-500/10':
                                        form.errors.password
                                }"
                            />

                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-4 top-1/2
                                       -translate-y-1/2 text-gray-400
                                       transition hover:text-green-700"
                                :aria-label="
                                    showPassword
                                        ? 'Sembunyikan password'
                                        : 'Tampilkan password'
                                "
                            >
                                <svg
                                    v-if="!showPassword"
                                    class="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>

                                <svg
                                    v-else
                                    class="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="m3 3 18 18"/>
                                    <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                    <path d="M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a15 15 0 0 1-4 4.5"/>
                                    <path d="M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.4 0 2.7-.3 3.8-.8"/>
                                </svg>
                            </button>
                        </div>

                        <p
                            v-if="form.errors.password"
                            class="mt-2 text-xs text-red-600"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Remember -->
                    <div class="flex items-center justify-between">
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-600">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-gray-300
                                       text-green-700 focus:ring-green-600"
                            />
                            Ingat saya
                        </label>
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="flex h-12 w-full items-center justify-center gap-3
                               rounded-lg bg-green-700 px-4 text-sm font-semibold
                               text-white shadow-sm transition
                               hover:bg-green-800
                               focus:outline-none focus:ring-4
                               focus:ring-green-700/20
                               disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <Spinner v-if="form.processing" />

                        <span>
                            {{ form.processing ? 'Memproses...' : 'Masuk ke Sistem' }}
                        </span>
                    </button>

                </form>

                <!-- Information -->
                <div
                    class="mt-7 flex items-start gap-3 rounded-lg
                           border border-[#F1E7BD] bg-[#FFF9DF]
                           p-4 sm:mt-8"
                >
                    <svg
                        class="mt-0.5 h-5 w-5 shrink-0 text-green-700"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 11v5m0-8h.01"/>
                    </svg>

                    <p class="text-xs leading-5 text-green-900">
                        Gunakan akun yang telah terdaftar pada sistem
                        kepegawaian SEKAR. Hubungi administrator apabila
                        Anda mengalami kendala saat masuk.
                    </p>
                </div>

            </div>

            <!-- Right Footer -->
            <footer class="mt-10 text-center sm:mt-12">
                <p class="text-xs leading-5 text-gray-500">
                    &copy; {{ new Date().getFullYear() }}
                    SEKAR · Universitas Bhamada Slawi
                </p>

                <p class="mt-1 text-[11px] text-gray-500">
                    UPT Sistem Informasi dan Teknologi
                </p>
            </footer>

        </section>

    </main>
</template>
