<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, UploadCloud, X, ShieldCheck, Info, Loader2 } from 'lucide-vue-next'
import { api } from '../../../services/api'
import StepProgress from '../../../components/StepProgress.vue'

const route = useRoute(), router = useRouter()
const borrowing = ref(null)
const paymentInfo = ref({ currency: 'MMK' })
const loading = ref(true), submitting = ref(false)
const error = ref(''), success = ref('')
const method = computed(() => route.query.method || 'KBZPay')

const form = reactive({ reference: '', accountHolder: '' })
const errors = reactive({ reference: '', accountHolder: '' })
const file = ref(null), filePreview = ref(''), fileName = ref(''), fileError = ref('')

const book = computed(() => borrowing.value?.book)
const fee = computed(() => Number(borrowing.value?.fee_snapshot || 0))
const period = computed(() => borrowing.value?.borrow_period_days ?? 30)
const currency = computed(() => paymentInfo.value.currency || 'MMK')
const money = n => `${Number(n || 0).toLocaleString('en-US')} ${currency.value}`
const dueDate = computed(() => {
  const b = borrowing.value
  if (!b) return null
  if (b.due_date) return new Date(b.due_date).toLocaleDateString()
  if (b.request_date) { const d = new Date(b.request_date); d.setDate(d.getDate() + period.value); return d.toLocaleDateString() }
  return null
})
const dueLabel = computed(() => borrowing.value?.due_date ? 'Confirmed Due Date' : 'Estimated Due Date')

const instructions = computed(() => {
  const base = 'No actual money will be transferred. This is a simulated payment for project testing only.'
  if (method.value === 'KBZPay') return { title: 'KBZPay', lines: ['Open the KBZPay app.', 'Enter the total amount shown below.', 'Use any reference number (e.g. 12345).', base] }
  if (method.value === 'WavePay') return { title: 'WavePay', lines: ['Open the WavePay app.', 'Enter the total amount shown below.', 'Use any reference number (e.g. 67890).', base] }
  return { title: 'Bank Transfer', lines: ['No real bank transfer is required.', 'Use any reference number (e.g. BANK-001).', 'Do not use real account credentials.', base] }
})

function onFile(e) {
  fileError.value = ''
  const f = e.target.files?.[0]
  if (!f) return
  const okTypes = ['image/jpeg', 'image/png']
  if (!okTypes.includes(f.type)) { fileError.value = 'Only JPG and PNG images are allowed.'; return }
  if (f.size > 5 * 1024 * 1024) { fileError.value = 'Image must be 5 MB or smaller.'; return }
  if (filePreview.value) URL.revokeObjectURL(filePreview.value)
  file.value = f; fileName.value = f.name; filePreview.value = URL.createObjectURL(f)
}
function removeFile() {
  if (filePreview.value) URL.revokeObjectURL(filePreview.value)
  file.value = null; filePreview.value = ''; fileName.value = ''
  const input = document.getElementById('receipt-input'); if (input) input.value = ''
}
function validate() {
  errors.reference = ''; errors.accountHolder = ''
  const ref = form.reference.trim()
  if (!ref) errors.reference = 'Transaction reference is required.'
  else if (ref.length > 120) errors.reference = 'Reference must be 120 characters or fewer.'
  else if (!/^[A-Za-z0-9 _.-]+$/.test(ref)) errors.reference = 'Use only letters, numbers, spaces, dot, dash or underscore.'
  if (!form.accountHolder.trim()) errors.accountHolder = 'Account holder name is required.'
  else if (form.accountHolder.trim().length > 150) errors.accountHolder = 'Name must be 150 characters or fewer.'
  return !errors.reference && !errors.accountHolder
}
async function submit() {
  success.value = ''; error.value = ''
  if (!validate()) return
  if (submitting.value) return
  submitting.value = true
  try {
    const data = new FormData()
    data.append('payment_method', method.value)
    data.append('transaction_reference', form.reference.trim())
    data.append('account_holder_name', form.accountHolder.trim())
    if (file.value) data.append('receipt', file.value)
    await api.submitPayment(route.params.id, data)
    router.push(`/member/payment/${route.params.id}/confirmation`)
  } catch (e) { error.value = e.message || 'Payment submission failed. Please review your details.' }
  finally { submitting.value = false }
}

onMounted(async () => {
  try {
    const [b, info] = await Promise.all([api.myBorrowing(route.params.id), api.paymentInfo()])
    borrowing.value = b; paymentInfo.value = info
  } catch (e) { error.value = e.message || 'Could not load this borrowing request.' }
  finally { loading.value = false }
})
</script>
<template>
  <div class="page-heading"><div><h1>Payment Details</h1><p>Enter your simulated transaction information.</p></div></div>
  <StepProgress :current="2" />

  <div v-if="loading" class="panel"><p class="muted">Loading…</p></div>
  <div v-else-if="!book" class="panel"><p class="notice">{{ error || 'Borrowing not found.' }}</p></div>
  <div v-else class="pay-layout">
    <div class="col-main">
      <section class="panel card">
        <h3 class="card-title">Payment Summary</h3>
        <div class="book-row">
          <div class="cover">
            <img v-if="book.cover_image" :src="`/storage/${book.cover_image}`" :alt="book.title" />
            <span v-else>DIGITAL<br/>LIBRARY</span>
          </div>
          <div class="book-meta">
            <h2>{{ book.title }}</h2>
            <p class="author">Borrowing #{{ borrowing.borrowing_id }}</p>
            <span class="pill">{{ method }}</span>
          </div>
        </div>
        <div class="kv">
          <div><span>Borrow Duration</span><strong>{{ period }} Days</strong></div>
          <div><span>{{ dueLabel }}</span><strong>{{ dueDate || '—' }}</strong></div>
          <div class="total"><span>Total Amount</span><strong>{{ money(fee) }}</strong></div>
        </div>
      </section>

      <section class="panel card">
        <h3 class="card-title"><Info :size="16" /> Payment Instructions</h3>
        <div class="method-tag"><ShieldCheck :size="14" /> {{ instructions.title }}</div>
        <ul class="steps-list">
          <li v-for="(line, i) in instructions.lines" :key="i">{{ line }}</li>
        </ul>
      </section>

      <section class="panel card">
        <h3 class="card-title">Transaction Information</h3>
        <div class="field">
          <label for="ref">Transaction Reference Number <span class="req">*</span></label>
          <input id="ref" v-model="form.reference" type="text" maxlength="120" placeholder="e.g. 12345" />
          <small v-if="errors.reference" class="err">{{ errors.reference }}</small>
        </div>
        <div class="field">
          <label for="holder">Account Holder Name <span class="req">*</span></label>
          <input id="holder" v-model="form.accountHolder" type="text" maxlength="150" placeholder="Your name" />
          <small v-if="errors.accountHolder" class="err">{{ errors.accountHolder }}</small>
        </div>
        <div class="field">
          <label>Payment Screenshot <span class="opt">(optional)</span></label>
          <p class="hint">Optional for this simulated payment system. Accepts JPG or PNG up to 5 MB.</p>
          <div v-if="!filePreview" class="drop">
            <UploadCloud :size="22" />
            <span>Choose an image</span>
            <input id="receipt-input" type="file" accept="image/jpeg,image/png" @change="onFile" />
          </div>
          <div v-else class="preview">
            <img :src="filePreview" alt="Receipt preview" />
            <div class="preview-meta">
              <span>{{ fileName }}</span>
              <button type="button" class="remove" @click="removeFile"><X :size="14" /> Remove</button>
            </div>
          </div>
          <small v-if="fileError" class="err">{{ fileError }}</small>
        </div>
        <p v-if="error" class="notice" role="alert">{{ error }}</p>
        <div class="nav">
          <button class="btn ghost" :disabled="submitting" @click="router.push(`/member/payment/${route.params.id}/method`)"><ArrowLeft :size="15" /> Back to Payment Method</button>
          <button class="btn primary" :disabled="submitting" @click="submit">
            <Loader2 v-if="submitting" :size="15" class="spin" /> {{ submitting ? 'Submitting…' : 'Submit Payment' }}
          </button>
        </div>
      </section>
    </div>

    <aside class="col-side">
      <section class="panel card amount-card">
        <h3 class="card-title">Amount to Pay</h3>
        <div class="big-amount">{{ money(fee) }}</div>
        <p class="hint">Amount is calculated from your borrowing record and verified on the server.</p>
      </section>
    </aside>
  </div>
</template>

<style scoped>
.pay-layout{display:grid;grid-template-columns:1fr 320px;gap:18px;align-items:start}
.col-main{display:flex;flex-direction:column;gap:16px}
.card{padding:18px}
.card-title{display:flex;align-items:center;gap:8px;margin:0 0 14px;font-size:14px;color:#e8eef8}
.card-title :deep(svg){color:#438bff}
.book-row{display:flex;gap:14px;align-items:flex-start;margin-bottom:14px}
.cover{width:92px;height:124px;flex-shrink:0;border-radius:8px;overflow:hidden;background:#101b2d;border:1px solid #2e3e55;display:grid;place-items:center}
.cover img{width:100%;height:100%;object-fit:cover;display:block}
.cover span{font-size:11px;font-weight:800;line-height:1.1;color:#e8eef8;text-align:center}
.book-meta h2{margin:0 0 4px;font-size:16px;color:#e8eef8}
.book-meta .author{margin:0 0 8px;font-size:13px;color:#9aa9bf}
.pill{display:inline-block;padding:2px 9px;border-radius:12px;font-size:11px;font-weight:600;background:#16294a;color:#8bbaff;border:1px solid #26406b}
.kv{display:flex;flex-direction:column}
.kv>div{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid #223149;font-size:13px;color:#9aa9bf}
.kv>div:last-child{border-bottom:none}
.kv strong{color:#e8eef8}
.kv .total{margin-top:4px;border-top:1px solid #2e3e55;border-bottom:none;font-size:15px;font-weight:700}
.kv .total strong{color:#6da5ff;font-size:16px}
.method-tag{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:8px;background:#122a26;color:#7fe0c0;border:1px solid #1f5c4d;font-size:12px;font-weight:600;margin-bottom:10px}
.steps-list{margin:0;padding-left:18px;color:#cdd9ea;font-size:13px;line-height:1.7}
.field{margin-bottom:16px}
.field label{display:block;font-size:13px;color:#cdd9ea;margin-bottom:6px}
.req{color:#ff9aa8}
.opt{color:#8291a8;font-weight:400}
.field input[type=text]{width:100%;padding:10px 12px;border:1px solid #2e3e55;border-radius:8px;background:#101b2d;color:#e8eef8;font-size:14px;outline:none}
.field input[type=text]:focus{border-color:#2563eb}
.hint{font-size:12px;color:#9aa9bf;margin:6px 0 8px;line-height:1.5}
.err{color:#ff9aa8;font-size:12px;display:block;margin-top:5px}
.drop{display:flex;flex-direction:column;align-items:center;gap:6px;padding:20px;border:1px dashed #3a4f70;border-radius:10px;background:#101b2d;color:#9aa9bf;cursor:pointer;position:relative}
.drop:hover{border-color:#2563eb;color:#cdd9ea}
.drop input{position:absolute;inset:0;opacity:0;cursor:pointer}
.preview{display:flex;gap:12px;align-items:center;padding:10px;border:1px solid #2e3e55;border-radius:10px;background:#101b2d}
.preview img{width:64px;height:64px;object-fit:cover;border-radius:6px}
.preview-meta{flex:1;display:flex;flex-direction:column;gap:6px;min-width:0}
.preview-meta span{font-size:13px;color:#e8eef8;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.remove{align-self:flex-start;display:inline-flex;align-items:center;gap:4px;background:none;border:1px solid #7f1d1d;color:#ff9aa8;border-radius:6px;padding:3px 8px;font-size:12px;cursor:pointer}
.nav{display:flex;justify-content:space-between;gap:10px;margin-top:18px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 16px;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer;border:1px solid transparent}
.btn.primary{background:#2563eb;color:#fff}
.btn.primary:hover{background:#1d4ed8}
.btn:disabled{opacity:.6;cursor:not-allowed}
.btn.ghost{background:#101b2d;color:#cdd9ea;border-color:#2e3e55}
.btn.ghost:hover{border-color:#3a4f70}
.notice{margin:12px 0 0;padding:9px 12px;border-radius:8px;background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d;font-size:13px}
.amount-card .big-amount{font-size:26px;font-weight:800;color:#6da5ff;margin:4px 0 8px}
.spin{animation:spin 1s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
@media(max-width:900px){.pay-layout{grid-template-columns:1fr}.col-side{order:-1}}
</style>

