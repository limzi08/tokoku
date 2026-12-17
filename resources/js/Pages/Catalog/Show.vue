<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { rupiah } from '@/utils/format'
import ChatWidget from '@/Components/ChatWidget.vue'

const props = defineProps({ product: Object })
const page = usePage()
const stockError = computed(() => page.props.errors?.stock)

const addToCart = () =>
  router.post(route('cart.items.store'), { product_id: props.product.id, quantity: 1 })
</script>

<template>
  <Head :title="product.name" />
  <div class="mx-auto max-w-4xl p-6">
    <Link :href="route('catalog.index')" class="text-sm text-indigo-600">&larr; Kembali ke katalog</Link>

    <div class="mt-4 grid gap-6 md:grid-cols-2">
      <div class="flex h-72 items-center justify-center rounded bg-gray-100 text-gray-400">
        <img v-if="product.image_url" :src="product.image_url" class="h-full w-full rounded object-cover" />
        <span v-else>Tanpa gambar</span>
      </div>

      <div>
        <p class="text-sm text-gray-500">{{ product.category.name }}</p>
        <h1 class="text-2xl font-bold">{{ product.name }}</h1>
        <p class="my-2 text-2xl font-bold text-indigo-600">{{ rupiah(product.price) }}</p>
        <p class="mb-4 whitespace-pre-line text-gray-700">{{ product.description }}</p>
        <p class="mb-4 text-sm">Stok: {{ product.stock }}</p>

        <button :disabled="product.stock < 1" @click="addToCart"
                class="rounded bg-indigo-600 px-5 py-2 text-white disabled:opacity-50">
          {{ product.stock < 1 ? 'Stok habis' : '+ Keranjang' }}
        </button>
        <p v-if="stockError" class="mt-2 text-sm text-red-600">{{ stockError }}</p>
      </div>
    </div>
  </div>

  <ChatWidget />
</template>