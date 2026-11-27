import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import LoginView from '@/views/LoginView.vue'
import RegisterView from '@/views/RegisterView.vue'
import DashboardView from '@/views/DashboardView.vue'
import TargetView from '@/views/TargetView.vue'
import HubungiAdminView from '@/views/HubungiAdminView.vue'
import DetailUserView from '@/views/DetailUserView.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { requiresAuth: false },
    },
    {
      path: '/register',
      name: 'register',
      component: RegisterView,
      meta: { requiresAuth: false },
    },
    {
      path: '/bantuan',
      name: 'bantuan',
      component: HubungiAdminView,
      meta: { requiresAuth: false },
    },
    {
      path: '/',
      name: 'dashboard',
      component: DashboardView,
      meta: { requiresAuth: true },
    },
    {
      path: '/target',
      name: 'target',
      component: TargetView,
      meta: { requiresAuth: true, role: 'klien' },
    },
    {
      path: '/admin/pengguna/:id',
      name: 'detail-pengguna',
      component: DetailUserView,
      meta: { requiresAuth: true, role: 'admin' },
    },
    {
      path: '/:pathMatch(.*)*',
      redirect: { name: 'dashboard' },
    },
  ],
})

/**
 * Guard sisi klien. Tujuannya kenyamanan navigasi, BUKAN keamanan:
 * endpoint PHP tetap menolak permintaan tanpa session yang sah.
 */
router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.fetchSession()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.role && auth.user?.role !== to.meta.role) {
    return { name: 'dashboard' }
  }

  if ((to.name === 'login' || to.name === 'register') && auth.isAuthenticated) {
    return { name: 'dashboard' }
  }

  return true
})

export default router
