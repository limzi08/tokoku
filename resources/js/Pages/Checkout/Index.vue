<script setup>
import { watch } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { rupiah } from '@/utils/format'

const props = defineProps({
  items: Array, addresses: Array,
  subtotal: Number, shippingCost: Number, total: Number,
})

const order = useForm({
  address_id: (props.addresses.find((a) => a.is_default) ?? props.addresses[0])?.id ?? '',
})

const address = useForm({
  recipient_name: '', phone: '', address: '', city: '', postal_code: '',
})

// Setelah alamat baru disimpan, otomatis pilih alamat itu bila belum ada yang terpilih
watch(() => props.addresses, (list) => {
  if (!order.address_id && list.length) order.address_id = list[0].id
})

const saveAddress = () =>
  address.post(route('addresses.store'), {
    preserveScroll: true,
    onSuccess: () => address.reset(),
  })

const placeOrder = () => order.post(route('checkout.store'))
</script>

<template>
  <Head title="Checkout" />
  <AuthenticatedLayout>
    <div class="mx-auto grid max-w-5xl gap-8 p-6 md:grid-cols-2">
      <div>
        <h2 class="mb-2 font-bold">1. Pilih alamat</h2>
        <label v-for="a in addresses" :key="a.id"
               class="mb-2 flex gap-2 rounded border p-3 text-sm">
          <input v-model="order.address_id" type="radio" :value="a.id" />
          <span>
            <b>{{ a.recipient_name }}</b> ({{ a.phone }})<br />
            {{ a.address }}, {{ a.city }} {{ a.postal_code }}
          </span>
        </label>
        <p class="text-sm text-red-600">{{ order.errors.address_id }}</p>

        <h3 class="mb-2 mt-6 font-semibold">+ Tambah alamat baru</h3>
        <form class="space-y-2" @submit.prevent="saveAddress">
          <input v-model="address.recipient_name" placeholder="Nama penerima" class="w-full rounded border-gray-300" />
          <input v-model="address.phone" placeholder="No. HP" class="w-full rounded border-gray-300" />
          <textarea v-model="address.address" placeholder="Alamat lengkap" class="w-full rounded border-gray-300" />
          <div class="grid grid-cols-2 gap-2">
            <input v-model="address.city" placeholder="Kota" class="rounded border-gray-300" />
            <input v-model="address.postal_code" placeholder="Kode pos" class="rounded border-gray-300" />
          </div>
          <p v-for="(msg, key) in address.errors" :key="key" class="text-sm text-red-600">{{ msg }}</p>
          <button :disabled="address.processing" class="rounded border px-4 py-2 text-sm">Simpan alamat</button>
        </form>
      </div>

      <div>
        <h2 class="mb-2 font-bold">2. Ringkasan pesanan</h2>
        <div v-for="i in items" :key="i.id" class="flex justify-between border-b py-2 text-sm">
          <span>{{ i.product.name }} × {{ i.quantity }}</span>
          <span>{{ rupiah(i.quantity * i.product.price) }}</span>
        </div>
        <div class="mt-3 space-y-1 text-sm">
          <p class="flex justify-between"><span>Subtotal</span><span>{{ rupiah(subtotal) }}</span></p>
          <p class="flex justify-between"><span>Ongkir</span><span>{{ rupiah(shippingCost) }}</span></p>
          <p class="flex justify-between text-lg font-bold"><span>Total</span><span>{{ rupiah(total) }}</span></p>
        </div>

        <p v-if="order.errors.checkout" class="mt-3 rounded bg-red-50 p-3 text-sm text-red-700">
          {{ order.errors.checkout }}
        </p>

        <button :disabled="order.processing || !order.address_id" @click="placeOrder"
                class="mt-4 w-full rounded bg-indigo-600 py-3 text-white disabled:opacity-50">
          Buat Pesanan
        </button>
      </div>
    </div>
  </AuthenticatedLayout>
</template>