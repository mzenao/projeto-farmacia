<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { ArrowDownLeft, ArrowUpRight, Plus } from 'lucide-vue-next'

import {
  createStockMovement,
  listProducts,
  listStockMovements,
  type Product,
  type StockMovement,
  parseApiError,
} from '@/services/api'
import BaseModal from '@/components/ui/BaseModal.vue'

const movements = ref<StockMovement[]>([])
const products = ref<Product[]>([])
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const modalOpen = ref(false)

const form = reactive({
  product_id: '',
  type: 'entry' as 'entry' | 'exit',
  quantity: '',
  reason: '',
})

const activeProducts = computed(() => products.value.filter((product) => product.is_active))
const selectedProduct = computed(() =>
  products.value.find((product) => product.id === Number(form.product_id)),
)
const projectedStock = computed(() => {
  if (!selectedProduct.value || !form.quantity) {
    return selectedProduct.value?.stock_quantity ?? null
  }

  const quantity = Number(form.quantity)
  return form.type === 'entry'
    ? selectedProduct.value.stock_quantity + quantity
    : selectedProduct.value.stock_quantity - quantity
})
const invalidExit = computed(
  () =>
    form.type === 'exit' &&
    selectedProduct.value !== undefined &&
    Number(form.quantity) > selectedProduct.value.stock_quantity,
)
const entryCount = computed(() =>
  movements.value.filter((movement) => movement.type === 'entry').length,
)
const exitCount = computed(() => movements.value.filter((movement) => movement.type === 'exit').length)

async function loadData() {
  loading.value = true
  error.value = ''

  try {
    const [productData, movementData] = await Promise.all([listProducts(), listStockMovements()])

    products.value = productData
    movements.value = movementData
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    loading.value = false
  }
}

onMounted(loadData)

function resetForm() {
  form.product_id = ''
  form.type = 'entry'
  form.quantity = ''
  form.reason = ''
}

function openCreateModal() {
  resetForm()
  modalOpen.value = true
}

async function submitForm() {
  saving.value = true
  error.value = ''

  try {
    await createStockMovement({
      product_id: Number(form.product_id),
      type: form.type,
      quantity: Number(form.quantity),
      reason: form.reason.trim() || null,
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

function formatDate(value: string) {
  return new Intl.DateTimeFormat('pt-BR', {
    dateStyle: 'short',
    timeStyle: 'short',
  }).format(new Date(value))
}
</script>

<template>
  <section class="movements-page">
    <article class="app-card movement-history-card">
      <div class="section-head history-head">
        <div>
          <p class="section-kicker">Histórico</p>
          <h2 class="section-title">Movimentações registradas</h2>
        </div>

        <div class="summary-pills">
          <span class="app-pill app-pill-success">{{ entryCount }} entradas</span>
          <span class="app-pill app-pill-danger">{{ exitCount }} saídas</span>
          <button class="app-button app-button-primary" type="button" @click="openCreateModal">
            <Plus :size="16" aria-hidden="true" />
            Movimentação
          </button>
        </div>
      </div>

      <p v-if="loading" class="app-message">Carregando movimentações...</p>

      <div v-else-if="movements.length" class="history-list">
        <div v-for="movement in movements" :key="movement.id" class="history-row">
          <div :class="['movement-icon', movement.type === 'entry' ? 'entry' : 'exit']">
            <ArrowUpRight v-if="movement.type === 'entry'" :size="18" aria-hidden="true" />
            <ArrowDownLeft v-else :size="18" aria-hidden="true" />
          </div>

          <div>
            <strong>{{ movement.product?.name ?? 'Produto removido' }}</strong>
            <p>{{ movement.reason ?? 'Sem motivo' }}</p>
          </div>

          <span :class="['app-pill', movement.type === 'entry' ? 'app-pill-success' : 'app-pill-danger']">
            {{ movement.type === 'entry' ? '+' : '-' }}{{ movement.quantity }} un.
          </span>

          <time>{{ formatDate(movement.created_at) }}</time>
        </div>
      </div>

      <p v-else class="app-message">Nenhuma movimentação registrada.</p>
    </article>

    <BaseModal v-model="modalOpen" title="Nova movimentação" subtitle="Estoque">
      <form class="app-form" @submit.prevent="submitForm">
        <label class="app-field">
          <span class="app-label">Produto</span>
          <select v-model="form.product_id" class="app-control" required>
            <option value="" disabled>Selecione</option>
            <option v-for="product in activeProducts" :key="product.id" :value="String(product.id)">
              {{ product.name }} · {{ product.stock_quantity }} un.
            </option>
          </select>
        </label>

        <div class="movement-type" role="group" aria-label="Tipo de movimentação">
          <button
            :class="['type-button', { active: form.type === 'entry' }]"
            type="button"
            @click="form.type = 'entry'"
          >
            <ArrowUpRight :size="17" aria-hidden="true" />
            Entrada
          </button>
          <button
            :class="['type-button', 'exit', { active: form.type === 'exit' }]"
            type="button"
            @click="form.type = 'exit'"
          >
            <ArrowDownLeft :size="17" aria-hidden="true" />
            Saída
          </button>
        </div>

        <label class="app-field">
          <span class="app-label">Quantidade</span>
          <input v-model="form.quantity" class="app-control" type="number" min="1" step="1" required />
        </label>

        <label class="app-field">
          <span class="app-label">Motivo</span>
          <textarea v-model.trim="form.reason" class="app-control" />
        </label>

        <div v-if="selectedProduct" class="stock-preview app-card-muted">
          <span>Estoque atual</span>
          <strong>{{ selectedProduct.stock_quantity }} un.</strong>
          <span>Após lançamento</span>
          <strong :class="{ danger: Number(projectedStock) < selectedProduct.minimum_stock }">
            {{ projectedStock }} un.
          </strong>
        </div>

        <p v-if="!activeProducts.length" class="app-message">Nenhum produto ativo.</p>
        <p v-if="invalidExit" class="app-message app-message-error">
          A saída informada é maior que o estoque disponível.
        </p>

        <button
          class="app-button app-button-primary"
          :disabled="saving || !activeProducts.length || invalidExit"
          type="submit"
        >
          {{ saving ? 'Salvando...' : 'Registrar movimentação' }}
        </button>
      </form>

      <p v-if="error" class="app-message app-message-error modal-error">{{ error }}</p>
    </BaseModal>
  </section>
</template>

<style scoped>
.movements-page {
  display: grid;
  gap: 16px;
}

.movement-history-card {
  display: grid;
  align-content: start;
  gap: 16px;
  padding: 18px;
}

.movement-type,
.summary-pills {
  display: flex;
  gap: 10px;
}

.modal-error {
  margin-top: 14px;
}

.type-button {
  display: inline-flex;
  min-height: 42px;
  flex: 1;
  align-items: center;
  justify-content: center;
  gap: 8px;
  border: 1px solid #d5deeb;
  border-radius: 8px;
  background: #fff;
  color: #344054;
  font: inherit;
  font-weight: 800;
}

.type-button.active {
  border-color: #b9e6c9;
  background: #eaf8ef;
  color: #1f6f43;
}

.type-button.exit.active {
  border-color: #f4c5c1;
  background: #fff1f0;
  color: #b42318;
}

.stock-preview {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 4px 14px;
  padding: 14px;
}

.stock-preview span {
  color: var(--muted-foreground);
  font-size: 0.86rem;
}

.stock-preview strong {
  color: #12253f;
}

.stock-preview .danger {
  color: #b42318;
}

.history-head {
  align-items: center;
}

.history-list {
  display: grid;
}

.history-row {
  display: grid;
  grid-template-columns: 42px minmax(220px, 1fr) 110px 140px;
  align-items: center;
  gap: 14px;
  padding: 14px 0;
  border-top: 1px solid var(--border);
}

.history-row:first-child {
  border-top: 0;
  padding-top: 0;
}

.history-row strong {
  color: #12253f;
}

.history-row p,
.history-row time {
  margin: 3px 0 0;
  color: var(--muted-foreground);
}

.history-row time {
  margin: 0;
  text-align: right;
  font-size: 0.88rem;
}

.movement-icon {
  display: grid;
  width: 38px;
  height: 38px;
  place-items: center;
  border-radius: 8px;
}

.movement-icon.entry {
  background: #eaf8ef;
  color: #1f6f43;
}

.movement-icon.exit {
  background: #fff1f0;
  color: #b42318;
}

@media (max-width: 760px) {
  .section-head,
  .history-head,
  .summary-pills {
    align-items: flex-start;
    flex-direction: column;
  }

  .history-row {
    grid-template-columns: 38px minmax(0, 1fr);
  }

  .history-row .app-pill,
  .history-row time {
    grid-column: 2;
    justify-self: start;
    text-align: left;
  }
}
</style>
