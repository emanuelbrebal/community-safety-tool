<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Check, X } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';
import PublicationCard from './PublicationCard.vue';

defineProps({
    publications: { type: Array, default: () => [] },
    moderator: { type: Boolean, default: false },
});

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
            <h2 id="votacao" class="display text-3xl">{{ publications.every((p) => p.status === 'em_votacao') ? 'Em votação' : 'Fora do quadro' }}</h2>
            <p class="text-sm text-muted">Em votação, entra quando o síndico ou 3 moradores aprovarem.</p>
        </div>
        <TransitionGroup name="votacao" tag="div" class="relative grid gap-5 [grid-template-columns:repeat(auto-fill,minmax(min(100%,460px),1fr))]" @before-leave="hold">
            <PublicationCard v-for="p in publications" :key="p.id" :publication="p" :moderator="moderator" heading-level="h3">
                <template #footer>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t-2 border-line pt-3.5">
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
