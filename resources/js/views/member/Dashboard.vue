<script setup>
import { onMounted, ref, computed } from 'vue'
import { api } from '../../services/api'

const stats = ref({})
const recent = ref([])
const loading = ref(false)
const error = ref('')

async function load() {
  loading.value = true; error.value = ''
  try {
    const [borrowings, payments] = await Promise.all([
      api.myBorrowings(),
      api.myPayments()
    ])
    const b = borrowings.data || borrowings
    const p = payments.data || payments
    stats.value = {
      active: b.filter(x => ['pending','borrowed','overdue','return_requested'].includes(x.status)).length,
      borrowed: b.filter(x => x.status === 'borrowed').length,
      pending: b.filter(x => x.status === 'pending').length,
      overdue: b.filter(x => x.status === 'overdue').length,
      payments: p.filter(x => x.status === 'verified').length,
      pendingPayments: p.filter(x => x.status === 'pending').length
    }
    recent.value = b.slice(0, 5)
  } catch (e) { error.value = e.message || 'Failed to load dashboard.' }
  finally { loading.value = false }
}
onMounted(load)
</script>
<template>
  <div class="page-heading"><div><h1>Dashboard</h1><p>Your library overview at a glance.</p></div></div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="stat-grid">
    <div class="stat-card"><small>Active borrowings</small><strong>{{ stats.active || 0 }}</strong><em>Requests in progress</em></div>
    <div class="stat-card"><small>Currently borrowed</small><strong>{{ stats.borrowed || 0 }}</strong><em>Books you have now</em></div>
    <div class="stat-card"><small>Pending requests</small><strong>{{ stats.pending || 0 }}</strong><em class="warning">Awaiting approval</em></div>
    <div class="stat-card"><small>Overdue</small><strong>{{ stats.overdue || 0 }}</strong><em class="warning">Action required</em></div>
    <div class="stat-card"><small>Verified payments</small><strong>{{ stats.payments || 0 }}</strong><em>Completed transactions</em></div>
    <div class="stat-card"><small>Pending payments</small><strong>{{ stats.pendingPayments || 0 }}</strong><em class="warning">Needs review</em></div>
  </div>
  <div class="dashboard-grid">
    <section class="panel">
      <h3>Recent borrowings</h3>
      <div v-if="recent.length" class="attention-row" v-for="r in recent" :key="r.borrowing_id">
        <span>{{ r.book?.title || 'Book' }}</span><b>{{ r.status }}</b>
      </div>
      <div v-else class="attention-row"><span>No borrowings yet</span><b>—</b></div>
    </section>
    <section class="panel">
      <h3>Quick actions</h3>
      <div class="attention-row"><span>Browse books</span><button class="link-button" @click="$router.push('/member/browse')">Browse</button></div>
      <div class="attention-row"><span>My borrowings</span><button class="link-button" @click="$router.push('/member/borrowings')">View all</button></div>
      <div class="attention-row"><span>My profile</span><button class="link-button" @click="$router.push('/member/profile')">Edit</button></div>
    </section>
  </div>
</template>

<style scoped>
.stat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;margin-bottom:16px}
.stat-card{padding:14px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e}
.stat-card small{display:block;font-size:12px;color:#9aa9bf;margin-bottom:4px}
.stat-card strong{font-size:18px;display:block}
.stat-card em{font-size:11px;color:#9aa9bf;font-style:normal}
.stat-card em.warning{color:#f3c75d}
.dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px}
.panel{padding:16px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e}
.panel h3{margin:0 0 12px;font-size:15px}
.attention-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #2e3e55;font-size:14px}
.attention-row span{color:#9aa9bf}
.attention-row b{color:#e8eef8}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
</style>
