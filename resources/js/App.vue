<script setup>
import { computed, onMounted, ref } from 'vue'
import EquipmentSearch from './components/EquipmentSearch.vue'
import EquipmentTable from './components/EquipmentTable.vue'
import ValidationSummary from './components/ValidationSummary.vue'
import { getEquipment, searchEquipment, errorMessage } from './services/equipmentApi'
import { matchesCode } from './utils/equipmentCodes'
import '../css/app.css'

const equipment = ref([])
const loading = ref(true)
const loadError = ref('')
const validationError = ref('')
const validation = ref(null)
const pending = ref(null)
const tableKey = ref(0)
const searchKey = ref(0)

const filtered = computed(() => validation.value
    ? equipment.value.filter(item => matchesCode(item.codigo, validation.value.codes))
    : equipment.value
)

async function load() {
    loading.value = true
    loadError.value = ''
    try {
        equipment.value = await getEquipment()
    } catch (error) {
        loadError.value = errorMessage(error)
    } finally {
        loading.value = false
    }
}

function cancelSearch() {
    pending.value?.abort()
    pending.value = null
    validationError.value = ''
}

function clearFilters() {
    cancelSearch()
    validation.value = null
    tableKey.value++
}

async function apply(codes) {
    if (pending.value || loading.value || loadError.value) return
    validationError.value = ''
    const controller = new AbortController()
    pending.value = controller
    try {
        const [inventory, result] = await searchEquipment(codes, controller.signal)
        if (controller.signal.aborted) return

        equipment.value = inventory
        validation.value = { codes, ...result }
        searchKey.value++
    } catch (error) {
        if (controller.signal.aborted) return
        controller.abort()
        validationError.value = 'No se actualizaron los resultados. ' + errorMessage(error)
    } finally {
        if (pending.value === controller) pending.value = null
    }
}

onMounted(load)
</script>

<template>
    <header><div class="wrap"><strong>leasein</strong> Inventario</div></header>
    <main class="wrap">
        <h1>Consulta de equipos</h1>
        <section class="card search">
            <EquipmentSearch :busy="!!pending" :disabled="loading || !!loadError"
                :appliedCodes="validation?.codes" @edit="cancelSearch" @apply="apply" @clear="clearFilters" />
            <p v-if="validationError" role="alert" class="error">{{ validationError }}</p>
            <ValidationSummary v-if="validation" :key="searchKey"
                :found="validation.encontrados.length" :missing="validation.no_encontrados" />
        </section>
        <div v-if="loadError" class="card error" role="alert">
            {{ loadError }} <button @click="load">Reintentar</button>
        </div>
        <EquipmentTable v-else :key="tableKey" :equipment="filtered" :loading="loading" />
    </main>
</template>
