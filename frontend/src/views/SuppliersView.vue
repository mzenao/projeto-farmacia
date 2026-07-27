<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { Mail, Pencil, Phone, Plus, Search, Trash2 } from 'lucide-vue-next'

import {
  createSupplier,
  deleteSupplier,
  listSuppliers,
  validateDocument,
  updateSupplier,
  type Supplier,
  type DocumentValidation,
  parseApiError,
} from '@/services/api'
import BaseModal from '@/components/ui/BaseModal.vue'

const suppliers = ref<Supplier[]>([])
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const search = ref('')
const modalOpen = ref(false)
const documentStatus = ref<DocumentValidation | null>(null)
const documentChecking = ref(false)

const form = reactive({
  id: null as number | null,
  name: '',
  document: '',
  email: '',
  phone: '',
})

const filteredSuppliers = computed(() => {
  const term = search.value.trim().toLowerCase()

  if (!term) {
    return suppliers.value
  }

  return suppliers.value.filter(
    (supplier) =>
      supplier.name.toLowerCase().includes(term) ||
      (supplier.document ?? '').toLowerCase().includes(term) ||
      (supplier.email ?? '').toLowerCase().includes(term) ||
      (supplier.phone ?? '').toLowerCase().includes(term),
  )
})

async function loadSuppliers() {
  loading.value = true
  error.value = ''

  try {
    suppliers.value = await listSuppliers()
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    loading.value = false
  }
}

onMounted(loadSuppliers)

function resetForm() {
  form.id = null
  form.name = ''
  form.document = ''
  form.email = ''
  form.phone = ''
  documentStatus.value = null
}

function openCreateModal() {
  resetForm()
  modalOpen.value = true
}

function editSupplier(supplier: Supplier) {
  form.id = supplier.id
  form.name = supplier.name
  form.document = supplier.document ?? ''
  form.email = supplier.email ?? ''
  form.phone = supplier.phone ?? ''
  documentStatus.value = null
  modalOpen.value = true
}

async function checkDocument() {
  const document = form.document.trim()

  documentStatus.value = null

  if (!document) {
    return
  }

  documentChecking.value = true

  try {
    documentStatus.value = await validateDocument(document)
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    documentChecking.value = false
  }
}

async function submitForm() {
  saving.value = true
  error.value = ''

  try {
    if (form.document.trim()) {
      await checkDocument()

      if (documentStatus.value && !documentStatus.value.valid) {
        error.value = 'Informe um CPF ou CNPJ válido.'
        return
      }
    }

    const payload = {
      name: form.name.trim(),
      document: form.document.trim() || null,
      email: form.email.trim() || null,
      phone: form.phone.trim() || null,
    }

    if (form.id) {
      await updateSupplier(form.id, payload)
    } else {
      await createSupplier(payload)
    }

    await loadSuppliers()
    resetForm()
    modalOpen.value = false
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    saving.value = false
  }
}

async function removeSupplier(supplier: Supplier) {
  if (!window.confirm(`Excluir o fornecedor ${supplier.name}?`)) {
    return
  }

  try {
    await deleteSupplier(supplier.id)
    await loadSuppliers()

    if (form.id === supplier.id) {
      resetForm()
    }
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  }
}
</script>

<template>
  <section class="registry-page">
    <article class="app-card list-card">
      <div class="section-head">
        <div>
          <p class="section-kicker">Fornecedores</p>
          <h2 class="section-title">{{ suppliers.length }} registros</h2>
        </div>
        <button class="app-button app-button-primary" type="button" @click="openCreateModal">
          <Plus :size="16" aria-hidden="true" />
          Fornecedor
        </button>
      </div>

      <label class="search-field">
        <Search :size="17" aria-hidden="true" />
        <input v-model="search" type="search" placeholder="Buscar fornecedor" />
      </label>

      <p v-if="loading" class="app-message">Carregando fornecedores...</p>

      <div v-else-if="filteredSuppliers.length" class="app-list">
        <div v-for="supplier in filteredSuppliers" :key="supplier.id" class="app-list-row">
          <div>
            <strong>{{ supplier.name }}</strong>
            <p class="muted-text">{{ supplier.document ?? 'Sem documento' }}</p>
            <div class="contact-line">
              <span><Mail :size="14" aria-hidden="true" /> {{ supplier.email ?? 'Sem e-mail' }}</span>
              <span><Phone :size="14" aria-hidden="true" /> {{ supplier.phone ?? 'Sem telefone' }}</span>
            </div>
          </div>

          <div class="row-actions">
            <button class="icon-button" type="button" title="Editar fornecedor" @click="editSupplier(supplier)">
              <Pencil :size="16" aria-hidden="true" />
            </button>
            <button class="icon-button danger" type="button" title="Excluir fornecedor" @click="removeSupplier(supplier)">
              <Trash2 :size="16" aria-hidden="true" />
            </button>
          </div>
        </div>
      </div>

      <p v-else class="app-message">Nenhum fornecedor encontrado.</p>
    </article>

    <BaseModal
      v-model="modalOpen"
      :title="form.id ? 'Editar fornecedor' : 'Novo fornecedor'"
      subtitle="Cadastro"
    >
      <form class="app-form" @submit.prevent="submitForm">
        <label class="app-field">
          <span class="app-label">Nome</span>
          <input v-model.trim="form.name" class="app-control" type="text" maxlength="150" required />
        </label>

        <label class="app-field">
          <span class="app-label">Documento</span>
          <input
            v-model.trim="form.document"
            class="app-control"
            type="text"
            maxlength="30"
            @blur="checkDocument"
          />
          <span
            v-if="documentStatus || documentChecking"
            :class="['document-status', documentStatus?.valid ? 'valid' : 'invalid']"
          >
            {{
              documentChecking
                ? 'Validando...'
                : documentStatus?.valid
                  ? `${documentStatus.type?.toUpperCase()} válido`
                  : 'Documento inválido'
            }}
          </span>
        </label>

        <label class="app-field">
          <span class="app-label">E-mail</span>
          <input v-model.trim="form.email" class="app-control" type="email" maxlength="150" />
        </label>

        <label class="app-field">
          <span class="app-label">Telefone</span>
          <input v-model.trim="form.phone" class="app-control" type="text" maxlength="30" />
        </label>

        <button class="app-button app-button-primary" :disabled="saving || documentChecking" type="submit">
          {{ saving ? 'Salvando...' : 'Salvar fornecedor' }}
        </button>
      </form>

      <p v-if="error" class="app-message app-message-error modal-error">{{ error }}</p>
    </BaseModal>
  </section>
</template>

<style scoped>
.registry-page {
  display: grid;
  gap: 16px;
}

.list-card {
  display: grid;
  align-content: start;
  gap: 16px;
  padding: 18px;
}

.modal-error {
  margin-top: 14px;
}

.document-status {
  font-size: 0.84rem;
  font-weight: 700;
}

.document-status.valid {
  color: #1f6f43;
}

.document-status.invalid {
  color: #b42318;
}

.search-field,
.row-actions,
.contact-line,
.contact-line span {
  display: flex;
  align-items: center;
  gap: 10px;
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

.contact-line {
  flex-wrap: wrap;
  margin-top: 8px;
  color: var(--muted-foreground);
  font-size: 0.88rem;
}

.contact-line span {
  gap: 5px;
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

@media (max-width: 640px) {
  .section-head,
  .app-list-row {
    align-items: flex-start;
    flex-direction: column;
  }

  .row-actions,
  .app-button-primary {
    width: 100%;
  }

  .icon-button {
    flex: 1;
  }
}
</style>
