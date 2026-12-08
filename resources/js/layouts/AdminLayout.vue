<script setup>
import { ref, onMounted } from 'vue'
import Sidebar from '../components/Sidebar.vue'
import { api } from '../services/api'
import { useRouter } from 'vue-router'

const user = ref(null)
const router = useRouter()

onMounted(() => {
  try {
    const stored = localStorage.getItem('dl-user')
    if (stored) user.value = JSON.parse(stored)
  } catch {}
})

window.addEventListener('storage', () => {
  try {
    const stored = localStorage.getItem('dl-user')
    if (stored) user.value = JSON.parse(stored)
  } catch {}
})

async function logout() {
  try { await api.logout() } catch {}
  localStorage.removeItem('dl-token')
  localStorage.removeItem('dl-user')
  router.push('/login')
}
</script>

<template>
  <div class="app-shell">
    <Sidebar role="admin" :user="user" />
    <main class="main-area">
      <header class="topbar">
        <span>Admin / {{ $route.meta.title || 'Workspace' }}</span>
        <div class="top-actions">
          <input placeholder="⌕ Search workspace..." />
          <button class="link-button" @click="logout" style="color:#ff9aa8">Log out</button>
          <span class="avatar">{{ user ? (user.full_name || user.name || '').split(' ').map(n => n[0]).join('').toUpperCase().slice(0,2) : 'AT' }}</span>
        </div>
      </header>
      <section class="page-wrap"><RouterView /></section>
    </main>
  </div>
</template>