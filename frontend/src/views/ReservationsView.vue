<script setup>
import { onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import { reservationsService } from "../services/reservations";
import { useAuth } from "../composables/useAuth";

const router = useRouter();
const { logout } = useAuth();

const reservations = ref([]);
const loading = ref(false);
const error = ref(null);
const actionError = ref(null);
const updatingId = ref(null);

function extractReservations(payload) {
  if (Array.isArray(payload)) return payload;
  if (Array.isArray(payload?.data)) return payload.data;
  if (Array.isArray(payload?.reservations)) return payload.reservations;
  return [];
}

async function fetchReservations() {
  loading.value = true;
  error.value = null;

  try {
    const payload = await reservationsService.list();
    reservations.value = extractReservations(payload);
  } catch (err) {
    error.value =
      err.response?.data?.message || "Impossible de charger les réservations.";
  } finally {
    loading.value = false;
  }
}

async function changeStatut(reservation, statut) {
  if (!reservation?.id) return;
  actionError.value = null;
  updatingId.value = reservation.id;

  try {
    await reservationsService.updateStatut(reservation.id, statut);
    await fetchReservations();
  } catch (err) {
    actionError.value =
      err.response?.data?.message || "Mise à jour du statut impossible.";
  } finally {
    updatingId.value = null;
  }
}

async function handleLogout() {
  await logout();
  router.replace("/login");
}

onMounted(fetchReservations);
</script>

<template>
  <section class="reservations-page">
    <div class="reservations-container">
      <header class="page-header">
        <div>
          <h1>Mes réservations</h1>
          <p class="muted">
            Suivi de tes places réservées et de leurs statuts.
          </p>
        </div>
        <div class="header-actions">
          <router-link to="/trajets" class="nav-link">Trajets</router-link>
          <button type="button" class="secondary-btn" @click="handleLogout">
            Déconnexion
          </button>
        </div>
      </header>

      <p v-if="actionError" class="alert-error" role="alert">
        {{ actionError }}
      </p>
      <p v-if="error" class="alert-error" role="alert">{{ error }}</p>
      <p v-else-if="loading" class="muted">Chargement des réservations...</p>
      <p v-else-if="reservations.length === 0" class="muted">
        Aucune réservation pour le moment.
      </p>

      <ul v-else class="reservations-list">
        <li v-for="resa in reservations" :key="resa.id" class="card resa-card">
          <div class="resa-main">
            <strong>
              Trajet #{{ resa.trajet_id ?? resa.trajet?.id ?? "—" }}
              <span v-if="resa.trajet?.depart || resa.trajet?.destination">
                ({{ resa.trajet?.depart ?? resa.trajet?.origine }} →
                {{ resa.trajet?.destination }})
              </span>
            </strong>
            <div class="resa-meta">
              <span>Places : {{ resa.nb_places ?? resa.places ?? 1 }}</span>
              <span
                >Statut :
                <strong>{{ resa.statut ?? "en_attente" }}</strong></span
              >
              <span
                v-if="resa.trajet?.depart_label || resa.trajet?.arrivee_label"
              >
                ({{ resa.trajet?.depart_label }} →
                {{ resa.trajet?.arrivee_label }})
              </span>
            </div>
          </div>

          <div class="resa-actions">
            <button
              v-if="resa.trajet_id || resa.trajet?.id"
              type="button"
              class="secondary-btn"
              @click="
                router.push(`/trajets/${resa.trajet_id ?? resa.trajet.id}`)
              "
            >
              Voir le trajet
            </button>
            <button
              v-if="resa.statut !== 'annulee'"
              type="button"
              class="danger-btn"
              :disabled="updatingId === resa.id"
              @click="changeStatut(resa, 'annulee')"
            >
              {{ updatingId === resa.id ? "Mise à jour..." : "Annuler" }}
            </button>
          </div>
        </li>
      </ul>
    </div>
  </section>
</template>

<style scoped>
.reservations-page {
  min-height: 100vh;
  width: 100%;
  padding: 2.5rem 1.5rem;
  background: var(--bg);
  color: var(--text);
  font-family: var(--font-dm-sans);
}

.reservations-container {
  max-width: 860px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.page-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}

.page-header h1 {
  margin: 0;
  font-family: var(--font-playfair);
  font-size: 2rem;
  letter-spacing: -0.025em;
  color: var(--text);
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.nav-link,
.secondary-btn,
.danger-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.6rem 1.05rem;
  border-radius: var(--radius-lg);
  font-family: var(--font-dm-sans);
  font-size: 0.875rem;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: all var(--transition);
}

.nav-link,
.secondary-btn {
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
}

.nav-link:hover,
.secondary-btn:hover {
  border-color: var(--primary);
  background: var(--primary-light);
}

.danger-btn {
  border: 1px solid var(--danger-border);
  background: var(--danger-bg);
  color: var(--danger);
}

.danger-btn:hover:not(:disabled) {
  background: var(--danger);
  border-color: var(--danger);
  color: #fff;
}

.danger-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.reservations-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.card {
  padding: 1.35rem 1.5rem;
  border-radius: var(--radius-2xl);
  background: var(--surface);
  border: 1px solid var(--border);
  box-shadow: 0 4px 16px rgba(17, 24, 39, 0.03);
}

.resa-card {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  transition: border-color var(--transition), transform var(--transition);
}

.resa-card:hover {
  border-color: var(--primary);
  transform: translateY(-1px);
}

.resa-main > strong {
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--text);
}

.resa-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem 1rem;
  margin-top: 0.4rem;
  font-family: var(--font-dm-mono);
  font-size: 0.85rem;
  color: var(--muted);
}

.resa-meta strong {
  color: var(--primary-dark);
  background: var(--primary-light);
  padding: 0.1rem 0.5rem;
  border-radius: 999px;
  font-family: var(--font-dm-sans);
  font-size: 0.78rem;
  font-weight: 600;
}

.resa-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.alert-error {
  padding: 0.75rem 1rem;
  border-radius: var(--radius-lg);
  background: var(--danger-bg);
  border: 1px solid var(--danger-border);
  color: var(--danger);
  font-size: 0.875rem;
  font-weight: 500;
}

.muted {
  color: var(--muted);
  margin: 0;
}
</style>
