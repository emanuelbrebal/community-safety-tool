<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Inbox } from 'lucide-vue-next';
import MainLayout from '@/Layouts/MainLayout.vue';
import PublicationCard from '@/components/app/PublicationCard.vue';
import VotingList from '@/components/app/VotingList.vue';
import FeedFilters from '@/components/app/FeedFilters.vue';
import { FILTERS, countBy } from '@/components/app/feedFilters';

defineOptions({ layout: MainLayout });

const props = defineProps({
    user: Object,
    user_id: Number,
    publications: { type: Array, default: () => [] },
    community: String,
    unpublished: { type: Array, default: () => [] },
});

const filter = ref('all');
const options = computed(() =>
    Object.entries(FILTERS).map(([key, f]) => ({ key, label: f.label, count: countBy(props.publications, key) })),
);
// Resolvidos vão para o fim; o resto mantém a ordem do servidor (urgência, data).
const visible = computed(() =>
    props.publications.filter(FILTERS[filter.value].test).sort((a, b) => Number(a.solved) - Number(b.solved)),
);
</script>

<template>
    <Head title="Quadro de avisos" />
    <header class="flex flex-col gap-1">
        <p class="eyebrow">{{ community ?? 'Sua comunidade' }} · {{ publications.length }} {{ publications.length === 1 ? 'aviso' : 'avisos' }}</p>
        <h1 class="display text-[min(2.5rem,11.5cqi)]">O que está acontecendo</h1>
    </header>

    <VotingList :publications="unpublished" />

    <FeedFilters v-if="publications.length" v-model="filter" :options="options" />

    <section v-if="visible.length" aria-label="Avisos" class="flex flex-col gap-4">
        <PublicationCard v-for="p in visible" :key="p.id" :publication="p" />
    </section>

    <div v-else class="flex flex-col items-center gap-3 rounded-card border-2 border-dashed border-field/60 bg-surface px-6 py-14 text-center">
        <Inbox class="size-10 text-muted" aria-hidden="true" />
        <p class="display text-3xl">{{ publications.length ? 'Nada neste filtro.' : 'A comunidade está tranquila.' }}</p>
        <p class="max-w-[46ch] text-muted">
            {{ publications.length ? 'Escolha outro filtro para ver os demais avisos.' : 'Nenhum aviso no último mês. Se algo acontecer, publique para todos ficarem sabendo.' }}
        </p>
    </div>
</template>
