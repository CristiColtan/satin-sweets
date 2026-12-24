function slugify(text) {
    return text
        .toString()
        .normalize('NFD') // elimină diacritice
        .replace(/[\u0300-\u036f]/g, '') // curăță diacriticele
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '') // scoate caractere speciale
        .replace(/\s+/g, '-') // înlocuiește spațiile cu -
        .replace(/-+/g, '-') // elimină multiplele liniuțe
}

function formatDate(dateString) {
    if (!dateString) return '-'

    const d = new Date(dateString)
    if (Number.isNaN(d.getTime())) return '-'

    return new Intl.DateTimeFormat('ro-RO', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(d)
}

function money(v) {
    const n = Number(v || 0)

    if (Number.isInteger(n)) {
        return n.toString()
    }

    return n.toFixed(2).replace(/\.00$/, '')
}
function formatDateTime(dateString) {
    if (!dateString) return '—'

    const d = new Date(dateString)
    if (Number.isNaN(d.getTime())) return '—'

    return new Intl.DateTimeFormat('ro-RO', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(d)
}

function formatPhone(phone) {
    if (!phone) return ''

    const clean = phone.replace(/[^\d+]/g, '')

    if (clean.startsWith('+40') && clean.length === 12) {
        return clean.replace(/^(\+40)(\d{3})(\d{3})(\d{3})$/, '$1 $2 $3 $4')
    }

    if (clean.startsWith('07') && clean.length === 10) {
        return clean.replace(/^(07\d{2})(\d{3})(\d{3})$/, '$1 $2 $3')
    }

    return clean.replace(/(\d{3})(?=\d)/g, '$1 ')
}

export { slugify, formatDate, money, formatDateTime, formatPhone }
