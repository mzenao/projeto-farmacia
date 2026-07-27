<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next'

import {
  createProduct,
  deleteProduct,
  listCategories,
  listProducts,
  listSuppliers,
  updateProduct,
  type Category,
  type Product,
  type Supplier,
  parseApiError,
} from '@/services/api'
import BaseModal from '@/components/ui/BaseModal.vue'

const products = ref<Product[]>([])
const categories = ref<Category[]>([])
const suppliers = ref<Supplier[]>([])
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const search = ref('')
const modalOpen = ref(false)
const statusFilter = ref<'all' | 'active' | 'low' | 'inactive'>('all')

const form = reactive({
  id: null as number | null,
  category_id: '',
  supplier_id: '',
  name: '',
  barcode: '',
  description: '',
  cost_price: '',
  sale_price: '',
  stock_quantity: '',
  minimum_stock: '',
  expiration_date: '',
  requires_prescription: false,
  is_active: true,
})

const filteredProducts = computed(() => {
  const term = search.value.trim().toLowerCase()

  return products.value.filter((product) => {
    const matchesSearch =
      !term ||
      product.name.toLowerCase().includes(term) ||
      (product.barcode ?? '').toLowerCase().includes(term) ||
      (product.category?.name ?? '').toLowerCase().includes(term) ||
      (product.supplier?.name ?? '').toLowerCase().includes(term)

    if (!matchesSearch) {
      return false
    }

    if (statusFilter.value === 'active') {
      return product.is_active && product.stock_quantity > product.minimum_stock
    }

    if (statusFilter.value === 'low') {
      return product.is_active && product.stock_quantity <= product.minimum_stock
    }

    if (statusFilter.value === 'inactive') {
      return !product.is_active
    }

    return true
  })
})

const summary = computed(() => ({
  total: products.value.length,
  active: products.value.filter((product) => product.is_active).length,
  low: products.value.filter(
    (product) => product.is_active && product.stock_quantity <= product.minimum_stock,
  ).length,
}))

async function loadData() {
  loading.value = true
  error.value = ''

  try {
    const [categoryData, supplierData, productData] = await Promise.all([
      listCategories(),
      listSuppliers(),
      listProducts(),
    ])

    categories.value = categoryData
    suppliers.value = supplierData
    products.value = productData
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    loading.value = false
  }
}

onMounted(loadData)

function resetForm() {
  form.id = null
  form.category_id = ''
  form.supplier_id = ''
  form.name = ''
  form.barcode = ''
  form.description = ''
  form.cost_price = ''
  form.sale_price = ''
  form.stock_quantity = ''
  form.minimum_stock = ''
  form.expiration_date = ''
  form.requires_prescription = false
  form.is_active = true
}

function openCreateModal() {
  resetForm()
  modalOpen.value = true
}

function normalizeDateInput(value: string | null) {
  return value ? value.slice(0, 10) : ''
}

function editProduct(product: Product) {
  form.id = product.id
  form.category_id = String(product.category_id)
  form.supplier_id = product.supplier_id ? String(product.supplier_id) : ''
  form.name = product.name
  form.barcode = product.barcode ?? ''
  form.description = product.description ?? ''
  form.cost_price = product.cost_price
  form.sale_price = product.sale_price
  form.stock_quantity = String(product.stock_quantity)
  form.minimum_stock = String(product.minimum_stock)
  form.expiration_date = normalizeDateInput(product.expiration_date)
  form.requires_prescription = product.requires_prescription
  form.is_active = product.is_active
  modalOpen.value = true
}

async function submitForm() {
  saving.value = true
  error.value = ''

  try {
    const payload = {
      category_id: Number(form.category_id),
      supplier_id: form.supplier_id ? Number(form.supplier_id) : null,
      name: form.name.trim(),
      barcode: form.barcode.trim() || null,
      description: form.description.trim() || null,
      cost_price: Number(form.cost_price),
      sale_price: Number(form.sale_price),
      stock_quantity: Number(form.stock_quantity),
      minimum_stock: Number(form.minimum_stock),
      expiration_date: form.expiration_date || null,
      requires_prescription: form.requires_prescription,
      is_active: form.is_active,
    }

    if (form.id) {
      await updateProduct(form.id, payload)
    } else {
      await createProduct(payload)
    }

    await loadData()
    resetForm()
    modalOpen.value = false
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    saving.value = false
  }
}

async function removeProduct(product: Product) {
  if (!window.confirm(`Excluir o produto ${product.name}?`)) {
    return
  }

  try {
    await deleteProduct(product.id)
    await loadData()

    if (form.id === product.id) {
      resetForm()
    }
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  }
}

function formatMoney(value: string) {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
  }).format(Number(value))
}

function stockStatus(product: Product) {
  if (!product.is_active) {
    return { label: 'Inativo', className: 'app-pill-muted' }
  }

  if (product.stock_quantity <= product.minimum_stock) {
    return { label: 'Estoque baixo', className: 'app-pill-danger' }
  }

  return { label: 'Ativo', className: 'app-pill-success' }
}
</script>

<template>
  <section class="products-page">
    <article class="app-card products-list-card">
      <div class="section-head list-head">
        <div>
          <p class="section-kicker">Inventário</p>
          <h2 class="section-title">Produtos cadastrados</h2>
        </div>

        <div class="summary-pills">
          <span class="app-pill">{{ summary.total }} total</span>
          <span class="app-pill app-pill-success">{{ summary.active }} ativos</span>
          <span class="app-pill app-pill-danger">{{ summary.low }} baixos</span>
          <button class="app-button app-button-primary" type="button" @click="openCreateModal">
            <Plus :size="16" aria-hidden="true" />
            Produto
          </button>
        </div>
      </div>

      <div class="toolbar">
        <label class="search-field">
          <Search :size="17" aria-hidden="true" />
          <input v-model="search" type="search" placeholder="Buscar por nome, categoria, fornecedor ou código" />
        </label>

        <select v-model="statusFilter" class="app-control status-filter">
          <option value="all">Todos</option>
          <option value="active">Ativos</option>
          <option value="low">Estoque baixo</option>
          <option value="inactive">Inativos</option>
        </select>
      </div>

      <p v-if="loading" class="app-message">Carregando produtos...</p>

      <div v-else-if="filteredProducts.length" class="products-table">
        <div class="product-row table-head">
          <span>Produto</span>
          <span>Categoria</span>
          <span>Preço</span>
          <span>Estoque</span>
          <span>Status</span>
          <span></span>
        </div>

        <div v-for="product in filteredProducts" :key="product.id" class="product-row">
          <div class="cell-main">
            <strong>{{ product.name }}</strong>
            <p>{{ product.supplier?.name ?? 'Sem fornecedor' }}</p>
          </div>
          <span>{{ product.category?.name ?? 'Sem categoria' }}</span>
          <span>{{ formatMoney(product.sale_price) }}</span>
          <span>{{ product.stock_quantity }} / {{ product.minimum_stock }}</span>
          <span :class="['app-pill', stockStatus(product).className]">
            {{ stockStatus(product).label }}
          </span>
          <div class="row-actions cell-actions">
            <button class="icon-button" type="button" title="Editar produto" @click="editProduct(product)">
              <Pencil :size="16" aria-hidden="true" />
            </button>
            <button class="icon-button danger" type="button" title="Excluir produto" @click="removeProduct(product)">
              <Trash2 :size="16" aria-hidden="true" />
            </button>
          </div>
        </div>
      </div>

      <p v-else class="app-message">Nenhum produto encontrado.</p>
    </article>

    <BaseModal
      v-model="modalOpen"
      :title="form.id ? 'Editar produto' : 'Novo produto'"
      subtitle="Cadastro"
    >
      <form class="app-form" @submit.prevent="submitForm">
        <div class="form-grid">
          <label class="app-field span-2">
            <span class="app-label">Nome</span>
            <input v-model.trim="form.name" class="app-control" type="text" maxlength="150" required />
          </label>

          <label class="app-field">
            <span class="app-label">Categoria</span>
            <select v-model="form.category_id" class="app-control" required>
              <option value="" disabled>Selecione</option>
              <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                {{ category.name }}
              </option>
            </select>
          </label>

          <label class="app-field">
            <span class="app-label">Fornecedor</span>
            <select v-model="form.supplier_id" class="app-control">
              <option value="">Sem fornecedor</option>
              <option v-for="supplier in suppliers" :key="supplier.id" :value="String(supplier.id)">
                {{ supplier.name }}
              </option>
            </select>
          </label>

          <label class="app-field">
            <span class="app-label">Código de barras</span>
            <input v-model.trim="form.barcode" class="app-control" type="text" maxlength="100" />
          </label>

          <label class="app-field">
            <span class="app-label">Validade</span>
            <input v-model="form.expiration_date" class="app-control" type="date" />
          </label>

          <label class="app-field">
            <span class="app-label">Custo</span>
            <input v-model="form.cost_price" class="app-control" type="number" min="0" step="0.01" required />
          </label>

          <label class="app-field">
            <span class="app-label">Venda</span>
            <input v-model="form.sale_price" class="app-control" type="number" min="0" step="0.01" required />
          </label>

          <label class="app-field">
            <span class="app-label">Estoque atual</span>
            <input v-model="form.stock_quantity" class="app-control" type="number" min="0" step="1" required />
          </label>

          <label class="app-field">
            <span class="app-label">Estoque mínimo</span>
            <input v-model="form.minimum_stock" class="app-control" type="number" min="0" step="1" required />
          </label>

          <label class="app-field span-2">
            <span class="app-label">Descrição</span>
            <input v-model.trim="form.description" class="app-control" type="text" />
          </label>
        </div>

        <div class="form-footer">
          <div class="toggle-group">
            <label>
              <input v-model="form.requires_prescription" type="checkbox" />
              Exige prescrição
            </label>
            <label>
              <input v-model="form.is_active" type="checkbox" />
              Ativo
            </label>
          </div>

          <button class="app-button app-button-primary" :disabled="saving" type="submit">
            {{ saving ? 'Salvando...' : 'Salvar produto' }}
          </button>
        </div>
      </form>

      <p v-if="error" class="app-message app-message-error modal-error">{{ error }}</p>
    </BaseModal>
  </section>
</template>

<style scoped>
.products-page {
  display: grid;
  gap: 16px;
}

.products-list-card {
  display: grid;
  gap: 16px;
  padding: 18px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.span-2 {
  grid-column: span 2;
}

.form-footer,
.toolbar,
.summary-pills,
.row-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.modal-error {
  margin-top: 14px;
}

.form-footer {
  justify-content: space-between;
}

.toggle-group {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  color: #344054;
  font-weight: 600;
}

.toggle-group label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.list-head {
  align-items: center;
}

.toolbar {
  justify-content: space-between;
}

.search-field {
  display: flex;
  min-height: 42px;
  flex: 1;
  align-items: center;
  gap: 10px;
  border: 1px solid #d5deeb;
  border-radius: 8px;
  background: #fff;
  padding: 0 12px;
  color: #667085;
}

.search-field input {
  width: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--foreground);
  font: inherit;
}

.status-filter {
  max-width: 170px;
}

.products-table {
  overflow-x: auto;
}

.product-row {
  display: grid;
  grid-template-columns: minmax(220px, 1.5fr) minmax(150px, 1fr) 110px 100px 130px 86px;
  min-width: 920px;
  align-items: center;
  gap: 14px;
  padding: 14px 0;
  border-top: 1px solid var(--border);
}

.table-head {
  border-top: 0;
  padding-top: 0;
  color: #667085;
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.product-row strong {
  color: #12253f;
}

.product-row p {
  margin: 3px 0 0;
  color: var(--muted-foreground);
  font-size: 0.9rem;
}

.cell-main {
  min-width: 0;
}

.cell-main strong,
.cell-main p {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.cell-actions {
  justify-content: flex-end;
}

.icon-button {
  display: inline-grid;
  width: 36px;
  height: 36px;
  place-items: center;
  border: 0;
  border-radius: 8px;
  background: #edf3fb;
  color: #17355d;
}

.icon-button.danger {
  background: #fff1f0;
  color: #b42318;
}

@media (max-width: 980px) {
  .form-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 720px) {
  .section-head,
  .form-footer,
  .toolbar,
  .summary-pills {
    align-items: flex-start;
    flex-direction: column;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .span-2,
  .status-filter,
  .app-button-primary {
    width: 100%;
    grid-column: auto;
  }
}
</style>
