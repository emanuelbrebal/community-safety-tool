<script>
// Fora do setup: sobrevive à troca de tela, para o mesmo aviso não ser pregado de novo ao voltar.
const pinned = new Set();
</script>

<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Check, X } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';
import PublicationCard from './PublicationCard.vue';
import { useFormat } from './useFormat';

const props = defineProps({
    publications: { type: Array, default: () => [] },
    moderator: { type: Boolean, default: false },
});

const app = useFormat();
// Só o aviso que acabou de ser publicado cai no quadro, como papel sendo pregado.
const fresh = new Set(props.publications.filter((p) => p.is_mine && !pinned.has(p.id) && Date.now() - new Date(p.created_at) < 15000).map((p) => p.id));
fresh.forEach((id) => pinned.add(id));
const isNew = (p) => fresh.has(p.id);

// O aviso novo vem primeiro: no trilho, os últimos ficam fora da vista.
const ordered = computed(() => [...props.publications].sort((a, b) => Number(isNew(b)) - Number(isNew(a))));

// No app, os avisos em votação viram um trilho: o card seguinte aparece cortado e convida a arrastar.
const layout = computed(() =>
    app.value
        ? [
              'rail relative -mx-4 -mt-5 flex snap-x snap-mandatory scroll-px-4 gap-3 overflow-x-auto px-4 pt-8 pb-1 [&>*]:shrink-0 [&>*]:snap-start',
              props.publications.length > 1 ? '[&>*]:w-[88%]' : '[&>*]:w-full',
          ]
        : 'relative grid gap-5 [grid-template-columns:repeat(auto-fill,minmax(min(100%,460px),1fr))]',
);

const busy = ref(null);
const post = (name, id) => {
    busy.value = id;
    router.post(route(name, id), {}, { preserveScroll: true, onFinish: () => (busy.value = null) });
};

// Quem sai vira absolute: guarda posição e tamanho para não esticar enquanto some.
const hold = (el) => {
    const { offsetLeft, offsetTop, offsetWidth } = el;
    Object.assign(el.style, { left: `${offsetLeft}px`, top: `${offsetTop}px`, width: `${offsetWidth}px` });
};

const day = (iso) => new Date(iso).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
const status = (p) => {
    if (p.status === 'rejeitado') return 'Rejeitado pelo síndico.';
    if (p.status === 'removido') return 'Removido por denúncias dos moradores.';
    if (p.status === 'expirado') return 'Expirou sem aprovação suficiente.';
    if (p.voting.eligible < p.voting.needed) return 'Aguardando o síndico: faltam moradores para aprovar.';
    return `${p.voting.approvals} de ${p.voting.needed} aprovações necessárias. Vale até ${day(p.voting.ends_at)}.`;
};
</script>

<template>
    <section v-if="publications.length" aria-labelledby="votacao" class="flex flex-col gap-4">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="votacao" class="display text-[min(1.875rem,8.5cqi)]">{{ publications.every((p) => p.status === 'em_votacao') ? 'Em votação' : 'Fora do quadro' }}</h2>
            <p class="text-sm text-muted">Em votação, entra quando o síndico ou 3 moradores aprovarem.</p>
        </div>
        <TransitionGroup name="votacao" tag="div" :class="layout" @before-leave="hold">
            <PublicationCard v-for="p in ordered" :key="p.id" :class="isNew(p) && 'pregado'" :publication="p" :moderator="moderator" heading-level="h3">
                <template #footer>
                    <div class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t-2 border-line pt-3.5">
                        <p class="text-sm font-semibold">{{ status(p) }}</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <Button v-if="p.voting.can_reject" variant="outline" :disabled="busy === p.id" @click="post('rejectPublication', p.id)">
                                <X aria-hidden="true" /> Rejeitar<span class="sr-only">: {{ p.title }}</span>
                            </Button>
                            <Button v-if="p.voting.can_approve" :disabled="busy === p.id" @click="post('approvePublication', p.id)">
                                <Check aria-hidden="true" /> Aprovar<span class="sr-only">: {{ p.title }}</span>
                            </Button>
                            <p v-if="p.voting.has_voted" class="text-sm text-muted">Você já aprovou.</p>
                            <Button v-else-if="p.voting.can_vote" :disabled="busy === p.id" @click="post('votePublication', p.id)">
                                <Check aria-hidden="true" /> Aprovar<span class="sr-only">: {{ p.title }}</span>
                            </Button>
                        </div>
                    </div>
                </template>
            </PublicationCard>
        </TransitionGroup>
    </section>
</template>
