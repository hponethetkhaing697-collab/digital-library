<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Smartphone, Wallet, Landmark, Check, ArrowLeft, ArrowRight, BookOpen, CalendarClock, Receipt } from 'lucide-vue-next'
import { api } from '../../../services/api'
import StepProgress from '../../../components/StepProgress.vue'

const route = useRoute(), router = useRouter()
const borrowing = ref(null)
const paymentInfo = ref({ currency: 'MMK' })
const loading = ref(true), error = ref('')
const selectedMethod = ref('')

const methods = [
  { id: 'KBZPay', name: 'KBZPay', desc: 'Simulated KBZPay mobile wallet transfer.', icon: Smartphone },
  { id: 'WavePay', name: 'WavePay', desc: 'Simulated WavePay mobile wallet transfer.', icon: Wallet },
  { id: 'Bank Transfer', name: 'Bank Transfer', desc: 'Simulated bank transfer to the library account.', icon: Landmark }
]

const book = computed(() => borrowing.value?.book)
const fee = computed(() => Number(borrowing.value?.fee_snapshot || 0))
const period = computed(() => borrowing.value?.borrow_period_days ?? 30)
const currency = computed(() => paymentInfo.value.currency || 'MMK')
const money = n => `${Number(n || 0).toLocaleString('en-US')} ${currency.value}`
const authorNames = computed(() => (book.value?.authors || []).map(a => a.author_name).join(', ') || '—')
const borrowDate = computed(() => {
  const b = borrowing.value
  if (!b) return null
  return b.approved_at || b.request_date || null
})
const borrowDateLabel = computed(() => borrowing.value?.approved_at ? 'Borrow Date' : 'Estimated Activation')
const dueDate = computed(() => {
  const b = borrowing.value
  if (!b) return null
  if (b.due_date) return new Date(b.due_date).toLocaleDateString()
  if (b.request_date) {
    const d = new Date(b.request_date)
    d.setDate(d.getDate() + period.value)
    return d.toLocaleDateString()
  }
  return null
})
const dueDateLabel = computed(() => borrowing.value?.due_date ? 'Due Date' : 'Estimated Due Date')

function select(m) { selectedMethod.value = m }
function next() {
  if (!selectedMethod.value) { error.value = 'Please select a payment method to continue.'; return }
  error.value = ''
  router.push(`/member/payment/${route.params.id}/details?method=${encodeURIComponent(selectedMethod.value)}`)
}

onMounted(async () => {
  try {
    const [b, info] = await Promise.all([api.myBorrowing(route.params.id), api.paymentInfo()])
    borrowing.value = b
    paymentInfo.value = info
  } catch (e) { error.value = e.message || 'Could not load this borrowing request.' }
  finally { loading.value = false }
})
</script>
<template>
  <div class="page-heading"><div><h1>Payment Submission</h1><p>Review your borrowing information and select your preferred payment method.</p></div></div>
  <StepProgress :current="1" />

  <div v-if="loading" class="panel"><p class="muted">Loading borrowing details…</p></div>
  <div v-else-if="!book" class="panel"><p class="notice">{{ error || 'Borrowing not found.' }}</p></div>
  <div v-else class="pay-layout">
    <div class="col-main">
      <section class="panel card">
        <h3 class="card-title"><BookOpen :size="16" /> Borrowing Summary</h3>
        <div class="book-row">
          <div class="cover">
            <img v-if="book.cover_image" :src="`/storage/${book.cover_image}`" :alt="book.title" />
            <span v-else>DIGITAL<br/>LIBRARY</span>
          </div>
          <div class="book-meta">
            <h2>{{ book.title }}</h2>
            <p class="author">{{ authorNames }}</p>
            <p v-if="book.category?.category_name" class="cat">{{ book.category.category_name }}</p>
            <span class="pill">BORROWING #{{ borrowing.borrowing_id }}</span>
          </div>
        </div>
        <div class="kv">
          <div><span>Borrowing ID</span><strong>#{{ borrowing.borrowing_id }}</strong></div>
          <div><span>Borrow Duration</span><strong>{{ period }} Days</strong></div>
          <div><span>Borrowing Fee</span><strong>{{ money(fee) }}</strong></div>
        </div>
      </section>

      <section class="panel card">
        <h3 class="card-title"><CalendarClock :size="16" /> Borrowing Period</h3>
        <div class="kv">
          <div><span>Borrow Duration</span><strong>{{ period }} Days</strong></div>
          <div><span>{{ borrowDateLabel }}</span><strong>{{ borrowDate ? new Date(borrowDate).toLocaleDateString() : '—' }}</strong></div>
          <div><span>{{ dueDateLabel }}</span><strong>{{ dueDate || '—' }}</strong></div>
        </div>
        <p v-if="!borrowing.approved_at" class="hint">This is an estimated due date. The borrowing period countdown starts only after the administrator verifies your payment and activates the borrowing. The final due date will be confirmed at activation.</p>
      </section>

      <section class="panel card">
        <h3 class="card-title"><Receipt :size="16" /> Payment Amount</h3>
        <div class="kv">
          <div><span>Borrowing Fee</span><strong>{{ money(fee) }}</strong></div>
          <div class="total"><span>Total Payment</span><strong>{{ money(fee) }}</strong></div>
        </div>
      </section>
    </div>

    <aside class="col-side">
      <section class="panel card">
        <h3 class="card-title">Select Payment Method</h3>
        <p class="hint">This is a simulated payment system for testing. No real money is transferred.</p>
        <button v-for="m in methods" :key="m.id" type="button" class="method"
                :class="{ selected: selectedMethod === m.id }" @click="select(m.id)">
          <span class="m-icon"><component :is="m.icon" :size="20" /></span>
          <span class="m-text"><strong>{{ m.name }}</strong><small>{{ m.desc }}</small></span>
          <span class="m-check" v-if="selectedMethod === m.id"><Check :size="16" :stroke-width="3" /></span>
        </button>
        <p v-if="error" class="notice" role="alert">{{ error }}</p>
        <div class="nav">
          <button class="btn ghost" @click="router.push('/member/borrowings')"><ArrowLeft :size="15" /> Back to My Borrowings</button>
          <button class="btn primary" @click="next">Continue to Payment Details <ArrowRight :size="15" /></button>
        </div>
      </section>
    </aside>
  </div>
</template>

<style scoped>
.pay-layout{display:grid;grid-template-columns:1fr 360px;gap:18px;align-items:start}
.col-main{display:flex;flex-direction:column;gap:16px}
.card{padding:18px}
.card-title{display:flex;align-items:center;gap:8px;margin:0 0 14px;font-size:14px;color:#e8eef8}
.card-title :deep(svg){color:#438bff}
.book-row{display:flex;gap:14px;align-items:flex-start;margin-bottom:14px}
.cover{width:92px;height:124px;flex-shrink:0;border-radius:8px;overflow:hidden;background:#101b2d;border:1px solid #2e3e55;display:grid;place-items:center}
.cover img{width:100%;height:100%;object-fit:cover;display:block}
.cover span{font-size:11px;font-weight:800;line-height:1.1;color:#e8eef8;text-align:center}
.book-meta h2{margin:0 0 4px;font-size:16px;color:#e8eef8}
.book-meta .author{margin:0 0 2px;font-size:13px;color:#9aa9bf}
.book-meta .cat{margin:0 0 8px;font-size:12px;color:#6da5ff}
.pill{display:inline-block;padding:2px 9px;border-radius:12px;font-size:11px;font-weight:600;background:#16294a;color:#8bbaff;border:1px solid #26406b}
.kv{display:flex;flex-direction:column;gap:2px}
.kv>div{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid #223149;font-size:13px;color:#9aa9bf}
.kv>div:last-child{border-bottom:none}
.kv strong{color:#e8eef8}
.kv .total{margin-top:4px;border-top:1px solid #2e3e55;border-bottom:none;font-size:15px;font-weight:700;color:#e8eef8}
.kv .total strong{color:#6da5ff;font-size:16px}
.hint{font-size:12px;color:#9aa9bf;margin:8px 0 0;line-height:1.5}
.method{display:flex;align-items:center;gap:12px;width:100%;text-align:left;padding:12px 14px;margin-bottom:10px;border-radius:10px;border:1px solid #2e3e55;background:#101b2d;color:#e8eef8;cursor:pointer}
.method:hover{border-color:#3a4f70}
.method.selected{border-color:#2563eb;background:#16294a;box-shadow:0 0 0 1px #2563eb55 inset}
.m-icon{width:38px;height:38px;flex-shrink:0;border-radius:9px;display:grid;place-items:center;background:#1b293e;color:#6da5ff}
.method.selected .m-icon{background:#2563eb;color:#fff}
.m-text{flex:1;display:flex;flex-direction:column;min-width:0}
.m-text strong{font-size:14px}
.m-text small{font-size:11px;color:#9aa9bf;margin-top:2px}
.m-check{width:22px;height:22px;flex-shrink:0;border-radius:50%;display:grid;place-items:center;background:#2563eb;color:#fff}
.nav{display:flex;flex-direction:column;gap:10px;margin-top:16px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 16px;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer;border:1px solid transparent}
.btn.primary{background:#2563eb;color:#fff}
.btn.primary:hover{background:#1d4ed8}
.btn.ghost{background:#101b2d;color:#cdd9ea;border-color:#2e3e55}
.btn.ghost:hover{border-color:#3a4f70}
.notice{margin:10px 0 0;padding:9px 12px;border-radius:8px;background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d;font-size:13px}
@media(max-width:900px){.pay-layout{grid-template-columns:1fr}}
</style>
