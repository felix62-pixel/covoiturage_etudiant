<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { trajetsService } from "../services/trajets";
import { reservationsService } from "../services/reservations";
import { useAuth } from "../composables/useAuth";

const route = useRoute();
const router = useRouter();
const { user } = useAuth();

const trajetId = computed(() => route.params.id);

const trajet = ref(null);
const positions = ref([]);
const loading = ref(false);
const error = ref(null);

// Réservation
const nbPlaces = ref(1);
const reserving = ref(false);
const reservationSuccess = ref(null);
const reservationError = ref(null);

// Suivi GPS
const gpsError = ref(null);
const sendingPosition = ref(false);

let echoChannel = null;

const maxPlaces = computed(() => {
  const n = Number(
    trajet.value?.places_disponibles ?? trajet.value?.places ?? 1,
  );
  return Number.isFinite(n) && n > 0 ? n : 1;
});

function extractTrajet(payload) {
  return payload?.data ?? payload?.trajet ?? payload ?? null;
}

function extractPositions(payload) {
  if (Array.isArray(payload)) return payload;
  if (Array.isArray(payload?.data)) return payload.data;
  if (Array.isArray(payload?.positions)) return payload.positions;
  return [];
}

async function loadTrajet() {
  loading.value = true;
  error.value = null;

  try {
    const payload = await trajetsService.show(trajetId.value);
    trajet.value = extractTrajet(payload);
  } catch (err) {
    error.value =
      err.response?.data?.message || "Impossible de charger ce trajet.";
  } finally {
    loading.value = false;
  }
}

async function loadPositions() {
  gpsError.value = null;
  try {
    const payload = await trajetsService.positions(trajetId.value);
    positions.value = extractPositions(payload);
  } catch (err) {
    gpsError.value =
      err.response?.data?.message || "Historique GPS indisponible.";
  }
}

async function handleReserve() {
  reservationError.value = null;
  reservationSuccess.value = null;
  reserving.value = true;

  try {
    await reservationsService.create(trajetId.value, nbPlaces.value);
    reservationSuccess.value = `Réservation enregistrée (${nbPlaces.value} place(s)).`;
    await loadTrajet();
  } catch (err) {
    reservationError.value =
      err.response?.data?.message || "Impossible de réserver ce trajet.";
  } finally {
    reserving.value = false;
  }
}

function subscribeEcho() {
  const echo = window.Echo;
  if (!echo || !trajetId.value) return;

  echoChannel = echo.channel(`trajet.${trajetId.value}`);
  echoChannel.listen(".position.updated", (event) => {
    const nextPos = event?.position ?? event;
    if (nextPos) {
      positions.value = [nextPos, ...positions.value].slice(0, 20);
    }
  });
}

function unsubscribeEcho() {
  if (window.Echo && trajetId.value) {
    window.Echo.leave(`trajet.${trajetId.value}`);
  }
  echoChannel = null;
}

async function publishCurrentPosition() {
  gpsError.value = null;

  if (!navigator.geolocation) {
    gpsError.value =
      "La géolocalisation n’est pas supportée par ce navigateur.";
    return;
  }

  sendingPosition.value = true;
  navigator.geolocation.getCurrentPosition(
    async (pos) => {
      try {
        await trajetsService.sendPosition(trajetId.value, {
          latitude: pos.coords.latitude,
          longitude: pos.coords.longitude,
        });
        await loadPositions();
      } catch (err) {
        gpsError.value =
          err.response?.data?.message || "Échec de l’envoi de position.";
      } finally {
        sendingPosition.value = false;
      }
    },
    (geoErr) => {
      gpsError.value = geoErr.message || "Position refusée ou indisponible.";
      sendingPosition.value = false;
    },
    { enableHighAccuracy: true, timeout: 10000 },
  );
}

onMounted(async () => {
  await loadTrajet();
  await loadPositions();
  subscribeEcho();
});

onBeforeUnmount(() => {
  unsubscribeEcho();
});
</script>

<template>
  <section class="detail-page">
    <div class="detail-container">
      <button type="button" class="back-btn" @click="router.push('/trajets')">
        ← Retour aux trajets
      </button>

      <p v-if="error" class="alert-error" role="alert">{{ error }}</p>
      <p v-else-if="loading" class="muted">Chargement du trajet...</p>

      <template v-else-if="trajet">
        <header class="card detail-header">
          <h1>{{ trajet.depart_label }} → {{ trajet.arrivee_label }}</h1>
          <div class="meta-grid">
            <span><strong>Statut :</strong> {{ trajet.statut ?? "—" }}</span>
            <span
              ><strong>Départ :</strong>
              {{ trajet.date_depart ?? trajet.depart_at ?? "—" }}</span
            >
            <span>
              <strong>Places disponibles :</strong>
              {{ trajet.places_disponibles ?? trajet.places ?? "—" }}
            </span>
            <span v-if="trajet.prix_place !== undefined">
              <strong>Tarif :</strong> {{ trajet.prix_place }} FCFA
            </span>
          </div>

          <p
            v-if="trajet.conducteur || trajet.vehicule"
            class="muted"
            style="margin-top: 0.75rem"
          >
            <span v-if="trajet.conducteur"
              >Conducteur : {{ trajet.conducteur.name }}</span
            >
            <span v-if="trajet.vehicule">
              — {{ trajet.vehicule.marque }} {{ trajet.vehicule.modele }} ({{
                trajet.vehicule.immatriculation
              }})
            </span>
          </p>
        </header>

        <section v-if="user" class="card">
          <h2>Réserver une place</h2>
          <p v-if="reservationError" class="alert-error" role="alert">
            {{ reservationError }}
          </p>
          <p v-if="reservationSuccess" class="alert-success">
            {{ reservationSuccess }}
          </p>

          <form class="reserve-form" @submit.prevent="handleReserve">
            <label class="field">
              <span>Nombre de places</span>
              <input
                v-model.number="nbPlaces"
                type="number"
                min="1"
                :max="maxPlaces"
                required
              />
            </label>
            <button
              type="submit"
              class="primary-btn"
              :disabled="reserving || maxPlaces < 1"
            >
              {{ reserving ? "Réservation..." : "Réserver" }}
            </button>
          </form>
        </section>

        <section class="card">
          <h2>Suivi GPS</h2>
          <p v-if="gpsError" class="alert-error" role="alert">{{ gpsError }}</p>

          <div class="gps-actions">
            <button type="button" class="secondary-btn" @click="loadPositions">
              Rafraîchir positions
            </button>
            <button
              v-if="user"
              type="button"
              class="primary-btn"
              :disabled="sendingPosition"
              @click="publishCurrentPosition"
            >
              {{ sendingPosition ? "Envoi..." : "Publier ma position" }}
            </button>
          </div>

          <ul v-if="positions.length" class="positions-list">
            <li v-for="(pos, idx) in positions" :key="pos.id ?? idx">
              lat: {{ pos.latitude }}, lng: {{ pos.longitude }}
              <span v-if="pos.created_at" class="muted">
                ({{ pos.created_at }})</span
              >
            </li>
          </ul>
          <p v-else class="muted">
            Aucune position enregistrée pour ce trajet.
          </p>
        </section>
      </template>
    </div>
  </section>
</template>

<style scoped>
.detail-page {
  min-height: 100vh;
  width: 100%;
  padding: 2.5rem 1.5rem;
  background: var(--bg);
  color: var(--text);
  font-family: var(--font-dm-sans);
}

.detail-container {
  max-width: 820px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.back-btn {
  align-self: flex-start;
  padding: 0.55rem 1rem;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: var(--font-dm-sans);
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: all var(--transition);
}

.back-btn:hover {
  border-color: var(--primary);
  background: var(--primary-light);
}

.card {
  padding: 1.5rem;
  border-radius: var(--radius-2xl);
  background: var(--surface);
  border: 1px solid var(--border);
  box-shadow: 0 4px 16px rgba(17, 24, 39, 0.03);
}

.detail-header h1 {
  margin: 0 0 1.1rem;
  font-family: var(--font-playfair);
  font-size: 1.85rem;
  letter-spacing: -0.025em;
  line-height: 1.25;
  color: var(--text);
}

.detail-header h2,
.card h2 {
  margin: 0 0 1rem;
  font-family: var(--font-playfair);
  font-size: 1.35rem;
  letter-spacing: -0.02em;
  color: var(--text);
}

.meta-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
  gap: 0.75rem 1rem;
  padding-top: 1rem;
  border-top: 1px solid var(--border);
  color: var(--text);
  font-size: 0.9rem;
}

.meta-grid span {
  font-family: var(--font-dm-mono);
  font-size: 0.85rem;
}

.meta-grid strong {
  font-family: var(--font-dm-sans);
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--muted);
  margin-right: 0.35rem;
}

.reserve-form {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 1rem;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.field span {
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--muted);
}

.field input {
  width: 130px;
  padding: 0.65rem 0.85rem;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: var(--font-dm-mono);
  font-size: 0.9rem;
  transition: border-color var(--transition), box-shadow var(--transition);
}

.field input:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px var(--primary-light);
}

.gps-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.primary-btn,
.secondary-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.65rem 1.15rem;
  border-radius: var(--radius-lg);
  font-family: var(--font-dm-sans);
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: all var(--transition);
}

.primary-btn {
  border: 1px solid var(--primary);
  background: var(--primary);
  color: var(--text);
}

.primary-btn:hover:not(:disabled) {
  background: var(--primary-dark);
  border-color: var(--primary-dark);
  color: #fff;
}

.primary-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.secondary-btn {
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
}

.secondary-btn:hover {
  border-color: var(--primary);
  background: var(--primary-light);
}

.positions-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.positions-list li {
  padding: 0.65rem 0.85rem;
  border-radius: var(--radius-lg);
  background: var(--bg);
  border: 1px solid var(--border);
  font-family: var(--font-dm-mono);
  font-size: 0.85rem;
  color: var(--text);
}

.alert-error,
.alert-success {
  margin-bottom: 1rem;
  padding: 0.75rem 1rem;
  border-radius: var(--radius-lg);
  font-size: 0.875rem;
  font-weight: 500;
}

.alert-error {
  background: var(--danger-bg);
  border: 1px solid var(--danger-border);
  color: var(--danger);
}

.alert-success {
  background: var(--success-bg);
  border: 1px solid var(--success-border);
  color: var(--success);
}

.muted {
  color: var(--muted);
  margin: 0;
}
</style>
