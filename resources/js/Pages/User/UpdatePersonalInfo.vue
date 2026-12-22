<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import MainLayout from '@/Layouts/MainLayout.vue';
import ProfileForm from '@/components/app/ProfileForm.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    user: Object,
});

const form = useForm({
    first_name: props.user.first_name ?? '',
    surname: props.user.surname ?? '',
    email: props.user.email ?? '',
    mobile_number: props.user.mobile_number ?? '',
    password: '',
    profile_picture: null,
});

const action = route('updateUser', props.user.id);
const backHref = route('redirectUpdateUser', props.user.id);
</script>

<template>
    <Head title="Dados pessoais" />
    <header class="flex flex-col gap-1.5">
        <p class="eyebrow">Perfil · dados pessoais</p>
        <h1 class="display text-[clamp(2.4rem,6vw,3.6rem)]">Seus dados</h1>
    </header>
    <ProfileForm v-model:form="form" :person="user" :action="action">
        <template #back>
            <Link :href="backHref" class="inline-flex items-center gap-2 font-semibold text-ink underline underline-offset-4">
                <ArrowLeft class="size-4" aria-hidden="true" /> Voltar ao perfil
            </Link>
        </template>
    </ProfileForm>
</template>
