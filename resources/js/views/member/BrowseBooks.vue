<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { library, loadBooks } from '../../stores/library'
import { api } from '../../services/api'

const router = useRouter()
const search = ref('')
const category = ref('all')
const categories = ref([])
const page = ref(1)

async function loadCategories() {
  const result = await api.categories()
  const rows = Array.isArray(result?.data) ? result.data : result
  categories.value = rows
}

async function load({ page: p = 1 } = {}) {
  page.value = p
  await loadBooks({
    page: p,
    search: search.value || undefined,
    category_id: category.value === 'all' ? undefined : category.value
  })
}

const books = computed(() => library.books)
const money = n => `${Number(n || 0).toLocaleString('en-US')} MMK`

onMounted(async () => {
  await loadCategories()
  await load()
})

function viewBook(book) {
  router.push(`/member/books/${book.id}`)
}
</script>
<template>
  <div class="page-heading">
    <div><h1>Browse Books</h1><p>Choose a book and view its individual borrowing fee before continuing to payment.</p></div>
  </div>
  <div class="toolbar">
    <input v-model="search" placeholder="⌕ Search by title, author, or ISBN" @input="load({ page: 1 })" />
    <select v-model="category" @change="load({ page: 1 })">
      <option value="all">All categories</option>
      <option v-for="c in categories" :key="c.category_id" :value="c.category_id">{{ c.category_name }}</option>
    </select>
  </div>
  <div class="section-title">
    <h3>Explore the collection</h3>
    <small>Showing {{ books.length }} of {{ library.total }} books</small>
  </div>
  <div class="book-grid">
    <article v-for="book in books" :key="book.id" class="book-card">
      <div class="book-top">
        <div class="book-cover">
        <img v-if="book.coverImage" :src="`/storage/${book.coverImage}`" :alt="book.title" />
        <span v-else> DIGITAL<br/>LIBRARY</span>
      </div>
        <div class="book-info">
          <h3>{{ book.title }}</h3>
          <p>{{ book.author || '—' }}</p>
          <span class="status" :class="book.availableCopies ? 'available' : 'unavailable'">{{ book.availableCopies ? 'AVAILABLE' : 'UNAVAILABLE' }}</span>
        </div>
      </div>
      <div class="rating">★★★★★ <span>{{ book.rating || '4.8' }} • Reader rating</span></div>
      <div class="fee-label">Individual borrowing fee</div>
      <strong class="fee-price">{{ money(book.borrowingFee) }}</strong>
      <button class="primary full-button" :class="{ 'disabled-link': !book.availableCopies }" @click="viewBook(book)">View details →</button>
    </article>
  </div>
  <div v-if="library.total > 0" class="table-footer">
    <button :disabled="page <= 1" @click="load({ page: page - 1 })">‹ Prev</button>
    <span>Page {{ page }} of {{ library.last_page }}</span>
    <button :disabled="page >= library.last_page" @click="load({ page: page + 1 })">Next ›</button>
  </div>
</template>

<style scoped>
.book-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;margin-top:16px}
.book-card{border:1px solid #2a3a52;border-radius:8px;background:#1b293e;padding:16px}
.book-top{display:flex;gap:12px;margin-bottom:12px}
.book-cover{width:60px;height:80px;background:#101b2d;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;line-height:1.1;color:#e8eef8;border:1px solid #2e3e55;border-radius:6px}
.book-cover img{width:100%;height:100%;object-fit:cover;display:block}
.book-info h3{margin:0 0 4px;font-size:16px;color:#e8eef8}
.book-info p{margin:0 0 6px;font-size:13px;color:#9aa9bf}
.status{display:inline-block;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:600;text-transform:uppercase}
.status.available{background:#073d3b;color:#44d5a8}
.status.unavailable{background:#4b2333;color:#ff9aa8}
.rating{font-size:13px;color:#f59e0b;margin-bottom:8px}
.fee-label{font-size:12px;color:#9aa9bf;margin-bottom:4px}
.fee-price{font-size:18px;font-weight:700;color:#e8eef8;display:block;margin-bottom:12px}
.disabled-link{opacity:0.5;cursor:not-allowed}
.table-footer{display:flex;align-items:center;justify-content:space-between;padding:10px 16px;border-top:1px solid #2a3a52;font-size:13px;color:#9aa9bf}
.table-footer button:disabled{opacity:.5;cursor:not-allowed}
</style>
