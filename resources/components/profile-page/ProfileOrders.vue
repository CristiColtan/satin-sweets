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
                class="flex w-full flex-col gap-2 rounded-lg border border-gray-200 bg-white/40 px-3 py-2 hover:bg-white/60 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
            >
                <div class="flex min-w-0 flex-col gap-1">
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
                            class="h-4 w-4 shrink-0 text-gray-500 lg:h-5 lg:w-5"
                        />
                        <span class="font-serif text-base lg:text-lg">{{
                            formatDate(order.delivery_date)
                        }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <MapPin
                            class="h-4 w-4 shrink-0 text-gray-500 lg:h-5 lg:w-5"
                        />
                        <span
                            class="min-w-0 font-serif text-base break-words lg:text-lg"
                            >{{ order.details?.address }},
                            {{ order.details?.city }}</span
                        >
                    </div>
                </div>
                <div
                    class="flex shrink-0 items-center justify-between gap-1 sm:flex-col sm:items-end"
                >
                    <p
                        class="font-serif text-lg font-semibold whitespace-nowrap"
                    >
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
                <ErrorAlert message="Nu am putut încărca comenzile." />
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
import ErrorAlert from '../core/ErrorAlert.vue'
import {CalendarDays, MapPin} from 'lucide-vue-next'
import {formatDate, money} from '../../utils/utils.js'
import {getOrderStatusUI} from '../../utils/orderStatus.js'
import {useRouter} from 'vue-router'

const router = useRouter()

const orders = ref([])
const loading = ref(false)
const loadingMore = ref(false)

const page = ref(1)
const lastPage = ref(1)

const hasMore = computed(() => page.value < lastPage.value)

const { generalError, handleApiError } = useFieldErrors()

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
