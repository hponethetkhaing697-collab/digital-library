<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { CheckCircle2, Clock, ArrowRight, ListChecks, Download } from 'lucide-vue-next'
import { api, API_BASE_URL } from '../../../services/api'
import StepProgress from '../../../components/StepProgress.vue'

const route = useRoute(), router = useRouter()

const borrowing = ref(null)
const loading = ref(true), error = ref('')

const payment = computed(() => borrowing.value?.payment)
const book = computed(() => borrowing.value?.book)
const period = computed(() => borrowing.value?.borrow_period_days ?? 30)
const currency = 'MMK'
const money = n => `${Number(n || 0).toLocaleString('en-US')} ${currency}`
const statusLabel = s => (s || '').charAt(0).toUpperCase() + (s || '').slice(1)
const expectedDue = computed(() => {
  const b = borrowing.value
  if (!b) return null
  if (b.due_date) return new Date(b.due_date).toLocaleDateString()
  if (b.request_date) { const d = new Date(b.request_date); d.setDate(d.getDate() + period.value); return d.toLocaleDateString() }
  return null
})
const submittedAt = computed(() => payment.value?.submitted_at ? new Date(payment.value.submitted_at).toLocaleString() : '—')

async function downloadReceipt() {
  if (!payment.value?.receipt_path) return
  const token = localStorage.getItem('dl-token')
  try {
    const res = await fetch(`${API_BASE_URL}/my/payments/${payment.value.payment_id}/receipt`, { headers: { Authorization: `Bearer ${token}` } })
    if (!res.ok) throw new Error('Failed to download receipt.')
    const blob = await res.blob()
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `receipt-${payment.value.payment_id}.pdf`
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    URL.revokeObjectURL(url)
  } catch (e) { error.value = e.message || 'Failed to download receipt.' }
}
onMounted(async () => {
  try { borrowing.value = await api.myBorrowing(route.params.id) }
  catch (e) { error.value = e.message || 'Could not load payment confirmation.' }
  finally { loading.value = false }
})
</script>
<template>
  <div class="page-heading"><div><h1>Payment Submission Successful</h1><p>Your simulated payment has been recorded.</p></div></div>
  <StepProgress :current="3" />

  <div v-if="loading" class="panel"><p class="muted">Loading…</p></div>
  <div v-else-if="!payment" class="panel"><p class="notice">{{ error || 'No payment record found for this borrowing.' }}</p></div>
  <div v-else class="confirm-layout">
    <div class="col-main">
      <section class="panel card success-card">
        <span class="success-icon"><CheckCircle2 :size="34" /></span>
        <div>
          <h2>Payment Submitted Successfully!</h2>
          <p>Your simulated payment information has been submitted and is waiting for administrator verification.</p>
          <span class="status pending"><Clock :size="12" /> Pending Verification</span>
        </div>
      </section>

      <section class="panel card">
        <h3 class="card-title">Payment Receipt</h3>
        <div class="kv">
          <div><span>Payment ID</span><strong>#{{ payment.payment_id }}</strong></div>
          <div><span>Reference Number</span><strong>{{ payment.transaction_reference }}</strong></div>
          <div><span>Borrowing ID</span><strong>#{{ borrowing.borrowing_id }}</strong></div>
          <div><span>Book</span><strong>{{ book?.title || '—' }}</strong></div>
          <div><span>Payment Method</span><strong>{{ payment.payment_method }}</strong></div>
          <div><span>Submitted Amount</span><strong>{{ money(payment.amount) }}</strong></div>
          <div><span>Submission Date</span><strong>{{ submittedAt }}</strong></div>
          <div><span>Payment Status</span><strong><span class="status" :class="payment.status">{{ statusLabel(payment.status) }}</span></strong></div>
          <div v-if="payment.rejection_reason"><span>Rejection Reason</span><strong class="reject-text">{{ payment.rejection_reason }}</strong></div>
          <div v-if="payment.receipt_path"><span>Receipt</span><button class="link-button" @click="downloadReceipt" :title="`Download receipt #${payment.payment_id}`"><Download :size="13" /> Download</button></div>
        </div>
      </section>

      <section class="panel card">
        <h3 class="card-title">Borrowing Information</h3>
        <div class="kv">
          <div><span>Borrow Duration</span><strong>{{ period }} Days</strong></div>
          <div><span>Borrowing Status</span><strong><span class="status" :class="borrowing.status">{{ borrowing.status }}</span></strong></div>
          <div><span>Expected Due Date</span><strong>{{ expectedDue || '—' }}</strong></div>
        </div>
        <p class="hint">The official due date will be confirmed after successful verification and activation. No borrowing countdown starts until the administrator activates your borrowing.</p>
      </section>

      <section class="panel card">
        <h3 class="card-title"><ListChecks :size="16" /> What Happens Next?</h3>
        <ol class="timeline">
          <li class="done"><span class="t-dot"></span><div><strong>Payment submitted</strong><small>Completed</small></div></li>
          <li class="current"><span class="t-dot"></span><div><strong>Administrator verification</strong><small>Pending</small></div></li>
          <li><span class="t-dot"></span><div><strong>Borrowing activation</strong><small>After successful verification</small></div></li>
        </ol>
        <p class="hint">You can check the payment status anytime in Payment History.</p>
      </section>
    </div>

    <aside class="col-side">
      <section class="panel card">
        <div class="nav">
          <button class="btn primary" @click="router.push('/member/borrowings')">Go to My Borrowings <ArrowRight :size="15" /></button>
          <button class="btn ghost" @click="router.push('/member/payment-history')">View Payment History</button>
        </div>
      </section>
    </aside>
  </div>
</template>

<style scoped>
.confirm-layout{display:grid;grid-template-columns:1fr 300px;gap:18px;align-items:start}
.col-main{display:flex;flex-direction:column;gap:16px}
.card{padding:18px}
.card-title{display:flex;align-items:center;gap:8px;margin:0 0 14px;font-size:14px;color:#e8eef8}
.card-title :deep(svg){color:#438bff}
.success-card{display:flex;gap:16px;align-items:flex-start;border-color:#1f5c4d;background:#122a26}
.success-icon{width:54px;height:54px;flex-shrink:0;border-radius:50%;display:grid;place-items:center;background:#1f9d78;color:#fff}
.success-card h2{margin:0 0 6px;font-size:18px;color:#eafff7}
.success-card p{margin:0 0 12px;font-size:13px;color:#bfeee0;line-height:1.5}
.kv{display:flex;flex-direction:column}
.kv>div{display:flex;justify-content:space-between;gap:16px;padding:7px 0;border-bottom:1px solid #223149;font-size:13px;color:#9aa9bf}
.kv>div:last-child{border-bottom:none}
.kv strong{color:#e8eef8;text-align:right}
.reject-text{color:#ff9aa8!important}
.hint{font-size:12px;color:#9aa9bf;margin:10px 0 0;line-height:1.5}
.status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:600;text-transform:uppercase}
.status.pending{background:#49391a;color:#f3c75d}
.status.verified{background:#073d3b;color:#44d5a8}
.status.rejected{background:#4b2333;color:#ff9aa8}
.status.borrowed{background:#173d68;color:#8bbaff}
.timeline{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:0}
.timeline li{display:flex;gap:12px;align-items:flex-start;padding:0 0 16px;position:relative}
.timeline li:last-child{padding-bottom:0}
.t-dot{width:14px;height:14px;flex-shrink:0;border-radius:50%;background:#1b293e;border:2px solid #3a4f70;margin-top:2px;z-index:1}
.timeline li:not(:last-child):before{content:'';position:absolute;left:6px;top:14px;bottom:-2px;width:2px;background:#2a3a52}
.timeline li.done .t-dot{background:#1f9d78;border-color:#1f9d78}
.timeline li.current .t-dot{background:#2563eb;border-color:#2563eb}
.timeline strong{display:block;font-size:13px;color:#e8eef8}
.timeline small{font-size:12px;color:#9aa9bf}
.nav{display:flex;flex-direction:column;gap:10px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 16px;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer;border:1px solid transparent;width:100%}
.btn.primary{background:#2563eb;color:#fff}
.btn.primary:hover{background:#1d4ed8}
.btn.ghost{background:#101b2d;color:#cdd9ea;border-color:#2e3e55}
.btn.ghost:hover{border-color:#3a4f70}
@media(max-width:900px){.confirm-layout{grid-template-columns:1fr}.col-side{order:-1}}
</style>
