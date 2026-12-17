<script setup>
import { onMounted, ref } from 'vue'
import EquipmentSearch from './components/EquipmentSearch.vue'
import EquipmentTable from './components/EquipmentTable.vue'
import ValidationSummary from './components/ValidationSummary.vue'
import { useEquipmentSearch } from './composables/useEquipmentSearch'
import '../css/app.css'

const tableKey = ref(0)
const {
    filtered, loading, loadError, validation, validationError, pending, searchKey,
    load, apply, cancelSearch, clearFilters,
} = useEquipmentSearch()

onMounted(load)
</script>

<template>
    <header><div class="wrap"><strong>leasein</strong> Inventario</div></header>
    <main class="wrap">
        <h1>Consulta de equipos</h1>
        <section class="card search">
            <EquipmentSearch :busy="!!pending" :disabled="loading || !!loadError"
                :appliedCodes="validation?.codes" @edit="cancelSearch" @apply="apply" @clear="clearFilters(); tableKey++" />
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
