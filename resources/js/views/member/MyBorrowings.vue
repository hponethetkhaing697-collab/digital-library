<script setup>
import { computed, onMounted, ref } from 'vue'
import { api, API_BASE_URL } from '../../services/api'
import { useRouter } from 'vue-router'
import { CreditCard, X, BookOpen, Eye } from 'lucide-vue-next'

const router = useRouter()
const borrowings = ref([])
const loading = ref(false)
const error = ref('')
const selected = ref('All')
const search = ref('')
const filters = ['All','Pending','Borrowed','Return requested','Overdue','Returned','Rejected']

async function load() {
  loading.value = true; error.value = ''
  try { borrowings.value = (await api.myBorrowings()).data || [] }
  catch (e) { error.value = e.message || 'Failed to load borrowings.' }
  finally { loading.value = false }
}

const filterKey = s => String(s || '').toLowerCase().replaceAll(' ','-').replaceAll('–','-')
const filtered = computed(() => borrowings.value.filter(r =>
  (selected.value === 'All' || filterKey(r.status) === filterKey(selected.value)) &&
  `${r.book?.title || ''} ${r.book?.authors ? r.book.authors.map(a=>a.author_name).join(' ') : ''}`.toLowerCase().includes(search.value.toLowerCase())
))

const statusClass = s => s.toLowerCase().replaceAll(' ','-')
const dueStatus = (b) => {
  if (b.status === 'overdue') return 'overdue'
  if (b.status === 'pending') return 'pending'
  if (b.status === 'borrowed') return 'borrowed'
  if (b.status === 'returned') return 'returned'
  return b.status
}
function remainingDays(dueDate) {
  if (!dueDate) return null
  const due = new Date(dueDate)
  const today = new Date()
  today.setHours(0,0,0,0)
  return Math.ceil((due - today) / (1000 * 60 * 60 * 24))
}
async function cancelBorrowing(id){
  if(!confirm('Cancel this borrowing request?')) return
  try {
    await api.cancelBorrowing(id)
    await load()
  } catch(e) { error.value = e.message || 'Failed to cancel borrowing.' }
}
function openPdf(bookId) {
  api.openPdf(bookId).catch(e => { error.value = e.message || 'Failed to open PDF.' })
}
onMounted(load)
</script>
<template>
  <div class="page-heading"><div><h1>My Borrowings</h1><p>Your borrowed books and active borrowing requests.</p></div><span class="status available">{{ borrowings.length }} RECORDS</span></div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="filter-tabs"><button v-for="f in filters" :key="f" :class="{chosen:selected===f}" @click="selected=f">{{f}}</button></div>
  <div class="toolbar"><input v-model="search" placeholder="⌕ Search by book title or author..."/><span class="muted">{{filtered.length}} records</span></div>
  <section class="panel"><div class="table-wrap"><table><thead><tr><th>BOOK</th><th>REQUEST DATE</th><th>BORROW DATE</th><th>DUE DATE</th><th>REMAINING</th><th>STATUS</th><th>ACTION</th></tr></thead><tbody><tr v-for="r in filtered" :key="r.borrowing_id"><td><strong>{{ r.book?.title || 'Book' }}</strong><span class="subline">{{ (r.book?.authors || []).map(a=>a.author_name).join(', ') || '—' }}</span></td><td>{{ r.request_date ? new Date(r.request_date).toLocaleDateString() : '—' }}</td><td>{{ r.approved_at ? new Date(r.approved_at).toLocaleDateString() : '—' }}</td><td>{{ r.due_date ? new Date(r.due_date).toLocaleDateString() : '—' }}</td><td><span class="remaining-badge" :class="{ 'text-warning': remainingDays(r.due_date) !== null && remainingDays(r.due_date) <= 3, 'text-overdue': remainingDays(r.due_date) !== null && remainingDays(r.due_date) < 0 }">{{ remainingDays(r.due_date) !== null && remainingDays(r.due_date) < 0 ? 'Overdue' : remainingDays(r.due_date) !== null ? remainingDays(r.due_date) + ' days' : '—' }}</span></td><td><span class="status" :class="dueStatus(r)">{{ r.status }}</span></td><td>
    <div class="row-actions">
    <button v-if="r.status === 'pending'" class="row-btn primary" @click="$router.push('/member/payment/' + r.borrowing_id)"><CreditCard :size="13" /> Payment</button>
    <button v-if="r.status === 'pending'" class="row-btn danger" @click="cancelBorrowing(r.borrowing_id)"><X :size="13" /> Cancel</button>
    <button v-if="(r.status === 'borrowed' || r.status === 'overdue') && r.book?.content_file" class="row-btn primary" @click="openPdf(r.book.book_id)"><BookOpen :size="13" /> Read Online</button>
    <button v-else-if="(r.status === 'borrowed' || r.status === 'overdue')" class="row-btn neutral" @click="$router.push('/member/borrowings/' + r.borrowing_id + '/book')"><Eye :size="13" /> View</button>
    <button v-else class="row-btn neutral" @click="$router.push('/member/borrowings/' + r.borrowing_id + '/book')"><Eye :size="13" /> View</button>
    </div>
  </td></tr><tr v-if="!filtered.length"><td colspan="7" class="empty-cell">No borrowing records match your search.</td></tr></tbody></table></div></section>
  <p class="footnote">Use this page to track active requests, borrowed books, due dates, and return status.</p>
</template>

<style scoped>
.filter-tabs{display:flex;gap:8px;overflow-x:auto;padding-bottom:12px;border-bottom:1px solid #2a3a52;margin-bottom:12px}
.filter-tabs button{padding:6px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer;font-size:13px}
.filter-tabs button.chosen{background:#2563eb;color:#fff;border-color:#2563eb}
.toolbar{display:flex;gap:12px;align-items:center;margin-bottom:12px}
.toolbar input{flex:1;padding:8px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.toolbar .muted{font-size:13px;color:#9aa9bf}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.status{display:inline-flex;align-items:center;justify-content:center;padding:1px 7px;border-radius:9px;font-size:9px;font-weight:600;line-height:1.5;text-transform:uppercase;letter-spacing:.03em;height:18px}
.status.pending{background:#49391a;color:#f3c75d}
.status.borrowed{background:#173d68;color:#8bbaff}
.status.overdue{background:#4b2333;color:#ff9aa8}
.status.returned{background:#073d3b;color:#44d5a8}
.status.rejected{background:#1b293e;color:#9aa9bf}
.status.return_requested{background:#1e3e70;color:#8bbaff}
.link-button{background:none;border:none;color:#438bff;cursor:pointer;padding:3px 7px;font-size:12px}
.link-button:hover{text-decoration:underline}
.remaining-badge{display:inline-block;padding:1px 7px;border-radius:9px;font-size:9px;font-weight:600;text-transform:uppercase;letter-spacing:.03em;height:18px;line-height:18px}
.remaining-badge.text-warning{background:#49391a;color:#f3c75d}
.remaining-badge.text-overdue{background:#4b2333;color:#ff9aa8}
.row-actions{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.row-btn{display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:7px;font-size:11px;font-weight:600;cursor:pointer;line-height:1;white-space:nowrap;border:1px solid transparent;transition:all .15s ease}
.row-btn svg{flex-shrink:0}
.row-btn.primary{background:#1e3e70;border-color:#2e5c9e;color:#8bbaff}
.row-btn.primary:hover{background:#2563eb;border-color:#2563eb;color:#fff}
.row-btn.neutral{background:transparent;border-color:#2e3e55;color:#9aa9bf}
.row-btn.neutral:hover{border-color:#438bff;color:#6da5ff}
.row-btn.danger{background:transparent;border-color:#7f1d1d;color:#ff9aa8}
.row-btn.danger:hover{background:#4b2333;border-color:#b91c1c}
</style>

