<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { rupiah, statusLabel } from '@/utils/format'

const props = defineProps({ orders: Object, filters: Object })
const status = ref(props.filters.status ?? '')

const apply = () =>
  router.get(route('admin.orders.index'), { status: status.value || undefined },
    { preserveState: true, replace: true })
</script>

<template>
  <Head title="Pesanan Masuk" />
  <AuthenticatedLayout>
    <div class="mx-auto max-w-6xl p-6">
      <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-bold">Pesanan Masuk</h1>
        <select v-model="status" class="rounded border-gray-300 text-sm" @change="apply">
          <option value="">Semua status</option>
          <option v-for="(label, key) in statusLabel" :key="key" :value="key">{{ label }}</option>
        </select>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b font-semibold">
            <tr><th class="py-2">Kode</th><th>Pelanggan</th><th>Total</th><th>Status</th><th>Tanggal</th></tr>
          </thead>
          <tbody>
            <tr v-for="o in orders.data" :key="o.id" class="border-b">
              <td class="py-2">
                <Link :href="route('admin.orders.show', o.id)" class="text-indigo-600">{{ o.order_code }}</Link>
              </td>
              <td>{{ o.user.name }}</td>
              <td>{{ rupiah(o.total) }}</td>
              <td>{{ statusLabel[o.status] }}</td>
              <td>{{ new Date(o.created_at).toLocaleDateString('id-ID') }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <nav class="mt-4 flex flex-wrap gap-1">
        <Link v-for="l in orders.links" :key="l.label" :href="l.url ?? ''" v-html="l.label"
              :class="['rounded border px-3 py-1 text-sm',
                       l.active ? 'bg-indigo-600 text-white' : '',
                       !l.url ? 'pointer-events-none opacity-40' : '']" />
      </nav>
    </div>
  </AuthenticatedLayout>
</template>