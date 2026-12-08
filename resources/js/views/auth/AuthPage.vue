<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '../../services/api'

const router = useRouter()
const mode = ref('signin')
const fullName = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const busy = ref(false)
const error = ref('')

async function submit() {
  error.value = ''
  busy.value = true
  try {
    let result
    if (mode.value === 'signup') {
      result = await api.register({ full_name: fullName.value, email: email.value, password: password.value, password_confirmation: passwordConfirmation.value })
      localStorage.setItem('dl-token', result.token)
      localStorage.setItem('dl-user', JSON.stringify(result.user))
    } else {
      result = await api.login({ email: email.value, password: password.value })
    }
    const user = result.user
    await router.replace(user.role === 'admin' ? '/admin/dashboard' : '/member/browse')
  } catch (e) {
    error.value = e.message || 'Unable to sign in. Check the API server and your details.'
  } finally {
    busy.value = false
  }
}
</script>
<template>
  <div class="auth-screen">
    <div class="auth-brand"><h1>Digital Library</h1><h2>A world of stories,<br/>all in one place.</h2><p>Discover, borrow, and keep track of the books you love with your personal digital library.</p><div class="decor-books"><span>BOOK 1</span><span>BOOK 2</span></div></div>
    <form class="auth-form panel" @submit.prevent="submit">
      <h2>{{ mode==='signin'?'Welcome back':'Create your account' }}</h2>
      <p class="muted">{{ mode==='signin'?'Enter your details to sign in.':'Fill in your details to get started.' }}</p>
      <label v-if="mode==='signup'">Full name<input v-model="fullName" placeholder="Alex Taylor" autocomplete="name" required/></label>
      <label>Email address<input v-model="email" type="email" placeholder="alex@example.com" autocomplete="email" required/></label>
      <label>Password<input v-model="password" type="password" placeholder="At least 8 characters" :autocomplete="mode==='signin'?'current-password':'new-password'" minlength="8" required/></label>
      <label v-if="mode==='signup'">Confirm password<input v-model="passwordConfirmation" type="password" placeholder="Repeat your password" autocomplete="new-password" minlength="8" required/></label>
      <p v-if="error" class="notice" role="alert">{{ error }}</p>
      <button class="primary full-button" :disabled="busy">{{ busy ? 'Please wait…' : mode==='signin'?'Sign in':'Create account' }}</button>
      <button type="button" class="text-button" @click="mode=mode==='signin'?'signup':'signin';error=''">{{ mode==='signin'?"Don't have an account? Create an account":'Already have an account? Sign in' }}</button>
    </form>
  </div>
</template>
