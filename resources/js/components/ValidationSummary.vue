<script setup>
import { computed, ref } from 'vue'
import Icon from './Icon.vue'

const props = defineProps({ found: Number, missing: Array })
const feedback = ref('')
const expanded = ref(false)
const previewSize = 5
const visibleCodes = computed(() => expanded.value ? props.missing : props.missing.slice(0, previewSize))

async function copy() {
    try {
        await navigator.clipboard.writeText(props.missing.join('\n'))
        feedback.value = 'Códigos copiados.'
    } catch {
        feedback.value = 'No se pudo copiar. Selecciona los códigos y cópialos manualmente.'
    }
}
</script>

<template>
    <section class="summary" aria-labelledby="summary-title" aria-live="polite">
        <h3 id="summary-title">Última búsqueda aplicada</h3>
        <div :class="found ? 'success' : 'neutral'">
            <Icon v-if="found" name="check" />{{ found }} {{ found === 1 ? 'coincidencia exacta' : 'coincidencias exactas' }}
        </div>
        <div v-if="missing.length" class="missing">
            <div class="missing-title"><Icon name="alert" />{{ missing.length }} sin coincidencia exacta</div>
            <ul id="missing-codes" aria-label="Códigos sin coincidencia exacta"
                :class="{ expanded }" :tabindex="expanded ? 0 : undefined">
                <li v-for="code in visibleCodes" :key="code">{{ code }}</li>
            </ul>
            <button v-if="missing.length > previewSize" :aria-expanded="expanded"
                aria-controls="missing-codes" @click="expanded = !expanded">
                {{ expanded ? 'Ver menos' : 'Ver ' + (missing.length - previewSize) + ' más' }}
            </button>
            <button @click="copy" aria-label="Copiar códigos sin coincidencia exacta"><Icon name="copy" />Copiar</button>
        </div>
        <p v-if="missing.length">La tabla también muestra coincidencias parciales. {{ feedback }}</p>
    </section>
</template>
