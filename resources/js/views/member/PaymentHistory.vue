<script setup>
import { computed, onMounted, ref } from 'vue'
import { api } from '../../services/api'
import { useRouter } from 'vue-router'

const router = useRouter()
const payments = ref([])
const loading = ref(false)
const error = ref('')
const query = ref('')
const filter = ref('All')

async function load() {
  loading.value = true; error.value = ''
  try { payments.value = (await api.myPayments()).data || [] }
  catch (e) { error.value = e.message || 'Failed to load payments.' }
  finally { loading.value = false }
}

const rows = computed(() => payments.value.filter(t =>
  (filter.value === 'All' || t.status === filter.value) &&
  `${t.payment_id} ${t.borrowing?.book?.title || ''}`.toLowerCase().includes(query.value.toLowerCase())
))
onMounted(load)
</script>
<template>
 <div class="page-heading"><div><h1>Payment History</h1><p>Your transactions and payment verification status.</p></div></div>
 <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
 <div class="stat-grid payment-stats"><div class="stat-card"><small>Total paid</small><strong>{{ payments.filter(p=>p.status==='verified').reduce((s,p)=>s+Number(p.amount||0),0).toLocaleString('en-US') }} MMK</strong><em>Verified transactions</em></div><div class="stat-card"><small>Pending verification</small><strong>{{ payments.filter(p=>p.status==='pending').length }}</strong><em class="warning">Awaiting admin review</em></div><div class="stat-card"><small>Rejected payments</small><strong>{{ payments.filter(p=>p.status==='rejected').length }}</strong><em class="warning">Review required</em></div></div>
 <div class="section-title"><h3>Transactions</h3><small>{{ rows.length }} transactions</small></div>
 <div class="toolbar"><input v-model="query" placeholder="⌕ Search transaction ID or book..."/><select v-model="filter"><option>All</option><option>Pending</option><option>Verified</option><option>Rejected</option></select></div>
  <section class="panel"><div class="table-wrap"><table><thead><tr><th>PAYMENT ID</th><th>REFERENCE</th><th>BOOK</th><th>METHOD</th><th>AMOUNT</th><th>SUBMITTED</th><th>STATUS</th><th>ACTION</th></tr></thead><tbody><tr v-for="p in rows" :key="p.payment_id"><td><strong>{{ p.payment_id }}</strong></td><td>{{ p.transaction_reference || '—' }}</td><td>{{ p.borrowing?.book?.title || 'Book' }}</td><td>{{ p.payment_method || '—' }}</td><td><strong>{{ Number(p.amount || 0).toLocaleString('en-US') }} MMK</strong></td><td>{{ p.submitted_at ? new Date(p.submitted_at).toLocaleDateString() : '—' }}</td><td><span class="status" :class="p.status.toLowerCase()">{{ p.status }}</span><span v-if="p.rejection_reason" class="reject-reason">Reason: {{ p.rejection_reason }}</span></td><td><button class="link-button" @click="router.push('/member/borrowings/' + p.borrowing_id)">View borrowing</button></td></tr><tr v-if="!rows.length"><td colspan="8" class="empty-cell">No transactions found.</td></tr></tbody></table></div></section>
 <p class="footnote">Payment status changes after administrator verification. Keep your transaction reference and receipt for your records.</p>
</template>

<style scoped>
.stat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;margin-bottom:16px}
.stat-card{padding:14px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e}
.stat-card small{display:block;font-size:12px;color:#9aa9bf;margin-bottom:4px}
.stat-card strong{font-size:18px;display:block}
.stat-card em{font-size:11px;color:#9aa9bf;font-style:normal}
.stat-card em.warning{color:#f3c75d}
.section-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
.section-title h3{margin:0;font-size:15px;color:#e8eef8}
.section-title small{color:#9aa9bf;font-size:12px}
.toolbar{display:flex;gap:12px;align-items:center;margin-bottom:12px}
.toolbar input{flex:1;padding:8px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.toolbar select{padding:8px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.status{display:inline-block;padding:1px 7px;border-radius:10px;font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.02em}
.status.pending{background:#49391a;color:#f3c75d}
.status.verified{background:#073d3b;color:#44d5a8}
.status.rejected{background:#4b2333;color:#ff9aa8}
.link-button{background:none;border:none;color:#438bff;cursor:pointer;padding:3px 7px;font-size:12px}
.link-button:hover{text-decoration:underline}
.reject-reason{display:block;margin-top:3px;font-size:10px;color:#ff9aa8;max-width:200px}
</style>
