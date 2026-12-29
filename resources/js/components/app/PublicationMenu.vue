<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuTrigger,
} from 'reka-ui';
import { Ellipsis, Flag, Pencil, EyeOff, RotateCcw, Siren } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';

const props = defineProps({
    publication: { type: Object, required: true },
    moderator: { type: Boolean, default: false },
});

const authoritiesOpen = ref(false);
const reportOpen = ref(false);
const busy = ref(false);

const post = (name) => {
    busy.value = true;
    router.post(route(name, props.publication.id), {}, { preserveScroll: true, onFinish: () => (busy.value = false) });
};
const edit = () => router.visit(route('redirectUpdatePublication', props.publication.id));
const contact = () => {
    post('contactAuthorities');
    authoritiesOpen.value = false;
};

const report = () => {
    post('reportPublication');
    reportOpen.value = false;
};

const numbers = [
    ['Polícia Militar', '190'],
    ['Bombeiros', '193'],
    ['SAMU', '192'],
    ['Disque Denúncia', '181'],
    ['Central da Mulher', '180'],
    ['Defesa Civil', '199'],
];

const item =
    'flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl px-3 text-ink outline-none select-none data-[highlighted]:bg-brand data-[highlighted]:text-brand-ink';
</script>

<template>
    <DropdownMenuRoot>
        <DropdownMenuTrigger
            :aria-label="`Opções do aviso: ${publication.title}`"
            class="grid size-11 shrink-0 place-items-center rounded-full border-2 border-field bg-surface text-ink hover:border-ink"
        >
            <Ellipsis class="size-5" aria-hidden="true" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent align="end" :side-offset="6" class="surge-menu z-50 min-w-56 rounded-2xl border-2 border-line bg-surface p-1.5 shadow-lg">
                <DropdownMenuItem v-if="publication.can_manage" :class="item" @select="edit">
                    <Pencil class="size-4" aria-hidden="true" /> Editar aviso
                </DropdownMenuItem>
                <DropdownMenuItem v-if="moderator && !publication.solved && publication.status === 'aprovado'" :class="item" @select="authoritiesOpen = true">
                    <Siren class="size-4" aria-hidden="true" /> Acionar autoridades
                </DropdownMenuItem>
                <DropdownMenuItem v-if="publication.can_manage && publication.active" :class="item" @select="post('deactivatePublication')">
                    <EyeOff class="size-4" aria-hidden="true" /> Desativar aviso
                </DropdownMenuItem>
                <DropdownMenuItem v-else-if="publication.can_manage" :class="item" @select="post('reactivatePublication')">
                    <RotateCcw class="size-4" aria-hidden="true" /> Reativar aviso
                </DropdownMenuItem>
                <DropdownMenuItem v-if="publication.can_report && !publication.has_reported" :class="item" @select="reportOpen = true">
                    <Flag class="size-4" aria-hidden="true" /> Denunciar aviso
                </DropdownMenuItem>
                <p v-if="publication.has_reported" class="px-3 py-2 text-sm text-muted">Você já denunciou.</p>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>

    <DialogRoot v-if="moderator" v-model:open="authoritiesOpen">
        <DialogPortal>
            <DialogOverlay class="surge-fundo fixed inset-0 z-50 bg-ink/50" />
            <DialogContent
                class="surge-dialogo fixed top-1/2 left-1/2 z-50 flex w-[min(92vw,480px)] -translate-x-1/2 -translate-y-1/2 flex-col gap-4 rounded-card border-2 border-line bg-surface p-6"
            >
                <DialogTitle class="display text-3xl">Acionar autoridades</DialogTitle>
                <DialogDescription class="text-muted">
                    O aviso “{{ publication.title }}” será marcado como resolvido e encaminhado. Em emergência, ligue:
                </DialogDescription>
                <ul class="grid grid-cols-2 gap-2">
                    <li v-for="[name, phone] in numbers" :key="phone" class="flex items-baseline justify-between gap-2 rounded-xl border-2 border-line px-3 py-2">
                        <span class="text-sm">{{ name }}</span>
                        <a :href="`tel:${phone}`" class="display text-xl text-brand">{{ phone }}</a>
                    </li>
                </ul>
                <div class="flex flex-wrap justify-end gap-2">
                    <DialogClose as-child>
                        <Button variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button variant="danger" :disabled="busy" @click="contact">
                        <Siren aria-hidden="true" /> Marcar como encaminhado
                    </Button>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>

    <DialogRoot v-if="publication.can_report" v-model:open="reportOpen">
        <DialogPortal>
            <DialogOverlay class="surge-fundo fixed inset-0 z-50 bg-ink/50" />
            <DialogContent
                class="surge-dialogo fixed top-1/2 left-1/2 z-50 flex w-[min(92vw,480px)] -translate-x-1/2 -translate-y-1/2 flex-col gap-4 rounded-card border-2 border-line bg-surface p-6"
            >
                <DialogTitle class="display text-3xl">Denunciar aviso</DialogTitle>
                <DialogDescription class="text-muted">
                    Denuncie se “{{ publication.title }}” for ofensivo, falso ou expuser alguém. Ele sai do quadro quando metade dos moradores ativos, mais um, denunciar (no mínimo 3). Não dá para desfazer.
                </DialogDescription>
                <div class="flex flex-wrap justify-end gap-2">
                    <DialogClose as-child>
                        <Button variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button variant="danger" :disabled="busy" @click="report">
                        <Flag aria-hidden="true" /> Denunciar
                    </Button>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
