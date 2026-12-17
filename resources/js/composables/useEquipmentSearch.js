import { computed, ref } from 'vue'
import { getEquipment, validateCodes, errorMessage } from '../services/equipmentApi.js'
import { matchesCode } from '../utils/equipmentCodes.js'

export function useEquipmentSearch() {
    const equipment = ref([])
    const loading = ref(true)
    const loadError = ref('')
    const validationError = ref('')
    const validation = ref(null)
    const pending = ref(null)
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
    }

    async function apply(codes) {
        if (pending.value || loading.value || loadError.value) return
        validationError.value = ''
        const controller = new AbortController()
        pending.value = controller
        try {
            const result = await validateCodes(codes, controller.signal)
            if (controller.signal.aborted) return

            validation.value = { codes, ...result }
            searchKey.value++
        } catch (error) {
            if (controller.signal.aborted) return
            validationError.value = 'No se actualizaron los resultados. ' + errorMessage(error)
        } finally {
            if (pending.value === controller) pending.value = null
        }
    }

    return {
        filtered, loading, loadError, validation, validationError, pending, searchKey,
        load, apply, cancelSearch, clearFilters,
    }
}
