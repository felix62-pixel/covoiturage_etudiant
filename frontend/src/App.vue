<script setup>
import { onMounted, onUnmounted } from 'vue'
import { RouterView, useRouter } from 'vue-router'

const router = useRouter()

function handleUnauthorized() {
  const current = router.currentRoute.value
  if (current.meta.requiresAuth && current.path !== '/login') {
    router.replace({
      path: '/login',
      query: { redirect: current.fullPath },
    })
  }
}

onMounted(() => window.addEventListener('auth:unauthorized', handleUnauthorized))
onUnmounted(() => window.removeEventListener('auth:unauthorized', handleUnauthorized))
</script>

<template>
  <RouterView />
</template>