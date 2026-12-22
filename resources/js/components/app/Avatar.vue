<script setup>
import { computed } from 'vue';
import { cn } from '@/lib/utils';

// person = null desenha a máscara: o mesmo desenho para todo anônimo,
// sem nada derivado do autor (o servidor nem envia o autor ao morador).
const props = defineProps({
    person: { type: Object, default: null },
    size: { type: String, default: 'md' },
});

const initial = computed(() => (props.person?.first_name ?? '?').trim().charAt(0).toUpperCase());
// A foto padrão do seed não identifica ninguém: nesse caso mostra a inicial.
const photo = computed(() => {
    const url = props.person?.profile_picture_url ?? null;
    return url && !url.includes('placeholder') ? url : null;
});
const box = computed(() => (props.size === 'sm' ? 'size-8 text-sm' : 'size-10 text-base'));
</script>

<template>
    <span
        v-if="!person"
        aria-hidden="true"
        :class="cn('grid shrink-0 place-items-center rounded-full border-2 border-ink bg-line', box)"
    >
        <svg viewBox="0 0 24 24" class="size-[62%]" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round">
            <path d="M3 9c3-2 6-2 9 0 3-2 6-2 9 0v2c0 3-2 5-5 5-2 0-3-1-4-2-1 1-2 2-4 2-3 0-5-2-5-5z" />
            <circle cx="8" cy="11" r="1.4" fill="currentColor" stroke="none" />
            <circle cx="16" cy="11" r="1.4" fill="currentColor" stroke="none" />
        </svg>
    </span>
    <img v-else-if="photo" :src="photo" alt="" :class="cn('shrink-0 rounded-full object-cover', box)" />
    <span v-else aria-hidden="true" :class="cn('grid shrink-0 place-items-center rounded-full bg-brand font-bold text-brand-ink', box)">
        {{ initial }}
    </span>
</template>
