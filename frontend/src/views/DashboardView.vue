<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  AlertTriangle,
  ArrowDownLeft,
  ArrowUpRight,
  Package,
  Plus,
  ReceiptText,
  Truck,
} from 'lucide-vue-next'

import {
  listCategories,
  listProducts,
  listSales,
  listStockMovements,
  listSuppliers,
  type Category,
  type Product,
  type Sale,
  type StockMovement,
  type Supplier,
  parseApiError,
} from '@/services/api'

const loading = ref(true)
const error = ref('')

const categories = ref<Category[]>([])
const suppliers = ref<Supplier[]>([])
const products = ref<Product[]>([])
const movements = ref<StockMovement[]>([])
const sales = ref<Sale[]>([])

const activeProducts = computed(() => products.value.filter((product) => product.is_active))
const inactiveProducts = computed(() => products.value.filter((product) => !product.is_active))
const lowStockProducts = computed(() =>
  activeProducts.value
    .filter((product) => product.stock_quantity <= product.minimum_stock)
    .sort((a, b) => a.stock_quantity - b.stock_quantity),
)
const prescriptionProducts = computed(() =>
  activeProducts.value.filter((product) => product.requires_prescription),
)
const recentMovements = computed(() => movements.value.slice(0, 6))
const topStockProducts = computed(() =>
  [...activeProducts.value].sort((a, b) => b.stock_quantity - a.stock_quantity).slice(0, 5),
)
const topStockQuantity = computed(() => Math.max(1, topStockProducts.value[0]?.stock_quantity ?? 1))
const expiringProducts = computed(() => {
  const today = new Date()
  const limit = new Date()
  limit.setDate(today.getDate() + 45)

  return activeProducts.value
    .filter((product) => {
      if (!product.expiration_date) {
        return false
      }

      const expiration = new Date(`${product.expiration_date}T00:00:00`)
      return expiration >= today && expiration <= limit
    })
    .sort((a, b) => String(a.expiration_date).localeCompare(String(b.expiration_date)))
    .slice(0, 5)
})

const dailySales = computed(() => {
  const today = new Date().toISOString().slice(0, 10)

  return sales.value
    .filter((sale) => sale.created_at.slice(0, 10) === today)
    .reduce((total, sale) => total + Number(sale.total_amount), 0)
})
const monthlySales = computed(() => {
  const month = new Date().toISOString().slice(0, 7)

  return sales.value
    .filter((sale) => sale.created_at.slice(0, 7) === month)
    .reduce((total, sale) => total + Number(sale.total_amount), 0)
})
const entryQuantity = computed(() =>
  movements.value
    .filter((movement) => movement.type === 'entry')
    .reduce((total, movement) => total + movement.quantity, 0),
)
const exitQuantity = computed(() =>
  movements.value
    .filter((movement) => movement.type === 'exit')
    .reduce((total, movement) => total + movement.quantity, 0),
)

const money = new Intl.NumberFormat('pt-BR', {
  style: 'currency',
  currency: 'BRL',
})

const numberFormat = new Intl.NumberFormat('pt-BR')

const metrics = computed(() => [
  {
    label: 'Produtos ativos',
    value: numberFormat.format(activeProducts.value.length),
    detail: `${inactiveProducts.value.length} inativos`,
    icon: Package,
  },
  {
    label: 'Vendas hoje',
    value: money.format(dailySales.value),
    detail: `${money.format(monthlySales.value)} este mês`,
    icon: ReceiptText,
    featured: true,
  },
  {
    label: 'Estoque mínimo',
    value: numberFormat.format(lowStockProducts.value.length),
    detail: 'Itens exigem reposição',
    icon: AlertTriangle,
    danger: lowStockProducts.value.length > 0,
  },
  {
    label: 'Fornecedores',
    value: numberFormat.format(suppliers.value.length),
    detail: `${categories.value.length} categorias`,
    icon: Truck,
  },
])

async function loadDashboard() {
  loading.value = true
  error.value = ''

  try {
    const [categoryData, supplierData, productData, movementData, saleData] = await Promise.all([
      listCategories(),
      listSuppliers(),
      listProducts(),
      listStockMovements(),
      listSales(),
    ])

    categories.value = categoryData
    suppliers.value = supplierData
    products.value = productData
    movements.value = movementData
    sales.value = saleData
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    loading.value = false
  }
}

onMounted(loadDashboard)

function formatCurrency(value: string | number) {
  return money.format(Number(value))
}

function formatDate(value: string | null) {
  if (!value) {
    return 'Sem data'
  }

  return new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'short',
    timeStyle: value.includes('T') ? 'short' : undefined,
  }).format(new Date(value.includes('T') ? value : `${value}T00:00:00`))
}
</script>

<template>
  <section class="dashboard-page">
    <div v-if="error" class="app-message app-message-error">{{ error }}</div>
    <div v-if="loading" class="app-message">Carregando dados...</div>

    <section class="metrics-grid">
      <article
        v-for="metric in metrics"
        :key="metric.label"
        :class="['metric app-card', { 'metric-danger': metric.danger, 'metric-featured': metric.featured }]"
      >
        <div class="metric-icon">
          <component :is="metric.icon" :size="19" aria-hidden="true" />
        </div>
        <p>{{ metric.label }}</p>
        <strong class="stat-value">{{ metric.value }}</strong>
        <span>{{ metric.detail }}</span>
      </article>
    </section>

    <section class="dashboard-grid">
      <article class="app-card panel">
        <div class="section-head">
          <div>
            <p class="section-kicker">Reposição</p>
            <h2 class="section-title">Produtos em estoque mínimo</h2>
          </div>
          <span class="app-pill app-pill-danger">{{ lowStockProducts.length }} itens</span>
        </div>

        <div v-if="lowStockProducts.length" class="app-list">
          <div v-for="product in lowStockProducts.slice(0, 2)" :key="product.id" class="app-list-row">
            <div>
              <strong>{{ product.name }}</strong>
              <p class="muted-text">{{ product.category?.name ?? 'Sem categoria' }}</p>
            </div>
            <span class="app-pill app-pill-danger">
              {{ product.stock_quantity }} / {{ product.minimum_stock }}
            </span>
          </div>
        </div>

        <p v-else class="app-message">Nenhum produto abaixo do estoque mínimo.</p>

        <RouterLink v-if="lowStockProducts.length > 2" class="show-more-link" to="/products">
          Exibir mais
        </RouterLink>
      </article>

      <article class="app-card panel">
        <div class="section-head">
          <div>
            <p class="section-kicker">Fluxo</p>
            <h2 class="section-title">Últimas movimentações</h2>
          </div>
          <div class="movement-summary">
            <span><ArrowUpRight :size="15" /> {{ entryQuantity }}</span>
            <span><ArrowDownLeft :size="15" /> {{ exitQuantity }}</span>
            <RouterLink class="card-action" to="/stock-movements" title="Nova movimentação">
              <ReceiptText :size="16" aria-hidden="true" />
              Movimentação
            </RouterLink>
          </div>
        </div>

        <div v-if="recentMovements.length" class="app-list">
          <div v-for="movement in recentMovements.slice(0, 2)" :key="movement.id" class="app-list-row">
            <div>
              <strong>{{ movement.product?.name ?? 'Produto removido' }}</strong>
              <p class="muted-text">{{ movement.reason ?? 'Sem observação' }} · {{ formatDate(movement.created_at) }}</p>
            </div>
            <span :class="['app-pill', movement.type === 'entry' ? 'app-pill-success' : 'app-pill-danger']">
              {{ movement.type === 'entry' ? '+' : '-' }}{{ movement.quantity }}
            </span>
          </div>
        </div>

        <p v-else class="app-message">Ainda não há movimentações cadastradas.</p>

        <RouterLink v-if="recentMovements.length > 2" class="show-more-link" to="/stock-movements">
          Exibir mais
        </RouterLink>
      </article>
    </section>

    <section class="dashboard-grid secondary-grid">
      <article class="app-card panel">
        <div class="section-head">
          <div>
            <p class="section-kicker">Inventário</p>
            <h2 class="section-title">Produtos com mais unidades</h2>
          </div>
          <RouterLink class="card-action primary" to="/products" title="Novo produto">
            <Plus :size="16" aria-hidden="true" />
            Produto
          </RouterLink>
        </div>

        <div v-if="topStockProducts.length" class="stock-bars">
          <div v-for="product in topStockProducts.slice(0, 2)" :key="product.id" class="stock-bar-row">
            <div>
              <strong>{{ product.name }}</strong>
              <span>{{ formatCurrency(product.sale_price) }}</span>
            </div>
            <div class="bar-track">
              <div
                class="bar-fill"
                :style="{ width: `${Math.max(8, (product.stock_quantity / topStockQuantity) * 100)}%` }"
              />
            </div>
            <span>{{ product.stock_quantity }} un.</span>
          </div>
        </div>

        <p v-else class="app-message">Ainda não há produtos ativos.</p>

        <RouterLink v-if="topStockProducts.length > 2" class="show-more-link" to="/products">
          Exibir mais
        </RouterLink>
      </article>

      <article class="app-card panel">
        <div class="section-head">
          <div>
            <p class="section-kicker">Atenção</p>
            <h2 class="section-title">Validade e prescrição</h2>
          </div>
        </div>

        <div class="attention-grid">
          <div class="app-card-muted attention-box">
            <span>Exigem prescrição</span>
            <strong>{{ prescriptionProducts.length }}</strong>
          </div>
          <div class="app-card-muted attention-box">
            <span>Vencem em 45 dias</span>
            <strong>{{ expiringProducts.length }}</strong>
          </div>
        </div>

        <div v-if="expiringProducts.length" class="app-list compact-list">
          <div v-for="product in expiringProducts.slice(0, 2)" :key="product.id" class="app-list-row">
            <div>
              <strong>{{ product.name }}</strong>
              <p class="muted-text">{{ product.category?.name ?? 'Sem categoria' }}</p>
            </div>
            <span class="app-pill">{{ formatDate(product.expiration_date) }}</span>
          </div>
        </div>

        <p v-else class="app-message">Nenhum vencimento próximo cadastrado.</p>

        <RouterLink v-if="expiringProducts.length > 2" class="show-more-link" to="/products">
          Exibir mais
        </RouterLink>
      </article>
    </section>
  </section>
</template>

<style scoped>
.dashboard-page {
  display: grid;
  gap: 16px;
}

.movement-summary {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.metrics-grid,
.dashboard-grid,
.attention-grid {
  display: grid;
  gap: 16px;
}

.metrics-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.dashboard-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.metric,
.panel {
  padding: 18px;
}

.metric {
  display: grid;
  gap: 7px;
}

.metric p,
.metric span,
.attention-box span,
.stock-bar-row span {
  margin: 0;
  color: var(--muted-foreground);
}

.metric-icon {
  display: grid;
  width: 38px;
  height: 38px;
  place-items: center;
  border-radius: 8px;
  background: #edf3fb;
  color: #17355d;
}

.metric-danger .metric-icon {
  background: #fff1f0;
  color: #b42318;
}

.metric-featured .stat-value {
  font-size: 1.95rem;
}

.metric-featured span {
  color: #17355d;
  font-weight: 800;
}

.panel {
  display: grid;
  align-content: start;
  gap: 16px;
}

.movement-summary span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: #475467;
  font-size: 0.86rem;
  font-weight: 700;
}

.card-action {
  display: inline-flex;
  min-height: 34px;
  align-items: center;
  justify-content: center;
  gap: 7px;
  border-radius: 8px;
  padding: 8px 10px;
  background: #edf3fb;
  color: #17355d;
  font-size: 0.84rem;
  font-weight: 800;
  text-decoration: none;
  white-space: nowrap;
}

.card-action.primary {
  background: #17355d;
  color: #fff;
}

.stock-bars {
  display: grid;
  gap: 14px;
}

.stock-bar-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(110px, 220px) 64px;
  align-items: center;
  gap: 12px;
}

.stock-bar-row strong {
  display: block;
  color: #12253f;
}

.bar-track {
  height: 8px;
  overflow: hidden;
  border-radius: 999px;
  background: #e7edf5;
}

.bar-fill {
  height: 100%;
  border-radius: inherit;
  background: #2a5b8f;
}

.attention-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.attention-box {
  padding: 16px;
}

.attention-box strong {
  display: block;
  margin-top: 6px;
  color: #12253f;
  font-size: 1.45rem;
}

.compact-list {
  margin-top: 2px;
}

.show-more-link {
  justify-self: start;
  color: #17355d;
  font-size: 0.88rem;
  font-weight: 800;
  text-decoration: none;
}

.show-more-link:hover {
  text-decoration: underline;
}

@media (max-width: 1180px) {
  .metrics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 860px) {
  .section-head,
  .app-list-row {
    align-items: flex-start;
    flex-direction: column;
  }

  .dashboard-grid,
  .attention-grid {
    grid-template-columns: 1fr;
  }

  .stock-bar-row {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 620px) {
  .metrics-grid {
    grid-template-columns: 1fr;
  }

  .card-action {
    width: 100%;
  }
}
</style>
