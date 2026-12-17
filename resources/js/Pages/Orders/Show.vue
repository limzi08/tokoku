<script setup>
import axios from 'axios'
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { rupiah, statusLabel } from '@/utils/format'

const props = defineProps({ order: Object, clientKey: String })

const loading = ref(false)
const message = ref('')

// Muat snap.js (versi SANDBOX) hanya saat dibutuhkan
const loadSnap = () =>
  new Promise((resolve, reject) => {
    if (window.snap) return resolve()
    const s = document.createElement('script')
    s.src = 'https://app.sandbox.midtrans.com/snap/snap.js'
    s.setAttribute('data-client-key', props.clientKey)
    s.onload = resolve
    s.onerror = () => reject(new Error('snap.js gagal dimuat'))
    document.head.appendChild(s)
  })

// Callback browser HANYA untuk tampilan. Status final ditentukan webhook.
const refresh = () => router.reload({ only: ['order'] })

const pay = async () => {
  message.value = ''
  loading.value = true
  try {
    await loadSnap()
    const { data } = await axios.post(route('orders.pay', props.order.order_code))

    window.snap.pay(data.token, {
      onSuccess: () => { message.value = 'Pembayaran diterima, menunggu konfirmasi...'; refresh() },
      onPending: () => { message.value = 'Menunggu pembayaranmu. Selesaikan sesuai instruksi.'; refresh() },
      onError:   () => { message.value = 'Pembayaran gagal. Silakan coba lagi.' },
      onClose:   () => { refresh() },
    })
  } catch (e) {
    console.error('Pay error:', e)
    message.value = e.response?.data?.message ?? e.message ?? 'Gagal memulai pembayaran.'
  } finally {
    loading.value = false
  }
}

</script>

<template>
  <Head :title="order.order_code" />
  <AuthenticatedLayout>
    <div class="mx-auto max-w-3xl p-6">
      <Link :href="route('orders.index')" class="text-sm text-indigo-600">&larr; Semua pesanan</Link>

      <div class="mb-4 mt-2 flex items-center justify-between">
        <h1 class="text-xl font-bold">{{ order.order_code }}</h1>
        <span class="rounded bg-indigo-50 px-3 py-1 text-sm text-indigo-700">
          {{ statusLabel[order.status] }}
        </span>
      </div>

      <div class="mb-4 rounded border p-4 text-sm">
        <p class="font-semibold">Dikirim ke</p>
        <p>{{ order.shipping_name }} ({{ order.shipping_phone }})</p>
        <p>{{ order.shipping_address }}</p>
        <p v-if="order.tracking_number" class="mt-2">No. resi: <b>{{ order.tracking_number }}</b></p>
      </div>

      <div v-for="i in order.items" :key="i.id" class="flex justify-between border-b py-2 text-sm">
        <span>{{ i.product_name_snapshot }} × {{ i.quantity }}</span>
        <span>{{ rupiah(i.subtotal) }}</span>
      </div>

      <div class="mt-3 space-y-1 text-sm">
        <p class="flex justify-between"><span>Subtotal</span><span>{{ rupiah(order.subtotal) }}</span></p>
        <p class="flex justify-between"><span>Ongkir</span><span>{{ rupiah(order.shipping_cost) }}</span></p>
        <p class="flex justify-between text-lg font-bold"><span>Total</span><span>{{ rupiah(order.total) }}</span></p>
      </div>

      <div v-if="order.status === 'pending_payment'" class="mt-6">
        <p class="mb-2 rounded bg-yellow-50 p-2 text-xs text-yellow-800">
          Mode SANDBOX: ini simulasi, tidak ada uang sungguhan yang berpindah.
        </p>
        <button :disabled="loading" @click="pay"
                class="w-full rounded bg-indigo-600 py-3 text-white disabled:opacity-50">
          {{ loading ? 'Memuat...' : 'Bayar Sekarang' }}
        </button>
        <p v-if="message" class="mt-2 text-sm text-gray-700">{{ message }}</p>
      </div>
    </div>
  </AuthenticatedLayout>
</template>