<script setup>
// Tela ainda no visual antigo: carrega o Bootstrap na camada "legacy".
import "@css/legacy.css";
import "bootstrap/dist/js/bootstrap.bundle.min.js";
import LoginLayout from "@/Layouts/LoginLayout.vue";
import { useForm } from "@inertiajs/vue3";
import PersonalRegister from "@/Pages/Registers/PersonalRegister.vue";

defineOptions({ layout: LoginLayout });

const form = useForm({
  first_name: "",
  surname: "",
  email: "",
  password: "",
  invite_code: "",
  terms: false,
});

const submit = () => {
  form.post(route("createRegister"));
};
const login = () => {
  form.get(route("redirectLoginUser"));
};
</script>

<template>
  <div class="painel-registro">
    <div class="painel-esquerdo-registro -usuario">
      <div class=""></div>
      <img
        class="register-img"
        src="/storage/app/public/img/Logo Comunidade Alerta Login.png"
        alt=""
      />
      <p class="login-subtext">
        Projeto Acadêmico e sem fins lucrativos. <br />
        Feito por: Emanuel Victor de Melo Brebal
      </p>
    </div>

    <div class="col painel-direito-registro">
      <form class="px-4 py-3" @submit.prevent="submit">
        <PersonalRegister v-model:form="form" />

        <div class="row d-flex justify-content-center mt-4 mb-3">
          <button class="btn btn-register" type="submit">Cadastrar</button>
        </div>
        <div class="row">
             <p class="d-flex justify-content-end">Já possui uma conta?<a class="register-link" @click="login"> Faça login agora!</a></p>
         </div>
      </form>
    </div>
  </div>
</template>
