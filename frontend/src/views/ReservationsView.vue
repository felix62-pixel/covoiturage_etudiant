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
  padding: 2rem 1.5rem;
  background: #0f172a;
  color: #f8fafc;
}

.reservations-container {
  max-width: 860px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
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
  font-size: 1.5rem;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.nav-link,
.secondary-btn,
.danger-btn {
  padding: 0.55rem 0.95rem;
  border-radius: 8px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}

.nav-link,
.secondary-btn {
  border: 1px solid #475569;
  background: transparent;
  color: #e2e8f0;
}

.danger-btn {
  border: 1px solid #ef4444;
  background: rgba(239, 68, 68, 0.16);
  color: #fecaca;
}

.danger-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.reservations-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.card {
  padding: 1.25rem;
  border-radius: 12px;
  background: #1e293b;
  border: 1px solid #334155;
}

.resa-card {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}

.resa-meta {
  display: flex;
  gap: 1rem;
  margin-top: 0.35rem;
  color: #cbd5e1;
}

.resa-actions {
  display: flex;
  gap: 0.6rem;
}

.alert-error {
  padding: 0.7rem 0.85rem;
  border-radius: 8px;
  background: rgba(239, 68, 68, 0.16);
  border: 1px solid #ef4444;
  color: #fecaca;
}

.muted {
  color: #94a3b8;
}
</style>
