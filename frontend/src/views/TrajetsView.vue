<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { trajetsService } from '../services/trajets'
import { useAuth } from '../composables/useAuth'

const router = useRouter()
const { user, logout } = useAuth()

const trajets = ref([])
const loading = ref(false)
const error = ref(null)

const filters = reactive({
  depart: '',
  destination: '',
  date: '',
})

function extractTrajets(payload) {
  if (Array.isArray(payload)) return payload
  if (Array.isArray(payload?.data)) return payload.data
  if (Array.isArray(payload?.trajets)) return payload.trajets
  return []
}

async function fetchTrajets() {
  loading.value = true
  error.value = null

  const params = {}
  if (filters.depart) params.depart = filters.depart
  if (filters.destination) params.destination = filters.destination
  if (filters.date) params.date = filters.date

  try {
    const payload = await trajetsService.list(params)
    trajets.value = extractTrajets(payload)
  } catch (err) {
    error.value =
      err.response?.data?.message || 'Impossible de charger les trajets pour le moment.'
  } finally {
    loading.value = false
  }
}

function resetFilters() {
  filters.depart = ''
  filters.destination = ''
  filters.date = ''
  fetchTrajets()
}

function openDetail(trajet) {
  router.push(`/trajets/${trajet.id}`)
}

async function handleLogout() {
  await logout()
  router.replace('/login')
}

onMounted(fetchTrajets)
</script>

<template>
  <section class="trajets-page">
    <header class="trajets-header">
      <div>
        <h1>Trajets disponibles</h1>
        <p v-if="user">Connecté en tant que {{ user.name }}</p>
      </div>
      <div class="header-actions">
        <router-link to="/reservations">Mes réservations</router-link>
        <router-link to="/profil">Profil</router-link>
        <button type="button" @click="handleLogout">Déconnexion</button>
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
      <button type="submit" :disabled="loading">Rechercher</button>
      <button type="button" @click="resetFilters" :disabled="loading">Réinitialiser</button>
    </form>

    <p v-if="error" class="alert-error" role="alert">{{ error }}</p>
    <p v-else-if="loading">Chargement des trajets...</p>
    <p v-else-if="trajets.length === 0">Aucun trajet ne correspond à ta recherche.</p>

    <ul v-else class="trajets-list">
      <li v-for="trajet in trajets" :key="trajet.id" class="trajet-card">
        <div class="trajet-main">
          <strong>{{ trajet.depart ?? trajet.origine }} → {{ trajet.destination }}</strong>
          <span>{{ trajet.date_depart ?? trajet.depart_at ?? '' }}</span>
        </div>
        <div class="trajet-meta">
          <span>Places : {{ trajet.places_disponibles ?? trajet.places ?? '—' }}</span>
          <span v-if="trajet.prix !== undefined">{{ trajet.prix }} FCFA</span>
          <button type="button" @click="openDetail(trajet)">Voir le détail</button>
        </div>
      </li>
    </ul>
  </section>
</template>