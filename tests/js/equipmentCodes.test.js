import { test } from 'node:test'
import assert from 'node:assert/strict'
import { hasPendingChanges, matchesCode, parseCodes, pasteText } from '../../resources/js/utils/equipmentCodes.js'

test('detect edits only after applying a search and ignore equivalent input', () => {
    const applied = ['EQ00', 'EQ001', 'EQ09']
    assert.equal(hasPendingChanges(applied, undefined), false)
    assert.equal(hasPendingChanges([], applied), true)
    assert.equal(hasPendingChanges(['EQ00', 'EQ001', 'EQ99'], applied), true)
    const restored = parseCodes(' eq00 \r\neq001\nEQ09\n EQ001 ').codes
    assert.equal(hasPendingChanges(restored, applied), false)
})

test('normalize line endings, case, spaces and duplicates in first-seen order', () => {
    assert.deepEqual(parseCodes(' eq-a12 \r\n\r001\neq-A12\n  \r1\n001'), {
        codes: ['EQ-A12', '001', '1'], duplicates: 2,
    })
    assert.deepEqual(parseCodes(' \r\n '), { codes: [], duplicates: 0 })
})

test('append a block with one separator without changing edits or selections', () => {
    assert.equal(pasteText('A', 1, 1, 'B\nC'), '\nB\nC')
    assert.equal(pasteText('A\n', 2, 2, 'B'), 'B')
    assert.equal(pasteText('A', 1, 1, '\nB'), '\nB')
    assert.equal(pasteText('ABC', 1, 1, 'X'), 'X')
    assert.equal(pasteText('ABC', 1, 3, 'X'), 'X')
})

test('match any literal substring while preserving leading zeros', () => {
    assert.ok(matchesCode('eq001', ['EQ999', 'EQ00']))
    assert.ok(matchesCode('LAP001', ['01']))
    assert.ok(!matchesCode('EQ011', ['001']))
    assert.ok(!matchesCode('EQ001', ['.*']))
    assert.ok(matchesCode('EQ001', []))
})
