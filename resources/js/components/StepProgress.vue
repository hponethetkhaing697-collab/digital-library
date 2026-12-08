<script setup>
import { Check } from 'lucide-vue-next'
defineProps({
  current: { type: Number, required: true }
})
const steps = ['Select Payment Method', 'Payment Details', 'Confirmation']
</script>
<template>
  <ol class="stepper">
    <li v-for="(label, i) in steps" :key="label" class="step"
        :class="{ active: current === i + 1, done: current > i + 1 }">
      <span class="dot">
        <Check v-if="current > i + 1" :size="15" :stroke-width="3" />
        <span v-else>{{ i + 1 }}</span>
      </span>
      <span class="label">{{ label }}</span>
    </li>
  </ol>
</template>

<style scoped>
.stepper{display:flex;list-style:none;margin:0 0 22px;padding:0;gap:8px}
.step{flex:1;display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:10px;border:1px solid #2a3a52;background:#141f33;color:#8291a8}
.step .dot{width:26px;height:26px;flex-shrink:0;border-radius:50%;display:grid;place-items:center;font-size:13px;font-weight:700;background:#1b293e;color:#8291a8;border:1px solid #2e3e55}
.step .label{font-size:12px;font-weight:600;line-height:1.25}
.step.active{border-color:#2563eb;background:#16294a;color:#e8eef8;box-shadow:0 0 0 1px #2563eb33 inset}
.step.active .dot{background:#2563eb;color:#fff;border-color:#2563eb}
.step.done{border-color:#1f5c4d;background:#122a26;color:#bfeee0}
.step.done .dot{background:#1f9d78;color:#fff;border-color:#1f9d78}
@media(max-width:640px){.stepper{flex-direction:column}.step .label{font-size:11px}}
</style>