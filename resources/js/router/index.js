import { createRouter, createWebHistory } from 'vue-router'
import AdminLayout from '../layouts/AdminLayout.vue'
import MemberLayout from '../layouts/MemberLayout.vue'
import Dashboard from '../views/admin/Dashboard.vue'
import BookManagement from '../views/admin/BookManagement.vue'
import AuthorManagement from '../views/admin/AuthorManagement.vue'
import CategoryManagement from '../views/admin/CategoryManagement.vue'
import BorrowingManagement from '../views/admin/BorrowingManagement.vue'
import ReturnManagement from '../views/admin/ReturnManagement.vue'
import PaymentManagement from '../views/admin/PaymentManagement.vue'
import UserManagement from '../views/admin/UserManagement.vue'
import ReportsAnalytics from '../views/admin/ReportsAnalytics.vue'
import LibrarySettings from '../views/admin/LibrarySettings.vue'
import BrowseBooks from '../views/member/BrowseBooks.vue'
import BookDetails from '../views/member/BookDetails.vue'
import PaymentMethodStep from '../views/member/payment/PaymentMethodStep.vue'
import PaymentDetailsStep from '../views/member/payment/PaymentDetailsStep.vue'
import PaymentConfirmationStep from '../views/member/payment/PaymentConfirmationStep.vue'
import MyBorrowings from '../views/member/MyBorrowings.vue'
import BorrowingHistory from '../views/member/BorrowingHistory.vue'
import PaymentHistory from '../views/member/PaymentHistory.vue'
import MyReviews from '../views/member/MyReviews.vue'
import Notifications from '../views/member/Notifications.vue'
import BorrowedBookDetails from '../views/member/BorrowedBookDetails.vue'
import MyProfile from '../views/member/MyProfile.vue'
import Settings from '../views/member/Settings.vue'
import MemberDashboard from '../views/member/Dashboard.vue'
import GenericPage from '../views/GenericPage.vue'
import AuthPage from '../views/auth/AuthPage.vue'
import { api } from '../services/api'

const adminPages = [
  ['authors','Author Management'],['categories','Category Management'],['borrowings','Borrowing Management'],['returns','Return Management'],['payments','Payment Management'],['users','User Management'],['reports','Reports & Analytics'],['settings','Library Settings']
]
const memberPages = [
  ['borrowings','My Borrowings'],['history','Borrowing History'],['reviews','My Reviews'],['notifications','Notifications'],['profile','My Profile'],['settings','Settings'],['payment-history','Payment History']
]
const routes = [
  { path: '/auth', component: AuthPage },
  { path: '/admin', component: AdminLayout, meta: { requiresAuth: true, role: 'admin' }, children: [
    { path: '', redirect: '/admin/dashboard' },
    { path: 'dashboard', component: Dashboard, meta: { title: 'Admin Dashboard' } },
    { path: 'books', component: BookManagement, meta: { title: 'Book Management' } },
    { path: 'authors', component: AuthorManagement, meta: { title: 'Author Management' } },
    { path: 'categories', component: CategoryManagement, meta: { title: 'Category Management' } },
    { path: 'borrowings', component: BorrowingManagement, meta: { title: 'Borrowing Management' } },
    { path: 'returns', component: ReturnManagement, meta: { title: 'Return Management' } },
    { path: 'payments', component: PaymentManagement, meta: { title: 'Payment Management' } },
    { path: 'users', component: UserManagement, meta: { title: 'User Management' } },
    { path: 'reports', component: ReportsAnalytics, meta: { title: 'Reports & Analytics' } },
    { path: 'settings', component: LibrarySettings, meta: { title: 'Library Settings' } }
  ]},
  { path: '/member', component: MemberLayout, meta: { requiresAuth: true, role: 'member' }, children: [
    { path: '', redirect: '/member/dashboard' },
    { path: 'dashboard', component: MemberDashboard, meta: { title: 'Dashboard', role: 'member' } },
    { path: 'browse', component: BrowseBooks, meta: { title: 'Browse Books' } },
    { path: 'books/:id', component: BookDetails, meta: { title: 'Book Details' } },
    { path: 'payment/:id', redirect: to => `/member/payment/${to.params.id}/method` },
     { path: 'payment/:id/method', component: PaymentMethodStep, meta: { title: 'Payment Submission' } },
     { path: 'payment/:id/details', component: PaymentDetailsStep, meta: { title: 'Payment Details' } },
     { path: 'payment/:id/confirmation', component: PaymentConfirmationStep, meta: { title: 'Payment Confirmation' } },
     { path: 'payment-legacy/:id', redirect: '/member/borrowings' },
    { path: 'borrowings', component: MyBorrowings, meta: { title: 'My Borrowings' } },
    { path: 'borrowings/:borrowing_id/book', component: BorrowedBookDetails, meta: { title: 'Borrowed Book Details' } },
    { path: 'history', component: BorrowingHistory, meta: { title: 'Borrowing History' } },
    { path: 'payment-history', component: PaymentHistory, meta: { title: 'Payment History' } },
    { path: 'reviews', component: MyReviews, meta: { title: 'My Reviews' } },
    { path: 'notifications', component: Notifications, meta: { title: 'Notifications' } },
    { path: 'profile', component: MyProfile, meta: { title: 'My Profile' } },
    { path: 'settings', component: Settings, meta: { title: 'Settings' } }
  ]},
  { path: '/', redirect: '/auth' },
  { path: '/:pathMatch(.*)*', redirect: '/auth' }
]
const router = createRouter({ history: createWebHistory(), routes })

router.beforeEach(async to => {
  const token = localStorage.getItem('dl-token')
  const protectedRoute = to.matched.find(record => record.meta.requiresAuth)
  if (!protectedRoute) {
    if (to.path === '/auth' && token) {
      try { const user = await api.me(); return user.role === 'admin' ? '/admin/dashboard' : '/member/browse' } catch { localStorage.removeItem('dl-token'); localStorage.removeItem('dl-user') }
    }
    return true
  }
  if (!token) return '/auth'
  try {
    const user = await api.me()
    localStorage.setItem('dl-user', JSON.stringify(user))
    if (protectedRoute.meta.role && user.role !== protectedRoute.meta.role) return user.role === 'admin' ? '/admin/dashboard' : '/member/browse'
    return true
  } catch {
    localStorage.removeItem('dl-token'); localStorage.removeItem('dl-user')
    return '/auth'
  }
})

export default router
