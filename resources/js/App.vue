<script setup>
import { computed, onMounted, ref } from 'vue'
import EquipmentSearch from './components/EquipmentSearch.vue'
import EquipmentTable from './components/EquipmentTable.vue'
import ValidationSummary from './components/ValidationSummary.vue'
import { getEquipment, validateCodes, errorMessage } from './services/equipmentApi'
import { matchesCode } from './utils/equipmentCodes'
import '../css/app.css'

const equipment = ref([])
const loading = ref(true)
const loadError = ref('')
const validationError = ref('')
const validation = ref(null)
const pending = ref(null)
const tableKey = ref(0)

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

function resetValidation() {
    pending.value?.abort()
    pending.value = null
    validation.value = null
    validationError.value = ''
}

async function apply(codes) {
    if (pending.value || loading.value || loadError.value) return
    resetValidation()
    const controller = new AbortController()
    pending.value = controller
    try {
        const result = await validateCodes(codes, controller.signal)
        if (!controller.signal.aborted) validation.value = { codes, ...result }
    } catch (error) {
        if (!controller.signal.aborted) validationError.value = errorMessage(error)
    } finally {
        if (!controller.signal.aborted) pending.value = null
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
                @edit="resetValidation" @apply="apply" @clear="tableKey++" />
            <p v-if="validationError" role="alert" class="error">{{ validationError }}</p>
            <ValidationSummary v-if="validation" :found="validation.encontrados.length" :missing="validation.no_encontrados" />
        </section>
        <div v-if="loadError" class="card error" role="alert">
            {{ loadError }} <button @click="load">Reintentar</button>
        </div>
        <EquipmentTable v-else :key="tableKey" :equipment="filtered" :loading="loading" />
    </main>
</template>
