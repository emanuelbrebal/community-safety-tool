<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ChevronRight, House, LogOut, MapPin, UserRound } from 'lucide-vue-next';
import MainLayout from '@/Layouts/MainLayout.vue';
import Avatar from '@/components/app/Avatar.vue';
import Button from '@/components/ui/Button.vue';
import NavLink from '@/components/app/NavLink.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    user: Object,
});

// O síndico também abre o perfil de um morador: aí não há o que sair.
const mine = usePage().props.viewer?.id === props.user.id;
const logoutHref = route('logout');

const person = {
    first_name: props.user.first_name,
    profile_picture_url: props.user.profile_picture ? `/storage/${props.user.profile_picture}` : null,
};

const sections = [
    { icon: UserRound, title: 'Dados pessoais', text: 'Nome, e-mail, celular, senha e foto.', href: route('redirectUpdatePersonalInformation', props.user.id) },
    { icon: MapPin, title: 'Endereço', text: 'Onde você mora na comunidade.', href: route('redirectUpdateUserAddress', props.user.id) },
    { icon: House, title: 'Perfil de moradia', text: 'Perguntas de sim ou não sobre a sua casa.', href: route('redirectUpdateUserHousingProfile', props.user.id) },
];
</script>

<template>
    <Head title="Perfil" />
    <header class="flex items-center gap-4">
        <div class="[&>*]:size-16! [&>*]:text-2xl"><Avatar :person="person" /></div>
        <div class="flex min-w-0 flex-col gap-1">
            <p class="eyebrow">Perfil</p>
            <h1 class="display text-[min(2.2rem,10cqi)] break-words">{{ [user.first_name, user.surname].filter(Boolean).join(' ') }}</h1>
        </div>
    </header>

    <nav aria-label="Seções do perfil" class="flex flex-col divide-y-2 divide-line overflow-hidden rounded-card border-2 border-line bg-surface">
        <NavLink v-for="s in sections" :key="s.title" :href="s.href" motion="forward" class="row flex min-h-18 items-center gap-4 px-4 py-3 text-ink no-underline">
            <component :is="s.icon" class="size-6 shrink-0 text-brand" aria-hidden="true" />
            <span class="flex min-w-0 flex-1 flex-col">
                <span class="font-semibold">{{ s.title }}</span>
                <span class="text-sm text-muted">{{ s.text }}</span>
            </span>
            <ChevronRight class="size-5 shrink-0 text-muted" aria-hidden="true" />
        </NavLink>
    </nav>

    <Button v-if="mine" :href="logoutHref" method="post" variant="outline" class="min-h-13 w-full"><LogOut aria-hidden="true" /> Sair</Button>
    <p class="text-center text-sm text-muted">Avisa Aí · projeto acadêmico de Emanuel Brebal</p>
</template>
