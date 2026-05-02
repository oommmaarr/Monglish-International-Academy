import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'

const routes = [
  // Auth
  { path: '/', redirect: '/login' },
  { path: '/login',    name: 'Login',    component: () => import('../pages/auth/LoginPage.vue'),    meta: { guest: true } },
  { path: '/register', name: 'Register', component: () => import('../pages/auth/RegisterPage.vue'), meta: { guest: true } },

  // Admin
  {
    path: '/admin',
    component: () => import('../layouts/AdminLayout.vue'),
    meta: { requiresAuth: true, role: 'admin' },
    children: [
      { path: '',          redirect: '/admin/dashboard' },
      { path: 'dashboard', name: 'AdminDashboard',  component: () => import('../pages/admin/AdminDashboard.vue') },
      { path: 'users',     name: 'UserManagement',  component: () => import('../pages/admin/UserManagement.vue') },
      { path: 'roles',     name: 'RoleManagement',  component: () => import('../pages/admin/RoleManagement.vue') },
      { path: 'workflows', name: 'WorkflowList',     component: () => import('../pages/admin/WorkflowList.vue') },
      { path: 'workflows/create', name: 'WorkflowCreate', component: () => import('../pages/admin/WorkflowBuilder.vue') },
      { path: 'workflows/:id',    name: 'WorkflowEdit',   component: () => import('../pages/admin/WorkflowBuilder.vue') },
      { path: 'jobs',      name: 'DeadLetterQueue',  component: () => import('../pages/admin/DeadLetterQueue.vue') },
      { path: 'reports',   name: 'Reports',          component: () => import('../pages/admin/ReportsDashboard.vue') },
    ]
  },

  // Employee
  {
    path: '/employee',
    component: () => import('../layouts/EmployeeLayout.vue'),
    meta: { requiresAuth: true, role: 'employee' },
    children: [
      { path: '',           redirect: '/employee/dashboard' },
      { path: 'dashboard',  name: 'EmployeeDashboard', component: () => import('../pages/employee/EmployeeDashboard.vue') },
      { path: 'requests',   name: 'MyRequests',        component: () => import('../pages/employee/MyRequests.vue') },
      { path: 'requests/new', name: 'NewRequest',      component: () => import('../pages/employee/NewRequest.vue') },
      { path: 'requests/:id', name: 'RequestDetail',   component: () => import('../pages/employee/RequestDetail.vue') },
    ]
  },

  // Approver
  {
    path: '/approver',
    component: () => import('../layouts/ApproverLayout.vue'),
    meta: { requiresAuth: true, role: 'approver' },
    children: [
      { path: '',          redirect: '/approver/dashboard' },
      { path: 'dashboard', name: 'ApproverDashboard', component: () => import('../pages/approver/ApproverDashboard.vue') },
      { path: 'pending',   name: 'PendingApprovals',  component: () => import('../pages/approver/PendingApprovals.vue') },
      { path: 'history',   name: 'ApprovalHistory',   component: () => import('../pages/approver/ApprovalHistory.vue') },
    ]
  },

  // 404
  { path: '/:pathMatch(.*)*', name: 'NotFound', component: () => import('../pages/NotFound.vue') },
]

const router = createRouter({
  history: createWebHashHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach((to, _from, next) => {
  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return next('/login')
  }
  if (to.meta.guest && auth.isAuthenticated) {
    return next(`/${auth.role}`)
  }
  // Role-based guard: admin can access everything
  if (to.meta.role && auth.isAuthenticated && auth.role !== to.meta.role && auth.role !== 'admin') {
    return next(`/${auth.role}`)
  }
  next()
})

export default router
