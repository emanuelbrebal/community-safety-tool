<script setup>
import { Head, router } from '@inertiajs/vue3';
import { Ban, House, MapPin, Pencil, RotateCcw, Users } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/ui/Button.vue';
import Avatar from '@/components/app/Avatar.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    users: { type: Array, default: () => [] },
    admins: { type: [Array, Object], default: () => [] },
    answers: { type: Array, default: () => [] },
});

const post = (name, id) => router.post(route(name, id), {}, { preserveScroll: true });
const visit = (name, id) => router.visit(route(name, id));

const answersOf = (id) => props.answers.filter((a) => a.user_id === id);
const addressRows = (u) => [
    ['CEP', u.address?.zip_code],
    ['Rua', u.address?.public_place],
    ['Número', u.address?.number],
    ['Bairro', u.address?.district],
    ['Município', u.address?.municipality],
    ['Estado', u.address?.state],
    ['Comunidade', u.address?.community?.community],
];

// A foto vem como caminho relativo do disco; o Avatar só espera a URL pronta.
const person = (u) => ({
    first_name: u.first_name,
    profile_picture_url: u.profile_picture ? (u.profile_picture.startsWith('http') || u.profile_picture.startsWith('/') ? u.profile_picture : `/storage/${u.profile_picture}`) : null,
});

const status = (active) =>
    active
        ? 'border-urg-low-edge text-ink'
        : 'border-alert text-alert';
</script>

<template>
    <Head title="Membros" />
    <header class="flex flex-col gap-1.5">
        <p class="eyebrow">Moderação · membros</p>
        <h1 class="display text-[clamp(2.4rem,6vw,3.6rem)]">Membros da comunidade</h1>
    </header>

    <section aria-labelledby="moradores" class="flex flex-col gap-4">
        <h2 id="moradores" class="display text-3xl">Moradores <span class="text-muted tabular-nums">· {{ users.length }}</span></h2>

        <ul v-if="users.length" class="flex flex-col overflow-hidden rounded-card border-2 border-line bg-surface">
            <li
                v-for="u in users"
                :key="u.id"
                class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-line px-5 py-4 not-first:border-t-2"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <Avatar :person="person(u)" />
                    <div class="flex min-w-0 flex-col">
                        <span class="truncate font-semibold">{{ [u.first_name, u.surname].filter(Boolean).join(' ') }}</span>
                        <span :class="['self-start rounded-full border-2 px-2 text-xs font-bold', status(u.active)]">
                            {{ u.active ? 'Ativo' : 'Banido' }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <ConfirmDialog :title="`Endereço de ${u.first_name}`" hide-confirm>
                        <template #trigger>
                            <Button variant="quiet" size="sm"><MapPin aria-hidden="true" /> Endereço</Button>
                        </template>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5">
                            <template v-for="[k, v] in addressRows(u)" :key="k">
                                <dt class="font-semibold">{{ k }}</dt>
                                <dd :class="v ? '' : 'text-muted'">{{ v || 'Não informado' }}</dd>
                            </template>
                        </dl>
                    </ConfirmDialog>

                    <ConfirmDialog :title="`Perfil de moradia de ${u.first_name}`" hide-confirm>
                        <template #trigger>
                            <Button variant="quiet" size="sm"><House aria-hidden="true" /> Moradia</Button>
                        </template>
                        <ol v-if="answersOf(u.id).length" class="flex flex-col gap-2">
                            <li v-for="a in answersOf(u.id)" :key="a.id" class="flex items-start justify-between gap-4 border-b-2 border-line pb-2">
                                <span>{{ a.question?.question }}</span>
                                <strong>{{ a.check ? 'Sim' : 'Não' }}</strong>
                            </li>
                        </ol>
                        <p v-else class="text-muted">Este morador ainda não respondeu o perfil de moradia.</p>
                    </ConfirmDialog>

                    <Button variant="outline" size="sm" @click="visit('redirectUpdateUser', u.id)"><Pencil aria-hidden="true" /> Editar</Button>

                    <ConfirmDialog
                        :title="u.active ? `Banir ${u.first_name}?` : `Desbanir ${u.first_name}?`"
                        :description="u.active ? 'A pessoa perde o acesso ao quadro na próxima vez que abrir o app. Dá para desfazer depois.' : 'A pessoa volta a ter acesso ao quadro da comunidade.'"
                        :confirm-label="u.active ? 'Banir' : 'Desbanir'"
                        :variant="u.active ? 'danger' : 'primary'"
                        @confirm="post(u.active ? 'banUser' : 'unbanUser', u.id)"
                    >
                        <template #trigger>
                            <Button :variant="u.active ? 'danger' : 'primary'" size="sm">
                                <component :is="u.active ? Ban : RotateCcw" aria-hidden="true" /> {{ u.active ? 'Banir' : 'Desbanir' }}
                            </Button>
                        </template>
                    </ConfirmDialog>
                </div>
            </li>
        </ul>
        <div v-else class="flex flex-col items-center gap-2 rounded-card border-2 border-dashed border-field/60 bg-surface px-6 py-10 text-center">
            <Users class="size-9 text-muted" aria-hidden="true" />
            <p class="text-muted">Nenhum morador cadastrado ainda. Compartilhe o código de convite.</p>
        </div>
    </section>

    <section aria-labelledby="sindicos" class="flex flex-col gap-4">
        <h2 id="sindicos" class="display text-3xl">Síndicos e administradores</h2>
        <ul class="flex flex-col overflow-hidden rounded-card border-2 border-line bg-surface">
            <li
                v-for="a in admins"
                :key="a.id"
                class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-line px-5 py-4 not-first:border-t-2"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <Avatar :person="person(a)" />
                    <div class="flex min-w-0 flex-col">
                        <span class="truncate font-semibold">{{ a.first_name }}</span>
                        <span class="text-sm text-muted">{{ a.community?.community }} · {{ a.active ? 'ativo' : 'desativado' }}</span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button variant="outline" size="sm" @click="visit('redirectUpdateAdmin', a.id)"><Pencil aria-hidden="true" /> Editar</Button>
                    <ConfirmDialog
                        :title="a.active ? `Desativar ${a.first_name}?` : `Reativar ${a.first_name}?`"
                        :description="a.active ? 'A pessoa deixa de moderar a comunidade até ser reativada.' : 'A pessoa volta a moderar a comunidade.'"
                        :confirm-label="a.active ? 'Desativar' : 'Reativar'"
                        :variant="a.active ? 'danger' : 'primary'"
                        @confirm="post(a.active ? 'deactivateAdmin' : 'reactivateAdmin', a.id)"
                    >
                        <template #trigger>
                            <Button :variant="a.active ? 'danger' : 'primary'" size="sm">
                                <component :is="a.active ? Ban : RotateCcw" aria-hidden="true" /> {{ a.active ? 'Desativar' : 'Reativar' }}
                            </Button>
                        </template>
                    </ConfirmDialog>
                </div>
            </li>
        </ul>
    </section>
</template>
