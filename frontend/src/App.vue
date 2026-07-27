<script setup lang="ts">
import { computed } from 'vue'
import { RouterView, useRoute } from 'vue-router'

import AppLayout from '@/components/layout/AppLayout.vue'

const route = useRoute()

const pageTitle = computed(() => String(route.meta.title ?? 'Painel'))
</script>

<template>
  <AppLayout :title="pageTitle">
    <RouterView />
  </AppLayout>
</template>
