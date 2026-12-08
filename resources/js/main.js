import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import './style.css'

const app = createApp(App).use(router)

app.config.errorHandler = (err, vm, info) => {
  console.error('Vue error:', err, info)
  const el = document.getElementById('app')
  if (el) el.innerHTML = `<div style="color:red;padding:20px;font-family:monospace;white-space:pre-wrap">Vue Error: ${err?.message || err}</div>`
}

app.mount('#app')
