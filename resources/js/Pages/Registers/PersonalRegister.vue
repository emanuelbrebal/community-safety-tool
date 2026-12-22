<script setup>
import Field from '@/components/ui/Field.vue';

const form = defineModel('form');
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="grid gap-5 sm:grid-cols-2">
            <Field v-model="form.first_name" label="Nome" autocomplete="given-name" required :error="form.errors.first_name" />
            <Field v-model="form.surname" label="Sobrenome" autocomplete="family-name" required :error="form.errors.surname" />
        </div>
        <Field v-model="form.email" label="E-mail" type="email" autocomplete="email" required :error="form.errors.email" />
        <Field
            v-model="form.password"
            label="Senha"
            type="password"
            autocomplete="new-password"
            minlength="8"
            required
            hint="Pelo menos 8 caracteres."
            :error="form.errors.password"
        />
        <Field
            v-model="form.invite_code"
            label="Código de convite da comunidade"
            autocomplete="off"
            required
            hint="Peça o código ao síndico ou administrador da sua comunidade."
            :error="form.errors.invite_code"
            class="[&_input]:font-mono [&_input]:tracking-wider"
        />

        <div class="flex flex-col gap-1.5">
            <div class="flex items-start gap-3">
                <input
                    id="terms"
                    v-model="form.terms"
                    type="checkbox"
                    required
                    :aria-invalid="form.errors.terms ? 'true' : undefined"
                    :aria-describedby="form.errors.terms ? 'terms-error' : undefined"
                    class="mt-0.5 size-5 shrink-0 accent-brand"
                />
                <label for="terms">
                    Li e aceito os termos de uso e a política de privacidade. Coletamos apenas nome, e-mail e senha.
                </label>
            </div>
            <p v-if="form.errors.terms" id="terms-error" class="text-sm font-medium text-alert">{{ form.errors.terms }}</p>
        </div>
    </div>
</template>
