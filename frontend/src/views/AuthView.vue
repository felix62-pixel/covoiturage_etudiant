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

<style scoped>
.auth-page {
  min-height: 100vh;
  width: 100%;
  display: grid;
  place-items: center;
  padding: 1.5rem;
  background: #0f172a;
  color: #f8fafc;
}

.auth-card {
  width: 100%;
  max-width: 420px;
  padding: 1.75rem;
  border-radius: 12px;
  background: #1e293b;
  border: 1px solid #334155;
  box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
}

.auth-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.5rem;
  margin-bottom: 1.25rem;
}

.auth-tabs button {
  padding: 0.65rem 0.9rem;
  border-radius: 8px;
  border: 1px solid #475569;
  background: transparent;
  color: #cbd5e1;
  cursor: pointer;
}

.auth-tabs button.active {
  background: #2563eb;
  border-color: #2563eb;
  color: #fff;
  font-weight: 600;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.field input {
  padding: 0.65rem 0.8rem;
  border-radius: 8px;
  border: 1px solid #475569;
  background: #0f172a;
  color: #f8fafc;
}

.field small {
  color: #fca5a5;
}

.alert-error {
  margin-bottom: 1rem;
  padding: 0.7rem 0.85rem;
  border-radius: 8px;
  background: rgba(239, 68, 68, 0.16);
  border: 1px solid #ef4444;
  color: #fecaca;
}

.submit-btn {
  padding: 0.75rem 1rem;
  border: none;
  border-radius: 8px;
  background: #2563eb;
  color: #fff;
  font-weight: 600;
  cursor: pointer;
}

.submit-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
</style>