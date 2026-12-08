<script setup>
import { onMounted, ref, computed, watch } from 'vue'
import { api } from '../../services/api'

const report = ref({})
const loading = ref(false)
const error = ref('')
const range = ref('Last 30 days')
const type = ref('Overview')
const exported = ref(false)

const dateRange = computed(() => {
  const now = new Date()
  let start = new Date(now)
  switch (range.value) {
    case 'Last 7 days': start.setDate(now.getDate() - 7); break
    case 'Last 30 days': start.setDate(now.getDate() - 30); break
    case 'Last 90 days': start.setDate(now.getDate() - 90); break
    case 'This year': start = new Date(now.getFullYear(), 0, 1); break
  }
  return { start: start.toISOString().split('T')[0], end: now.toISOString().split('T')[0] }
})

async function load() {
  loading.value = true; error.value = ''
  try {
    const { start, end } = dateRange.value
    report.value = await api.admin.reports({ start_date: start, end_date: end })
  } catch (e) { error.value = e.message || 'Failed to load reports.' }
  finally { loading.value = false }
}

async function exportReport() {
  loading.value = true
  try {
    const { start, end } = dateRange.value
    const data = await api.admin.reports({ start_date: start, end_date: end, export: '1' })
    const rows = [
      ['Metric', 'Value'],
      ['Report type', type.value],
      ['Period', `${start} to ${end}`],
      ['Book titles', data.total_books ?? 0],
      ['Total copies', data.total_copies ?? 0],
      ['Library members', data.members ?? 0],
      ['Active borrowings', data.active_borrowings ?? 0],
      ['Pending payments', data.pending_payments ?? 0],
      ['Pending borrowings', data.pending_borrowings ?? 0],
      ['Overdue returns', data.overdue_returns ?? 0],
      ['Verified revenue (MMK)', data.verified_payment_total ?? 0],
      ['Late fees (MMK)', data.late_fee_total ?? 0],
      ['Period borrowings', data.period_borrowings ?? 0],
      ['Period revenue (MMK)', data.period_payments ?? 0],
      ['Period returns', data.period_returns ?? 0],
    ]
    const csv = rows.map(row => row.join(',')).join('\n')
    const blob = new Blob([csv], { type: 'text/csv' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `library-report-${type.value.toLowerCase()}-${start}-to-${end}.csv`
    a.click()
    URL.revokeObjectURL(url)
    exported.value = true
    setTimeout(() => exported.value = false, 3000)
  } catch (e) { error.value = e.message || 'Export failed.' }
  finally { loading.value = false }
}

watch(range, () => load())
onMounted(load)
</script>
<template>
  <div>
    <div class="page-heading">
      <div><h1>Reports &amp; Analytics</h1><p>Understand circulation, catalog performance and borrowing-fee revenue</p></div>
      <button class="primary" @click="exportReport" :disabled="loading">↓ Export report</button>
    </div>
    <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
    <div class="report-filters panel">
      <label>Date range <select v-model="range" @change="load"><option>Last 7 days</option><option>Last 30 days</option><option>Last 90 days</option><option>This year</option></select></label>
      <label>Report type <select v-model="type" @change="load"><option>Overview</option><option>Borrowing</option><option>Payments</option><option>Catalog</option></select></label>
      <span v-if="report.start_date || report.end_date" class="muted">Period: {{ report.start_date }} to {{ report.end_date }}</span>
      <span v-if="exported" class="notice">Report exported.</span>
    </div>
    <div class="stat-grid report-stats">
      <div v-if="type === 'Overview' || type === 'Catalog'" class="stat-card"><small>Book titles</small><strong>{{ report.total_books ?? 0 }}</strong><em>In catalog</em></div>
      <div v-if="type === 'Overview' || type === 'Catalog'" class="stat-card"><small>Total copies</small><strong>{{ report.total_copies ?? 0 }}</strong><em>Across all titles</em></div>
      <div v-if="type === 'Overview' || type === 'Borrowing'" class="stat-card"><small>Library members</small><strong>{{ report.members ?? 0 }}</strong><em>Registered members</em></div>
      <div v-if="type === 'Overview' || type === 'Borrowing'" class="stat-card"><small>Active borrowings</small><strong>{{ report.active_borrowings ?? 0 }}</strong><em class="warning">Borrowed / overdue</em></div>
      <div v-if="type === 'Overview' || type === 'Borrowing'" class="stat-card"><small>Pending payments</small><strong>{{ report.pending_payments ?? 0 }}</strong><em class="warning">Needs verification</em></div>
      <div v-if="type === 'Overview' || type === 'Borrowing'" class="stat-card"><small>Pending borrowings</small><strong>{{ report.pending_borrowings ?? 0 }}</strong><em class="warning">Awaiting approval</em></div>
      <div v-if="type === 'Overview' || type === 'Borrowing'" class="stat-card"><small>Overdue returns</small><strong>{{ report.overdue_returns ?? 0 }}</strong><em class="warning">Late fee applies</em></div>
      <div v-if="type === 'Overview' || type === 'Payments'" class="stat-card"><small>Verified revenue</small><strong>{{ Number(report.verified_payment_total ?? 0).toLocaleString('en-US') }} MMK</strong><em>Collected fees</em></div>
      <div v-if="type === 'Overview' || type === 'Payments'" class="stat-card"><small>Late fees</small><strong>{{ Number(report.late_fee_total ?? 0).toLocaleString('en-US') }} MMK</strong><em>Collected late fees</em></div>
      <div v-if="type === 'Overview'" class="stat-card"><small>Period borrowings</small><strong>{{ report.period_borrowings ?? 0 }}</strong><em>In selected range</em></div>
      <div v-if="type === 'Overview'" class="stat-card"><small>Period revenue</small><strong>{{ Number(report.period_payments ?? 0).toLocaleString('en-US') }} MMK</strong><em>In selected range</em></div>
      <div v-if="type === 'Overview'" class="stat-card"><small>Period returns</small><strong>{{ report.period_returns ?? 0 }}</strong><em>In selected range</em></div>
    </div>
    <div class="report-grid">
      <section v-if="type === 'Overview' || type === 'Payments'" class="panel">
        <div class="section-title"><h3>Revenue by status</h3><small>Verified payments vs late fees</small></div>
        <div class="revenue-row"><div><span>Verified payments</span><strong>{{ Number(report.verified_payment_total ?? 0).toLocaleString('en-US') }} MMK</strong></div><div class="revenue-track"><i :style="{width: Math.min(100, ((report.verified_payment_total ?? 0) / Math.max((report.verified_payment_total ?? 0) + (report.late_fee_total ?? 0), 1)) * 100) + '%'}"></i></div></div>
        <div class="revenue-row"><div><span>Late fees collected</span><strong>{{ Number(report.late_fee_total ?? 0).toLocaleString('en-US') }} MMK</strong></div><div class="revenue-track"><i :style="{width: Math.min(100, ((report.late_fee_total ?? 0) / Math.max((report.verified_payment_total ?? 0) + (report.late_fee_total ?? 0), 1)) * 100) + '%'}"></i></div></div>
      </section>
    </div>
    <p class="admin-note">ⓘ &nbsp;Borrowing fees are recorded from the fee snapshot on each verified payment. Late fees are reported separately.</p>
  </div>
</template>

<style scoped>
.report-filters{display:flex;gap:16px;align-items:center;padding:12px 16px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e;margin-bottom:16px}
.report-filters label{display:flex;flex-direction:column;gap:6px;font-size:13px}
.report-filters select{padding:6px 10px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:13px}
.report-stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;margin-bottom:16px}
.stat-card{padding:14px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e}
.stat-card small{display:block;font-size:12px;color:#9aa9bf;margin-bottom:4px}
.stat-card strong{font-size:18px;display:block}
.stat-card em{font-size:11px;color:#9aa9bf;font-style:normal}
.stat-card em.warning{color:#f3c75d}
.revenue-row{display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid #2e3e55}
.revenue-row span{font-size:14px;color:#9aa9bf}
.revenue-row strong{font-size:14px;color:#e8eef8}
.revenue-track{flex:1;height:8px;background:#101b2d;border-radius:4px;overflow:hidden;margin-left:12px}
.revenue-track i{height:100%;background:#2563eb}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.notice{color:#44d5a8;background:#073d3b;border:1px solid #28766c;padding:8px 12px;border-radius:6px;margin-top:12px;font-size:14px}
.admin-note{color:#9aa9bf;font-size:13px;margin-top:12px}
</style>
