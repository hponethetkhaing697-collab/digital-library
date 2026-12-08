<script setup>
import { computed, ref } from 'vue'
const props = defineProps({ config: { type: Object, required: true } })
const query = ref(''); const activeTab = ref('All'); const showModal = ref(false); const toast = ref('')
const visibleRows = computed(() => props.config.rows.filter(row => {
  const text = Object.values(row).join(' ').toLowerCase()
  const matchesQuery = text.includes(query.value.toLowerCase())
  const matchesTab = activeTab.value === 'All' || row.status === activeTab.value
  return matchesQuery && matchesTab
}))
function notify(message) { toast.value = message; setTimeout(() => toast.value = '', 2600) }
</script>
<template>
  <div class="admin-data-page">
    <div class="page-heading">
      <div><h1>{{ config.title }}</h1><p>{{ config.subtitle }}</p></div>
      <button v-if="config.addLabel" class="primary" @click="showModal = true">＋ {{ config.addLabel }}</button>
    </div>
    <div v-if="config.stats" class="stat-grid" :class="{ 'admin-stats-4': config.stats.length === 4 }">
      <div v-for="stat in config.stats" :key="stat.label" class="stat-card"><small>{{ stat.label }}</small><strong>{{ stat.value }}</strong><em :class="{ warning: stat.warning }">{{ stat.note }}</em></div>
    </div>
    <div class="toolbar admin-toolbar">
      <input v-model="query" :placeholder="config.search || 'Search records...'" />
      <div class="toolbar-right"><select v-if="config.statuses" v-model="activeTab"><option v-for="status in config.statuses" :key="status">{{ status }}</option></select><select v-if="config.extraFilter"><option>{{ config.extraFilter }}</option><option>Newest first</option><option>Oldest first</option></select></div>
    </div>
    <div v-if="config.tabs" class="filter-tabs"><button v-for="tab in config.tabs" :key="tab" :class="{ chosen: activeTab === tab }" @click="activeTab = tab">{{ tab }}</button></div>
    <div class="panel admin-table-panel"><div class="table-wrap"><table><thead><tr><th v-for="column in config.columns" :key="column.key">{{ column.label }}</th><th v-if="config.actions !== false">ACTIONS</th></tr></thead><tbody>
      <tr v-for="(row,index) in visibleRows" :key="index"><td v-for="column in config.columns" :key="column.key"><template v-if="column.key === 'status'"><span class="status" :class="String(row[column.key]).toLowerCase().replaceAll(' ','-')">{{ row[column.key] }}</span></template><template v-else-if="column.key === 'primary'"><strong>{{ row[column.key] }}</strong><span v-if="row.sub" class="subline">{{ row.sub }}</span></template><template v-else>{{ row[column.key] }}</template></td><td v-if="config.actions !== false"><button class="link-button" @click="notify((config.actionLabel || 'Details') + ': ' + (row.primary || row[config.columns[0].key]))">{{ config.actionLabel || 'View' }}</button></td></tr>
      <tr v-if="visibleRows.length === 0"><td class="empty-cell" :colspan="config.columns.length + 1">No matching records found.</td></tr>
    </tbody></table></div><div class="table-footer"><span>Showing {{ visibleRows.length }} of {{ config.rows.length }} records</span><span>‹ &nbsp; 1 &nbsp; 2 &nbsp; 3 &nbsp; ›</span></div></div>
    <p v-if="config.note" class="admin-note">ⓘ &nbsp;{{ config.note }}</p>
    <div v-if="toast" class="admin-toast">{{ toast }}</div>
    <div v-if="showModal" class="modal-backdrop" @click.self="showModal = false"><div class="panel modal"><div class="modal-head"><h2>{{ config.addLabel }}</h2><button class="icon-button" @click="showModal = false">✕</button></div><p class="muted">Enter the new record details. Connect this form to your API to save records permanently.</p><div class="form-grid"><label v-for="field in (config.formFields || ['Name','Description'])" :key="field">{{ field }}<input :placeholder="'Enter ' + field.toLowerCase()" /></label></div><div class="modal-actions"><button class="secondary" @click="showModal = false">Cancel</button><button class="primary" @click="showModal = false; notify('Form submitted.')">Save {{ config.addLabel?.replace('Add ','') }}</button></div></div></div>
  </div>
</template>
