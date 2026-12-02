<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, House, MapPin, UserRound } from 'lucide-vue-next';
import MainLayout from '@/Layouts/MainLayout.vue';
import Avatar from '@/components/app/Avatar.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    user: Object,
});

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
    <header class="flex flex-wrap items-center gap-4">
        <div class="[&>*]:size-16! [&>*]:text-2xl"><Avatar :person="person" /></div>
        <div class="flex flex-col gap-1">
            <p class="eyebrow">Perfil</p>
            <h1 class="display text-[clamp(2.2rem,5vw,3.2rem)]">{{ [user.first_name, user.surname].filter(Boolean).join(' ') }}</h1>
        </div>
    </header>

    <nav aria-label="Seções do perfil" class="grid gap-4 md:grid-cols-3">
        <Link
            v-for="s in sections"
            :key="s.title"
            :href="s.href"
            class="group flex flex-col gap-3 rounded-card border-2 border-line bg-surface p-6 text-ink no-underline transition-colors hover:border-ink"
        >
            <component :is="s.icon" class="size-7 text-brand" aria-hidden="true" />
            <span class="display text-2xl">{{ s.title }}</span>
            <span class="text-muted">{{ s.text }}</span>
            <span class="mt-auto inline-flex items-center gap-1.5 font-semibold text-brand">
                Editar <ArrowRight class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
            </span>
        </Link>
    </nav>
</template>
