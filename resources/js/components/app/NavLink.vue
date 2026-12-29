<script setup>
import { Link } from '@inertiajs/vue3';

// Link que diz de onde a próxima tela vem: forward e back andam para o lado, up e down abrem e fecham.
// Aba para aba não tem direção: use fade.
const props = defineProps({
    href: { type: String, required: true },
    motion: { type: String, default: 'fade' },
});

const root = document.documentElement;
const start = () => (root.dataset.nav = props.motion);
const transition = (t) => t.finished.finally(() => delete root.dataset.nav);
</script>

<template>
    <Link :href="href" :view-transition="transition" @before="start">
        <slot />
    </Link>
</template>
