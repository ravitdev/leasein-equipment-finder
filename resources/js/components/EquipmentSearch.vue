<script setup>
import { computed, ref } from 'vue'
import { hasPendingChanges, parseCodes, pasteText } from '../utils/equipmentCodes'
import Icon from './Icon.vue'

const props = defineProps({ busy: Boolean, disabled: Boolean, appliedCodes: Array })
const emit = defineEmits(['apply', 'edit', 'clear'])
const text = ref('')
const warning = ref('')
const parsed = computed(() => parseCodes(text.value))
const dirty = computed(() => hasPendingChanges(parsed.value.codes, props.appliedCodes))

function edit(value) {
    text.value = value
    warning.value = ''
    emit('edit')
}

function paste(event) {
    const block = event.clipboardData.getData('text/plain')
    if (block.includes('\t')) {
        event.preventDefault()
        warning.value = 'Pega solo una columna de Excel. No se añadió el bloque con varias columnas.'
        return
    }
    const input = event.target
    const insertion = pasteText(input.value, input.selectionStart, input.selectionEnd, block)
    if (insertion !== block) {
        event.preventDefault()
        input.setRangeText(insertion, input.selectionStart, input.selectionEnd, 'end')
        edit(input.value)
        input.scrollTop = input.scrollHeight
    }
}

function submit() {
    const { codes } = parsed.value
    if (!codes.length) warning.value = 'Ingresa al menos un código de equipo.'
    else if (text.value.includes('\t')) warning.value = 'Usa una sola columna sin tabulaciones.'
    else if (codes.some(code => [...code].length > 50)) warning.value = 'Cada código debe tener como máximo 50 caracteres.'
    else {
        warning.value = ''
        emit('apply', codes)
    }
}
</script>

<template>
    <form @submit.prevent="submit" @reset.prevent="edit(''); emit('clear')">
        <div class="intro">
            <Icon name="clipboard" />
            <div>
                <h2><label for="codes">Códigos de equipos</label></h2>
                <p id="help">Escribe uno o varios códigos, uno por línea, o pega directamente una columna de Excel.</p>
            </div>
        </div>
        <div class="controls">
            <textarea id="codes" :value="text" @input="edit($event.target.value)" @paste="paste"
                aria-describedby="help total" spellcheck="false" :placeholder="'EQ001\nEQ002\nEQ999'" />
            <div class="actions">
                <button class="primary" :disabled="disabled || busy">
                    <Icon name="search" />{{ busy ? 'Validando…' : 'Filtrar por códigos pegados' }}
                </button>
                <button type="reset">Limpiar filtros</button>
            </div>
            <p id="total" aria-live="polite">
                {{ parsed.codes.length }} {{ parsed.codes.length === 1 ? 'código único' : 'códigos únicos' }}
                <span v-if="parsed.duplicates"> · {{ parsed.duplicates }} {{ parsed.duplicates === 1 ? 'duplicado ignorado' : 'duplicados ignorados' }}</span>
            </p>
        </div>
        <p v-if="warning" class="error" role="alert">{{ warning }}</p>
        <p v-if="dirty" class="pending-note" role="status">
            Has modificado los códigos. Pulsa «Filtrar por códigos pegados» para actualizar los resultados.
        </p>
    </form>
</template>
