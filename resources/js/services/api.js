const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api').replace(/\/$/, '')

export { API_BASE_URL }

function authHeaders(extra = {}) {
  const token = localStorage.getItem('dl-token')
  return { Accept: 'application/json', ...extra, ...(token ? { Authorization: `Bearer ${token}` } : {}) }
}

async function request(path, options = {}) {
  const isForm = options.body instanceof FormData
  const headers = authHeaders({ ...(isForm ? {} : { 'Content-Type': 'application/json' }), ...(options.headers || {}) })
  let response
  try {
    response = await fetch(`${API_BASE_URL}${path}`, { ...options, headers })
  } catch (networkError) {
    throw new Error('Cannot connect to the API server. Make sure the Laravel server is running on ' + API_BASE_URL.replace(/\/api$/, '') + '.')
  }
  const contentType = response.headers.get('content-type') || ''
  const payload = contentType.includes('application/json') ? await response.json() : await response.text()
  if (!response.ok) {
    const validation = payload?.errors ? Object.values(payload.errors).flat().join(' ') : ''
    throw new Error(validation || payload?.message || `Request failed (${response.status})`)
  }
  return payload
}

const json = (method, body) => ({ method, body: JSON.stringify(body) })
const query = params => { const q = new URLSearchParams(); Object.entries(params || {}).forEach(([k, v]) => { if (v !== undefined && v !== null && v !== '') q.set(k, v) }); const s = q.toString(); return s ? `?${s}` : '' }
const unwrap = result => Array.isArray(result?.data) ? result.data : result

export const api = {
  request,
  register: data => request('/register', json('POST', data)),
  login: async data => { const result = await request('/login', json('POST', data)); localStorage.setItem('dl-token', result.token); localStorage.setItem('dl-user', JSON.stringify(result.user)); return result },
  logout: async () => { try { await request('/logout', { method: 'POST' }) } finally { localStorage.removeItem('dl-token'); localStorage.removeItem('dl-user') } },
  me: () => request('/me'),
  books: params => request(`/books${query(params)}`),
  book: id => request(`/books/${id}`),
  bookContent: async id => {
    const token = localStorage.getItem('dl-token')
    const response = await fetch(`${API_BASE_URL}/my/books/${id}/content`, { headers: { Authorization: `Bearer ${token}` } })
    if (!response.ok) {
      const text = await response.text()
      throw new Error(text || `Request failed (${response.status})`)
    }
    return response.blob()
  },
  openPdf: async (id) => {
    const token = localStorage.getItem('dl-token')
    const response = await fetch(`${API_BASE_URL}/my/books/${id}/content/signed`, { headers: { Authorization: `Bearer ${token}` } })
    if (!response.ok) {
      const text = await response.text()
      throw new Error(text || `Request failed (${response.status})`)
    }
    const { url } = await response.json()
    window.open(url, '_blank', 'noopener,noreferrer')
  },
  authors: () => request('/authors'),
  categories: () => request('/categories'),
  createBorrowing: book_id => request('/borrowings', json('POST', { book_id })), cancelBorrowing: id => request(`/borrowings/${id}/cancel`, { method: 'DELETE' }),
  myBorrowings: () => request('/my/borrowings'),
  myBorrowing: id => request(`/my/borrowings/${id}`),
  paymentInfo: () => request('/payment-info'),
  borrowingHistory: () => request('/my/borrowings/history'),
  submitPayment: (id, formData) => request(`/borrowings/${id}/payment`, { method: 'POST', body: formData }),
  myPayments: () => request('/my/payments'),
  downloadReceipt: (id) => request(`/my/payments/${id}/receipt`),
  requestReturn: (id, condition_notes = '') => request(`/borrowings/${id}/return-request`, json('POST', { condition_notes })),
  myReviews: () => request('/my/reviews'),
  saveReview: data => request('/reviews', json('POST', data)),
  myNotifications: () => request('/my/notifications'),
  readNotification: id => request(`/notifications/${id}/read`, { method: 'PATCH' }),
  updateProfile: data => request('/me/profile', json('PATCH', data)),
  updatePassword: data => request('/me/password', json('PATCH', data)),
  settings: () => request('/me/settings'),
  updateSettings: data => request('/me/settings', json('PUT', data)),
  admin: {
    books: params => request(`/admin/books${query(params)}`),
    createBook: data => request('/admin/books', { method: 'POST', body: data }),
    updateBook: (id, data) => { if (data instanceof FormData) { data.append('_method', 'PUT'); return request(`/admin/books/${id}`, { method: 'POST', body: data }) } return request(`/admin/books/${id}`, { method: 'PUT', body: data }) },
    deleteBook: id => request(`/admin/books/${id}`, { method: 'DELETE' }),
    uploadContent: (id, formData) => request(`/admin/books/${id}/content`, { method: 'POST', body: formData }),
    authors: params => request(`/admin/authors${query(params)}`),
    createAuthor: data => request('/admin/authors', json('POST', data)),
    updateAuthor: (id, data) => request(`/admin/authors/${id}`, json('PUT', data)),
    deactivateAuthor: id => request(`/admin/authors/${id}`, { method: 'DELETE' }),
    categories: params => request(`/admin/categories${query(params)}`),
    createCategory: data => request('/admin/categories', json('POST', data)),
    updateCategory: (id, data) => request(`/admin/categories/${id}`, json('PUT', data)),
    deactivateCategory: id => request(`/admin/categories/${id}`, { method: 'DELETE' }),
    users: params => request(`/admin/users${query(params)}`),
    updateUser: (id, data) => request(`/admin/users/${id}`, json('PATCH', data)),
    borrowings: params => request(`/admin/borrowings${query(params)}`),
    rejectBorrowing: (id, reason) => request(`/admin/borrowings/${id}/reject`, json('POST', { reason })),
    approveBorrowing: (id, period = null) => request(`/admin/borrowings/${id}/approve`, json('POST', period ? { borrow_period_days: period } : {})),
    payments: params => request(`/admin/payments${query(params)}`),
    verifyPayment: id => request(`/admin/payments/${id}/verify`, json('POST', {})),
    rejectPayment: (id, reason) => request(`/admin/payments/${id}/reject`, json('POST', { reason })),
    downloadReceipt: id => request(`/admin/payments/${id}/receipt`),
    returns: params => request(`/admin/returns${query(params)}`),
    processReturn: (id, data) => request(`/admin/returns/${id}/process`, json('POST', data)),
    settings: () => request('/admin/settings'),
    updateSettings: data => request('/admin/settings', json('PUT', data)),
    reports: () => request('/admin/reports/summary')
  }
}

// Compatibility helpers used by the existing starter components.
export async function getBooks(params = {}) {
  const result = await api.books(params)
  const rows = unwrap(result)
  return {
    books: rows.map(book => ({ id: book.book_id, title: book.title, author: (book.authors || []).map(a => a.author_name).join(', '), category: book.category?.category_name || '', isbn: book.isbn || '', year: book.published_year || '', totalCopies: book.total_copies, availableCopies: book.available_copies, borrowingFee: Number(book.borrowing_fee || 0), rating: book.average_rating || null, coverImage: book.cover_image || null, raw: book })),
    total: result.total ?? rows.length,
    last_page: result.last_page ?? 1,
    current_page: result.current_page ?? 1
  }
}
export async function saveBooks(books) { return books }
export async function submitPayment(payload) { return api.submitPayment(payload.borrowingId, payload.formData) }
