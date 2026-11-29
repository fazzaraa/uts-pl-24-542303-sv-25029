<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api from '../api'

const STATUS = { want: 'Ingin dibaca', reading: 'Sedang dibaca', done: 'Selesai' }

const books = ref([])
const filter = ref('all')
const error = ref('')
const blank = () => ({ title: '', author: '', status: 'want', rating: null, notes: '' })
const form = reactive(blank())
const editingId = ref(null)

// Peminjaman: daftar pinjaman aktif dari server + form pinjam yang sedang terbuka
const loans = ref([])
const loanError = ref('')
const loaningId = ref(null)
const loanForm = reactive({ borrower_name: '', due_on: '' })
const loanByBook = computed(() => Object.fromEntries(loans.value.map((l) => [l.book_id, l])))

function isoDate(daysAhead = 0) {
  const d = new Date()
  d.setDate(d.getDate() + daysAhead)
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}

const visible = computed(() =>
  filter.value === 'all' ? books.value : books.value.filter((b) => b.status === filter.value),
)

async function load() {
  const [booksRes, loansRes] = await Promise.all([api.get('/books'), api.get('/loans')])
  books.value = booksRes.data
  loans.value = loansRes.data
}

function openLoan(book) {
  loanError.value = ''
  loaningId.value = book.id
  Object.assign(loanForm, { borrower_name: '', due_on: isoDate(14) })
}

function messageFrom(e, fallback) {
  const errs = e.response?.data?.errors
  if (errs) return Object.values(errs).flat().join(' ')
  return e.response?.data?.message || fallback
}

async function lend(book) {
  loanError.value = ''
  try {
    await api.post(`/books/${book.id}/loan`, { ...loanForm })
    loaningId.value = null
    await load()
  } catch (e) {
    loanError.value = messageFrom(e, 'Gagal meminjamkan buku.')
  }
}

async function giveBack(book) {
  loanError.value = ''
  try {
    await api.delete(`/books/${book.id}/loan`)
    await load()
  } catch (e) {
    loanError.value = messageFrom(e, 'Gagal menandai dikembalikan.')
  }
}

async function save() {
  error.value = ''
  const payload = { ...form, rating: form.rating || null }
  try {
    if (editingId.value) await api.put(`/books/${editingId.value}`, payload)
    else await api.post('/books', payload)
    reset()
    await load()
  } catch (e) {
    const errs = e.response?.data?.errors
    error.value = errs ? Object.values(errs).flat().join(' ') : 'Gagal menyimpan.'
  }
}

function edit(book) {
  editingId.value = book.id
  Object.assign(form, { title: book.title, author: book.author, status: book.status, rating: book.rating, notes: book.notes || '' })
}

function reset() {
  editingId.value = null
  Object.assign(form, blank())
}

async function remove(book) {
  if (!confirm(`Hapus "${book.title}"?`)) return
  await api.delete(`/books/${book.id}`)
  await load()
}

onMounted(load)
</script>

<template>
  <section class="card">
    <h2>{{ editingId ? 'Ubah buku' : 'Tambah buku' }}</h2>
    <form class="grid" @submit.prevent="save">
      <input v-model="form.title" placeholder="Judul" required />
      <input v-model="form.author" placeholder="Penulis" required />
      <select v-model="form.status">
        <option v-for="(label, key) in STATUS" :key="key" :value="key">{{ label }}</option>
      </select>
      <select v-model.number="form.rating">
        <option :value="null">Tanpa rating</option>
        <option v-for="n in 5" :key="n" :value="n">{{ '★'.repeat(n) }}</option>
      </select>
      <textarea v-model="form.notes" placeholder="Catatan (opsional)" rows="2" />
      <p v-if="error" class="error">{{ error }}</p>
      <div class="actions">
        <button>{{ editingId ? 'Simpan' : 'Tambah' }}</button>
        <button v-if="editingId" type="button" class="ghost" @click="reset">Batal</button>
      </div>
    </form>
  </section>

  <section v-if="loans.length" class="card">
    <h2>Sedang dipinjam ({{ loans.length }})</h2>
    <ul class="list">
      <li v-for="l in loans" :key="l.id" class="book">
        <div>
          <strong>{{ l.book_title }}</strong>
          <span class="muted"> — dipinjam {{ l.borrower_name }}, jatuh tempo {{ l.due_on }}</span>
        </div>
      </li>
    </ul>
  </section>

  <nav class="tabs">
    <button :class="{ active: filter === 'all' }" @click="filter = 'all'">Semua ({{ books.length }})</button>
    <button v-for="(label, key) in STATUS" :key="key" :class="{ active: filter === key }" @click="filter = key">
      {{ label }}
    </button>
  </nav>

  <p v-if="!visible.length" class="muted">Belum ada buku di daftar ini.</p>
  <ul class="list">
    <li v-for="b in visible" :key="b.id" class="card book">
      <div>
        <strong>{{ b.title }}</strong>
        <span class="muted"> — {{ b.author }}</span>
        <div>
          <span class="badge" :class="b.status">{{ STATUS[b.status] }}</span>
          <span v-if="b.rating" class="stars">{{ '★'.repeat(b.rating) }}</span>
        </div>
        <p v-if="b.notes" class="muted">{{ b.notes }}</p>
        <p v-if="loanByBook[b.id]" class="muted">
          Dipinjam {{ loanByBook[b.id].borrower_name }}, jatuh tempo {{ loanByBook[b.id].due_on }}
        </p>
        <form v-if="loaningId === b.id" class="grid" @submit.prevent="lend(b)">
          <input v-model="loanForm.borrower_name" placeholder="Nama peminjam" required maxlength="100" />
          <input v-model="loanForm.due_on" type="date" :min="isoDate(0)" :max="isoDate(30)" required />
          <p v-if="loanError" class="error">{{ loanError }}</p>
          <div class="actions">
            <button>Pinjamkan</button>
            <button type="button" class="ghost" @click="loaningId = null">Batal</button>
          </div>
        </form>
        <p v-else-if="loanError && !loaningId" class="error">{{ loanError }}</p>
      </div>
      <div class="actions">
        <button v-if="loanByBook[b.id]" class="ghost" @click="giveBack(b)">Kembalikan</button>
        <button v-else-if="b.status !== 'want'" class="ghost" @click="openLoan(b)">Pinjamkan</button>
        <button class="ghost" @click="edit(b)">Ubah</button>
        <button class="ghost danger" @click="remove(b)">Hapus</button>
      </div>
    </li>
  </ul>
</template>