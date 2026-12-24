<template>
    <div>
        <!--header-->
        <div class="mb-3 flex items-center justify-between">
            <p
                class="font-serif text-2xl font-medium text-gray-900 sm:text-2xl"
            >
                Comenzile mele
            </p>
        </div>
        <Spinner
            v-if="loading"
            class="absolute top-0 right-0 bottom-0 left-0 flex items-center justify-center bg-white"
            text="Se încarcă..."
        />
        <div v-else class="flex flex-col items-center space-y-3">
            <div
                v-for="order in orders"
                :key="order.id"
                class="flex w-full items-center justify-between rounded-lg border border-gray-200 bg-white/40 px-3 py-2 hover:bg-white/60"
            >
                <div class="flex flex-col gap-1">
                    <p class="font-serif text-lg font-semibold">
                        Comanda {{ order.order_number }}
                    </p>
                    <span
                        :class="getOrderStatusUI(order.status).class"
                        class="inline-flex items-center gap-1 self-start rounded-full border px-2 py-0.5 text-sm font-semibold"
                    >
                        {{ getOrderStatusUI(order.status).label }}
                    </span>
                    <div class="flex items-center gap-2">
                        <CalendarDays
                            class="h-4 w-4 text-gray-500 lg:h-5 lg:w-5"
                        />
                        <span class="font-serif text-base lg:text-lg">{{
                            formatDate(order.delivery_date)
                        }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <MapPin class="h-4 w-4 text-gray-500 lg:h-5 lg:w-5" />
                        <span class="font-serif text-base lg:text-lg"
                            >{{ order.details?.address }},
                            {{ order.details?.city }}</span
                        >
                    </div>
                </div>
                <div class="flex flex-col justify-between gap-1">
                    <p class="font-serif text-lg font-semibold">
                        {{ money(order.total_price) }} RON
                    </p>
                    <div class="self-end">
                        <button
                            class="hover:bg-rosegold-500 flex rounded-lg border border-gray-300 bg-gray-50 px-1 py-0.5 hover:border-none hover:font-semibold hover:text-white lg:px-2 lg:py-1"
                            @click="redirectOrder(order.id)"
                        >
                            <span class="font-serif text-lg">Detalii</span>
                        </button>
                    </div>
                </div>
            </div>
            <div
                v-if="generalError"
                class="flex flex-col items-center gap-2 py-2 text-center"
            >
                <p class="font-serif text-lg text-red-600">
                    Nu am putut încărca comenzile.
                </p>
                <button
                    class="flex rounded-lg border border-gray-300 bg-gray-50 px-3 py-1 hover:bg-gray-100"
                    type="button"
                    @click="retry"
                >
                    <span class="font-serif text-lg">Încearcă din nou</span>
                </button>
            </div>
            <p
                v-else-if="!orders.length"
                class="py-2 font-serif text-lg text-gray-600"
            >
                Nu ai încă nicio comandă.
            </p>
            <button
                v-else-if="hasMore"
                :disabled="loadingMore"
                class="flex rounded-lg border border-gray-300 bg-gray-50 px-3 py-1 hover:bg-gray-100 disabled:opacity-60"
                type="button"
                @click="loadMore"
            >
                <span class="font-serif text-lg">{{
                    loadingMore ? 'Se încarcă...' : 'Încarcă mai multe'
                }}</span>
            </button>
        </div>
    </div>
</template>

<script setup>
import {computed, onMounted, ref} from 'vue'
import axiosClient from '../../js/axios.js'
import {useFieldErrors} from '../../utils/useFieldErrors.js'
import Spinner from '../core/Spinner.vue'
import {Ban, CalendarDays, CheckCircle2, Clock, CreditCard, MapPin, PackageOpen, Truck, XCircle,} from 'lucide-vue-next'
import {formatDate, money} from '../../utils/utils.js'
import {useRouter} from 'vue-router'

const router = useRouter()

const orders = ref([])
const loading = ref(false)
const loadingMore = ref(false)

const page = ref(1)
const lastPage = ref(1)

const hasMore = computed(() => page.value < lastPage.value)

const { generalError, handleApiError } = useFieldErrors()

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

const getOrderStatusUI = (status) => {
    return (
        orderStatusConfig[status] ?? {
            label: '—',
            icon: null,
            class: 'bg-gray-100 text-gray-600 border-gray-300',
        }
    )
}

const redirectOrder = (orderId) => {
    router.push(`/orders/${orderId}`)
}

async function fetchOrders(targetPage = 1) {
    if (loading.value || loadingMore.value) return

    const isFirstPage = targetPage === 1
    const busy = isFirstPage ? loading : loadingMore

    generalError.value = null
    busy.value = true
    try {
        const { data } = await axiosClient.get('/my-orders', {
            params: { page: targetPage },
        })
        orders.value = isFirstPage ? data.data : [...orders.value, ...data.data]
        // pagina avansează doar după succes, ca să nu sărim comenzi la eroare
        page.value = targetPage
        lastPage.value = data.last_page
    } catch (err) {
        handleApiError(err)
        console.log(err)
    } finally {
        busy.value = false
    }
}

function loadMore() {
    return fetchOrders(page.value + 1)
}

function retry() {
    return fetchOrders(orders.value.length ? page.value + 1 : 1)
}

onMounted(() => {
    fetchOrders()
})
</script>
