<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { rupiah, statusLabel } from '@/utils/format'

defineProps({ orders: Object })
</script>

<template>
  <Head title="Pesanan Saya" />
  <AuthenticatedLayout>
    <div class="mx-auto max-w-4xl p-6">
      <h1 class="mb-4 text-xl font-bold">Pesanan Saya</h1>
      <p v-if="!orders.data.length" class="text-gray-500">Belum ada pesanan.</p>

      <Link v-for="o in orders.data" :key="o.id" :href="route('orders.show', o.order_code)"
            class="mb-2 flex items-center justify-between rounded border p-4 hover:shadow">
        <div>
          <p class="font-semibold">{{ o.order_code }}</p>
          <p class="text-sm text-gray-500">{{ new Date(o.created_at).toLocaleString('id-ID') }}</p>
        </div>
        <div class="text-right">
          <p class="font-bold">{{ rupiah(o.total) }}</p>
          <p class="text-sm text-indigo-600">{{ statusLabel[o.status] }}</p>
        </div>
      </Link>
    </div>
  </AuthenticatedLayout>
</template>