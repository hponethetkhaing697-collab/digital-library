<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../../services/api'

const report = ref({})
const loading = ref(false)
const error = ref('')

async function load() {
  loading.value = true; error.value = ''
  try { report.value = await api.admin.reports() }
  catch (e) { error.value = e.message || 'Failed to load dashboard.' }
  finally { loading.value = false }
}
onMounted(load)
</script>
<template>
  <div class="page-heading"><div><h1>Admin Dashboard</h1><p>A live overview of collection, member activity and operations</p></div></div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="stat-grid">
    <div class="stat-card"><small>Book titles</small><strong>{{ report.total_books ?? 0 }}</strong><em>In catalog</em></div>
    <div class="stat-card"><small>Total copies</small><strong>{{ report.total_copies ?? 0 }}</strong><em>Across all titles</em></div>
    <div class="stat-card"><small>Library members</small><strong>{{ report.members ?? 0 }}</strong><em>Registered members</em></div>
    <div class="stat-card"><small>Active borrowings</small><strong>{{ report.active_borrowings ?? 0 }}</strong><em class="warning">Borrowed / overdue</em></div>
    <div class="stat-card"><small>Pending payments</small><strong>{{ report.pending_payments ?? 0 }}</strong><em class="warning">Needs verification</em></div>
    <div class="stat-card"><small>Pending borrowings</small><strong>{{ report.pending_borrowings ?? 0 }}</strong><em class="warning">Awaiting approval</em></div>
    <div class="stat-card"><small>Overdue returns</small><strong>{{ report.overdue_returns ?? 0 }}</strong><em class="warning">Late fee applies</em></div>
    <div class="stat-card"><small>Verified revenue</small><strong>{{ Number(report.verified_payment_total ?? 0).toLocaleString('en-US') }} MMK</strong><em>Collected fees</em></div>
  </div>
  <div class="dashboard-grid">
    <section class="panel">
      <h3>Borrowing activity</h3>
      <div class="attention-row"><span>Active borrowings</span><b>{{ report.active_borrowings ?? 0 }}</b></div>
      <div class="attention-row"><span>Pending borrowings</span><b>{{ report.pending_borrowings ?? 0 }}</b></div>
      <div class="attention-row"><span>Overdue returns</span><b>{{ report.overdue_returns ?? 0 }}</b></div>
    </section>
    <section class="panel">
      <h3>Needs attention</h3>
      <div class="attention-row"><span>Payment reviews</span><b>{{ report.pending_payments ?? 0 }} pending</b></div>
      <div class="attention-row"><span>Borrowing requests</span><b>{{ report.pending_borrowings ?? 0 }} awaiting approval</b></div>
      <div class="attention-row"><span>Overdue returns</span><b>{{ report.overdue_returns ?? 0 }} members</b></div>
      <div class="attention-row"><span>Verified revenue</span><b>{{ Number(report.verified_payment_total ?? 0).toLocaleString('en-US') }} MMK</b></div>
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
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
</style>
