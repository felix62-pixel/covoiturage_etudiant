import { ref, computed } from 'vue';
import { authService } from '../services/auth';
import { authStorage } from '../services/api';

const user = ref(null);
const loading = ref(false);
const initialized = ref(false);
const error = ref(null);

const isAuthenticated = computed(() => Boolean(user.value && authStorage.getToken()));

async function fetchUser() {
  const token = authStorage.getToken();
  if (!token) {
    user.value = null;
    initialized.value = true;
    return null;
  }

  loading.value = true;
  error.value = null;
  try {
    const data = await authService.me();
    user.value = data.user ?? data.data ?? data;
    return user.value;
  } catch (err) {
    user.value = null;
    authStorage.clear();
    return null;
  } finally {
    loading.value = false;
    initialized.value = true;
  }
}

async function login(credentials) {
  loading.value = true;
  error.value = null;
  try {
    const data = await authService.login(credentials);
    user.value = data.user ?? data.data?.user ?? null;
    if (!user.value) {
      await fetchUser();
    }
    return data;
  } catch (err) {
    error.value =
      err.response?.data?.message || 'Identifiants invalides. Vérifie ton email et ton mot de passe.';
    throw err;
  } finally {
    loading.value = false;
  }
}

async function register(payload) {
  loading.value = true;
  error.value = null;
  try {
    const data = await authService.register(payload);
    user.value = data.user ?? data.data?.user ?? null;
    if (!user.value) {
      await fetchUser();
    }
    return data;
  } catch (err) {
    error.value =
      err.response?.data?.message || 'Impossible de créer le compte. Vérifie les champs saisis.';
    throw err;
  } finally {
    loading.value = false;
  }
}

async function logout() {
  loading.value = true;
  try {
    await authService.logout();
  } finally {
    user.value = null;
    loading.value = false;
  }
}

// Écoute l'événement global émis par api.js en cas de 401
window.addEventListener('auth:unauthorized', () => {
  user.value = null;
});

export function useAuth() {
  return {
    user,
    loading,
    initialized,
    error,
    isAuthenticated,
    fetchUser,
    login,
    register,
    logout,
  };
}