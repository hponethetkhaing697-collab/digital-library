<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, API_BASE_URL } from '../../services/api'
import { BookOpen, User, Calendar, CreditCard, FileText, ArrowLeft, LogIn, Clock } from 'lucide-vue-next'

const route = useRoute()
const router = useRouter()
const borrowing = ref(null)
const book = ref(null)
const error = ref('')
const loading = ref(false)
const money = n => `${Number(n || 0).toLocaleString('en-US')} MMK`

async function load() {
  loading.value = true
  error.value = ''
  try {
    const b = await api.myBorrowing(route.params.borrowing_id)
    borrowing.value = b
    book.value = b.book || null
  } catch (e) {
    error.value = e.message || 'Failed to load borrowing details.'
  } finally {
    loading.value = false
  }
}

function readOnline() {
  if (!book.value || !book.value.content_file) return
  api.openPdf(book.value.book_id).catch(e => { error.value = e.message || 'Failed to open PDF.' })
}

function backToBorrowings() {
  router.push('/member/borrowings')
}

function requestReturn() {
  router.push(`/member/borrowings/${borrowing.value.borrowing_id}/return-request`)
}

const statusLabel = s => s.charAt(0).toUpperCase() + s.slice(1).replace(/_/g, ' ')
const paymentStatus = () => {
  if (!borrowing.value || !borrowing.value.payment) return 'Not Submitted'
  return borrowing.value.payment.status.charAt(0).toUpperCase() + borrowing.value.payment.status.slice(1)
}
const borrowPeriod = () => borrowing.value?.borrow_period_days ?? '—'
const remainingDays = () => {
  if (!borrowing.value?.due_date) return null
  const due = new Date(borrowing.value.due_date)
  const today = new Date()
  today.setHours(0,0,0,0)
  const diff = Math.ceil((due - today) / (1000 * 60 * 60 * 24))
  return diff
}
const canReadOnline = () => book.value && book.value.content_file && (borrowing.value.status === 'borrowed' || borrowing.value.status === 'overdue')
const canRequestReturn = () => borrowing.value && (borrowing.value.status === 'borrowed' || borrowing.value.status === 'overdue')
onMounted(load)
</script>

<template>
  <div v-if="loading" class="page-loading">
    <div class="spinner"></div>
    <p>Loading borrowing details…</p>
  </div>

  <div v-else-if="error" class="error-panel">
    <FileText size="16" class="error-icon" />
    <p>{{ error }}</p>
  </div>

  <div v-else-if="borrowing && book" class="borrowed-book-page">
    <div class="page-header">
      <div class="header-content">
        <ArrowLeft size="18" class="back-icon" />
        <div>
          <h1 class="page-title">Borrowed Book Details</h1>
          <p class="page-subtitle">Borrowing record #{{ borrowing.borrowing_id }}</p>
        </div>
      </div>
      <button class="btn-back" @click="backToBorrowings">
        <ArrowLeft size="16" class="btn-icon" /> Back to My Borrowings
      </button>
    </div>

    <section class="book-info-card">
      <div class="book-info-grid">
        <div class="cover-wrapper">
          <div class="cover">
            <img v-if="book.cover_image" :src="`/storage/${book.cover_image}`" :alt="book.title" />
            <span v-else>
              <BookOpen size="32" />
            </span>
          </div>
        </div>
        <div class="book-details">
          <h2 class="book-title">{{ book.title }}</h2>
          <div class="book-meta-row">
            <User size="14" class="meta-icon" />
            <span class="meta-text">By {{ (book.authors || []).map(a => a.author_name).join(', ') || 'Unknown Author' }}</span>
          </div>
          <div class="book-meta-row">
            <Calendar size="14" class="meta-icon" />
            <span class="meta-text">{{ book.published_year || '—' }}</span>
          </div>
          <span class="status-badge" :class="borrowing.status">{{ statusLabel(borrowing.status) }}</span>
        </div>
      </div>
    </section>

    <section class="borrowing-info-card">
      <h3 class="section-title">
        <CreditCard size="16" class="section-icon" />
        Borrowing Information
      </h3>
      <div class="info-grid">
        <div class="info-item">
          <span class="info-label">Borrowing ID</span>
          <span class="info-value">#{{ borrowing.borrowing_id }}</span>
        </div>
        <div class="info-item">
          <span class="info-label">Borrow Date</span>
          <span class="info-value">{{ borrowing.approved_at ? new Date(borrowing.approved_at).toLocaleDateString() : '—' }}</span>
        </div>
        <div class="info-item">
          <span class="info-label">Borrow Period</span>
          <span class="info-value">{{ borrowPeriod() }} days</span>
        </div>
        <div class="info-item">
          <span class="info-label">Due Date</span>
          <span class="info-value" :class="{ 'text-warning': borrowing.status === 'overdue' }">{{ borrowing.due_date ? new Date(borrowing.due_date).toLocaleDateString() : '—' }}</span>
        </div>
        <div class="info-item">
          <span class="info-label">Remaining Days</span>
          <span class="info-value" :class="{ 'text-warning': remainingDays() !== null && remainingDays() <= 3, 'text-overdue': remainingDays() !== null && remainingDays() < 0 }">{{ remainingDays() !== null && remainingDays() < 0 ? 'Overdue' : remainingDays() !== null ? remainingDays() + ' days' : '—' }}</span>
        </div>
        <div class="info-item">
          <span class="info-label">Return Date</span>
          <span class="info-value">{{ borrowing.returned_at ? new Date(borrowing.returned_at).toLocaleDateString() : '—' }}</span>
        </div>
        <div class="info-item">
          <span class="info-label">Borrowing Fee</span>
          <span class="info-value">{{ money(borrowing.fee_snapshot) }}</span>
        </div>
        <div class="info-item">
          <span class="info-label">Payment Status</span>
          <span class="info-value payment-badge">{{ paymentStatus() }}</span>
        </div>
      </div>
    </section>

    <section class="reading-panel">
      <h3 class="section-title">
        <FileText size="16" class="section-icon" />
        Online Reading
      </h3>
      <div class="reading-content">
        <div v-if="canReadOnline()" class="read-online-available">
          <span class="read-status">
            <Calendar size="12" class="read-icon" />
            Ready to read
          </span>
          <button class="btn-read" @click="readOnline()">
            <LogIn size="16" class="btn-icon" />
            Read Online
          </button>
        </div>
        <div v-else class="read-online-unavailable">
          <span class="read-status unavailable">
            <FileText size="12" class="read-icon" />
            PDF content has not been uploaded for this book yet.
          </span>
        </div>
      </div>
    </section>

    <div class="actions-bar">
      <button v-if="canRequestReturn()" class="btn-return" @click="requestReturn()">
        <LogIn size="16" class="btn-icon" />
        Request Return
      </button>
    </div>
  </div>

  <div v-else class="empty-panel">
    <FileText size="24" class="empty-icon" />
    <p>No borrowing record found.</p>
    <button class="btn-back" @click="backToBorrowings">
      <ArrowLeft size="16" class="btn-icon" /> Back to My Borrowings
    </button>
  </div>
</template>

<style scoped>
.page-loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  color: #9aa9bf;
}
.spinner {
  width: 32px;
  height: 32px;
  border: 3px solid #2e3e55;
  border-top: 3px solid #2563eb;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  margin-bottom: 12px;
}
@keyframes spin {
  to { transform: rotate(360deg); }
}
.error-panel {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 16px 20px;
  background: #4b2333;
  color: #ff9aa8;
  border: 1px solid #7f1d1d;
  border-radius: 8px;
  margin: 0 20px 20px;
}
.error-icon { flex-shrink: 0; }
.empty-panel {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 80px 20px;
  color: #9aa9bf;
}
.empty-icon { margin-bottom: 12px; opacity: 0.5; }

.borrowed-book-page {
  max-width: 800px;
  margin: 0 auto;
  padding: 0 20px 40px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  padding-bottom: 16px;
  border-bottom: 1px solid #2a3a52;
}
.header-content {
  display: flex;
  align-items: center;
  gap: 12px;
}
.back-icon {
  color: #438bff;
  flex-shrink: 0;
}
.page-title {
  margin: 0;
  font-size: 20px;
  font-weight: 700;
  color: #e8eef8;
  letter-spacing: -0.01em;
}
.page-subtitle {
  margin: 2px 0 0;
  font-size: 13px;
  color: #9aa9bf;
}
.btn-back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: none;
  border: none;
  color: #438bff;
  cursor: pointer;
  padding: 6px 10px;
  font-size: 13px;
  border-radius: 6px;
  transition: background 0.2s;
}
.btn-back:hover { background: #2e3e55; }
.btn-icon { flex-shrink: 0; }

.book-info-card {
  background: #101b2d;
  border: 1px solid #2e3e55;
  border-radius: 10px;
  padding: 20px;
  margin-bottom: 16px;
}
.book-info-grid {
  display: grid;
  grid-template-columns: 150px 1fr;
  gap: 20px;
  align-items: start;
}
@media (max-width: 640px) {
  .book-info-grid { grid-template-columns: 1fr; gap: 16px; }
}
.cover-wrapper { flex-shrink: 0; }
.cover {
  width: 100%;
  height: 200px;
  background: #0c1422;
  border: 1px solid #2e3e55;
  border-radius: 8px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
.cover span {
  color: #9aa9bf;
  font-size: 32px;
  line-height: 1;
}
.book-details { display: flex; flex-direction: column; gap: 8px; }
.book-title {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  color: #e8eef8;
  line-height: 1.25;
}
.book-meta-row {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: #9aa9bf;
}
.meta-icon { color: #438bff; flex-shrink: 0; }
.meta-text { line-height: 1.4; }

.status-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-top: 4px;
}
.status-badge.borrowed { background: #173d68; color: #8bbaff; }
.status-badge.overdue { background: #4b2333; color: #ff9aa8; }
.status-badge.pending { background: #49391a; color: #f3c75d; }
.status-badge.returned { background: #073d3b; color: #44d5a8; }
.status-badge.rejected { background: #1b293e; color: #9aa9bf; }

.borrowing-info-card {
  background: #101b2d;
  border: 1px solid #2e3e55;
  border-radius: 10px;
  padding: 20px;
  margin-bottom: 16px;
}
.section-title {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 16px;
  font-size: 15px;
  font-weight: 700;
  color: #e8eef8;
}
.section-icon { color: #438bff; }
.info-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 14px;
}
@media (max-width: 640px) {
  .info-grid { grid-template-columns: 1fr; }
}
.info-item {
  background: #0c1422;
  border: 1px solid #2a3a52;
  border-radius: 8px;
  padding: 12px 14px;
}
.info-label {
  display: block;
  font-size: 11px;
  color: #9aa9bf;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 6px;
}
.info-value {
  display: block;
  font-size: 14px;
  color: #e8eef8;
  font-weight: 500;
  line-height: 1.3;
}
.info-value.text-warning { color: #f3c75d; }
.info-value.text-overdue { color: #ff9aa8; font-weight: 700; }
.payment-badge {
  display: inline-block;
  padding: 2px 8px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
}
.payment-badge { background: #173d68; color: #8bbaff; }

.reading-panel {
  background: #101b2d;
  border: 1px solid #2e3e55;
  border-radius: 10px;
  padding: 20px;
  margin-bottom: 16px;
}
.reading-content {
  display: flex;
  align-items: center;
  gap: 16px;
}
@media (max-width: 480px) {
  .reading-content { flex-direction: column; align-items: flex-start; gap: 12px; }
}
.read-status {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: #9aa9bf;
  flex-shrink: 0;
}
.read-icon { color: #6b7a9d; }
.read-status.unavailable { color: #9aa9bf; }
.read-status.unavailable .read-icon { color: #6b7a9d; }
.btn-read {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #2563eb;
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: 10px 20px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s;
  margin-left: auto;
}
.btn-read:hover { background: #1d4ed8; }
.btn-icon { flex-shrink: 0; }

.actions-bar {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  padding-top: 4px;
}
.btn-return {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: transparent;
  border: 1px solid #2e3e55;
  color: #e8eef8;
  border-radius: 8px;
  padding: 10px 18px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}
.btn-return:hover {
  border-color: #ff9aa8;
  color: #ff9aa8;
  background: rgba(255, 154, 168, 0.05);
}
</style>
