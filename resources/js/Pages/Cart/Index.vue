<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { rupiah } from '@/utils/format'

defineProps({ items: Array, subtotal: Number })

const setQty = (item, e) =>
  router.patch(route('cart.items.update', item.id),
    { quantity: Number(e.target.value) }, { preserveScroll: true })

const remove = (item) =>
  router.delete(route('cart.items.destroy', item.id), { preserveScroll: true })
</script>

<template>
  <Head title="Keranjang" />
  <AuthenticatedLayout>
    <div class="mx-auto max-w-4xl p-6">
      <h1 class="mb-4 text-xl font-bold">Keranjang Belanja</h1>

      <p v-if="!items.length" class="text-gray-500">
        Keranjang kosong. <Link :href="route('catalog.index')" class="text-indigo-600">Yuk belanja</Link>
      </p>

      <template v-else>
        <div v-for="item in items" :key="item.id"
             class="flex items-center justify-between border-b py-3">
          <div>
            <p class="font-medium">{{ item.product.name }}</p>
            <p class="text-sm text-gray-500">{{ rupiah(item.product.price) }} · stok {{ item.product.stock }}</p>
          </div>
          <div class="flex items-center gap-4">
            <input type="number" min="1" :max="item.product.stock" :value="item.quantity"
                   class="w-20 rounded border-gray-300" @change="setQty(item, $event)" />
            <span class="w-28 text-right font-semibold">{{ rupiah(item.quantity * item.product.price) }}</span>
            <button class="text-red-600" @click="remove(item)">Hapus</button>
          </div>
        </div>

        <div class="mt-4 flex items-center justify-between">
          <p class="text-lg font-bold">Subtotal: {{ rupiah(subtotal) }}</p>
          <Link :href="route('checkout.create')" class="rounded bg-indigo-600 px-5 py-2 text-white">
            Checkout
          </Link>
        </div>
      </template>
    </div>
  </AuthenticatedLayout>
</template>