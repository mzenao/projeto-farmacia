<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next'

import {
  createCategory,
  deleteCategory,
  listCategories,
  updateCategory,
  type Category,
  parseApiError,
} from '@/services/api'
import BaseModal from '@/components/ui/BaseModal.vue'

const categories = ref<Category[]>([])
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const search = ref('')
const modalOpen = ref(false)

const form = reactive({
  id: null as number | null,
  name: '',
  description: '',
})

const filteredCategories = computed(() => {
  const term = search.value.trim().toLowerCase()

  if (!term) {
    return categories.value
  }

  return categories.value.filter(
    (category) =>
      category.name.toLowerCase().includes(term) ||
      (category.description ?? '').toLowerCase().includes(term),
  )
})

async function loadCategories() {
  loading.value = true
  error.value = ''

  try {
    categories.value = await listCategories()
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    loading.value = false
  }
}

onMounted(loadCategories)

function resetForm() {
  form.id = null
  form.name = ''
  form.description = ''
}

function openCreateModal() {
  resetForm()
  modalOpen.value = true
}

function editCategory(category: Category) {
  form.id = category.id
  form.name = category.name
  form.description = category.description ?? ''
  modalOpen.value = true
}

async function submitForm() {
  saving.value = true
  error.value = ''

  try {
    const payload = {
      name: form.name.trim(),
      description: form.description.trim() || null,
    }

    if (form.id) {
      await updateCategory(form.id, payload)
    } else {
      await createCategory(payload)
    }

    await loadCategories()
    resetForm()
    modalOpen.value = false
  } catch (caughtError) {
    error.value = parseApiError(caughtError)
  } finally {
    saving.value = false
  }
}

async function removeCategory(category: Category) {
  if (!window.confirm(`Excluir a categoria ${category.name}?`)) {
    return
  }

  try {
    await deleteCategory(category.id)
    await loadCategories()

    if (form.id === category.id) {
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
          <p class="section-kicker">Categorias</p>
          <h2 class="section-title">{{ categories.length }} registros</h2>
        </div>
        <button class="app-button app-button-primary" type="button" @click="openCreateModal">
          <Plus :size="16" aria-hidden="true" />
          Categoria
        </button>
      </div>

      <label class="search-field">
        <Search :size="17" aria-hidden="true" />
        <input v-model="search" type="search" placeholder="Buscar categoria" />
      </label>

      <p v-if="loading" class="app-message">Carregando categorias...</p>

      <div v-else-if="filteredCategories.length" class="app-list">
        <div v-for="category in filteredCategories" :key="category.id" class="app-list-row">
          <div>
            <strong>{{ category.name }}</strong>
            <p class="muted-text">{{ category.description ?? 'Sem descrição' }}</p>
          </div>

          <div class="row-actions">
            <button class="icon-button" type="button" title="Editar categoria" @click="editCategory(category)">
              <Pencil :size="16" aria-hidden="true" />
            </button>
            <button class="icon-button danger" type="button" title="Excluir categoria" @click="removeCategory(category)">
              <Trash2 :size="16" aria-hidden="true" />
            </button>
          </div>
        </div>
      </div>

      <p v-else class="app-message">Nenhuma categoria encontrada.</p>
    </article>

    <BaseModal
      v-model="modalOpen"
      :title="form.id ? 'Editar categoria' : 'Nova categoria'"
      subtitle="Cadastro"
    >
      <form class="app-form" @submit.prevent="submitForm">
        <label class="app-field">
          <span class="app-label">Nome</span>
          <input v-model.trim="form.name" class="app-control" type="text" maxlength="100" required />
        </label>

        <label class="app-field">
          <span class="app-label">Descrição</span>
          <textarea v-model.trim="form.description" class="app-control" />
        </label>

        <button class="app-button app-button-primary" :disabled="saving" type="submit">
          {{ saving ? 'Salvando...' : 'Salvar categoria' }}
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

.search-field,
.row-actions {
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
