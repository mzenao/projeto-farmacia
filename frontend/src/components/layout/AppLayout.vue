<script setup lang="ts">
import AppSidebar from './AppSidebar.vue'

defineProps<{
  title: string
}>()
</script>

<template>
  <div class="app-shell">
    <AppSidebar />

    <div class="workspace">
      <header class="page-header">
        <div>
          <p class="eyebrow">Fármacia</p>
          <h1>{{ title }}</h1>
        </div>
      </header>

      <main class="page-content">
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped>
.app-shell {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 264px minmax(0, 1fr);
  background:
    linear-gradient(180deg, rgba(248, 250, 252, 0.92) 0%, rgba(255, 255, 255, 0.96) 45%, #f3f7fb 100%);
}

.workspace {
  min-width: 0;
  padding: 26px;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding-bottom: 20px;
}

.eyebrow {
  margin: 0 0 6px;
  color: #2a5b8f;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.page-header h1 {
  margin: 0;
  color: #12253f;
  font-size: clamp(1.5rem, 2vw, 2.1rem);
  letter-spacing: 0;
}

.page-content {
  display: grid;
  gap: 18px;
}

@media (max-width: 1100px) {
  .app-shell {
    grid-template-columns: 1fr;
  }

  .workspace {
    padding: 18px;
  }
}

@media (max-width: 720px) {
  .page-header {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
