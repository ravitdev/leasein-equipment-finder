async function request(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    })

    if (response.status === 422) {
        const { message } = await response.json()
        throw new Error(message || 'Revisa los códigos ingresados.')
    }
    if (!response.ok) {
        throw new Error(`El servidor respondió con un error (${response.status}). Inténtalo de nuevo.`)
    }

    return response.json()
}

export function getEquipment(signal) {
    return request('/api/equipos', { signal, cache: 'no-store' })
}

export function searchEquipment(codes, signal) {
    return Promise.all([getEquipment(signal), validateCodes(codes, signal)])
}

export function validateCodes(codes, signal) {
    return request('/api/validar-equipos', {
        method: 'POST',
        body: JSON.stringify({ codigos: codes }),
        signal,
    })
}

export function errorMessage(error) {
    return error instanceof TypeError || error instanceof SyntaxError
        ? 'No se pudo obtener una respuesta válida. Revisa la conexión e inténtalo de nuevo.'
        : error.message
}
