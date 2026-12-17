<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

defineProps({ products: Object })

const remove = (p) => {
  if (confirm(`Hapus "${p.name}"?`)) router.delete(route('admin.products.destroy', p.id))
}
</script>

<template>
  <Head title="Produk" />
  <AuthenticatedLayout>
    <div class="mx-auto max-w-6xl p-6">
      <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-bold">Kelola Produk</h1>
        <Link :href="route('admin.products.create')"
              class="rounded bg-indigo-600 px-4 py-2 text-white">+ Produk</Link>
      </div>

      <table class="w-full text-left text-sm">
        <thead class="border-b font-semibold">
          <tr><th class="py-2">Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th></th></tr>
        </thead>
        <tbody>
          <tr v-for="p in products.data" :key="p.id" class="border-b">
            <td class="py-2">{{ p.name }}</td>
            <td>{{ p.category.name }}</td>
            <td>{{ p.price.toLocaleString('id-ID') }}</td>
            <td>{{ p.stock }}</td>
            <td class="space-x-3 text-right">
              <Link :href="route('admin.products.edit', p.id)" class="text-indigo-600">Edit</Link>
              <button class="text-red-600" @click="remove(p)">Hapus</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </AuthenticatedLayout>
</template>