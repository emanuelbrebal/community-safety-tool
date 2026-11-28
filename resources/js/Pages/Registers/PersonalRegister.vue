<script setup>
const form = defineModel("form");
</script>

<template>
  <div class="personal-register">
    <h3 class="px-4 py-3">
      <svg
        xmlns="http://www.w3.org/2000/svg"
        width="55"
        height="55"
        viewBox="0 0 24 24"
      >
        <path
          fill="#212121"
          d="M12 4a4 4 0 0 1 4 4a4 4 0 0 1-4 4a4 4 0 0 1-4-4a4 4 0 0 1 4-4m0 10c4.42 0 8 1.79 8 4v2H4v-2c0-2.21 3.58-4 8-4"
        />
      </svg>
      Cadastro
    </h3>

    <div class="row mb-3">
      <div class="col form-group">
        <label for="first_name">Nome:</label>
        <input id="first_name" type="text" class="form-control" v-model="form.first_name" required />
        <small class="text-danger" v-if="form.errors.first_name">{{ form.errors.first_name }}</small>
      </div>
      <div class="col form-group">
        <label for="surname">Sobrenome:</label>
        <input id="surname" type="text" class="form-control" v-model="form.surname" required />
        <small class="text-danger" v-if="form.errors.surname">{{ form.errors.surname }}</small>
      </div>
    </div>

    <div class="mb-3 form-group row">
      <div class="col">
        <label for="email">E-mail:</label>
        <input id="email" type="email" class="form-control" v-model="form.email" required />
        <small class="text-danger" v-if="form.errors.email">{{ form.errors.email }}</small>
      </div>
      <div class="col">
        <label for="password">Senha:</label>
        <input id="password" type="password" class="form-control" v-model="form.password" minlength="8" required />
        <small class="text-danger" v-if="form.errors.password">{{ form.errors.password }}</small>
      </div>
    </div>

    <div class="mb-3 form-group">
      <label for="invite_code">Código de convite da comunidade:</label>
      <input
        id="invite_code"
        type="text"
        class="form-control"
        v-model="form.invite_code"
        autocomplete="off"
        required
      />
      <small class="text-muted">Peça o código ao síndico ou administrador da sua comunidade.</small>
      <small class="text-danger d-block" v-if="form.errors.invite_code">{{ form.errors.invite_code }}</small>
    </div>

    <div class="mb-3 form-check">
      <input id="terms" type="checkbox" class="form-check-input" v-model="form.terms" required />
      <label class="form-check-label" for="terms">
        Li e aceito os termos de uso e a política de privacidade. Coletamos apenas nome, e-mail e senha.
      </label>
      <small class="text-danger d-block" v-if="form.errors.terms">{{ form.errors.terms }}</small>
    </div>
  </div>
</template>
