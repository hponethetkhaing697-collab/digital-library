<script setup>
import { computed, onMounted, ref } from 'vue'
import { api } from '../../services/api'

const borrowings = ref([])
const loading = ref(false)
const error = ref('')
const status = ref('All')
const query = ref('')
const dateRange = ref('All time')
const filters = ['All','Pending','Borrowed','Return requested','Overdue','Returned','Rejected']

async function load() {
  loading.value = true; error.value = ''
  try { borrowings.value = (await api.borrowingHistory()).data || [] }
  catch (e) { error.value = e.message || 'Failed to load history.' }
  finally { loading.value = false }
}

const rows = computed(() => borrowings.value.filter(r => {
  const matchStatus = status.value === 'All' || r.status === status.value
  const matchQuery = `${r.borrowing_id} ${r.book?.title || ''} ${(r.book?.authors || []).map(a=>a.author_name).join(' ') || ''}`.toLowerCase().includes(query.value.toLowerCase())
  return matchStatus && matchQuery
}))
const cls = s => s.toLowerCase().replaceAll(' ','-')
onMounted(load)
</script>
<template>
 <div class="page-heading"><div><h1>Borrowing History</h1><p>Your complete record of borrowing activity.</p></div><button class="secondary" @click="status='All';query='';dateRange='All time'">Reset filters</button></div>
 <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
 <div class="history-stats"><div class="stat-card"><small>Total records</small><strong>{{ borrowings.length }}</strong><em>All borrowing activity</em></div><div class="stat-card"><small>Returned books</small><strong>{{ borrowings.filter(b=>b.status==='returned').length }}</strong><em>Successfully completed</em></div><div class="stat-card"><small>Currently overdue</small><strong>{{ borrowings.filter(b=>b.status==='overdue').length }}</strong><em class="warning">Action required</em></div></div>
 <div class="filter-tabs"> <button v-for="f in filters" :key="f" :class="{chosen:status===f}" @click="status=f">{{f}}</button></div>
 <div class="toolbar"><input v-model="query" placeholder="⌕ Search records by book or ID..."/><label class="date-filter">Date range <select v-model="dateRange"><option>All time</option><option>Last 30 days</option><option>Last 90 days</option><option>This year</option></select></label></div>
 <section class="panel"><div class="table-wrap"><table><thead><tr><th>RECORD / BOOK</th><th>REQUEST DATE</th><th>BORROW DATE</th><th>DUE DATE</th><th>RETURN DATE</th><th>STATUS</th></tr></thead><tbody><tr v-for="r in rows" :key="r.borrowing_id"><td><strong>{{ r.book?.title || 'Book' }}</strong><span class="subline">#{{ r.borrowing_id }} · {{ (r.book?.authors || []).map(a=>a.author_name).join(', ') || '—' }}</span></td><td>{{ r.request_date ? new Date(r.request_date).toLocaleDateString() : '—' }}</td><td>{{ r.approved_at ? new Date(r.approved_at).toLocaleDateString() : '—' }}</td><td>{{ r.due_date ? new Date(r.due_date).toLocaleDateString() : '—' }}</td><td>{{ r.returned_at ? new Date(r.returned_at).toLocaleDateString() : '—' }}</td><td><span class="status" :class="cls(r.status)">{{ r.status }}</span></td></tr><tr v-if="!rows.length"><td colspan="6" class="empty-cell">No history records found.</td></tr></tbody></table></div></section>
</template>

<style scoped>
.history-stats{display:flex;gap:12px;margin-bottom:16px}
.stat-card{flex:1;padding:14px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e}
.stat-card small{display:block;font-size:12px;color:#9aa9bf;margin-bottom:4px}
.stat-card strong{font-size:18px;display:block}
.stat-card em{font-size:11px;color:#9aa9bf;font-style:normal}
.stat-card em.warning{color:#f3c75d}
.filter-tabs{display:flex;gap:8px;overflow-x:auto;padding-bottom:12px;border-bottom:1px solid #2a3a52;margin-bottom:12px}
.filter-tabs button{padding:6px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer;font-size:13px}
.filter-tabs button.chosen{background:#2563eb;color:#fff;border-color:#2563eb}
.toolbar{display:flex;gap:12px;align-items:center;margin-bottom:12px}
.toolbar input{flex:1;padding:8px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.date-filter{display:flex;align-items:center;gap:6px;font-size:13px;color:#9aa9bf}
.date-filter select{padding:6px 10px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:13px}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.status{display:inline-flex;align-items:center;justify-content:center;padding:1px 7px;border-radius:9px;font-size:9px;font-weight:600;line-height:1.5;text-transform:uppercase;letter-spacing:.03em;height:18px}
.status.pending{background:#49391a;color:#f3c75d}
.status.borrowed{background:#173d68;color:#8bbaff}
.status.overdue{background:#4b2333;color:#ff9aa8}
.status.returned{background:#073d3b;color:#44d5a8}
.status.rejected{background:#1b293e;color:#9aa9bf}
.status.return_requested{background:#1e3e70;color:#8bbaff}
</style>
