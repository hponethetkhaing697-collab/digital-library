<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { api } from '../../services/api'

const payments = ref([])
const loading = ref(false)
const error = ref('')
const search = ref('')
const statusFilter = ref('all')
const showForm = ref(false)
const editingId = ref(null)
const form = reactive({ status: 'verified', reason: '' })
const pagination = ref({ current_page: 1, last_page: 1, per_page: 20, total: 0 })

async function load({ page = 1 } = {}) {
  loading.value = true; error.value = ''
  try {
    const params = { page, search: search.value || undefined, status: statusFilter.value === 'all' ? undefined : statusFilter.value }
    const data = await api.admin.payments(params)
    payments.value = data.data || data
    pagination.value = { current_page: data.current_page ?? 1, last_page: data.last_page ?? 1, per_page: data.per_page ?? 20, total: data.total ?? 0 }
  } catch (e) { error.value = e.message || 'Failed to load payments.' }
  finally { loading.value = false }
}

async function verifyPayment(payment) {
  if (payment.status !== 'pending') return
  if (!confirm(`Verify payment "${payment.payment_id}"?`)) return
  try { await api.admin.verifyPayment(payment.payment_id); await load({ page: pagination.value.current_page }) }
  catch (e) { error.value = e.message || 'Failed to verify payment.' }
}
async function rejectPayment(payment) {
  if (payment.status !== 'pending') return
  const reason = prompt('Reason for rejection:')
  if (reason === null || !reason.trim()) return
  try { await api.admin.rejectPayment(payment.payment_id, reason.trim()); await load({ page: pagination.value.current_page }) }
  catch (e) { error.value = e.message || 'Failed to reject payment.' }
}
function statusLabel(s) { return s.charAt(0).toUpperCase() + s.slice(1).replace('_',' ') }
onMounted(load)
</script>
<template>
  <div class="page-heading">
    <div><h1>Payment Management</h1><p>Verify transfer receipts before activating the associated borrowing</p></div>
  </div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="toolbar">
    <input v-model="search" placeholder="⌕ Search member, book or payment ID" @input="load({ page: 1 })" />
    <select v-model="statusFilter" @change="load({ page: 1 })">
      <option value="all">All statuses</option><option value="pending">Pending</option><option value="verified">Verified</option><option value="rejected">Rejected</option>
    </select>
    <span class="muted">{{ pagination.total }} payments</span>
  </div>
  <section class="panel table-wrap">
    <table>
      <thead><tr><th>PAYMENT ID</th><th>MEMBER</th><th>BOOK</th><th>REFERENCE</th><th>METHOD</th><th>AMOUNT</th><th>SUBMITTED</th><th>STATUS</th><th>RECEIPT</th><th>ACTION</th></tr></thead>
      <tbody>
        <tr v-for="p in payments" :key="p.payment_id">
          <td><strong>{{ p.payment_id }}</strong></td>
          <td>{{ p.borrowing?.user?.full_name || p.borrowing?.user?.name || '—' }}</td>
          <td>{{ p.borrowing?.book?.title || '—' }}</td>
          <td>{{ p.transaction_reference || '—' }}</td>
          <td>{{ p.payment_method || '—' }}</td>
          <td>{{ Number(p.amount || 0).toLocaleString('en-US') }} MMK</td>
          <td>{{ p.submitted_at ? new Date(p.submitted_at).toLocaleDateString() : '—' }}</td>
          <td><span class="status" :class="p.status">{{ statusLabel(p.status) }}</span><span v-if="p.rejection_reason" class="reject-reason">Reason: {{ p.rejection_reason }}</span></td>
          <td><a v-if="p.receipt_path" :href="`/api/admin/payments/${p.payment_id}/receipt`" target="_blank" rel="noopener" class="link-button">View</a><span v-else>—</span></td>
          <td>
            <button v-if="p.status === 'pending'" class="link-button" @click="verifyPayment(p)" style="color:#44d5a8">Verify</button>
            <button v-if="p.status === 'pending'" class="link-button" @click="rejectPayment(p)" style="color:#ff9aa8;margin-left:6px">Reject</button>
            <button v-else class="link-button">View</button>
          </td>
        </tr>
        <tr v-if="payments.length === 0"><td class="empty-cell" :colspan="10">No payments found.</td></tr>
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
.status.verified{background:#073d3b;color:#44d5a8}
.status.rejected{background:#4b2333;color:#ff9aa8}
.table-footer{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-top:1px solid #2a3a52;font-size:13px;color:#9aa9bf}
.table-footer button:disabled{opacity:.5;cursor:not-allowed}
.modal{padding:20px;max-width:560px;width:90%;max-height:90vh;overflow-y:auto}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.modal-actions .secondary{padding:8px 16px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer}
.modal-actions .primary{padding:8px 16px;border-radius:6px;background:#2563eb;color:#fff;border:none;cursor:pointer}
.link-button{background:none;border:none;color:#438bff;cursor:pointer;padding:4px 8px;font-size:14px}
.link-button:hover{text-decoration:underline}
.reject-reason{display:block;margin-top:4px;font-size:11px;color:#ff9aa8;max-width:200px}
</style>
