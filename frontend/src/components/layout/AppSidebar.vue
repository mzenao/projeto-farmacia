<script setup lang="ts">
import { Boxes, ChartNoAxesColumnIncreasing, FolderTree, Package, Pill, ReceiptText, Truck } from 'lucide-vue-next'
import { RouterLink } from 'vue-router'

const navigation = [
  { label: 'Painel', to: '/', icon: ChartNoAxesColumnIncreasing },
  { label: 'Produtos', to: '/products', icon: Package },
  { label: 'Vendas', to: '/sales', icon: ReceiptText },
  { label: 'Movimentações', to: '/stock-movements', icon: Boxes },
  { label: 'Categorias', to: '/categories', icon: FolderTree },
  { label: 'Fornecedores', to: '/suppliers', icon: Truck },
]
</script>

<template>
  <aside class="sidebar">
    <div>
      <div class="brand">
        <div class="brand-mark">
          <Pill :size="22" aria-hidden="true" />
        </div>
        <div>
          <h1>Fármacia</h1>
          <p>Estoque e cadastros</p>
        </div>
      </div>

      <nav class="nav-block">
        <RouterLink
          v-for="item in navigation"
          :key="item.to"
          :to="item.to"
          class="nav-item"
        >
          <component :is="item.icon" :size="18" aria-hidden="true" />
          {{ item.label }}
        </RouterLink>
      </nav>
    </div>

    <div class="sidebar-footer">
      <div>
        <strong>Fármacia</strong>
        <p>Controle interno</p>
      </div>
    </div>
  </aside>
</template>

<style scoped>
.sidebar {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 24px;
  padding: 22px 16px;
  border-right: 1px solid var(--border);
  background: rgba(255, 255, 255, 0.96);
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 24px;
  padding: 0 6px;
}

.brand-mark {
  display: grid;
  place-items: center;
  border-radius: 8px;
  background: #17355d;
  color: #fff;
  font-weight: 700;
}

.brand-mark {
  width: 44px;
  height: 44px;
}

.brand h1 {
  margin: 0;
  font-size: 1rem;
  color: #12253f;
}

.brand p,
.sidebar-footer p {
  margin: 0;
  color: var(--muted-foreground);
  font-size: 0.875rem;
}

.nav-block {
  display: grid;
  gap: 4px;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 42px;
  padding: 10px 12px;
  border-radius: 8px;
  color: #1c2d45;
  font-weight: 600;
  text-decoration: none;
  transition: background-color 0.2s ease, color 0.2s ease;
}

.nav-item:hover,
.nav-item.router-link-exact-active {
  background: #eaf1fb;
  color: #17355d;
}

.sidebar-footer {
  padding: 16px 6px 0;
  border-top: 1px solid var(--border);
}

.sidebar-footer strong {
  color: #12253f;
  font-size: 0.9rem;
}

@media (max-width: 1100px) {
  .sidebar {
    position: sticky;
    top: 0;
    z-index: 20;
    border-right: 0;
    border-bottom: 1px solid var(--border);
  }

  .sidebar,
  .nav-block {
    display: flex;
  }

  .sidebar {
    flex-direction: column;
  }

  .nav-block {
    overflow-x: auto;
    padding-bottom: 2px;
  }

  .nav-item {
    flex: 0 0 auto;
  }

  .sidebar-footer {
    display: none;
  }
}
</style>
