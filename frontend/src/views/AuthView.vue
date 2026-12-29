<script setup>
import { reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuth } from "../composables/useAuth";

const route = useRoute();
const router = useRouter();
const { login, register, loading, error } = useAuth();

const mode = ref("login"); // 'login' | 'register'

const form = reactive({
  name: "",
  email: "",
  password: "",
  password_confirmation: "",
});

const fieldErrors = ref({});

function switchMode(nextMode) {
  mode.value = nextMode;
  error.value = null;
  fieldErrors.value = {};
}

function getSafeRedirect() {
  const redirect = route.query.redirect;
  if (
    typeof redirect === "string" &&
    redirect.startsWith("/") &&
    !redirect.startsWith("//")
  ) {
    return redirect;
  }
  return "/trajets";
}

async function handleSubmit() {
  fieldErrors.value = {};

  try {
    if (mode.value === "login") {
      await login({
        email: form.email,
        password: form.password,
      });
    } else {
      await register({
        name: form.name,
        email: form.email,
        password: form.password,
        password_confirmation: form.password_confirmation,
      });
    }

    await router.push(getSafeRedirect());
  } catch (err) {
    if (err.response?.status === 422 && err.response.data?.errors) {
      fieldErrors.value = err.response.data.errors;
    }
  }
}
</script>

<template>
  <section class="auth-layout">
    <!-- Colonne gauche : éditoriale / marque -->
    <aside class="auth-brand">
      <div class="brand-inner">
        <span class="badge mono">Covoiturage Étudiant</span>
        <h1>Partagez vos trajets entre campus, simplement.</h1>
        <p class="brand-desc">
          Réservez une place auprès d'autres étudiants, suivez le véhicule en
          temps réel et réduisez vos frais quotidiens.
        </p>

        <ul class="brand-points">
          <li>
            <span class="dot" />
            <span>Trajets vérifiés entre Abomey-Calavi, Cotonou et Porto-Novo</span>
          </li>
          <li>
            <span class="dot" />
            <span>Réservation instantanée avec mise à jour des places</span>
          </li>
          <li>
            <span class="dot" />
            <span>Suivi GPS en direct pendant le trajet</span>
          </li>
        </ul>
      </div>
    </aside>

    <!-- Colonne droite : formulaire -->
    <main class="auth-panel">
      <div class="card auth-card">
        <div class="card-header">
          <h2>
            {{ mode === "login" ? "Bon retour" : "Créer un compte" }}
          </h2>
          <p class="muted">
            {{
              mode === "login"
                ? "Connectez-vous pour accéder aux trajets et réservations."
                : "Rejoignez la communauté étudiante en quelques secondes."
            }}
          </p>
        </div>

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
            <input
              id="name"
              v-model.trim="form.name"
              class="input"
              type="text"
              placeholder="Ex. Félix Agountohozin"
              required
              autocomplete="name"
            />
            <small v-if="fieldErrors.name">{{ fieldErrors.name[0] }}</small>
          </div>

          <div class="field">
            <label for="email">Adresse e-mail</label>
            <input
              id="email"
              v-model.trim="form.email"
              class="input"
              type="email"
              placeholder="etudiant@exemple.bj"
              required
              autocomplete="email"
            />
            <small v-if="fieldErrors.email">{{ fieldErrors.email[0] }}</small>
          </div>

          <div class="field">
            <label for="password">Mot de passe</label>
            <input
              id="password"
              v-model="form.password"
              class="input"
              type="password"
              placeholder="••••••••"
              required
              :autocomplete="
                mode === 'login' ? 'current-password' : 'new-password'
              "
            />
            <small v-if="fieldErrors.password">{{
              fieldErrors.password[0]
            }}</small>
          </div>

          <div v-if="mode === 'register'" class="field">
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input
              id="password_confirmation"
              v-model="form.password_confirmation"
              class="input"
              type="password"
              placeholder="••••••••"
              required
              autocomplete="new-password"
            />
          </div>

          <button
            type="submit"
            class="btn-primary submit-btn"
            :disabled="loading"
          >
            {{
              loading
                ? "Traitement..."
                : mode === "login"
                  ? "Se connecter"
                  : "Créer mon compte"
            }}
          </button>
        </form>
      </div>
    </main>
  </section>
</template>

<style scoped>
.auth-layout {
  display: grid;
  min-height: 100vh;
  width: 100%;
  overflow: hidden;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  background: var(--bg);
  color: var(--text);
}

.auth-brand {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 3rem 2.5rem;
  background-image:
    linear-gradient(
      160deg,
      rgba(167, 170, 177, 0.72) 0%,
      rgba(182, 180, 175, 0.45) 100%
    ),
    url("../assets/auth-car.jpg");
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  border-right: 1px solid var(--border);
}

.brand-inner {
  max-width: 440px;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.brand-inner h1 {
  font-size: clamp(2rem, 3.2vw, 2.75rem);
  color: var(--text);
  line-height: 1.18;
}

.brand-desc {
  margin: 0;
  font-size: 1rem;
  line-height: 1.625;
  color: var(--muted);
  
}

.brand-points {
  list-style: none;
  margin: 0.5rem 0 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  font-size: 0.925rem;
  color: var(--text);
}

.brand-points li {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.dot {
  width: 8px;
  height: 8px;
  border-radius: 999px;
  background: var(--primary-dark);
  flex-shrink: 0;
}

.auth-panel {
  display: grid;
  place-items: center;
  padding: 2rem 1.5rem;
  background: var(--bg);
}

.auth-card {
  width: 100%;
  max-width: 430px;
  padding: 2rem;
  box-shadow: 0 12px 32px rgba(17, 24, 39, 0.05);
}

.card-header {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  margin-bottom: 1.35rem;
}

.card-header h2 {
  font-size: 1.65rem;
}

.auth-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.4rem;
  padding: 0.25rem;
  margin-bottom: 1.25rem;
  border-radius: var(--radius-lg);
  background: var(--bg);
  border: 1px solid var(--border);
}

.auth-tabs button {
  padding: 0.6rem 0.9rem;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: var(--muted);
  font-family: var(--font-dm-sans);
  font-size: 0.875rem;
  font-weight: 500;
  cursor: pointer;
  transition: all var(--transition);
}

.auth-tabs button.active {
  background: var(--surface);
  color: var(--text);
  font-weight: 600;
  box-shadow: 0 1px 3px rgba(17, 24, 39, 0.08);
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

.field label {
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--text);
}

.field small {
  font-size: 0.8rem;
  color: var(--danger);
}

.submit-btn {
  width: 100%;
  margin-top: 0.35rem;
  padding: 0.75rem 1rem;
}

@media (max-width: 900px) {
  .auth-layout {
    grid-template-columns: 1fr;
    overflow: auto;
  }

  .auth-brand {
    border-right: none;
    border-bottom: 1px solid var(--border);
    padding: 2rem 1.5rem;
  }
}
</style>