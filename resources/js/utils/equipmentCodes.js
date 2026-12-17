export function parseCodes(text) {
    const lines = text.split(/\r\n?|\n/).map(line => line.trim().toUpperCase()).filter(Boolean)
    const codes = [...new Set(lines)]
    return { codes, duplicates: lines.length - codes.length }
}

export function hasPendingChanges(codes, applied) {
    return !!applied && (codes.length !== applied.length || codes.some((code, i) => code !== applied[i]))
}

export function pasteText(value, start, end, block) {
    const append = start === end && end === value.length && value && !/[\r\n]$/.test(value)
    return append && block && !/^[\r\n]/.test(block) ? '\n' + block : block
}

export function matchesCode(code, codes) {
    const normalized = code.toUpperCase()
    return !codes.length || codes.some(part => normalized.includes(part))
}
