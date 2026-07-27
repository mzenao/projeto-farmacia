<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { Plus, ReceiptText, Search, Trash2 } from 'lucide-vue-next'

import {
  createSale,
  listProducts,
  listSales,
  type Product,
  type Sale,
  parseApiError,
} from '@/services/api'
import BaseModal from '@/components/ui/BaseModal.vue'

const sales = ref<Sale[]>([])
const products = ref<Product[]>([])
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const search = ref('')
const modalOpen = ref(false)

const form = reactive({
  customer_name: '',
  payment_method: '' as '' | 'cash' | 'card' | 'pix' | 'other',
  items: [
    {
      product_id: '',
      quantity: '1',
    },
  ],
})

const activeProducts = computed(() => products.value.filter((product) => product.is_active))
const filteredSales = computed(() => {
  const term = search.value.trim().toLowerCase()

  if (!term) {
    return sales.value
  }

  return sales.value.filter((sale) => {
    const customer = sale.customer_name ?? ''
    const items = sale.items?.map((item) => item.product?.name ?? '').join(' ') ?? ''

    return `${customer} ${items} ${sale.id}`.toLowerCase().includes(term)
  })
})
const saleTotal = computed(() =>
  form.items.reduce((total, item) => {
    const product = products.value.find((currentProduct) => currentProduct.id === Number(item.product_id))

    return total + (product ? Number(product.sale_price) * Number(item.quantity || 0) : 0)
  }, 0),
)

async function loadData() {
  loading.value = true
  error.value = ''

  try {
    const [productData, saleData] = await Promise.all([listProducts(), listSales()])

    products.value = productData
    sales.value = saleData
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    loading.value = false
  }
}

onMounted(loadData)

function resetForm() {
  form.customer_name = ''
  form.payment_method = ''
  form.items = [{ product_id: '', quantity: '1' }]
}

function openCreateModal() {
  resetForm()
  modalOpen.value = true
}

function addItem() {
  form.items.push({ product_id: '', quantity: '1' })
}

function removeItem(index: number) {
  if (form.items.length === 1) {
    return
  }

  form.items.splice(index, 1)
}

async function submitForm() {
  saving.value = true
  error.value = ''

  try {
    await createSale({
      customer_name: form.customer_name.trim() || null,
      payment_method: form.payment_method || null,
      items: form.items.map((item) => ({
        product_id: Number(item.product_id),
        quantity: Number(item.quantity),
      })),
    })

    await loadData()
    resetForm()
    modalOpen.value = false
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    saving.value = false
  }
}

function formatMoney(value: string | number) {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
  }).format(Number(value))
}

function formatDate(value: string) {
  return new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'short',
    timeStyle: 'short',
  }).format(new Date(value))
}

function paymentLabel(paymentMethod: Sale['payment_method']) {
  return (
    {
      cash: 'Dinheiro',
      card: 'Cartão',
      pix: 'Pix',
      other: 'Outro',
    }[paymentMethod ?? 'other'] ?? 'Outro'
  )
}
</script>

<template>
  <section class="sales-page">
    <article class="app-card sales-list-card">
      <div class="section-head list-head">
        <div>
          <p class="section-kicker">Vendas</p>
          <h2 class="section-title">{{ sales.length }} registros</h2>
        </div>

        <button class="app-button app-button-primary" type="button" @click="openCreateModal">
          <Plus :size="16" aria-hidden="true" />
          Venda
        </button>
      </div>

      <label class="search-field">
        <Search :size="17" aria-hidden="true" />
        <input v-model="search" type="search" placeholder="Buscar venda" />
      </label>

      <p v-if="loading" class="app-message">Carregando vendas...</p>

      <div v-else-if="filteredSales.length" class="sales-table">
        <div class="sale-row table-head">
          <span>Venda</span>
          <span>Itens</span>
          <span>Pagamento</span>
          <span>Total</span>
          <span>Data</span>
        </div>

        <div v-for="sale in filteredSales" :key="sale.id" class="sale-row">
          <div class="cell-main">
            <strong>#{{ sale.id }}</strong>
            <p>{{ sale.customer_name ?? 'Cliente não informado' }}</p>
          </div>
          <span>{{ sale.items?.length ?? 0 }} itens</span>
          <span>{{ paymentLabel(sale.payment_method) }}</span>
          <strong>{{ formatMoney(sale.total_amount) }}</strong>
          <time>{{ formatDate(sale.created_at) }}</time>
        </div>
      </div>

      <p v-else class="app-message">Nenhuma venda encontrada.</p>
    </article>

    <BaseModal v-model="modalOpen" title="Nova venda" subtitle="Registro">
      <form class="app-form" @submit.prevent="submitForm">
        <div class="form-grid">
          <label class="app-field">
            <span class="app-label">Cliente</span>
            <input
              v-model.trim="form.customer_name"
              class="app-control"
              type="text"
              maxlength="150"
              placeholder="Cliente"
            />
          </label>

          <label class="app-field">
            <span class="app-label">Pagamento</span>
            <select v-model="form.payment_method" class="app-control">
              <option value="">Não informado</option>
              <option value="cash">Dinheiro</option>
              <option value="card">Cartão</option>
              <option value="pix">Pix</option>
              <option value="other">Outro</option>
            </select>
          </label>
        </div>

        <div class="items-block">
          <div class="items-head">
            <span>Itens</span>
            <button class="add-item-button" type="button" @click="addItem" title="Adicionar item">
              <Plus :size="15" aria-hidden="true" />
              Item
            </button>
          </div>

          <div v-for="(item, index) in form.items" :key="index" class="item-row">
            <label class="app-field">
              <select v-model="item.product_id" class="app-control" required>
                <option value="" disabled>Selecione</option>
                <option v-for="product in activeProducts" :key="product.id" :value="String(product.id)">
                  {{ product.name }} · {{ product.stock_quantity }} un. · {{ formatMoney(product.sale_price) }}
                </option>
              </select>
            </label>

            <label class="app-field quantity-field">
              <input
                v-model="item.quantity"
                class="app-control"
                type="number"
                min="1"
                step="1"
                placeholder="Qtd."
                required
              />
            </label>

            <button
              class="icon-button danger"
              type="button"
              title="Remover item"
              :disabled="form.items.length === 1"
              @click="removeItem(index)"
            >
              <Trash2 :size="16" aria-hidden="true" />
            </button>
          </div>
        </div>

        <div class="sale-footer">
          <div>
            <span>Total</span>
            <strong>{{ formatMoney(saleTotal) }}</strong>
          </div>
          <button class="app-button app-button-primary" :disabled="saving || !activeProducts.length" type="submit">
            <ReceiptText :size="16" aria-hidden="true" />
            {{ saving ? 'Salvando...' : 'Finalizar venda' }}
          </button>
        </div>
      </form>

      <p v-if="error" class="app-message app-message-error modal-error">{{ error }}</p>
    </BaseModal>
  </section>
</template>

<style scoped>
.sales-page,
.sales-list-card {
  display: grid;
  gap: 16px;
}

.sales-list-card {
  padding: 18px;
}

.list-head,
.search-field,
.items-head,
.item-row,
.sale-footer {
  display: flex;
  align-items: center;
  gap: 10px;
}

.list-head,
.items-head,
.sale-footer {
  justify-content: space-between;
}

.search-field {
  min-height: 42px;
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

.sales-table {
  overflow-x: auto;
}

.sale-row {
  display: grid;
  grid-template-columns: minmax(170px, 1.2fr) 90px 120px 120px 150px;
  min-width: 760px;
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

.sale-row strong {
  color: #12253f;
}

.sale-row p,
.sale-row time {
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

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.items-block {
  display: grid;
  gap: 10px;
  padding: 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: #f8fafc;
}

.item-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 92px 38px;
  align-items: center;
  gap: 8px;
}

.item-row .app-field {
  min-width: 0;
}

.quantity-field {
  max-width: 92px;
}

.items-head span {
  color: #344054;
  font-size: 0.9rem;
  font-weight: 800;
}

.add-item-button {
  display: inline-flex;
  min-height: 32px;
  align-items: center;
  justify-content: center;
  gap: 5px;
  border: 1px solid #d5deeb;
  border-radius: 8px;
  background: #fff;
  color: #17355d;
  padding: 6px 9px;
  font: inherit;
  font-size: 0.84rem;
  font-weight: 800;
}

.icon-button {
  display: inline-grid;
  width: 38px;
  height: 38px;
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

.icon-button:disabled {
  opacity: 0.45;
}

.sale-footer {
  padding-top: 12px;
  border-top: 1px solid var(--border);
}

.sale-footer span {
  display: block;
  color: var(--muted-foreground);
  font-size: 0.86rem;
}

.sale-footer strong {
  display: block;
  margin-top: 4px;
  color: #12253f;
  font-size: 1.3rem;
}

.modal-error {
  margin-top: 14px;
}

@media (max-width: 720px) {
  .list-head,
  .items-head,
  .item-row,
  .sale-footer {
    align-items: flex-start;
    flex-direction: column;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .quantity-field,
  .app-button-primary,
  .add-item-button,
  .icon-button {
    width: 100%;
    max-width: none;
  }

  .item-row {
    display: flex;
  }
}
</style>
