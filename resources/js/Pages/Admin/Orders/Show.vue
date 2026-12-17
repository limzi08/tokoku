<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { rupiah, statusLabel } from '@/utils/format'

const props = defineProps({ order: Object, nextStatuses: Array })

const form = useForm({
  status: props.nextStatuses[0] ?? '',
  tracking_number: props.order.tracking_number ?? '',
})

const submit = () =>
  form.patch(route('admin.orders.update', props.order.id), {
    preserveScroll: true,
    onSuccess: () => { form.status = props.nextStatuses[0] ?? '' },
  })
</script>

<template>
  <Head :title="order.order_code" />
  <AuthenticatedLayout>
    <div class="mx-auto max-w-4xl space-y-4 p-6">
      <Link :href="route('admin.orders.index')" class="text-sm text-indigo-600">&larr; Semua pesanan</Link>

      <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold">{{ order.order_code }}</h1>
        <span class="rounded bg-indigo-50 px-3 py-1 text-sm text-indigo-700">{{ statusLabel[order.status] }}</span>
      </div>

      <div class="grid gap-4 md:grid-cols-2">
        <div class="rounded border bg-white p-4 text-sm">
          <p class="font-semibold">Pelanggan</p>
          <p>{{ order.user.name }} ({{ order.user.email }})</p>
          <p class="mt-2 font-semibold">Alamat kirim</p>
          <p>{{ order.shipping_name }} · {{ order.shipping_phone }}</p>
          <p>{{ order.shipping_address }}</p>
        </div>

        <div class="rounded border bg-white p-4 text-sm">
          <p class="mb-2 font-semibold">Riwayat status</p>
          <p v-for="l in order.status_logs" :key="l.id" class="flex justify-between">
            <span>{{ statusLabel[l.status] }}</span>
            <span class="text-gray-500">{{ new Date(l.created_at).toLocaleString('id-ID') }}</span>
          </p>
        </div>
      </div>

      <div class="rounded border bg-white p-4">
        <div v-for="i in order.items" :key="i.id" class="flex justify-between border-b py-2 text-sm">
          <span>{{ i.product_name_snapshot }} × {{ i.quantity }}</span>
          <span>{{ rupiah(i.subtotal) }}</span>
        </div>
        <p class="mt-2 flex justify-between font-bold"><span>Total</span><span>{{ rupiah(order.total) }}</span></p>
      </div>

      <form v-if="nextStatuses.length" class="space-y-3 rounded border bg-white p-4" @submit.prevent="submit">
        <p class="font-semibold">Ubah status</p>
        <select v-model="form.status" class="w-full rounded border-gray-300 text-sm">
          <option v-for="s in nextStatuses" :key="s" :value="s">{{ statusLabel[s] }}</option>
        </select>
        <p class="text-sm text-red-600">{{ form.errors.status }}</p>

        <div v-if="form.status === 'shipped'">
          <input v-model="form.tracking_number" placeholder="Nomor resi" class="w-full rounded border-gray-300 text-sm" />
          <p class="text-sm text-red-600">{{ form.errors.tracking_number }}</p>
        </div>

        <button :disabled="form.processing" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white disabled:opacity-50">
          Simpan
        </button>
      </form>
      <p v-else class="text-sm text-gray-500">Tidak ada perubahan status yang tersedia untuk pesanan ini.</p>
    </div>
  </AuthenticatedLayout>
</template>