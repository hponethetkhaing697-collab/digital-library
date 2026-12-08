<script setup>
import { computed, onMounted, ref } from 'vue'
import { api } from '../../services/api'

const notifications = ref([])
const loading = ref(false)
const error = ref('')
const filter = ref('All notifications')

async function load() {
  loading.value = true; error.value = ''
  try { notifications.value = (await api.myNotifications()).data || [] }
  catch (e) { error.value = e.message || 'Failed to load notifications.' }
  finally { loading.value = false }
}

async function markRead(n) {
  if (n.is_read) return
  try { await api.readNotification(n.notification_id); n.is_read = true }
  catch (e) { error.value = e.message || 'Failed to mark read.' }
}
async function markAll() {
  for (const n of notifications.value) {
    if (!n.is_read) { try { await api.readNotification(n.notification_id); n.is_read = true } catch {} }
  }
}

const visible = computed(() => notifications.value.filter(n =>
  filter.value === 'All notifications' || (filter.value === 'Unread' && !n.is_read) || (filter.value === 'Read' && n.is_read)))
const unread = computed(() => notifications.value.filter(n => !n.is_read).length)
onMounted(load)
</script>
<template>
  <div class="page-heading"><div><h1>Notifications</h1><p>Stay in the loop with updates about your library account.</p></div><button class="secondary" :disabled="!unread" @click="markAll">Mark all as read</button></div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="notification-toolbar"><div class="filter-tabs"><button v-for="f in ['All notifications','Unread','Read']" :key="f" :class="{chosen:filter===f}" @click="filter=f">{{f}} <span v-if="f==='Unread'">{{unread}}</span></button></div><span class="muted">{{unread}} unread</span></div>
  <section class="notification-list"><article v-for="n in visible" :key="n.notification_id" class="panel notification-item" :class="{unread:!n.is_read}"><div class="notification-icon" :class="n.type">{{n.type==='success'?'✓':n.type==='warning'?'!':n.type==='danger'?'×':'i'}}</div><div class="notification-copy"><div class="notification-title"><h3>{{n.title}}</h3><span v-if="!n.is_read" class="status pending">NEW</span><span v-else class="muted">READ</span></div><p>{{n.message}}</p><small>{{n.created_at ? new Date(n.created_at).toLocaleString() : '—' }}</small></div><button v-if="!n.is_read" class="link-button" @click="markRead(n)">Mark read</button></article><div v-if="!visible.length" class="panel empty-cell">No notifications in this view.</div></section>
</template>

<style scoped>
.notification-toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
.filter-tabs{display:flex;gap:8px}
.filter-tabs button{padding:6px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer;font-size:13px}
.filter-tabs button.chosen{background:#2563eb;color:#fff;border-color:#2563eb}
.notification-list{display:flex;flex-direction:column;gap:8px}
.notification-item{display:flex;gap:12px;padding:12px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e}
.notification-item.unread{background:#1e3e70;border-color:#438bff}
.notification-icon{width:32px;height:32px;border-radius:50%;background:#101b2d;display:flex;align-items:center;justify-content:center;font-size:16px;color:#e8eef8;flex-shrink:0}
.notification-copy{flex:1}
.notification-title{display:flex;justify-content:space-between;align-items:flex-start}
.notification-title h3{margin:0;font-size:14px;color:#e8eef8}
.notification-title .pending{background:#49391a;color:#f3c75d}
.notification-copy p{margin:4px 0 2px;font-size:13px;color:#e8eef8}
.notification-copy small{font-size:12px;color:#9aa9bf}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.status{display:inline-block;padding:2px 8px;border-radius:12px;font-size:12px;font-weight:600;text-transform:uppercase}
.status.pending{background:#49391a;color:#f3c75d}
.link-button{background:none;border:none;color:#438bff;cursor:pointer;padding:4px 8px;font-size:14px}
.link-button:hover{text-decoration:underline}
</style>
