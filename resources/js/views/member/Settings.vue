<script setup>
import { reactive, ref, onMounted, watch } from 'vue'
import { api } from '../../services/api'

const defaults = { appearance: 'dark', language: 'English', email: true, reminders: true, borrowingUpdates: true, paymentUpdates: true }
const preferences = reactive({ ...defaults })
const loading = ref(false)
const saved = ref(false)
const error = ref('')

const keyMap = {
  appearance: 'appearance',
  language: 'language',
  email: 'email_notifications',
  reminders: 'borrowing_reminders',
  borrowingUpdates: 'borrowing_updates',
  paymentUpdates: 'payment_updates'
}
const reverseKeyMap = Object.fromEntries(Object.entries(keyMap).map(([k, v]) => [v, k]))

async function load() {
  loading.value = true; error.value = ''
  try {
    const data = await api.settings()
    const mapped = {}
    for (const [dbKey, value] of Object.entries(data)) {
      const uiKey = reverseKeyMap[dbKey]
      if (uiKey) mapped[uiKey] = value === '1' || value === true
    }
    Object.assign(preferences, { ...defaults, ...mapped })
  } catch (e) { error.value = e.message || 'Failed to load settings.' }
  finally { loading.value = false }
}

async function save() {
  error.value = ''
  try {
    const payload = {}
    for (const [uiKey, value] of Object.entries(preferences)) {
      payload[keyMap[uiKey]] = typeof value === 'boolean' ? (value ? '1' : '0') : value
    }
    await api.updateSettings(payload)
    saved.value = true
    setTimeout(() => saved.value = false, 2500)
  } catch (e) { error.value = e.message || 'Failed to save settings.' }
}

onMounted(load)
</script>
<template>
  <div class="page-heading"><div><h1>Settings</h1><p>Customize your library experience and notification preferences.</p></div></div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <section class="panel settings-panel"><div class="settings-heading"><div><h3>Preferences</h3><p class="muted">Choose how Digital Library looks and feels.</p></div></div>
    <div class="setting-row"><div><strong>Appearance</strong><small>Choose your preferred theme</small></div><div class="segmented"><button :class="{active:preferences.appearance==='light'}" @click="preferences.appearance='light'">☀ Light</button><button :class="{active:preferences.appearance==='dark'}" @click="preferences.appearance='dark'">☾ Dark</button></div></div>
    <div class="setting-row"><div><strong>Language</strong><small>Select the language used in the library</small></div><select v-model="preferences.language"><option>English</option><option>မြန်မာ</option></select></div>
  </section>
  <section class="panel settings-panel"><div class="settings-heading"><div><h3>Notification settings</h3><p class="muted">Choose which updates you would like to receive.</p></div></div>
    <label class="toggle-row"><span><strong>Email notifications</strong><small>Receive important library updates by email.</small></span><input v-model="preferences.email" type="checkbox"><i></i></label>
    <label class="toggle-row"><span><strong>Borrowing reminders</strong><small>Get reminders before books are due.</small></span><input v-model="preferences.reminders" type="checkbox"><i></i></label>
    <label class="toggle-row"><span><strong>Borrowing updates</strong><small>Know when a borrowing request is approved or rejected.</small></span><input v-model="preferences.borrowingUpdates" type="checkbox"><i></i></label>
    <label class="toggle-row"><span><strong>Payment updates</strong><small>Receive updates when a payment is verified or rejected.</small></span><input v-model="preferences.paymentUpdates" type="checkbox"><i></i></label>
  </section>
  <div class="settings-actions">
    <button class="secondary" :disabled="loading" @click="load">Reset</button>
    <button class="primary" :disabled="loading" @click="save">{{ loading ? 'Saving…' : 'Save settings' }}</button>
  </div>
  <p v-if="saved" class="notice">Your settings have been saved.</p>
</template>

<style scoped>
.settings-panel{padding:16px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e;margin-bottom:16px}
.settings-panel h3{margin:0 0 8px;font-size:15px;color:#e8eef8}
.settings-panel .muted{font-size:13px;color:#9aa9bf;margin-bottom:12px}
.setting-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #2e3e55}
.setting-row select{padding:8px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.segmented{display:flex;gap:6px}
.segmented button{padding:8px 14px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer;font-size:14px}
.segmented button.active{background:#2563eb;color:#fff;border-color:#2563eb}
.toggle-row{display:flex;align-items:center;gap:10px;margin:10px 0;font-size:14px}
.toggle-row input{width:18px;height:18px;cursor:pointer}
.toggle-row span{display:flex;flex-direction:column}
.toggle-row small{color:#9aa9bf;font-size:12px}
.settings-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.settings-actions .secondary{padding:8px 16px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer}
.settings-actions .primary{padding:8px 16px;border-radius:6px;background:#2563eb;color:#fff;border:none;cursor:pointer}
.notice{color:#44d5a8;background:#073d3b;border:1px solid #28766c;padding:8px 12px;border-radius:6px;margin-top:12px;font-size:14px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
</style>
