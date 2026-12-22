<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ProfileForm from '@/components/app/ProfileForm.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    admin: Object,
});

const form = useForm({
    first_name: props.admin.first_name ?? '',
    surname: props.admin.surname ?? '',
    email: props.admin.email ?? '',
    mobile_number: props.admin.mobile_number ?? '',
    password: '',
    profile_picture: null,
});

const action = route('updateAdmin', props.admin.id);
const backHref = route('redirectHome');
</script>

<template>
    <Head title="Dados do síndico" />
    <header class="flex flex-col gap-1.5">
        <p class="eyebrow">Síndico · {{ admin.community?.community ?? 'comunidade' }}</p>
        <h1 class="display text-[clamp(2.4rem,6vw,3.6rem)]">Dados do síndico</h1>
    </header>
    <ProfileForm v-model:form="form" :person="admin" :action="action">
        <template #back>
            <Link :href="backHref" class="inline-flex items-center gap-2 font-semibold text-ink underline underline-offset-4">
                <ArrowLeft class="size-4" aria-hidden="true" /> Voltar ao painel
            </Link>
        </template>
    </ProfileForm>
</template>
