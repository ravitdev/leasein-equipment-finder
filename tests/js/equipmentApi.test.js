import { test } from 'node:test'
import assert from 'node:assert/strict'
import { getEquipment, validateCodes } from '../../resources/js/services/equipmentApi.js'
import { useEquipmentSearch } from '../../resources/js/composables/useEquipmentSearch.js'

const inventory = [{ codigo: 'EQ001' }, { codigo: 'MON001' }]
const result = { encontrados: [], no_encontrados: ['EQ00'] }

test('load once, validate only by POST and clear locally', async t => {
    const calls = []
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        calls.push([options.method ?? 'GET', url])
        return Response.json(url === '/api/equipos' ? inventory : result)
    })
    const search = useEquipmentSearch()
    await search.load()
    assert.deepEqual(search.filtered.value, inventory)
    await search.apply(['EQ00'])
    assert.deepEqual(search.filtered.value, [inventory[0]])
    await search.apply(['EQ00'])
    search.clearFilters()
    assert.deepEqual(search.filtered.value, inventory)
    assert.equal(search.validation.value, null)
    assert.deepEqual(calls, [
        ['GET', '/api/equipos'],
        ['POST', '/api/validar-equipos'],
        ['POST', '/api/validar-equipos'],
    ])
})

test('retry a failed initial load before allowing validation', async t => {
    const fetch = t.mock.method(globalThis, 'fetch', async () => Response.json(inventory))
    fetch.mock.mockImplementationOnce(async () => new Response(null, { status: 503 }))
    const search = useEquipmentSearch()
    await search.load()
    assert.match(search.loadError.value, /503/)
    await search.apply(['EQ00'])
    await search.load()
    assert.equal(search.loadError.value, '')
    assert.deepEqual(search.filtered.value, inventory)
    assert.deepEqual(fetch.mock.calls.map(call => call.arguments[0]), ['/api/equipos', '/api/equipos'])
})

test('keep the applied search on failure and ignore a late cancelled response', async t => {
    const delayed = Promise.withResolvers()
    let signal
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        if (url === '/api/equipos') return Response.json(inventory)
        const [code] = JSON.parse(options.body).codigos
        if (code === 'EQ00') return Response.json(result)
        if (code === 'MON001') throw new TypeError('offline')
        signal = options.signal
        return delayed.promise
    })

    const search = useEquipmentSearch()
    await search.load()
    await search.apply(['EQ00'])
    const previous = search.validation.value
    await search.apply(['MON001'])
    assert.match(search.validationError.value, /No se actualizaron/)
    assert.equal(search.validation.value, previous)
    assert.deepEqual(search.filtered.value, [inventory[0]])

    const pending = search.apply(['EQ999'])
    search.cancelSearch()
    assert.ok(signal.aborted)
    delayed.resolve(Response.json({ encontrados: [], no_encontrados: ['EQ999'] }))
    await pending
    assert.equal(search.validation.value, previous)
    assert.equal(search.pending.value, null)
    assert.equal(search.validationError.value, '')
})

test('send codes as strings and expose the validation message on HTTP 422', async t => {
    const message = 'El código de la posición 1 no puede estar vacío.'
    const fetch = t.mock.method(globalThis, 'fetch', async () => Response.json({ message }, { status: 422 }))

    await assert.rejects(validateCodes(['', '01', '1']), { message })
    const [url, options] = fetch.mock.calls[0].arguments
    assert.equal(url, '/api/validar-equipos')
    assert.equal(options.method, 'POST')
    assert.deepEqual(JSON.parse(options.body), { codigos: ['', '01', '1'] })
})

test('report server failures instead of returning an empty inventory', async t => {
    t.mock.method(globalThis, 'fetch', async () => new Response(null, { status: 500 }))
    await assert.rejects(getEquipment(), /500/)
})
