<script setup>
import { computed, onMounted, ref } from 'vue'
import { api } from '../../services/api'
import { useRouter } from 'vue-router'

const router = useRouter()
const books = ref([])
const reviews = ref([])
const loading = ref(false)
const error = ref('')
const notice = ref('')
const selectedBook = ref('')
const rating = ref(5)
const reviewText = ref('')

async function load() {
  loading.value = true; error.value = ''
  try {
    const [bookList, reviewList] = await Promise.all([api.books(), api.myReviews()])
    books.value = (bookList.data || bookList).filter(b => b.status === 'active')
    reviews.value = (reviewList.data || reviewList).map(r => ({ ...r, bookTitle: r.book?.title || 'Book' }))
  } catch (e) { error.value = e.message || 'Failed to load reviews.' }
  finally { loading.value = false }
}

const borrowedBookIds = computed(() => new Set(reviews.value.map(r => r.book_id)))
const eligibleBooks = computed(() => books.value.filter(b => !borrowedBookIds.value.has(b.book_id)))
const canSubmit = computed(() => selectedBook.value && reviewText.value.trim().length > 0)

async function submitReview() {
  if (!canSubmit.value) return
  const book = books.value.find(b => b.title === selectedBook.value)
  if (!book) return
  loading.value = true
  try {
    await api.saveReview({ book_id: book.book_id, rating: rating.value, comment: reviewText.value.trim() })
    await load()
    selectedBook.value = ''; rating.value = 5; reviewText.value = ''; notice.value = 'Review published.'
  } catch (e) { error.value = e.message || 'Failed to submit review.' }
  finally { loading.value = false }
}
onMounted(load)
</script>
<template>
  <div class="page-heading"><div><h1>My Reviews</h1><p>Reviews &amp; ratings — share your experience with books you have borrowed.</p></div><span class="status available">{{ reviews.length }} PUBLISHED</span></div>
  <div v-if="error" class="admin-toast" style="background:#4b2333;color:#ff9aa8;border:1px solid #7f1d1d">{{ error }}</div>
  <section class="panel review-compose">
    <h3>Write a review</h3><p class="muted">Select a borrowed book and share what you thought about it.</p>
    <label>Book<select v-model="selectedBook"><option disabled value="">Choose a book</option><option v-for="b in eligibleBooks" :key="b.book_id">{{ b.title }}</option></select></label>
    <label>Your rating</label><div class="rating-picker"><button v-for="n in 5" :key="n" type="button" :aria-label="`${n} stars`" :class="{selected:n<=rating}" @click="rating=n">★</button><span>{{ rating }} / 5</span></div>
    <label>Your review<textarea v-model="reviewText" rows="4" placeholder="What did you like or learn from this book?"></textarea></label>
    <div class="compose-footer"><span class="muted">Be kind and helpful to other readers.</span><button class="primary" :disabled="!canSubmit || loading" @click="submitReview">{{ loading ? 'Publishing…' : 'Publish review' }}</button></div>
    <p v-if="notice" class="notice">{{ notice }}</p>
  </section>
  <div class="section-title"><h3>Your published reviews</h3><small>{{ reviews.length }} reviews</small></div>
  <section class="review-list"><article v-for="r in reviews" :key="r.review_id" class="panel review-item"><div class="review-book-mark">BOOK</div><div class="review-copy"><div class="review-title-row"><div><h3>{{ r.bookTitle }}</h3><p class="muted">{{ r.book?.author_name || 'Book' }} · {{ r.created_at ? new Date(r.created_at).toLocaleDateString() : '—' }}</p></div><button class="link-button" @click="reviewText=r.comment; selectedBook=r.book?.title || ''">Edit</button></div><div class="rating">{{ '★'.repeat(r.rating) }}<span>{{ r.rating }}.0</span></div><p>{{ r.comment }}</p></div></article><div v-if="!reviews.length" class="panel empty-cell">No reviews yet. Borrow and read a book to write your first review.</div></section>
</template>

<style scoped>
.review-compose{padding:16px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e;margin-bottom:16px}
.review-compose h3{margin:0 0 8px;font-size:15px;color:#e8eef8}
.review-compose label{display:flex;flex-direction:column;gap:6px;margin-bottom:12px;font-size:14px;color:#e8eef8}
.review-compose select,.review-compose textarea{padding:8px 10px;border:1px solid #2e3e55;border-radius:6px;background:#101b2d;color:#e8eef8;font-size:14px}
.review-compose textarea{min-height:100px;resize:vertical}
.rating-picker{display:flex;align-items:center;gap:6px}
.rating-picker button{width:28px;height:28px;border:none;background:#101b2d;border:1px solid #2e3e55;border-radius:4px;cursor:pointer;font-size:18px;color:#e8eef8}
.rating-picker button.selected{color:#f59e0b;border-color:#f59e0b}
.rating-picker span{margin-left:8px;font-size:14px;color:#9aa9bf}
.compose-footer{display:flex;justify-content:space-between;align-items:center;margin-top:12px}
.compose-footer .muted{font-size:12px;color:#9aa9bf}
.notice{color:#44d5a8;background:#073d3b;border:1px solid #28766c;padding:8px 12px;border-radius:6px;margin-top:12px;font-size:14px}
.review-item{padding:12px;border:1px solid #2a3a52;border-radius:8px;background:#1b293e;margin-bottom:8px}
.review-title-row{display:flex;justify-content:space-between;align-items:flex-start}
.review-title-row h3{margin:0;font-size:15px;color:#e8eef8}
.review-title-row p{margin:4px 0 0;font-size:13px;color:#9aa9bf}
.rating{margin-top:8px;font-size:18px}
.rating span{margin-left:6px;font-size:12px;color:#9aa9bf}
.empty-cell{text-align:center;color:#9aa9bf;padding:24px}
.admin-toast{padding:10px 14px;border-radius:6px;margin:12px 0;font-size:14px}
.status{display:inline-block;padding:2px 8px;border-radius:12px;font-size:12px;font-weight:600;text-transform:uppercase}
.status.available{background:#073d3b;color:#44d5a8}
.link-button{background:none;border:none;color:#438bff;cursor:pointer;padding:4px 8px;font-size:14px}
.link-button:hover{text-decoration:underline}
</style>
