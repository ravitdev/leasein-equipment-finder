import { test } from 'node:test'
import assert from 'node:assert/strict'
import { getEquipment, validateCodes } from '../../resources/js/services/equipmentApi.js'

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
