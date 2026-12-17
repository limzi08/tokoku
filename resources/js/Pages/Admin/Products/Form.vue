<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({ product: Object, categories: Array })

const form = useForm({
  _method: props.product ? 'put' : 'post',   // trik agar upload file bisa saat edit
  category_id: props.product?.category_id ?? '',
  name: props.product?.name ?? '',
  description: props.product?.description ?? '',
  price: props.product?.price ?? 0,
  stock: props.product?.stock ?? 0,
  is_active: props.product?.is_active ?? true,
  image: null,
})

const submit = () =>
  form.post(
    props.product
      ? route('admin.products.update', props.product.id)
      : route('admin.products.store')
  )
</script>

<template>
  <Head :title="product ? 'Edit Produk' : 'Produk Baru'" />
  <AuthenticatedLayout>
    <form class="mx-auto max-w-xl space-y-4 p-6" @submit.prevent="submit">
      <h1 class="text-xl font-bold">{{ product ? 'Edit' : 'Tambah' }} Produk</h1>

      <div>
        <label class="block text-sm">Kategori</label>
        <select v-model="form.category_id" class="w-full rounded border-gray-300">
          <option value="" disabled>Pilih kategori</option>
          <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <p class="text-sm text-red-600">{{ form.errors.category_id }}</p>
      </div>

      <div>
        <label class="block text-sm">Nama</label>
        <input v-model="form.name" class="w-full rounded border-gray-300" />
        <p class="text-sm text-red-600">{{ form.errors.name }}</p>
      </div>

      <div>
        <label class="block text-sm">Deskripsi</label>
        <textarea v-model="form.description" rows="4" class="w-full rounded border-gray-300" />
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm">Harga (Rp)</label>
          <input v-model="form.price" type="number" class="w-full rounded border-gray-300" />
          <p class="text-sm text-red-600">{{ form.errors.price }}</p>
        </div>
        <div>
          <label class="block text-sm">Stok</label>
          <input v-model="form.stock" type="number" class="w-full rounded border-gray-300" />
          <p class="text-sm text-red-600">{{ form.errors.stock }}</p>
        </div>
      </div>

      <div>
        <label class="block text-sm">Gambar (maks 2 MB)</label>
        <input type="file" accept="image/*" @input="form.image = $event.target.files[0]" />
        <p class="text-sm text-red-600">{{ form.errors.image }}</p>
      </div>

      <label class="flex items-center gap-2 text-sm">
        <input v-model="form.is_active" type="checkbox" /> Tampilkan di katalog
      </label>

      <button :disabled="form.processing"
              class="rounded bg-indigo-600 px-4 py-2 text-white disabled:opacity-50">
        Simpan
      </button>
    </form>
  </AuthenticatedLayout>
</template>