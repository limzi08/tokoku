<script setup>
import { reactive } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import ChatWidget from '@/Components/ChatWidget.vue'

const props = defineProps({ products: Object, categories: Array, filters: Object })

const form = reactive({
  search: props.filters.search ?? '',
  category: props.filters.category ?? '',
  sort: props.filters.sort ?? '',
})

const apply = () =>
  router.get(route('catalog.index'), form, { preserveState: true, replace: true })

const rupiah = (n) =>
  new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
  }).format(n)
</script>

<template>
  
  <Head title="Katalog" />

  <div class="mx-auto max-w-6xl p-6">
    <header class="mb-6 flex items-center justify-between">
      <h1 class="text-2xl font-bold">TokoKu</h1>
      <nav class="space-x-4 text-sm">
        <Link v-if="$page.props.auth.user" :href="route('dashboard')">Dashboard</Link>
        <template v-else>
          <Link :href="route('login')">Masuk</Link>
          <Link :href="route('register')">Daftar</Link>
        </template>
      </nav>
    </header>

    <form class="mb-6 flex flex-wrap gap-2" @submit.prevent="apply">
      <input v-model="form.search" placeholder="Cari produk..."
             class="rounded border-gray-300" />
      <select v-model="form.category" class="rounded border-gray-300">
        <option value="">Semua kategori</option>
        <option v-for="c in categories" :key="c.id" :value="c.slug">{{ c.name }}</option>
      </select>
      <select v-model="form.sort" class="rounded border-gray-300">
        <option value="">Terbaru</option>
        <option value="price_asc">Harga termurah</option>
        <option value="price_desc">Harga termahal</option>
      </select>
      <button class="rounded bg-indigo-600 px-4 py-2 text-white">Terapkan</button>
    </form>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
      <Link v-for="p in products.data" :key="p.id"
            :href="route('catalog.show', p.slug)"
            class="rounded-lg border p-3 hover:shadow">
        <div class="mb-2 flex h-32 items-center justify-center rounded bg-gray-100 text-xs text-gray-400">
          <img v-if="p.image_url" :src="p.image_url" class="h-full w-full rounded object-cover" />
          <span v-else>Tanpa gambar</span>
        </div>
        <p class="text-xs text-gray-500">{{ p.category.name }}</p>
        <p class="font-medium">{{ p.name }}</p>
        <p class="font-bold text-indigo-600">{{ rupiah(p.price) }}</p>
        <p v-if="p.stock === 0" class="text-xs text-red-500">Stok habis</p>
      </Link>
    </div>

    <nav class="mt-6 flex flex-wrap gap-1">
      <Link v-for="l in products.links" :key="l.label" :href="l.url ?? ''"
            v-html="l.label" preserve-scroll
            :class="['rounded border px-3 py-1 text-sm',
                     l.active ? 'bg-indigo-600 text-white' : '',
                     !l.url ? 'pointer-events-none opacity-40' : '']" />
    </nav>
  </div>
  <ChatWidget />
</template>