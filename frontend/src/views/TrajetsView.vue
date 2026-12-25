<script setup>
import { onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import { trajetsService } from "../services/trajets";
import { useAuth } from "../composables/useAuth";

const router = useRouter();
const { user, logout } = useAuth();

const trajets = ref([]);
const loading = ref(false);
const error = ref(null);

const filters = reactive({
  depart: "",
  destination: "",
  date: "",
});

function extractTrajets(payload) {
  if (Array.isArray(payload)) return payload;
  if (Array.isArray(payload?.data)) return payload.data;
  if (Array.isArray(payload?.trajets)) return payload.trajets;
  return [];
}

async function fetchTrajets() {
  loading.value = true;
  error.value = null;

  const params = {};
  if (filters.depart) params.depart = filters.depart;
  if (filters.destination) params.destination = filters.destination;
  if (filters.date) params.date = filters.date;

  try {
    const payload = await trajetsService.list(params);
    trajets.value = extractTrajets(payload);
  } catch (err) {
    error.value =
      err.response?.data?.message ||
      "Impossible de charger les trajets pour le moment.";
  } finally {
    loading.value = false;
  }
}

function resetFilters() {
  filters.depart = "";
  filters.destination = "";
  filters.date = "";
  fetchTrajets();
}

function openDetail(trajet) {
  if (!trajet?.id) return;
  router.push(`/trajets/${trajet.id}`);
}

async function handleLogout() {
  await logout();
  router.replace("/login");
}

onMounted(fetchTrajets);
</script>

<template>
  <section class="trajets-page">
    <div class="trajets-container">
      <header class="trajets-header">
        <div>
          <h1>Trajets disponibles</h1>
          <p v-if="user" class="muted">Connecté en tant que {{ user.name }}</p>
        </div>
        <div class="header-actions">
          <router-link to="/reservations" class="nav-link">
            Mes réservations
          </router-link>
          <button type="button" class="secondary-btn" @click="handleLogout">
            Déconnexion
          </button>
        </div>
      </header>

      <form class="filters-bar" @submit.prevent="fetchTrajets">
        <input
          v-model.trim="filters.depart"
          type="text"
          placeholder="Départ (ex. Campus Abomey-Calavi)"
        />
        <input
          v-model.trim="filters.destination"
          type="text"
          placeholder="Destination (ex. Porto-Novo)"
        />
        <input v-model="filters.date" type="date" />
        <button type="submit" class="primary-btn" :disabled="loading">
          Rechercher
        </button>
        <button
          type="button"
          class="secondary-btn"
          @click="resetFilters"
          :disabled="loading"
        >
          Réinitialiser
        </button>
      </form>

      <p v-if="error" class="alert-error" role="alert">{{ error }}</p>
      <p v-else-if="loading" class="muted">Chargement des trajets...</p>
      <p v-else-if="trajets.length === 0" class="muted">
        Aucun trajet ne correspond à ta recherche.
      </p>

      <ul v-else class="trajets-list">
        <li v-for="trajet in trajets" :key="trajet.id" class="trajet-card">
          <div class="trajet-main">
            <strong>
              {{ trajet.depart_label }} → {{ trajet.arrivee_label }}
            </strong>
            <span class="muted">{{ trajet.date_depart }}</span>
          </div>

          <div class="trajet-meta">
            <span>Places : {{ trajet.places_disponibles }}</span>
            <span v-if="trajet.prix_place !== undefined">
              <strong>Tarif :</strong> {{ trajet.prix_place }} FCFA
            </span>
            <button
              type="button"
              class="primary-btn"
              @click="openDetail(trajet)"
            >
              Voir le détail
            </button>
          </div>
        </li>
      </ul>
    </div>
  </section>
</template>

<style scoped>
.trajets-page {
  min-height: 100vh;
  width: 100%;
  padding: 2rem 1.5rem;
  background: #0f172a;
  color: #f8fafc;
}

.trajets-container {
  max-width: 960px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.trajets-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}

.trajets-header h1 {
  margin: 0;
  font-size: 1.6rem;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.filters-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 0.65rem;
  padding: 1rem;
  border-radius: 12px;
  background: #1e293b;
  border: 1px solid #334155;
}

.filters-bar input {
  flex: 1 1 180px;
  padding: 0.6rem 0.75rem;
  border-radius: 8px;
  border: 1px solid #475569;
  background: #0f172a;
  color: #f8fafc;
}

.trajets-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.trajet-card {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1.25rem;
  border-radius: 12px;
  background: #1e293b;
  border: 1px solid #334155;
}

.trajet-main {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.trajet-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 1rem;
}

.primary-btn,
.secondary-btn,
.nav-link {
  padding: 0.55rem 0.95rem;
  border-radius: 8px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}

.primary-btn {
  border: none;
  background: #2563eb;
  color: #fff;
}

.primary-btn:disabled,
.secondary-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.secondary-btn,
.nav-link {
  border: 1px solid #475569;
  background: transparent;
  color: #e2e8f0;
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
  margin: 0.2rem 0 0;
}
</style>