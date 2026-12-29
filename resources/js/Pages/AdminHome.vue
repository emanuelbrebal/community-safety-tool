<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Check, Inbox, Plus, TriangleAlert } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/ui/Button.vue';
import PublicationCard from '@/components/app/PublicationCard.vue';
import VotingList from '@/components/app/VotingList.vue';
import { FILTERS, countBy } from '@/components/app/feedFilters';
import { urgencyLevel } from '@/components/app/urgency';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    admin: Object,
    admin_community_id: Number,
    publications: { type: Array, default: () => [] },
    community: String,
    unpublished: { type: Array, default: () => [] },
});

const createHref = route('redirectCreatePublication');
const membersHref = route('redirectListUsers');
const filter = ref('open');

const count = (key) => countBy(props.publications, key);

// Fila: mais urgentes primeiro, depois os mais recentes.
const queue = computed(() =>
    props.publications
        .filter(FILTERS[filter.value].test)
        .sort(
            (a, b) =>
                Number(a.solved) - Number(b.solved) ||
                (urgencyLevel(b.urgency)?.id ?? 0) - (urgencyLevel(a.urgency)?.id ?? 0) ||
                new Date(b.created_at) - new Date(a.created_at),
        ),
);

const queueTitle = computed(() => ({ open: 'Fila de moderação', urgent: 'Alta e crítica', solved: 'Resolvidos', all: 'Todos os avisos' })[filter.value]);

const tile = 'flex rounded-card border-2 bg-surface p-5 text-left transition-colors sm:p-6';
const pressed = (key) => (filter.value === key ? 'outline-3 outline-offset-2 outline-ink' : '');
</script>

<template>
    <Head title="Painel do síndico" />
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1.5">
            <p class="eyebrow">{{ community ?? 'Sua comunidade' }} · moderação</p>
            <h1 class="display text-[clamp(2.4rem,6vw,3.6rem)]">Olá, {{ admin?.first_name ?? 'síndico' }}</h1>
        </div>
        <Button :href="createHref" size="lg" class="hidden lg:inline-flex"><Plus aria-hidden="true" /> Nova publicação</Button>
    </header>

    <section aria-label="Resumo da comunidade" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <button
            type="button"
            :aria-pressed="String(filter === 'open')"
            :class="[tile, pressed('open'), 'col-span-2 items-end justify-between gap-4 border-line hover:border-ink']"
            @click="filter = 'open'"
        >
            <span class="flex flex-col gap-1">
                <span class="font-semibold">Avisos abertos</span>
                <span class="text-sm text-muted">ativos e ainda não resolvidos</span>
            </span>
            <span class="display text-[5.5rem] leading-[0.85] tabular-nums">{{ count('open') }}</span>
        </button>

        <button
            type="button"
            :aria-pressed="String(filter === 'urgent')"
            :class="[tile, pressed('urgent'), 'flex-col justify-between gap-4 border-alert hover:bg-alert/5']"
            @click="filter = 'urgent'"
        >
            <span class="inline-flex items-center gap-2 font-bold text-alert">
                <TriangleAlert class="size-5" stroke-width="2.5" aria-hidden="true" /> Alta e crítica
            </span>
            <span class="display text-6xl leading-[0.85] tabular-nums">{{ count('urgent') }}</span>
        </button>

        <Link
            :href="membersHref"
            :class="[tile, 'flex-col justify-between gap-4 border-brand bg-brand! text-brand-ink no-underline hover:bg-brand-hover!']"
        >
            <span class="font-bold">Membros</span>
            <span class="display inline-flex items-center gap-2 text-2xl sm:text-3xl">Ver, editar e banir <ArrowRight class="size-7" aria-hidden="true" /></span>
        </Link>

        <button
            type="button"
            :aria-pressed="String(filter === 'solved')"
            :class="[tile, pressed('solved'), 'col-span-2 items-center justify-between gap-4 border-line hover:border-ink lg:col-span-2']"
            @click="filter = 'solved'"
        >
            <span class="inline-flex items-center gap-2 font-semibold">
                <Check class="size-5 text-urg-low-edge" stroke-width="2.5" aria-hidden="true" /> Resolvidos ou encaminhados
            </span>
            <span class="display text-5xl leading-none tabular-nums">{{ count('solved') }}</span>
        </button>

        <button
            type="button"
            :aria-pressed="String(filter === 'all')"
            :class="[tile, pressed('all'), 'col-span-2 items-center justify-between gap-4 border-line hover:border-ink']"
            @click="filter = 'all'"
        >
            <span class="font-semibold">Todos do último mês</span>
            <span class="display text-5xl leading-none tabular-nums">{{ publications.length }}</span>
        </button>
    </section>

    <VotingList :publications="unpublished" moderator />

    <section aria-labelledby="fila" class="flex flex-col gap-4">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="fila" class="display text-3xl">{{ queueTitle }}</h2>
            <p class="text-sm text-muted">Mais urgentes primeiro. Só você vê quem publicou os avisos anônimos.</p>
        </div>

        <div v-if="queue.length" class="grid gap-5 [grid-template-columns:repeat(auto-fill,minmax(min(100%,460px),1fr))]">
            <PublicationCard v-for="p in queue" :key="p.id" :publication="p" moderator heading-level="h3" />
        </div>
        <div v-else class="flex flex-col items-center gap-3 rounded-card border-2 border-dashed border-field/60 bg-surface px-6 py-12 text-center">
            <Inbox class="size-10 text-muted" aria-hidden="true" />
            <p class="display text-2xl">Nada por aqui.</p>
            <p class="text-muted">Nenhum aviso neste grupo agora.</p>
        </div>
    </section>
</template>
