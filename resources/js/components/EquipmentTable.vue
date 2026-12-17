<script setup>
import { computed, ref, watch } from 'vue'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Icon from './Icon.vue'

const props = defineProps({ equipment: Array, loading: Boolean })
const columns = [
    { field: 'codigo', label: 'Código', search: 'código' },
    { field: 'cliente', label: 'Cliente', search: 'cliente' },
    { field: 'tipo', label: 'Tipo', search: 'tipo' },
    { field: 'estado', label: 'Estado', search: 'estado' },
    { field: 'fecha_entrega', label: 'Fecha de entrega', search: 'fecha' },
]
const filters = ref({})
const first = ref(0)
const rows = ref(10)

function display(item, field) {
    const value = item[field]
    if (value == null) return '—'
    return field === 'fecha_entrega' ? value.split('-').reverse().join('/') : value
}

const visible = computed(() => {
    const active = Object.entries(filters.value).filter(([, value]) => value.trim())
    return props.equipment.filter(item => active.every(([field, value]) =>
        display(item, field).toLowerCase().includes(value.trim().toLowerCase())
    ))
})

watch([visible, rows], () => { first.value = 0 })
</script>

<template>
    <section class="card inventory" aria-labelledby="inventory-title" :aria-busy="loading">
        <h2 id="inventory-title">Equipos
            <span class="count" role="status">{{ loading ? 'Cargando…' : visible.length + (visible.length === 1 ? ' resultado' : ' resultados') }}</span>
        </h2>
        <DataTable :value="visible" dataKey="id" filterDisplay="row" :loading="loading"
            paginator v-model:first="first" :rows="rows" tableStyle="min-width: 960px"
            :tableProps="{ 'aria-label': 'Inventario de equipos' }">
            <Column v-for="column in columns" :key="column.field" :field="column.field"
                :header="column.label" sortable :showFilterMenu="false" :showClearButton="false">
                <template #filter>
                    <label class="filter">
                        <Icon name="search" />
                        <input v-model="filters[column.field]" type="search"
                            :placeholder="'Buscar ' + column.search" :aria-label="'Buscar ' + column.search">
                    </label>
                </template>
                <template #body="{ data }">
                    <strong v-if="column.field === 'codigo'">{{ data.codigo }}</strong>
                    <span v-else-if="column.field === 'estado'" class="badge" :data-state="data.estado">{{ data.estado }}</span>
                    <template v-else>{{ display(data, column.field) }}</template>
                </template>
            </Column>
            <template #empty>
                <div class="empty">{{ loading ? 'Cargando equipos…' : 'No se encontraron equipos.' }}</div>
            </template>
            <template #paginatorcontainer="{ page, pageCount, prevPageCallback, nextPageCallback }">
                <div class="pagination">
                    <span>{{ visible.length ? first + 1 : 0 }}–{{ Math.min(first + rows, visible.length) }} de {{ visible.length }} {{ visible.length === 1 ? 'equipo' : 'equipos' }}</span>
                    <label>Por página
                        <select v-model="rows" aria-label="Equipos por página">
                            <option v-for="size in [10, 25, 50]" :key="size" :value="size">{{ size }}</option>
                        </select>
                    </label>
                    <button aria-label="Página anterior" :disabled="page === 0" @click="prevPageCallback"><Icon name="left" /></button>
                    <span class="current" aria-current="page">{{ page + 1 }}</span>
                    <button aria-label="Página siguiente" :disabled="page + 1 >= pageCount" @click="nextPageCallback"><Icon name="right" /></button>
                </div>
            </template>
        </DataTable>
    </section>
</template>
