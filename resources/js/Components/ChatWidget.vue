<script setup>
import axios from 'axios'
import { nextTick, ref } from 'vue'

const open = ref(false)
const input = ref('')
const loading = ref(false)
const box = ref(null)

// local: true = pesan lokal (sapaan/error), tidak ikut dikirim sebagai riwayat
const messages = ref([
  {
    role: 'assistant',
    local: true,
    content: 'Halo! Aku asisten belanja TokoKu. Coba tanya: "cari mouse gaming di bawah 300 ribu".',
  },
])

const scrollDown = () =>
  nextTick(() => { if (box.value) box.value.scrollTop = box.value.scrollHeight })

// Ubah teks jadi potongan; hanya URL dari situs ini yang dijadikan link
const origin = window.location.origin
const parts = (text) =>
  text
    .split(/(https?:\/\/[^\s)]*[^\s).,!?])/g)
    .map((t) => ({ t, link: t.startsWith(origin) }))

const send = async () => {
  const text = input.value.trim()
  if (!text || loading.value) return

  const history = messages.value
    .filter((m) => !m.local)
    .slice(-10)
    .map(({ role, content }) => ({ role, content }))

  messages.value.push({ role: 'user', content: text })
  input.value = ''
  loading.value = true
  scrollDown()

  try {
    const { data } = await axios.post(route('assistant.chat'), { message: text, history })
    messages.value.push({ role: 'assistant', content: data.reply })
  } catch (e) {
    const status = e.response?.status
    const fallback =
      status === 429 ? 'Terlalu banyak pesan. Tunggu sebentar lalu coba lagi ya.'
      : status === 422 ? 'Pesan tidak valid (maksimal 500 karakter).'
      : 'Asisten sedang tidak tersedia. Kamu tetap bisa belanja lewat katalog.'

    messages.value.push({
      role: 'assistant',
      local: true,
      content: e.response?.data?.reply ?? fallback,
    })
  } finally {
    loading.value = false
    scrollDown()
  }
}
</script>

<template>
  <div class="fixed bottom-4 right-4 z-50">
    <button v-if="!open" @click="open = true"
            class="rounded-full bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-lg">
      Tanya Asisten
    </button>

    <div v-else class="flex h-[28rem] w-80 flex-col rounded-lg border bg-white shadow-xl sm:w-96">
      <div class="flex items-center justify-between rounded-t-lg bg-indigo-600 px-4 py-2 text-white">
        <span class="font-semibold">Asisten TokoKu</span>
        <button @click="open = false" aria-label="Tutup">&times;</button>
      </div>

      <div ref="box" class="flex-1 space-y-2 overflow-y-auto p-3 text-sm">
        <div v-for="(m, i) in messages" :key="i"
             :class="m.role === 'user' ? 'text-right' : 'text-left'">
          <span :class="[
                  'inline-block max-w-[85%] whitespace-pre-line rounded-lg px-3 py-2 text-left',
                  m.role === 'user' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-900',
                ]">
            <template v-for="(p, j) in parts(m.content)" :key="j">
              <a v-if="p.link" :href="p.t" class="underline">{{ p.t }}</a>
              <template v-else>{{ p.t }}</template>
            </template>
          </span>
        </div>
        <p v-if="loading" class="text-xs text-gray-400">Asisten sedang mengetik...</p>
      </div>

      <form class="flex gap-2 border-t p-2" @submit.prevent="send">
        <input v-model="input" maxlength="500" placeholder="Tulis pertanyaan..."
               class="flex-1 rounded border-gray-300 text-sm" />
        <button :disabled="loading"
                class="rounded bg-indigo-600 px-3 text-sm text-white disabled:opacity-50">Kirim</button>
      </form>

      <p class="px-3 pb-2 text-center text-[11px] text-gray-500">
        Dijawab oleh AI, cek detail di halaman produk.
      </p>
    </div>
  </div>
</template>