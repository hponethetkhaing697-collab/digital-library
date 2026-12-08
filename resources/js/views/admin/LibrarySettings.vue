<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { api } from '../../services/api'

const settings = reactive({})
const raw = ref({})
const loading = ref(false)
const error = ref('')
const saved = ref(false)

const boolKeys = ['require_receipt_upload','auto_activate_borrowing']

async function load() {
  loading.value = true; error.value = ''
  try {
    const data = await api.admin.settings()
    raw.value = data
    Object.assign(settings, data)
  } catch (e) { error.value = e.message || 'Failed to load settings.' }
  finally { loading.value = false }
}

async function save() {
  error.value = ''
  try {
    const payload = {}
    for (const [k, v] of Object.entries(raw.value)) {
      payload[k] = boolKeys.includes(k) ? (v === '1' || v === true) : v
    }
    await api.admin.updateSettings(payload)
    saved.value = true; await load()
    setTimeout(() => saved.value = false, 2500)
  } catch (e) { error.value = e.message || 'Failed to save settings.' }
}

function num(k, def) { return Number(raw.value[k] ?? def) }
onMounted(load)
</script>
<template>
  <div>
    <div class="page-heading">
      <div><h1>Library Settings</h1><p>Configure borrowing rules, per-book fee defaults and payment account details</p></div>
      <button class="primary" @click="save" :disabled="loading">Save changes</button>
    </div>
    <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
    <div v-if="saved" class="notice save-notice">✓ Settings saved.</div>
    <div class="settings-grid">
      <section class="panel">
        <div class="section-title"><h3>Borrowing configuration</h3><small>Default rules for new borrowings</small></div>
        <div class="settings-form-grid">
          <label>Default borrowing fee<input v-model.number="raw.default_borrowing_fee" type="number" min="0" /></label>
          <label>Currency<select v-model="raw.currency"><option>MMK</option><option>USD</option></select></label>
          <label>Borrowing period (days)<input v-model.number="raw.borrowing_period_days" type="number" min="1" /></label>
          <label>Maximum active loans<input v-model.number="raw.maximum_active_loans" type="number" min="1" /></label>
          <label>Late fee (per day)<input v-model.number="raw.late_fee_per_day" type="number" min="0" /></label>
          <label>Grace period (days)<input v-model.number="raw.grace_period_days" type="number" min="0" /></label>
        </div>
        <div class="settings-section-line"><h3>Payment account</h3></div>
        <div class="settings-form-grid">
          <label>Payment provider<select v-model="raw.payment_provider"><option>KBZPay</option><option>WavePay</option><option>AYA Pay</option><option>Bank transfer</option></select></label>
          <label>Account name<input v-model="raw.payment_account_name" /></label>
          <label class="wide-field">Account number<input v-model="raw.payment_account_number" /></label>
        </div>
      </section>
      <aside>
        <section class="panel policy-panel">
          <h3>Fee policy</h3>
          <div class="policy-point"><strong>Per-book borrowing fee</strong><p>Each book can override the default fee.</p></div>
          <div class="policy-point"><strong>One-time borrowing charge</strong><p>Collected once per approved borrowing.</p></div>
          <div class="policy-point"><strong>Late fee is separate</strong><p>Applied only when a return is overdue.</p></div>
          <div class="policy-point"><strong>Fee history is preserved</strong><p>Changing the default will not change fees on existing transactions.</p></div>
        </section>
        <section class="panel policy-panel">
          <h3>Payment verification</h3>
          <label class="admin-toggle"><span><strong>Require receipt upload</strong><small>Members must submit a transfer receipt.</small></span><input v-model="raw.require_receipt_upload" type="checkbox" /></label>
          <label class="admin-toggle"><span><strong>Auto-activate borrowing</strong><small>Admin approval is required before a borrowing becomes active.</small></span><input v-model="raw.auto_activate_borrowing" type="checkbox" /></label>
        </section>
      </aside>
    </div>
    <p class="admin-note">Use real account information before publishing these settings. Existing payments retain the fee snapshot from the transaction date.</p>
  </div>
</template>

<style scoped>
.settings-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}
.settings-form-grid label{display:flex;flex-direction:column;gap:6px;font-size:14px}
.settings-form-grid input,.settings-form-grid select{padding:8px 10px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.settings-section-line{display:flex;align-items:center;gap:10px;margin:16px 0;font-size:12px;color:#9aa9bf}
.settings-section-line h3{margin:0;font-size:14px;text-transform:uppercase;letter-spacing:.05em}
.admin-toggle{display:flex;align-items:center;gap:10px;margin:10px 0;font-size:14px}
.admin-toggle input{width:18px;height:18px;cursor:pointer}
.admin-toggle span{display:flex;flex-direction:column}
.admin-toggle small{color:#9aa9bf;font-size:12px}
.notice{color:#44d5a8;background:#073d3b;border:1px solid #28766c;padding:8px 12px;border-radius:6px;margin-top:12px;font-size:14px}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.status{display:inline-block;padding:2px 8px;border-radius:12px;font-size:12px;font-weight:600;text-transform:uppercase}
.status.active{background:#073d3b;color:#44d5a8}
.status.inactive{background:#4b2333;color:#ff9aa8}
.table-footer{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-top:1px solid #2a3a52;font-size:13px;color:#9aa9bf}
.table-footer button:disabled{opacity:.5;cursor:not-allowed}
.modal{padding:20px;max-width:560px;width:90%;max-height:90vh;overflow-y:auto}
.modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.modal-actions .secondary{padding:8px 16px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer}
.modal-actions .primary{padding:8px 16px;border-radius:6px;background:#2563eb;color:#fff;border:none;cursor:pointer}
.link-button{background:none;border:none;color:#438bff;cursor:pointer;padding:4px 8px;font-size:14px}
.link-button:hover{text-decoration:underline}
</style>
