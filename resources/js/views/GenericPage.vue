<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
const route=useRoute(); const title=computed(()=>route.meta.title || 'Library')
const adminRows=[['The Midnight Library','Jordan Lee','Nov 08, 2026','Borrowed'],['Atomic Habits','Taylor Morgan','Nov 08, 2026','Pending'],['Educated','Casey Brown','Nov 06, 2026','Overdue']]
</script>
<template><div class="page-heading"><div><h1>{{ title }}</h1><p>Manage and review your Digital Library information.</p></div></div><section class="panel"><h3>{{ title }} overview</h3><p class="muted">This page is scaffolded from your finalized screen list. Connect the related API endpoint and replace this placeholder with the complete page-specific workflow.</p><div class="table-wrap"><table><thead><tr><th>BOOK / MEMBER</th><th>DATE</th><th>STATUS</th><th>ACTION</th></tr></thead><tbody><tr v-for="row in adminRows" :key="row[0]"><td>{{ row[0] }} / {{ row[1] }}</td><td>{{ row[2] }}</td><td><span class="status available">{{ row[3] }}</span></td><td><button class="link-button">View</button></td></tr></tbody></table></div></section></template>
