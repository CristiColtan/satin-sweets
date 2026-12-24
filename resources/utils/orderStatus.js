import {Ban, CheckCircle2, Clock, CreditCard, PackageOpen, Truck, XCircle,} from 'lucide-vue-next'

const orderStatusConfig = {
    pending: {
        label: 'În așteptare',
        description: 'Comandă plasată, plata în curs',
        icon: Clock,
        class: 'bg-amber-100 text-amber-700 border-amber-500',
    },
    processing: {
        label: 'În procesare',
        description: 'Comandă plătită, urmează a fi prelucrată',
        icon: CreditCard,
        class: 'bg-blue-100 text-blue-700 border-blue-500',
    },
    preparing: {
        label: 'În prelucrare',
        description: 'Comanda este în curs de pregătire',
        icon: PackageOpen,
        class: 'bg-indigo-100 text-indigo-700 border-indigo-500',
    },
    shipped: {
        label: 'În tranzit',
        description: 'Comanda a fost predată curierului',
        icon: Truck,
        class: 'bg-purple-100 text-purple-700 border-purple-500',
    },
    delivered: {
        label: 'Livrată',
        description: 'Comanda a fost livrată cu succes',
        icon: CheckCircle2,
        class: 'bg-green-100 text-green-700 border-green-500',
    },
    delivery_failed: {
        label: 'Livrare eșuată',
        description: 'Comanda nu a fost ridicată de destinatar',
        icon: XCircle,
        class: 'bg-red-100 text-red-700 border-red-500',
    },
    canceled: {
        label: 'Anulată',
        description: 'Comanda a fost anulată de client',
        icon: Ban,
        class: 'bg-gray-100 text-gray-700 border-gray-400',
    },
}

const unknownStatusUI = {
    label: '—',
    description: '',
    icon: null,
    class: 'bg-gray-100 text-gray-700 border-gray-400',
}

function getOrderStatusUI(status) {
    return orderStatusConfig[status] ?? unknownStatusUI
}

export { getOrderStatusUI }
