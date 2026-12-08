<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { api } from '../../services/api'

const users = ref([])
const loading = ref(false)
const error = ref('')
const search = ref('')
const statusFilter = ref('all')
const showForm = ref(false)
const editingId = ref(null)
const form = reactive({ full_name: '', email: '', phone: '', role: 'member', status: 'active' })
const pagination = ref({ current_page: 1, last_page: 1, per_page: 20, total: 0 })

async function load({ page = 1 } = {}) {
  loading.value = true; error.value = ''
  try {
    const params = { page, search: search.value || undefined, status: statusFilter.value === 'all' ? undefined : statusFilter.value }
    const data = await api.admin.users(params)
    users.value = data.data || data
    pagination.value = { current_page: data.current_page ?? 1, last_page: data.last_page ?? 1, per_page: data.per_page ?? 20, total: data.total ?? 0 }
  } catch (e) { error.value = e.message || 'Failed to load users.' }
  finally { loading.value = false }
}

async function openAdd() { Object.assign(form, { full_name: '', email: '', phone: '', role: 'member', status: 'active' }); editingId.value = null; showForm.value = true }
async function edit(user) { Object.assign(form, { ...user }); editingId.value = user.id; showForm.value = true }
async function save() {
  error.value = ''
  try {
    if (editingId.value) await api.admin.updateUser(editingId.value, form)
    showForm.value = false; await load({ page: pagination.value.current_page })
  } catch (e) { error.value = e.message || 'Failed to save user.' }
}
async function suspend(user) {
  const target = user.status === 'active' ? 'suspended' : 'active'
  if (!confirm(`${user.status === 'active' ? 'Suspend' : 'Activate'} "${user.full_name || user.email}"?`)) return
  try { await api.admin.updateUser(user.id, { status: target }); await load({ page: pagination.value.current_page }) }
  catch (e) { error.value = e.message || 'Failed to update user status.' }
}
onMounted(load)
</script>
<template>
  <div class="page-heading">
    <div><h1>User Management</h1><p>Manage library member profiles, account status and borrowing activity</p></div>
    <button class="primary" @click="openAdd">＋ Add user</button>
  </div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="toolbar">
    <input v-model="search" placeholder="⌕ Search name, email or phone" @input="load({ page: 1 })" />
    <select v-model="statusFilter" @change="load({ page: 1 })">
      <option value="all">All statuses</option><option value="active">Active</option><option value="suspended">Suspended</option>
    </select>
    <span class="muted">{{ pagination.total }} members</span>
  </div>
  <section class="panel table-wrap">
    <table>
      <thead><tr><th>MEMBER</th><th>EMAIL</th><th>PHONE</th><th>ROLE</th><th>STATUS</th><th>BORROWS</th><th>ACTION</th></tr></thead>
      <tbody>
        <tr v-for="u in users" :key="u.id">
          <td><strong>{{ u.full_name || u.name || '—' }}</strong></td>
          <td>{{ u.email }}</td>
          <td>{{ u.phone || '—' }}</td>
          <td><span class="badge">{{ u.role }}</span></td>
          <td><span class="status" :class="u.status">{{ u.status }}</span></td>
          <td>{{ u.borrowings_count ?? 0 }}</td>
          <td>
            <button class="link-button" @click="edit(u)">Edit</button>
            <button class="link-button" @click="suspend(u)" style="color:#ff9aa8">{{ u.status === 'active' ? 'Suspend' : 'Activate' }}</button>
          </td>
        </tr>
        <tr v-if="users.length === 0"><td class="empty-cell" :colspan="7">No members found.</td></tr>
      </tbody>
    </table>
    <div class="table-footer" v-if="pagination.total > 0">
      <button :disabled="pagination.current_page <= 1" @click="load({ page: pagination.current_page - 1 })">‹ Prev</button>
      <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <button :disabled="pagination.current_page >= pagination.last_page" @click="load({ page: pagination.current_page + 1 })">Next ›</button>
    </div>
  </section>
  <div v-if="showForm" class="modal-backdrop" @click.self="showForm=false">
    <form class="modal panel" @submit.prevent="save">
      <div class="modal-head"><h2>{{ editingId ? 'Edit user' : 'Add user' }}</h2><button type="button" class="icon-button" @click="showForm=false">✕</button></div>
      <label>Full name<input v-model="form.full_name" required/></label>
      <label>Email address<input v-model="form.email" type="email" required/></label>
      <label>Phone number<input v-model="form.phone"/></label>
      <label>Role<select v-model="form.role"><option>member</option><option>admin</option></select></label>
      <label>Status<select v-model="form.status"><option>active</option><option>suspended</option></select></label>
      <div class="modal-actions"><button class="secondary" @click="showForm=false">Cancel</button><button class="primary" type="submit">{{ editingId ? 'Update user' : 'Add user' }}</button></div>
    </form>
  </div>
</template>

<style scoped>
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
.form-grid label{display:flex;flex-direction:column;gap:6px;font-size:14px}
.form-grid label small{color:#9aa9bf;font-size:12px}
.form-grid input,.form-grid select,.form-grid textarea{padding:8px 10px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.form-grid textarea{min-height:80px;resize:vertical}
.modal-head{display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid #2a3a52;margin-bottom:16px}
.icon-button{width:32px;height:32px;border-radius:6px;border:1px solid #2e3e55;background:#101b2d;color:#e8eef8;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.badge{display:inline-block;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:600;background:#1b293e;color:#9aa9bf;text-transform:uppercase}
.status{display:inline-block;padding:2px 8px;border-radius:12px;font-size:12px;font-weight:600;text-transform:uppercase}
.status.active{background:#073d3b;color:#44d5a8}
.status.suspended{background:#4b2333;color:#ff9aa8}
.table-footer{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-top:1px solid #2a3a52;font-size:13px;color:#9aa9bf}
.table-footer button:disabled{opacity:.5;cursor:not-allowed}
.modal{padding:20px;max-width:560px;width:90%;max-height:90vh;overflow-y:auto}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.modal-actions .secondary{padding:8px 16px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer}
.modal-actions .primary{padding:8px 16px;border-radius:6px;background:#2563eb;color:#fff;border:none;cursor:pointer}
.link-button{background:none;border:none;color:#2563eb;cursor:pointer;padding:4px 8px;font-size:14px}
.link-button:hover{text-decoration:underline}
</style>
