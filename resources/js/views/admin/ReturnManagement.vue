<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { api } from '../../services/api'

const returns = ref([])
const loading = ref(false)
const error = ref('')
const search = ref('')
const statusFilter = ref('all')
const showForm = ref(false)
const editingId = ref(null)
const form = reactive({ status: 'completed', condition_notes: '' })
const pagination = ref({ current_page: 1, last_page: 1, per_page: 20, total: 0 })

async function load({ page = 1 } = {}) {
  loading.value = true; error.value = ''
  try {
    const params = { page, search: search.value || undefined, status: statusFilter.value === 'all' ? undefined : statusFilter.value }
    const data = await api.admin.returns(params)
    returns.value = data.data || data
    pagination.value = { current_page: data.current_page ?? 1, last_page: data.last_page ?? 1, per_page: data.per_page ?? 20, total: data.total ?? 0 }
  } catch (e) { error.value = e.message || 'Failed to load return requests.' }
  finally { loading.value = false }
}

async function processReturn(ret) {
  const status = prompt(`Process return for "${ret.borrowing?.book?.title || 'book'}"?\nEnter 'completed' or 'rejected':`)
  if (!status || !['completed','rejected'].includes(status)) return
  const notes = prompt('Condition notes (optional):') || ''
  try { await api.admin.processReturn(ret.return_id, { status, condition_notes: notes }); await load({ page: pagination.value.current_page }) }
  catch (e) { error.value = e.message || 'Failed to process return.' }
}
function statusLabel(s) { return s.charAt(0).toUpperCase() + s.slice(1).replace('_',' ') }
onMounted(load)
</script>
<template>
  <div class="page-heading">
    <div><h1>Return Management</h1><p>Review return requests, confirm book condition and manage overdue returns</p></div>
  </div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="toolbar">
    <input v-model="search" placeholder="⌕ Search member, book or record ID" @input="load({ page: 1 })" />
    <select v-model="statusFilter" @change="load({ page: 1 })">
      <option value="all">All statuses</option><option value="pending">Pending</option><option value="completed">Completed</option><option value="rejected">Rejected</option>
    </select>
    <span class="muted">{{ pagination.total }} requests</span>
  </div>
  <section class="panel table-wrap">
    <table>
      <thead><tr><th>BOOK / MEMBER</th><th>REQUEST DATE</th><th>DUE DATE</th><th>LATE FEE</th><th>STATUS</th><th>ACTION</th></tr></thead>
      <tbody>
        <tr v-for="r in returns" :key="r.return_id">
          <td><strong>{{ r.borrowing?.book?.title || '—' }}</strong><br/><small class="subline">{{ r.borrowing?.user?.full_name || r.borrowing?.user?.name || '—' }}</small></td>
          <td>{{ r.request_date ? new Date(r.request_date).toLocaleDateString() : '—' }}</td>
          <td>{{ r.borrowing?.due_date ? new Date(r.borrowing.due_date).toLocaleDateString() : '—' }}</td>
          <td>{{ Number(r.late_fee || 0).toLocaleString('en-US') }} MMK</td>
          <td><span class="status" :class="r.status">{{ statusLabel(r.status) }}</span></td>
          <td>
            <button v-if="r.status === 'pending'" class="link-button" @click="processReturn(r)">Process</button>
            <button v-else class="link-button">View</button>
          </td>
        </tr>
        <tr v-if="returns.length === 0"><td class="empty-cell" :colspan="6">No return requests found.</td></tr>
      </tbody>
    </table>
    <div class="table-footer" v-if="pagination.total > 0">
      <button :disabled="pagination.current_page <= 1" @click="load({ page: pagination.current_page - 1 })">‹ Prev</button>
      <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <button :disabled="pagination.current_page >= pagination.last_page" @click="load({ page: pagination.current_page + 1 })">Next ›</button>
    </div>
  </section>
</template>

<style scoped>
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
.form-grid label{display:flex;flex-direction:column;gap:6px;font-size:14px}
.form-grid label small{color:#9aa9bf;font-size:12px}
.form-grid input,.form-grid select,.form-grid textarea{padding:8px 10px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.modal-head{display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid #2a3a52;margin-bottom:16px}
.icon-button{width:32px;height:32px;border-radius:6px;border:1px solid #2e3e55;background:#101b2d;color:#e8eef8;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.status{display:inline-block;padding:2px 8px;border-radius:12px;font-size:12px;font-weight:600;text-transform:uppercase}
.status.pending{background:#49391a;color:#f3c75d}
.status.completed{background:#073d3b;color:#44d5a8}
.status.rejected{background:#4b2333;color:#ff9aa8}
.table-footer{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-top:1px solid #2a3a52;font-size:13px;color:#9aa9bf}
.table-footer button:disabled{opacity:.5;cursor:not-allowed}
.modal{padding:20px;max-width:560px;width:90%;max-height:90vh;overflow-y:auto}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.modal-actions .secondary{padding:8px 16px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer}
.modal-actions .primary{padding:8px 16px;border-radius:6px;background:#2563eb;color:#fff;border:none;cursor:pointer}
.link-button{background:none;border:none;color:#438bff;cursor:pointer;padding:4px 8px;font-size:14px}
.link-button:hover{text-decoration:underline}
</style>
