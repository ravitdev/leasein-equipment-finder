import { test } from 'node:test'
import assert from 'node:assert/strict'
import { getEquipment, searchEquipment, validateCodes } from '../../resources/js/services/equipmentApi.js'

test('refresh inventory for every validation, even for identical codes', async t => {
    let version = 0
    const result = { encontrados: ['EQ001'], no_encontrados: [] }
    t.mock.method(globalThis, 'fetch', async url => Response.json(
        url === '/api/equipos' ? [{ codigo: 'EQ001', cliente: String(++version) }] : result
    ))

    for (const client of ['1', '2']) {
        const [inventory, validation] = await searchEquipment(['EQ001'])
        assert.equal(inventory[0].cliente, client)
        assert.deepEqual(validation, result)
    }
})

test('start both requests concurrently and cancel them with one signal', async t => {
    const controller = new AbortController()
    const calls = []
    t.mock.method(globalThis, 'fetch', (url, { signal }) => new Promise((resolve, reject) => {
        calls.push(url)
        assert.equal(signal, controller.signal)
        signal.addEventListener('abort', () => reject(signal.reason))
    }))
    const pending = searchEquipment(['EQ001'], controller.signal)
    assert.deepEqual(calls, ['/api/equipos', '/api/validar-equipos'])
    controller.abort()
    await assert.rejects(pending, { name: 'AbortError' })
})

test('reject partial results when a request fails', async t => {
    t.mock.method(globalThis, 'fetch', async url => {
        if (url === '/api/validar-equipos') throw new TypeError('offline')
        return Response.json([])
    })
    await assert.rejects(searchEquipment(['EQ001']), /offline/)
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
