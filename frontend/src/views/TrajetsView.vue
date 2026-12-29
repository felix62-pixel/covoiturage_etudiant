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
  <section class="page-shell">
    <div class="page-container">
      <header class="trajets-header">
        <div>
          <h1>Trajets disponibles</h1>
          <p v-if="user" class="muted">Connecté en tant que {{ user.name }}</p>
        </div>
        <div class="header-actions">
          <router-link to="/reservations" class="btn-secondary">
            Mes réservations
          </router-link>
          <button type="button" class="btn-secondary" @click="handleLogout">
            Déconnexion
          </button>
        </div>
      </header>

      <form class="card filters-bar" @submit.prevent="fetchTrajets">
        <input
          v-model.trim="filters.depart"
          class="input"
          type="text"
          placeholder="Départ (ex. Campus Abomey-Calavi)"
        />
        <input
          v-model.trim="filters.destination"
          class="input"
          type="text"
          placeholder="Destination (ex. Porto-Novo)"
        />
        <input v-model="filters.date" class="input" type="date" />
        <button type="submit" class="btn-primary" :disabled="loading">
          Rechercher
        </button>
        <button
          type="button"
          class="btn-secondary"
          @click="resetFilters"
          :disabled="loading"
        >
          Réinitialiser
        </button>
      </form>

      <p v-if="error" class="alert-error" role="alert">{{ error }}</p>
      <p v-else-if="loading" class="muted">Chargement des trajets...</p>
      <div v-else-if="trajets.length === 0" class="card muted">
        Aucun trajet ne correspond à ta recherche.
      </div>

      <ul v-else class="trajets-list">
        <li v-for="trajet in trajets" :key="trajet.id" class="card trajet-card">
          <div class="trajet-main">
            <strong class="route-title">
              {{ trajet.depart_label }} → {{ trajet.arrivee_label }}
            </strong>
            <span class="muted mono date-text">{{ trajet.date_depart }}</span>
          </div>

          <div class="trajet-meta">
            <span class="badge">
              {{ trajet.places_disponibles }} place(s)
            </span>
            <span v-if="trajet.prix_place !== undefined" class="price mono">
              {{ trajet.prix_place }} FCFA
            </span>
            <button
              type="button"
              class="btn-primary"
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
.trajets-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}

.trajets-header h1 {
  font-size: 2rem;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.filters-bar {
  display: grid;
  grid-template-columns: 1fr 1fr 170px auto auto;
  gap: 0.75rem;
  align-items: center;
}

.trajets-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.trajet-card {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  transition: border-color var(--transition), transform var(--transition);
}

.trajet-card:hover {
  border-color: var(--primary);
  transform: translateY(-1px);
}

.trajet-main {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.route-title {
  font-size: 1.1rem;
  font-weight: 700;
}

.date-text {
  font-size: 0.85rem;
}

.trajet-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 1rem;
}

.price {
  font-weight: 600;
  font-size: 0.95rem;
  color: var(--text);
}

@media (max-width: 820px) {
  .filters-bar {
    grid-template-columns: 1fr;
  }
}
</style>