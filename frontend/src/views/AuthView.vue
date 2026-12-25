<script setup>
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuth } from '../composables/useAuth'

const route = useRoute()
const router = useRouter()
const { login, register, loading, error } = useAuth()

const mode = ref('login') // 'login' | 'register'

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

const fieldErrors = ref({})

function switchMode(nextMode) {
  mode.value = nextMode
  error.value = null
  fieldErrors.value = {}
}

function getSafeRedirect() {
  const redirect = route.query.redirect
  if (typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')) {
    return redirect
  }
  return '/'
}

async function handleSubmit() {
  fieldErrors.value = {}

  try {
    if (mode.value === 'login') {
      await login({
        email: form.email,
        password: form.password,
      })
    } else {
      await register({
        name: form.name,
        email: form.email,
        password: form.password,
        password_confirmation: form.password_confirmation,
      })
    }

    await router.push(getSafeRedirect())
  } catch (err) {
    if (err.response?.status === 422 && err.response.data?.errors) {
      fieldErrors.value = err.response.data.errors
    }
  }
}
</script>

<template>
  <section class="auth-page">
    <div class="auth-card">
      <div class="auth-tabs" role="tablist">
        <button
          type="button"
          :class="{ active: mode === 'login' }"
          @click="switchMode('login')"
        >
          Connexion
        </button>
        <button
          type="button"
          :class="{ active: mode === 'register' }"
          @click="switchMode('register')"
        >
          Inscription
        </button>
      </div>

      <p v-if="error" class="alert-error" role="alert">
        {{ error }}
      </p>

      <form class="auth-form" @submit.prevent="handleSubmit">
        <div v-if="mode === 'register'" class="field">
          <label for="name">Nom complet</label>
          <input id="name" v-model.trim="form.name" type="text" required autocomplete="name" />
          <small v-if="fieldErrors.name">{{ fieldErrors.name[0] }}</small>
        </div>

        <div class="field">
          <label for="email">Adresse e-mail</label>
          <input id="email" v-model.trim="form.email" type="email" required autocomplete="email" />
          <small v-if="fieldErrors.email">{{ fieldErrors.email[0] }}</small>
        </div>

        <div class="field">
          <label for="password">Mot de passe</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            required
            :autocomplete="mode === 'login' ? 'current-password' : 'new-password'"
          />
          <small v-if="fieldErrors.password">{{ fieldErrors.password[0] }}</small>
        </div>

        <div v-if="mode === 'register'" class="field">
          <label for="password_confirmation">Confirmer le mot de passe</label>
          <input
            id="password_confirmation"
            v-model="form.password_confirmation"
            type="password"
            required
            autocomplete="new-password"
          />
        </div>

        <button type="submit" class="submit-btn" :disabled="loading">
          {{
            loading
              ? 'Traitement...'
              : mode === 'login'
                ? 'Se connecter'
                : 'Créer mon compte'
          }}
        </button>
      </form>
    </div>
  </section>
</template>