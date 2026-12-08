import { reactive } from 'vue'
import { getBooks, saveBooks } from '../services/api'
export const library = reactive({ books: [], selectedBook: null, ready: false, total: 0, last_page: 1, current_page: 1 })
function unwrap(result) { return Array.isArray(result?.data) ? result.data : result }
export async function loadBooks(params = {}) { const paged = await getBooks(params); library.books = paged.books; library.total = paged.total; library.last_page = paged.last_page; library.current_page = paged.current_page; library.ready = true }
export async function updateBooks() { await saveBooks(library.books) }
