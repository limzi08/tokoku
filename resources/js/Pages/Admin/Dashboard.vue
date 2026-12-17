<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { rupiah } from '@/utils/format'

const props = defineProps({ stats: Object, bestSellers: Array, lowStock: Array })

const cards = computed(() => [
  { label: 'Pendapatan bulan ini', value: rupiah(props.stats.revenue_month) },
  { label: 'Total pendapatan', value: rupiah(props.stats.revenue_total) },
  { label: 'Perlu diproses', value: props.stats.orders_to_process },
  { label: 'Menunggu pembayaran', value: props.stats.orders_pending },
])
</script>

<template>
  <Head title="Dashboard Admin" />
  <AuthenticatedLayout>
    <div class="mx-auto max-w-6xl space-y-6 p-6">
      <h1 class="text-xl font-bold">Dashboard Admin</h1>

      <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div v-for="c in cards" :key="c.label" class="rounded-lg border bg-white p-4">
          <p class="text-xs text-gray-500">{{ c.label }}</p>
          <p class="text-lg font-bold">{{ c.value }}</p>
        </div>
      </div>

      <div class="grid gap-6 md:grid-cols-2">
        <section class="rounded-lg border bg-white p-4">
          <h2 class="mb-2 font-semibold">Produk terlaris</h2>
          <p v-if="!bestSellers.length" class="text-sm text-gray-500">Belum ada penjualan.</p>
          <div v-for="b in bestSellers" :key="b.name" class="flex justify-between border-b py-2 text-sm">
            <span>{{ b.name }}</span>
            <span>{{ b.sold }} terjual · {{ rupiah(b.revenue) }}</span>
          </div>
        </section>

        <section class="rounded-lg border bg-white p-4">
          <h2 class="mb-2 font-semibold">Stok menipis (≤ 5)</h2>
          <p v-if="!lowStock.length" class="text-sm text-gray-500">Semua stok aman.</p>
          <div v-for="p in lowStock" :key="p.id" class="flex justify-between border-b py-2 text-sm">
            <span>{{ p.name }}</span>
            <span>
              <b :class="p.stock === 0 ? 'text-red-600' : 'text-amber-600'">{{ p.stock }}</b>
              <Link :href="route('admin.products.edit', p.id)" class="ml-3 text-indigo-600">Ubah</Link>
            </span>
          </div>
        </section>
      </div>
    </div>
  </AuthenticatedLayout>
</template>