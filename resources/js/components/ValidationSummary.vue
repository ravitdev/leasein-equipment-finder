<script setup>
import { ref } from 'vue'
import Icon from './Icon.vue'

const props = defineProps({ found: Number, missing: Array })
const feedback = ref('')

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
    <div class="summary" aria-live="polite">
        <div class="success">
            <Icon name="check" />{{ found }} {{ found === 1 ? 'coincidencia exacta' : 'coincidencias exactas' }}
        </div>
        <div class="missing">
            <div class="missing-title"><Icon name="alert" />{{ missing.length }} sin coincidencia exacta</div>
            <template v-if="missing.length">
                <ul aria-label="Códigos sin coincidencia exacta" tabindex="0">
                    <li v-for="code in missing" :key="code">{{ code }}</li>
                </ul>
                <button @click="copy" aria-label="Copiar códigos sin coincidencia exacta"><Icon name="copy" />Copiar</button>
            </template>
        </div>
        <p v-if="missing.length">La tabla también muestra coincidencias parciales. {{ feedback }}</p>
    </div>
</template>
