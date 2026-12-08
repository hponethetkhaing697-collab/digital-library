<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { api } from '../../services/api'
import { Calendar, Clock, FileText } from 'lucide-vue-next'

const borrowings = ref([])
const loading = ref(false)
const error = ref('')
const search = ref('')
const statusFilter = ref('all')
const hideReturned = ref(true)

watch(statusFilter, (val) => { if (val === 'returned') hideReturned.value = false })

const visible = computed(() => borrowings.value.filter(b => {
  const matchStatus = statusFilter.value === 'all' || b.status === statusFilter.value
  if (statusFilter.value !== 'all') return matchStatus
  return matchStatus && !(hideReturned.value && b.status === 'returned')
}))
const showForm = ref(false)
const editingId = ref(null)
const form = reactive({ status: 'pending', reason: '' })
const pagination = ref({ current_page: 1, last_page: 1, per_page: 20, total: 0 })
const approveModal = ref(false)
const approveId = ref(null)
const approvePeriod = ref(null)
const defaultPeriod = ref(30)

async function load({ page = 1 } = {}) {
  loading.value = true; error.value = ''
  try {
    const params = { page, search: search.value || undefined, status: statusFilter.value === 'all' ? undefined : statusFilter.value }
    const data = await api.admin.borrowings(params)
    borrowings.value = data.data || data
    pagination.value = { current_page: data.current_page ?? 1, last_page: data.last_page ?? 1, per_page: data.per_page ?? 20, total: data.total ?? 0 }
  } catch (e) { error.value = e.message || 'Failed to load borrowings.' }
  finally { loading.value = false }
}

async function openApprove(borrowing) {
  approveId.value = borrowing.borrowing_id
  approvePeriod.value = borrowing.borrow_period_days ?? defaultPeriod.value
  approveModal.value = true
}

async function confirmApprove() {
  if (!approveId.value) return
  try {
    await api.admin.approveBorrowing(approveId.value, approvePeriod.value)
    approveModal.value = false
    approveId.value = null
    await load({ page: pagination.value.current_page })
  } catch (e) { error.value = e.message || 'Failed to approve borrowing.' }
}

async function reject(borrowing) {
  const reason = prompt('Reason for rejection:')
  if (reason === null) return
  try { await api.admin.rejectBorrowing(borrowing.borrowing_id, reason); await load({ page: pagination.value.current_page }) }
  catch (e) { error.value = e.message || 'Failed to reject borrowing.' }
}

function statusLabel(s) { return s.charAt(0).toUpperCase() + s.slice(1).replace('_',' ') }
function remainingDays(dueDate) {
  if (!dueDate) return null
  const due = new Date(dueDate)
  const today = new Date()
  today.setHours(0,0,0,0)
  const diff = Math.ceil((due - today) / (1000 * 60 * 60 * 24))
  return diff
}
function dueStatus(b) {
  if (b.status === 'overdue') return 'overdue'
  if (b.status === 'pending') return 'pending'
  if (b.status === 'borrowed') return 'borrowed'
  if (b.status === 'returned') return 'returned'
  return b.status
}
onMounted(load)
</script>
<template>
  <div class="page-heading">
    <div><h1>Borrowing Management</h1><p>Track member requests, due dates and the full borrowing lifecycle</p></div>
  </div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="toolbar">
    <input v-model="search" placeholder="⌕ Search member, book or record ID" @input="load({ page: 1 })" />
    <select v-model="statusFilter" @change="load({ page: 1 })">
      <option value="all">All statuses</option><option value="pending">Pending</option><option value="borrowed">Borrowed</option><option value="overdue">Overdue</option><option value="returned">Returned</option><option value="rejected">Rejected</option>
    </select>
    <span class="muted">{{ visible.length }} records</span>
    <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:#9aa9bf;cursor:pointer">
      <input type="checkbox" v-model="hideReturned" style="accent-color:#2563eb" />
      <span>Clear returned books</span>
    </label>
  </div>
  <section class="panel table-wrap">
    <table>
      <thead><tr><th>BOOK / MEMBER</th><th>REQUEST DATE</th><th>DUE DATE</th><th>PERIOD</th><th>STATUS</th><th>ACTION</th></tr></thead>
      <tbody>
        <tr v-for="b in visible" :key="b.borrowing_id">
          <td><strong>{{ b.book?.title || '—' }}</strong><br/><small class="subline">{{ b.user?.full_name || b.user?.name || '—' }}</small></td>
          <td>{{ b.request_date ? new Date(b.request_date).toLocaleDateString() : '—' }}</td>
          <td>{{ b.due_date ? new Date(b.due_date).toLocaleDateString() : '—' }}</td>
          <td><span class="period-badge">{{ b.borrow_period_days ?? '—' }}</span></td>
          <td><span class="status" :class="dueStatus(b)">{{ statusLabel(b.status) }}</span></td>
          <td>
            <button v-if="b.status === 'pending'" class="link-button" @click="openApprove(b)" style="color:#44d5a8">Approve</button>
            <button v-if="b.status === 'pending'" class="link-button" @click="reject(b)" style="color:#ff9aa8;margin-left:6px">Reject</button>
            <button v-else class="link-button" @click="$router.push(`/member/borrowings/${b.borrowing_id}`)">View</button>
          </td>
        </tr>
        <tr v-if="visible.length === 0"><td class="empty-cell" :colspan="6">No borrowings found.</td></tr>
      </tbody>
    </table>
    <div class="table-footer" v-if="pagination.total > 0">
      <button :disabled="pagination.current_page <= 1" @click="load({ page: pagination.current_page - 1 })">‹ Prev</button>
      <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <button :disabled="pagination.current_page >= pagination.last_page" @click="load({ page: pagination.current_page + 1 })">Next ›</button>
    </div>
  </section>

  <div v-if="approveModal" class="modal-overlay" @click.self="approveModal=false">
    <div class="modal">
      <div class="modal-head">
        <h4 class="modal-title">Approve Borrowing</h4>
        <button class="icon-button" @click="approveModal=false">
          <FileText size="20" />
        </button>
      </div>
      <p class="modal-desc">Set the borrow period for record #{{ approveId }}. Default from settings: {{ defaultPeriod }} days.</p>
      <div class="form-grid">
        <label>Borrow period (days)<input v-model.number="approvePeriod" type="number" min="1" max="365" /></label>
      </div>
      <div class="modal-actions">
        <button class="secondary" @click="approveModal=false">Cancel</button>
        <button class="primary" @click="confirmApprove">Approve Borrowing</button>
      </div>
    </div>
  </div>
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
.status.borrowed{background:#173d68;color:#8bbaff}
.status.overdue{background:#4b2333;color:#ff9aa8}
.status.returned{background:#073d3b;color:#44d5a8}
.status.rejected{background:#1b293e;color:#9aa9bf}
.table-footer{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-top:1px solid #2a3a52;font-size:13px;color:#9aa9bf}
.table-footer button:disabled{opacity:.5;cursor:not-allowed}
.modal{padding:20px;max-width:560px;width:90%;max-height:90vh;overflow-y:auto}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.modal-actions .secondary{padding:8px 16px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer}
.modal-actions .primary{padding:8px 16px;border-radius:6px;background:#2563eb;color:#fff;border:none;cursor:pointer}
.link-button{background:none;border:none;color:#2563eb;cursor:pointer;padding:4px 8px;font-size:14px}
.link-button:hover{text-decoration:underline}
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.6);display:flex;align-items:center;justify-content:center;z-index:50;padding:20px}
.modal-overlay .modal{background:#101b2d;border:1px solid #2e3e55;border-radius:10px;color:#e8eef8;width:100%;max-width:520px}
.modal-title{margin:0 0 8px;font-size:16px;font-weight:700}
.modal-desc{font-size:13px;color:#9aa9bf;margin:0 0 16px}
.period-badge{display:inline-block;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:600;background:#2563eb;color:#fff}
</style>
