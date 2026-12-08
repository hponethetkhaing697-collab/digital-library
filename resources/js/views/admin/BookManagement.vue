<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { api } from '../../services/api'
import { useRouter } from 'vue-router'

const router = useRouter()
const books = ref([])
const loading = ref(false)
const error = ref('')
const search = ref('')
const statusFilter = ref('all')
const showForm = ref(false)
const editingId = ref(null)
const form = reactive({ category_id: null, title: '', isbn: '', publisher: '', published_year: '', borrowing_fee: '', total_copies: '0', available_copies: '0', status: 'active', author_ids: [], cover_image: '' })
const coverFile = ref(null)
const coverPreview = ref(null)
const pdfFile = ref(null)
const pdfName = ref('')
const pdfSize = ref(0)
const pdfRemoved = ref(false)
const categories = ref([])
const authors = ref([])
const allAuthors = ref([])
const pagination = ref({ current_page: 1, last_page: 1, per_page: 20, total: 0 })

const money = n => `${Number(n || 0).toLocaleString('en-US')} MMK`

async function load({ page = 1 } = {}) {
  loading.value = true; error.value = ''
  try {
    const params = { page, search: search.value || undefined, status: statusFilter.value === 'all' ? undefined : statusFilter.value }
    const data = await api.admin.books(params)
    books.value = data.data || data
    pagination.value = { current_page: data.current_page ?? 1, last_page: data.last_page ?? 1, per_page: data.per_page ?? 20, total: data.total ?? 0 }
    const [cats, auths] = await Promise.all([api.categories(), api.authors()])
    categories.value = cats.data || cats
    allAuthors.value = auths.data || auths
    authors.value = auths.data || auths
  } catch (e) { error.value = e.message || 'Failed to load books.' }
  finally { loading.value = false }
}

const filteredAuthors = computed(() => allAuthors.value.filter(a => a.status === 'active'))

async function openAdd() {
  Object.assign(form, { category_id: null, title: '', isbn: '', publisher: '', published_year: '', borrowing_fee: '', total_copies: '0', available_copies: '0', status: 'active', author_ids: [], cover_image: '' })
  coverFile.value = null; coverPreview.value = null; pdfFile.value = null; pdfName.value = ''; pdfSize.value = 0; pdfRemoved.value = false
  editingId.value = null; showForm.value = true
}

async function edit(book) {
  if (!book || !book.book_id) { error.value = 'Invalid book record.'; return }
  Object.assign(form, {
    category_id: book.category_id ?? null,
    title: book.title || '',
    isbn: book.isbn || '',
    publisher: book.publisher || '',
    published_year: book.published_year ?? '',
    borrowing_fee: String(book.borrowing_fee ?? ''),
    total_copies: String(book.total_copies ?? ''),
    available_copies: String(book.available_copies ?? ''),
    status: book.status || 'active',
    author_ids: Array.isArray(book.authors) ? book.authors.map(a => a.author_id) : [],
    cover_image: book.cover_image || ''
  })
  pdfName.value = book.content_file ? book.content_file.split('/').pop() : ''
  pdfSize.value = book.content_size || 0
  coverPreview.value = book.cover_image ? `/storage/${book.cover_image}` : null
  coverFile.value = null; pdfFile.value = null; pdfRemoved.value = false
  editingId.value = book.book_id; showForm.value = true
}

async function save() {
  error.value = ''
  try {
    const fd = new FormData()
    if (form.category_id) fd.append('category_id', form.category_id)
    fd.append('title', form.title)
    if (form.isbn) fd.append('isbn', form.isbn)
    if (form.publisher) fd.append('publisher', form.publisher)
    if (form.published_year) fd.append('published_year', form.published_year)
    if (form.borrowing_fee !== '' && form.borrowing_fee !== null) fd.append('borrowing_fee', form.borrowing_fee)
    fd.append('total_copies', String(form.total_copies ?? 0))
    if (form.available_copies !== '' && form.available_copies !== null) fd.append('available_copies', form.available_copies)
    fd.append('status', form.status)
    if (form.author_ids && form.author_ids.length) form.author_ids.forEach(id => fd.append('author_ids[]', id))
    if (coverFile.value) fd.append('cover_image', coverFile.value)
    if (pdfFile.value) fd.append('content_file', pdfFile.value)
    if (pdfRemoved.value) fd.append('remove_content_file', '1')
    if (editingId.value) await api.admin.updateBook(editingId.value, fd)
    else await api.admin.createBook(fd)
    showForm.value = false
    coverFile.value = null; coverPreview.value = null; pdfFile.value = null; pdfName.value = ''; pdfSize.value = 0; pdfRemoved.value = false
    await load({ page: 1 })
  } catch (e) { error.value = e.message || 'Failed to save book.' }
}

async function onCoverFileChange(e) { if (!e || !e.target) return; coverFile.value = e.target.files[0]; if (coverPreview.value) URL.revokeObjectURL(coverPreview.value); coverPreview.value = coverFile.value ? URL.createObjectURL(coverFile.value) : null }
async function deleteBook(book) {
  if (!book || !book.book_id) { error.value = 'Invalid book record.'; return }
  if (!confirm(`Delete "${book.title}" permanently?`)) return
  error.value = ''
  try { await api.admin.deleteBook(book.book_id); await load({ page: pagination.value.current_page }) }
  catch (e) { error.value = e.message || 'Failed to delete book.' }
}
function onPdfFileChange(e) { if (!e || !e.target) return; pdfFile.value = e.target.files[0]; pdfRemoved.value = false; const f=e.target.files[0]; if(f){pdfName.value=f.name;pdfSize.value=f.size} }
function removePdf() { pdfFile.value = null; pdfName.value = ''; pdfSize.value = 0; pdfRemoved.value = true }
onMounted(load)
</script>
<template>
  <div class="page-heading">
    <div><h1>Book Management</h1><p>Manage book records, availability, content files and the fixed borrowing fee shown to members</p></div>
    <button class="primary" @click="openAdd">＋ Add new book</button>
  </div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <div class="toolbar">
    <input v-model="search" placeholder="⌕ Search by title, ISBN or author" @input="load({ page: 1 })" />
    <select v-model="statusFilter" @change="load({ page: 1 })">
      <option value="all">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option>
    </select>
    <span class="muted">{{ pagination.total }} titles</span>
  </div>
  <section class="panel table-wrap">
    <table>
      <thead><tr><th>TITLE / ISBN</th><th>AUTHOR</th><th>CATEGORY</th><th>COPIES</th><th>AVAILABLE</th><th>BORROW FEE</th><th>STATUS</th><th>PDF CONTENT</th><th>ACTION</th></tr></thead>
      <tbody>
        <tr v-for="book in books" :key="book.book_id">
          <td><strong>{{ book.title }}</strong><small class="subline">{{ book.isbn || '—' }}</small></td>
          <td>{{ (book.authors || []).map(a => a.author_name).join(', ') || '—' }}</td>
          <td>{{ book.category?.category_name || '—' }}</td>
          <td>{{ book.total_copies }}</td>
          <td>{{ book.available_copies }}</td>
          <td><strong>{{ money(book.borrowing_fee) }}</strong></td>
          <td><span class="status" :class="book.status">{{ book.status }}</span></td>
          <td><span class="status" :class="book.content_file ? 'available' : 'unavailable'">{{ book.content_file ? 'UPLOADED' : '—' }}</span></td>
          <td>
  <button class="link-button" @click="edit(book)">Edit</button>
  <button class="link-button" @click="deleteBook(book)" style="color:#ff9aa8">Delete</button>
</td>
        </tr>
        <tr v-if="books.length === 0"><td class="empty-cell" :colspan="9">No books found.</td></tr>
      </tbody>
    </table>
    <div class="table-footer" v-if="pagination.total > 0">
      <button :disabled="pagination.current_page <= 1" @click="load({ page: pagination.current_page - 1 })">‹ Prev</button>
      <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
      <button :disabled="pagination.current_page >= pagination.last_page" @click="load({ page: pagination.current_page + 1 })">Next ›</button>
    </div>
  </section>
  <div v-if="showForm" class="modal-backdrop" @click.self="showForm=false">
    <form class="modal panel" @submit.prevent="save">
      <div class="modal-head"><h2>{{ editingId ? 'Edit book' : 'Add new book' }}</h2><button type="button" class="icon-button" @click="showForm=false">✕</button></div>
      <label>Book title<input v-model="form.title" required/></label>
      <label>Cover image<input type="file" @change="onCoverFileChange" accept="image/*"/></label>
      <div v-if="coverPreview" class="cover-preview"><img :src="coverPreview" alt="Cover preview"/></div>
      <div class="pdf-section"><label>Book Reading Content (PDF)</label><div class="pdf-input-wrap"><input type="file" @change="onPdfFileChange" accept=".pdf"/><button v-if="pdfFile || pdfName" type="button" class="secondary small" @click="removePdf" style="margin-left:8px">Remove</button></div><div v-if="pdfName" class="pdf-info"><span class="pdf-file-icon">📄</span><span class="pdf-file-name">{{ pdfName }}</span><span class="pdf-file-size">{{ (pdfSize/1024/1024).toFixed(2) }} MB</span></div><p class="pdf-hint">PDF only. Max 50 MB. Stored privately; members can read only with an active borrowing.</p></div>
      <div class="form-grid">
        <label>Author<select v-model="form.author_ids" multiple><option v-for="a in filteredAuthors" :key="a.author_id" :value="a.author_id">{{ a.author_name }}</option></select></label>
        <label>Category<select v-model="form.category_id"><option value="">— Select —</option><option v-for="c in categories" :key="c.category_id" :value="c.category_id">{{ c.category_name }}</option></select></label>
        <label>ISBN<input v-model="form.isbn"/></label>
        <label>Publisher<input v-model="form.publisher"/></label>
        <label>Published year<input v-model.number="form.published_year" type="number" min="1000" max="2100"/></label>
        <label>Total copies<input v-model.number="form.total_copies" type="number" min="0"/></label>
        <label>Available copies<input v-model.number="form.available_copies" type="number" min="0"/></label>
        <label class="fee-field">Borrowing fee (MMK)<input v-model.number="form.borrowing_fee" type="number" min="0"/></label>
        <label>Status<select v-model="form.status"><option>active</option><option>inactive</option></select></label>
      </div>
      <div class="modal-actions"><button class="secondary" @click="showForm=false">Cancel</button><button class="primary" type="submit">{{ editingId ? 'Update book' : 'Add book' }}</button></div>
    </form>
  </div>
</template>

<style scoped>
.form-grid select{width:100%;padding:6px 8px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.modal-head{display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid #2a3a52;margin-bottom:16px}
.icon-button{width:32px;height:32px;border-radius:6px;border:1px solid #2e3e55;background:#101b2d;color:#e8eef8;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px}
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
.toolbar{display:flex;gap:12px;align-items:center;margin-bottom:12px}
.toolbar input{flex:1;padding:8px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.toolbar select{padding:8px 12px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.toolbar .muted{font-size:13px;color:#9aa9bf}
.pdf-section{border:1px solid #2a3a52;border-radius:8px;background:#1b293e;padding:16px;margin-top:16px}
.pdf-section label{display:block;font-size:14px;color:#e8eef8;margin-bottom:8px;font-weight:600}
.pdf-input-wrap{display:flex;align-items:center;gap:12px;margin-bottom:8px}
.pdf-input-wrap input[type="file"]{padding:8px 10px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.pdf-info{display:flex;align-items:center;gap:10px;font-size:13px;color:#9aa9bf}
.pdf-file-name{color:#e8eef8;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px}
.pdf-hint{font-size:12px;color:#9aa9bf;margin-top:6px}
.cover-preview{margin-top:10px}
.cover-preview img{max-width:160px;max-height:220px;border:1px solid #2e3e55;border-radius:8px;background:#101b2d}
.status.available{background:#073d3b;color:#44d5a8}
.status.unavailable{background:#4b2333;color:#ff9aa8}
.small{padding:4px 8px;font-size:12px}
</style>
