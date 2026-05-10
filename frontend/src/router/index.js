import { createRouter, createWebHistory } from 'vue-router'

const routes = [
  {
    path: '/',
    component: () => import('@/components/layout/AppLayout.vue'),
    children: [
      {
        path: '',
        name: 'home',
        redirect: { name: 'rates' },
      },
      {
        path: 'banks',
        name: 'banks',
        component: () => import('@/pages/BanksPage.vue'),
        meta: { title: 'Банки' },
      },
      {
        path: 'banks/:slug',
        name: 'bank-detail',
        component: () => import('@/pages/BankDetailPage.vue'),
        meta: { title: 'Банк' },
      },
      {
        path: 'rates',
        name: 'rates',
        component: () => import('@/pages/RatesPage.vue'),
        meta: { title: 'Курси валют' },
      },
      {
        path: 'statistics',
        name: 'statistics',
        component: () => import('@/pages/StatisticsPage.vue'),
        meta: { title: 'Статистика' },
      },
      {
        path: 'branches',
        name: 'branches',
        component: () => import('@/pages/BranchesPage.vue'),
        meta: { title: 'Відділення' },
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/pages/NotFoundPage.vue'),
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.afterEach((to) => {
  document.title = to.meta.title
    ? `${to.meta.title} — УкрКурс`
    : 'УкрКурс — Курси валют банків України'
})

export default router
