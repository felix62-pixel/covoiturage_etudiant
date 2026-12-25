import { createRouter, createWebHistory } from 'vue-router'

import AuthView from '../views/AuthView.vue'
import { useAuth } from '../composables/useAuth'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    
    {
      path: '/login',
      name: 'login',
      component: AuthView,
      meta: { guestOnly: true },
    },

    {
      path: '/trajets',
      name: 'trajets',
      component: () => import('../views/TrajetsView.vue'),
      meta: { requiresAuth: true },
    },

    {
      path: '/trajets/:id',
      name: 'trajet-detail',
      component: () => import('../views/TrajetDetailView.vue'),
      meta: { requiresAuth: true },
    },

    {
      path: '/reservations',
      name: 'reservations',
      component: () => import('../views/ReservationsView.vue'),
      meta: { requiresAuth: true },
    },

    

  ],
})

router.beforeEach((to) => {
  const { isAuthenticated, initialized } = useAuth()

  if (to.meta.requiresAuth && initialized.value && !isAuthenticated.value) {
    return {
      path: '/login',
      query: { redirect: to.fullPath },
    }
  }

  if (to.meta.guestOnly && isAuthenticated.value) {
    return { path: '/' }
  }

  return true
})

export default router