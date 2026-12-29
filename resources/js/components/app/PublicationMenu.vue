<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';
import { Ellipsis, Flag, Pencil, EyeOff, RotateCcw, Siren } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';
import { useFormat } from './useFormat';

const props = defineProps({
    publication: { type: Object, required: true },
    moderator: { type: Boolean, default: false },
});

const app = useFormat();
const menuOpen = ref(false);
const authoritiesOpen = ref(false);
const reportOpen = ref(false);
const busy = ref(false);

const post = (name) => {
    busy.value = true;
    router.post(route(name, props.publication.id), {}, { preserveScroll: true, onFinish: () => (busy.value = false) });
};
const contact = () => {
    post('contactAuthorities');
    authoritiesOpen.value = false;
};
const report = () => {
    post('reportPublication');
    reportOpen.value = false;
};

const actions = computed(() => {
    const p = props.publication;
    return [
        p.can_manage && { label: 'Editar aviso', icon: Pencil, run: () => router.visit(route('redirectUpdatePublication', p.id)) },
        props.moderator && !p.solved && p.status === 'aprovado' && { label: 'Acionar autoridades', icon: Siren, run: () => (authoritiesOpen.value = true) },
        p.can_manage && p.active && { label: 'Desativar aviso', icon: EyeOff, run: () => post('deactivatePublication') },
        p.can_manage && !p.active && { label: 'Reativar aviso', icon: RotateCcw, run: () => post('reactivatePublication') },
        p.can_report && !p.has_reported && { label: 'Denunciar aviso', icon: Flag, run: () => (reportOpen.value = true) },
    ].filter(Boolean);
});
// Na folha, a ação só roda depois que ela fecha: duas folhas ao mesmo tempo confundem.
const pick = (action) => {
    menuOpen.value = false;
    setTimeout(action.run, 180);
};

const numbers = [
    ['Polícia Militar', '190'],
    ['Bombeiros', '193'],
    ['SAMU', '192'],
    ['Disque Denúncia', '181'],
    ['Central da Mulher', '180'],
    ['Defesa Civil', '199'],
];

const trigger = 'press grid size-11 shrink-0 place-items-center rounded-full border-2 border-field bg-surface text-ink hover:border-ink';
const item =
    'flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl px-3 text-ink outline-none select-none data-[highlighted]:bg-brand data-[highlighted]:text-brand-ink';
</script>

<template>
    <Modal v-if="app" v-model:open="menuOpen" :title="publication.title" description="O que você quer fazer com este aviso?">
        <template #trigger>
            <button type="button" :aria-label="`Opções do aviso: ${publication.title}`" :class="trigger">
                <Ellipsis class="size-5" aria-hidden="true" />
            </button>
        </template>
        <ul v-if="actions.length" class="flex flex-col divide-y-2 divide-line pb-2">
            <li v-for="a in actions" :key="a.label">
                <button type="button" class="press flex min-h-14 w-full items-center gap-3 text-left text-lg font-semibold" @click="pick(a)">
                    <component :is="a.icon" class="size-6 text-brand" aria-hidden="true" /> {{ a.label }}
                </button>
            </li>
        </ul>
        <p v-if="publication.has_reported" class="pb-4 text-muted">Você já denunciou.</p>
    </Modal>

    <DropdownMenuRoot v-else>
        <DropdownMenuTrigger :aria-label="`Opções do aviso: ${publication.title}`" :class="trigger">
            <Ellipsis class="size-5" aria-hidden="true" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent align="end" :side-offset="6" class="surge-menu z-50 min-w-56 rounded-2xl border-2 border-line bg-surface p-1.5 shadow-lg">
                <DropdownMenuItem v-for="a in actions" :key="a.label" :class="item" @select="a.run()">
                    <component :is="a.icon" class="size-4" aria-hidden="true" /> {{ a.label }}
                </DropdownMenuItem>
                <p v-if="publication.has_reported" class="px-3 py-2 text-sm text-muted">Você já denunciou.</p>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>

    <Modal
        v-if="moderator"
        v-model:open="authoritiesOpen"
        title="Acionar autoridades"
        :description="`O aviso “${publication.title}” será marcado como resolvido e encaminhado. Em emergência, ligue:`"
    >
        <ul class="grid grid-cols-2 gap-2">
            <li v-for="[name, phone] in numbers" :key="phone" class="flex items-baseline justify-between gap-2 rounded-xl border-2 border-line px-3 py-2">
                <span class="text-sm">{{ name }}</span>
                <a :href="`tel:${phone}`" class="display text-xl text-brand">{{ phone }}</a>
            </li>
        </ul>
        <template #close><Button variant="outline">Cancelar</Button></template>
        <template #actions>
            <Button variant="danger" :disabled="busy" @click="contact"><Siren aria-hidden="true" /> Marcar como encaminhado</Button>
        </template>
    </Modal>

    <Modal
        v-if="publication.can_report"
        v-model:open="reportOpen"
        title="Denunciar aviso"
        :description="`Denuncie se “${publication.title}” for ofensivo, falso ou expuser alguém. Ele sai do quadro quando metade dos moradores ativos, mais um, denunciar (no mínimo 3). Não dá para desfazer.`"
    >
        <template #close><Button variant="outline">Cancelar</Button></template>
        <template #actions>
            <Button variant="danger" :disabled="busy" @click="report"><Flag aria-hidden="true" /> Denunciar</Button>
        </template>
    </Modal>
</template>
