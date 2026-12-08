<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { api } from '../../services/api'

const authors = ref([])
const loading = ref(false)
const error = ref('')
const search = ref('')
const statusFilter = ref('all')
const showForm = ref(false)
const editingId = ref(null)
const form = reactive({ author_name: '', biography: '', status: 'active' })
const pagination = ref({ current_page: 1, last_page: 1, per_page: 20, total: 0 })

async function load({ page = 1 } = {}) {
  loading.value = true; error.value = ''
  try {
    const params = { page, search: search.value || undefined, status: statusFilter.value === 'all' ? undefined : statusFilter.value }
    const data = await api.admin.authors(params)
    authors.value = data.data || data
    pagination.value = { current_page: data.current_page ?? 1, last_page: data.last_page ?? 1, per_page: data.per_page ?? 20, total: data.total ?? 0 }
  } catch (e) { error.value = e.message || 'Failed to load authors.' }
  finally { loading.value = false }
}

async function openAdd() { Object.assign(form, { author_name: '', biography: '', status: 'active' }); editingId.value = null; showForm.value = true }
async function edit(author) { Object.assign(form, { ...author }); editingId.value = author.author_id; showForm.value = true }
async function save() {
  error.value = ''
  try {
    if (editingId.value) await api.admin.updateAuthor(editingId.value, form)
    else await api.admin.createAuthor(form)
    showForm.value = false; await load({ page: pagination.value.current_page })
  } catch (e) { error.value = e.message || 'Failed to save author.' }
}
async function deleteAuthor(author) {
  if (!author || !author.author_id) { error.value = 'Invalid author record.'; return }
  if (!confirm(`Delete "${author.author_name}"?`)) return
  error.value = ''
  try { await api.admin.deactivateAuthor(author.author_id); await load({ page: pagination.value.current_page }) }
  catch (e) { error.value = e.message || 'Failed to delete author.' }
}
async function deactivate(author) {
  const action = author.status === 'active' ? 'Deactivate' : 'Activate'
  if (!confirm(`${action} "${author.author_name}"?`)) return
  try { await api.admin.deactivateAuthor(author.author_id); await load({ page: pagination.value.current_page }) }
  catch (e) { error.value = e.message || 'Failed to update author status.' }
}
onMounted(load)
</script>
<template>
  <div class="page-heading">
    <div><h1>Author Management</h1><p>Manage authors and keep catalog records organized</p></div>
    <button class="primary" @click="openAdd">＋ Add author</button>
  </div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="toolbar">
    <input v-model="search" placeholder="⌕ Search authors..." @input="load({ page: 1 })" />
    <select v-model="statusFilter" @change="load({ page: 1 })">
      <option value="all">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option>
    </select>
    <span class="muted">{{ pagination.total }} authors</span>
  </div>
  <section class="panel table-wrap">
    <table>
      <thead><tr><th>AUTHOR</th><th>BIOGRAPHY</th><th>BOOKS</th><th>STATUS</th><th>ACTION</th></tr></thead>
      <tbody>
        <tr v-for="a in authors" :key="a.author_id">
          <td><strong>{{ a.author_name }}</strong></td>
          <td>{{ a.biography || '—' }}</td>
          <td>{{ a.books_count ?? 0 }} book(s)</td>
          <td><span class="status" :class="a.status">{{ a.status }}</span></td>
<td>
  <button class="link-button" @click="edit(a)">Edit</button>
  <button class="link-button" @click="deactivate(a)" style="color:#ff9aa8">{{ a.status === 'active' ? 'Deactivate' : 'Activate' }}</button>
  <button class="link-button" @click="deleteAuthor(a)" style="color:#ff6b6b">Delete</button>
</td>
        </tr>
        <tr v-if="authors.length === 0"><td class="empty-cell" :colspan="5">No authors found.</td></tr>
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
      <div class="modal-head"><h2>{{ editingId ? 'Edit author' : 'Add author' }}</h2><button type="button" class="icon-button" @click="showForm=false">✕</button></div>
      <div class="form-grid">
        <label>Author name<input v-model="form.author_name" required/></label>
        <label>Biography<textarea v-model="form.biography" rows="3"></textarea><small class="field-help">Short author bio shown on book detail pages</small></label>
        <label>Status<select v-model="form.status"><option>active</option><option>inactive</option></select><small class="field-help">Inactive authors are hidden from the catalog</small></label>
      </div>
      <div class="modal-actions"><button class="secondary" @click="showForm=false">Cancel</button><button class="primary" type="submit">{{ editingId ? 'Update author' : 'Add author' }}</button></div>
    </form>
  </div>
</template>

<style scoped>
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px}
.form-grid label{display:flex;flex-direction:column;gap:4px;font-size:14px}
.form-grid label small{color:#9aa9bf;font-size:12px}
.form-grid input,.form-grid select,.form-grid textarea{padding:8px 10px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.form-grid textarea{min-height:60px;resize:vertical}
.field-help{font-size:11px;color:#6b7a94;margin-top:2px}
.modal-head{display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid #2a3a52;margin-bottom:16px}
.icon-button{width:32px;height:32px;border-radius:6px;border:1px solid #2e3e55;background:#101b2d;color:#e8eef8;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.status{display:inline-block;padding:2px 8px;border-radius:12px;font-size:12px;font-weight:600;text-transform:uppercase}
.status.active{background:#073d3b;color:#44d5a8}
.status.inactive{background:#4b2333;color:#ff9aa8}
.table-footer{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-top:1px solid #2a3a52;font-size:13px;color:#9aa9bf}
.table-footer button:disabled{opacity:.5;cursor:not-allowed}
.modal{padding:20px;max-width:560px;width:90%;max-height:90vh;overflow-y:auto}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.modal-actions .secondary{padding:8px 16px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer}
.modal-actions .primary{padding:8px 16px;border-radius:6px;background:#2563eb;color:#fff;border:none;cursor:pointer}
.link-button{background:none;border:none;color:#438bff;cursor:pointer;padding:4px 8px;font-size:14px}
.link-button:hover{text-decoration:underline}
</style>
