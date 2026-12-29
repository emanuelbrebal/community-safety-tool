<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LogOut } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Button from '@/components/ui/Button.vue';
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
const logoutHref = route('logout');
const backHref = route('redirectHome');
</script>

<template>
    <Head title="Dados do síndico" />
    <header class="flex flex-col gap-1.5">
        <p class="eyebrow">Síndico · {{ admin.community?.community ?? 'comunidade' }}</p>
        <h1 class="display text-[min(2.6rem,11cqi)]">Dados do síndico</h1>
    </header>
    <ProfileForm v-model:form="form" :person="admin" :action="action">
        <template #back>
            <Link :href="backHref" class="inline-flex items-center gap-2 font-semibold text-ink underline underline-offset-4">
                <ArrowLeft class="size-4" aria-hidden="true" /> Voltar ao painel
            </Link>
        </template>
    </ProfileForm>
    <Button :href="logoutHref" method="post" variant="outline" class="min-h-13 w-full lg:hidden"><LogOut aria-hidden="true" /> Sair</Button>
</template>
