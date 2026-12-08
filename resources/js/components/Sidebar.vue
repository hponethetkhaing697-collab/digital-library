<script setup>
import { computed } from 'vue'
import { useRoute, RouterLink, useRouter } from 'vue-router'

const props = defineProps({
  role: { type: String, required: true },
  user: { type: Object, default: () => null }
})

const route = useRoute()
const router = useRouter()

const openProfile = () => {
  router.push(props.role === 'admin' ? '/admin/users' : '/member/profile')
}

const admin = [
  ['Dashboard', '/admin/dashboard'],
  ['Books', '/admin/books'],
  ['Authors', '/admin/authors'],
  ['Categories', '/admin/categories'],
  ['Borrowing Management', '/admin/borrowings'],
  ['Return Management', '/admin/returns'],
  ['Payment Management', '/admin/payments'],
  ['Users', '/admin/users'],
  ['Reports', '/admin/reports'],
  ['Library Settings', '/admin/settings']
]

const member = [
  ['Dashboard', '/member/dashboard'],
  ['Browse Books', '/member/browse'],
  ['My Borrowings', '/member/borrowings'],
  ['Borrowing History', '/member/history'],
  ['Payment History', '/member/payment-history'],
  ['My Reviews', '/member/reviews'],
  ['Notifications', '/member/notifications'],
  ['My Profile', '/member/profile'],
  ['Settings', '/member/settings']
]

const items = computed(() => props.role === 'admin' ? admin : member)

const displayUser = computed(() => {
  if (props.user) return props.user
  try {
    const stored = localStorage.getItem('dl-user')
    return stored ? JSON.parse(stored) : null
  } catch {
    return null
  }
})

const userInitials = computed(() => {
  const u = displayUser.value
  if (!u) return props.role === 'admin' ? 'AT' : 'AT'
  const name = u.full_name || u.name || ''
  return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2)
})

const userName = computed(() => {
  const u = displayUser.value
  if (!u) return 'Alex Taylor'
  return u.full_name || u.name || 'User'
})

const userRole = computed(() => {
  const u = displayUser.value
  if (!u) return props.role === 'admin' ? 'Administrator' : 'Library member'
  return u.role === 'admin' ? 'Administrator' : 'Library member'
})
</script>

<template>
  <aside class="sidebar">
    <div class="brand"><span class="brand-mark">D</span><span>Digital Library</span></div>
    <div class="nav-label">{{ props.role === 'admin' ? 'WORKSPACE' : 'MAIN MENU' }}</div>
    <RouterLink
      v-for="item in items"
      :key="item[1]"
      :to="item[1]"
      class="nav-item"
      :class="{ active: route.path === item[1] }"
    >{{ item[0] }}</RouterLink>
    <div class="sidebar-user" @click="openProfile">
      <span class="avatar">{{ userInitials }}</span>
      <div>
        <strong>{{ userName }}</strong>
        <small>{{ userRole }}</small>
      </div>
    </div>
  </aside>
</template>