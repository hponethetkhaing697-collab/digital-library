<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, API_BASE_URL } from '../../services/api'
const route=useRoute(), router=useRouter()
const book=ref(null)
const busy=ref(false), error=ref('')
const alreadyBorrowed=ref(false)
const money=n=>`${Number(n||0).toLocaleString('en-US')} MMK`
async function loadBook(){
  try {
    const b = await api.book(route.params.id)
    book.value = {
      id: b.book_id, title: b.title, author: (b.authors || []).map(a => a.author_name).join(', '),
      category: b.category?.category_name || '', isbn: b.isbn || '', year: b.published_year || '',
      totalCopies: b.total_copies, availableCopies: b.available_copies,
      borrowingFee: Number(b.borrowing_fee || 0), rating: b.average_rating || null,
      coverImage: b.cover_image || null, contentFile: b.content_file || null
    }
    await checkAlreadyBorrowed(b.book_id)
  } catch(e) { book.value = null }
}
async function checkAlreadyBorrowed(bookId){
  try {
    const borrowings = (await api.myBorrowings()).data || []
    alreadyBorrowed.value = borrowings.some(r => r.book?.book_id === bookId && (r.status === 'borrowed' || r.status === 'overdue'))
  } catch(e) { alreadyBorrowed.value = false }
}
onMounted(loadBook)
function readOnline(){ if(!book.value || !book.contentFile) return; api.openPdf(book.value.id).catch(e => { error.value = e.message || 'Failed to open PDF.' }) }
async function requestToBorrow(){
  if(!book.value) return
  busy.value=true; error.value=''
  try { const borrowing=await api.createBorrowing(book.value.id); await router.push(`/member/payment/${borrowing.borrowing_id}`) }
  catch(e){ error.value=e.message || 'Unable to create borrowing request.' }
  finally { busy.value=false }
}
</script>
<template>
  <div v-if="book"><div class="page-heading"><div><h1>Book Details</h1><p>{{ book.title }}</p></div><button class="text-button" @click="router.push('/member/browse')">← Back to Browse</button></div>
    <section class="panel detail-card"><div class="detail-cover"><img v-if="book.coverImage" :src="`/storage/${book.coverImage}`" :alt="book.title" /><span v-else>DIGITAL<br/>LIBRARY</span></div><div class="detail-content"><h2>{{ book.title }}</h2><p>By {{ book.author }} • {{ book.category }} • {{ book.year }}</p><span class="status" :class="book.availableCopies ? 'available':'unavailable'">{{ book.availableCopies ? 'AVAILABLE':'UNAVAILABLE' }}</span><div class="rating">★★★★★ {{ book.rating || '—' }} / 5</div><h3>Book information</h3><p>ISBN {{ book.isbn }} · Available copies {{ book.availableCopies }} of {{ book.totalCopies }}</p><div class="fee-highlight"><span>Individual borrowing fee</span><strong>{{ money(book.borrowingFee) }}</strong></div><button v-if="alreadyBorrowed && book.contentFile" class="primary" @click="readOnline()">Borrowed</button><button v-else-if="book.availableCopies" class="primary" :disabled="busy" @click="requestToBorrow">{{ busy ? 'Creating request…':'Request to borrow' }}</button><button v-else class="secondary" disabled>Currently unavailable</button><p v-if="error" class="notice" role="alert">{{ error }}</p></div></section>
    <section class="panel description"><h3>About this book</h3><p>Discover this title from the Digital Library collection. Please review the borrowing fee above before submitting your payment.</p></section>
  </div><div v-else class="panel">Book not found. <RouterLink to="/member/browse">Return to Browse Books</RouterLink></div>
</template>

<style scoped>
.detail-cover{width:140px;height:190px;background:#101b2d;border:1px solid #2e3e55;border-radius:8px;overflow:hidden;flex-shrink:0}
.detail-cover img{width:100%;height:100%;object-fit:cover;display:block}
.detail-cover span{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;line-height:1.1;color:#e8eef8}
.detail-card{display:flex;gap:20px;align-items:flex-start;padding:20px}
.detail-content{flex:1}
.text-button{background:none;border:none;color:#438bff;cursor:pointer;padding:6px 10px;font-size:13px;border-radius:4px}
.text-button:hover{background:#2e3e55}
</style>
