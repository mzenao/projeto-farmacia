import { createRouter, createWebHistory } from 'vue-router'

import CategoriesView from '@/views/CategoriesView.vue'
import DashboardView from '@/views/DashboardView.vue'
import ProductsView from '@/views/ProductsView.vue'
import SalesView from '@/views/SalesView.vue'
import StockMovementsView from '@/views/StockMovementsView.vue'
import SuppliersView from '@/views/SuppliersView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'dashboard',
      component: DashboardView,
      meta: { title: 'Painel' },
    },
    {
      path: '/categories',
      name: 'categories',
      component: CategoriesView,
      meta: { title: 'Categorias' },
    },
    {
      path: '/products',
      name: 'products',
      component: ProductsView,
      meta: { title: 'Produtos' },
    },
    {
      path: '/suppliers',
      name: 'suppliers',
      component: SuppliersView,
      meta: { title: 'Fornecedores' },
    },
    {
      path: '/sales',
      name: 'sales',
      component: SalesView,
      meta: { title: 'Vendas' },
    },
    {
      path: '/stock-movements',
      name: 'stock-movements',
      component: StockMovementsView,
      meta: { title: 'Movimentações' },
    },
    {
      path: '/:pathMatch(.*)*',
      redirect: '/',
    },
  ],
})

export default router
