
<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

const visible = ref(true);
let hideTimer;

onMounted(() => {
    hideTimer = setTimeout(() => {
        visible.value = false;
    }, 2000);
});

onUnmounted(() => {
    clearTimeout(hideTimer);
});
</script>

<template>
    <Transition name="splash">
        <div
            v-if="visible"
            class="fixed inset-0 z-[99999] flex flex-col items-center justify-center bg-[#FFFDF2]"
        >
            <div class="splash-content flex flex-col items-center text-center">

                <!-- Logo Bhamada -->
                <img
                    src="/images/logo/logo-bhamada-sm.png"
                    alt="Logo Universitas Bhamada Slawi"
                    class="mb-6 h-28 w-auto max-w-[220px] object-contain sm:h-32"
                />

                <!-- Identitas Sistem -->
                <h1 class="text-xl font-bold tracking-[0.18em] text-[#166534] sm:text-2xl">
                    SEKAR
                </h1>

                <p class="mt-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-[#78716C] sm:text-xs">
                    Sistem Informasi Kepegawaian
                </p>

                <!-- Loading Line -->
                <div class="mx-auto mt-8 h-[2px] w-32 overflow-hidden rounded-full bg-[#E7E5D4]">
                    <div class="progress-line h-full rounded-full bg-[#15803D]"></div>
                </div>

                <p class="mt-4 text-[10px] font-medium tracking-widest text-[#A8A29E]">
                    UNIVERSITAS BHAMADA SLAWI
                </p>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.splash-content {
    animation: reveal 0.8s ease-out both;
}

.progress-line {
    animation: loading 1.5s ease-in-out forwards;
}

.splash-leave-active {
    transition: opacity 0.6s ease, transform 0.6s ease;
}

.splash-leave-to {
    opacity: 0;
    transform: scale(1.03);
}

@keyframes reveal {
    from {
        opacity: 0;
        transform: translateY(15px) scale(0.96);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes loading {
    from {
        width: 0;
    }

    to {
        width: 100%;
    }
}
</style>
