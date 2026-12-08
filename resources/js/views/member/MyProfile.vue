<script setup>
import { reactive, ref } from 'vue'
import { api } from '../../services/api'
import { useRouter } from 'vue-router'

const router = useRouter()
const user = ref(null)
const editing = ref(false)
const saved = ref(false)
const error = ref('')
const profile = reactive({ full_name: '', email: '', phone: '' })

async function load() {
  try { user.value = await api.me() }
  catch (e) { error.value = e.message || 'Failed to load profile.' }
}
async function save() {
  error.value = ''
  try {
    const data = {}
    if (profile.full_name) data.full_name = profile.full_name
    if (profile.email) data.email = profile.email
    if (profile.phone) data.phone = profile.phone
    const updated = await api.updateProfile(data)
    user.value = updated
    editing.value = false; saved.value = true
    setTimeout(() => saved.value = false, 2500)
  } catch (e) { error.value = e.message || 'Failed to update profile.' }
}
function cancel() { editing.value = false; load() }
load()
</script>
<template>
  <div class="page-heading"><div><h1>My Profile</h1><p>Profile &amp; account information. Manage your personal details.</p></div><button class="primary" @click="editing=!editing">{{editing?'Cancel':'Edit profile'}}</button></div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <section class="panel profile-hero"><div class="profile-avatar">{{ (user?.full_name || user?.name || 'User').split(' ').map(n=>n[0]).join('').toUpperCase().slice(0,2) }}</div><div class="profile-identity"><h2>{{ user?.full_name || user?.name || 'User' }}</h2><p>{{ user?.email || '—' }}</p><span class="status available">{{ (user?.role || 'member').toUpperCase() }}</span></div><div class="profile-meta"><div><small>MEMBER SINCE</small><strong>{{ user?.created_at ? new Date(user.created_at).toLocaleDateString(undefined,{month:'long',year:'numeric'}) : '—' }}</strong></div><div><small>MEMBER ID</small><strong>LIB-{{ String(user?.id || 0).padStart(5,'0') }}</strong></div></div></section>
  <div class="profile-columns"><section class="panel"><div class="section-title"><h3>Personal information</h3><small>Account details</small></div><p class="muted">Update the details associated with your library account.</p>
    <div class="profile-form-grid"><label>Full name<input v-model="profile.full_name" type="text" :readonly="!editing"></label><label>Email address<input v-model="profile.email" type="email" :readonly="!editing"></label><label>Phone number<input v-model="profile.phone" :readonly="!editing"></label></div>
    <div v-if="editing" class="compose-footer"><span class="muted">Keep your contact details up to date.</span><button class="secondary" @click="cancel">Cancel</button><button class="primary" @click="save">{{ saving ? 'Saving…' : 'Save changes' }}</button></div><p v-if="saved" class="notice">Profile details saved.</p>
  </section><section class="panel security-card"><h3>Security</h3><div class="security-row"><div><strong>Password</strong><small>Change your account password</small></div><button class="secondary" @click="router.push('/member/settings')">Change password</button></div><div class="security-row"><div><strong>Account status</strong><small>Your library membership is {{ (user?.status || 'active').toUpperCase() }}</small></div><span class="status verified">{{ (user?.status || 'active').toUpperCase() }}</span></div></section></div>
</template>

<style scoped>
.profile-hero{display:flex;gap:20px;align-items:center;padding:20px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e;margin-bottom:20px}
.profile-avatar{width:64px;height:64px;border-radius:50%;background:#101b2d;display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:700;color:#e8eef8}
.profile-identity h2{margin:0 0 4px;font-size:20px;color:#e8eef8}
.profile-identity p{margin:0 0 8px;font-size:14px;color:#9aa9bf}
.profile-meta{display:flex;gap:24px}
.profile-meta div{display:flex;flex-direction:column}
.profile-meta small{font-size:12px;color:#9aa9bf}
.profile-meta strong{font-size:14px;color:#e8eef8}
.profile-columns{display:flex;gap:20px}
.profile-columns section{flex:1}
.profile-form-grid{display:grid;grid-template-columns:1fr;gap:12px}
.profile-form-grid label{display:flex;flex-direction:column;gap:6px;font-size:14px}
.profile-form-grid input{padding:8px 10px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.profile-form-grid input:readonly{background:#1b293e;color:#9aa9bf}
.compose-footer{display:flex;justify-content:space-between;align-items:center;margin-top:12px}
.compose-footer .muted{font-size:12px;color:#9aa9bf}
.notice{color:#44d5a8;background:#073d3b;border:1px solid #28766c;padding:8px 12px;border-radius:6px;margin-top:12px;font-size:14px}
.security-card{padding:16px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e}
.security-card h3{margin:0 0 12px;font-size:15px;color:#e8eef8}
.security-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #2e3e55}
.security-row div{display:flex;flex-direction:column}
.security-row strong{display:block;font-size:14px;color:#e8eef8}
.security-row small{font-size:12px;color:#9aa9bf}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.status{display:inline-block;padding:2px 8px;border-radius:12px;font-size:12px;font-weight:600;text-transform:uppercase}
.status.available{background:#073d3b;color:#44d5a8}
.status.verified{background:#073d3b;color:#44d5a8}
.link-button{background:none;border:none;color:#438bff;cursor:pointer;padding:4px 8px;font-size:14px}
.link-button:hover{text-decoration:underline}
.secondary{padding:8px 16px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;cursor:pointer}
.primary{padding:8px 16px;border-radius:6px;background:#2563eb;color:#fff;border:none;cursor:pointer}
</style>
