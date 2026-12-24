import {computed, ref, watch} from 'vue'
import {useAppStore} from '../store/index.js'
import {extractApiError} from './apiError.js'
import {useToast} from './myToast.js'

// Totalurile vin de la backend, ca suma din coș să fie mereu cea din comandă.
export function useCartQuote() {
    const store = useAppStore()
    const { showToast } = useToast()

    const priceChanges = ref([]) // [{ title, from, to }]
    const quoteError = ref(null)

    const transport = computed(() => store.cartQuote?.transport ?? null)
    const discount = computed(() => store.cartQuote?.discount ?? 0)
    const total = computed(() => store.cartQuote?.total ?? null)
    const untilFreeTransport = computed(
        () => store.cartQuote?.until_free_transport ?? 0,
    )
    const hasUnavailable = computed(() =>
        store.cart.items.some((item) => item.unavailable),
    )

    function applyQuote(quote, items = [...store.cart.items]) {
        priceChanges.value.push(...store.applyCartQuote(quote, items))

        if (quote.coupon_message) {
            showToast(quote.coupon_message, 'error')
            store.clearCoupon()
        }
    }

    let lastRequest = 0
    async function refreshQuote() {
        const request = ++lastRequest
        const items = [...store.cart.items]
        quoteError.value = null

        if (!items.length) {
            store.cartQuote = null
            return
        }

        try {
            const quote = await store.fetchCartQuote()
            // între timp coșul s-a schimbat și urmează alt răspuns
            if (request === lastRequest) applyQuote(quote, items)
        } catch (err) {
            if (request !== lastRequest) return
            store.cartQuote = null
            quoteError.value = extractApiError(err).message
        }
    }

    watch(
        () => [
            store.couponCode,
            ...store.cart.items.map((i) => `${i.product_id}:${i.quantity}`),
        ],
        refreshQuote,
        { immediate: true },
    )

    return {
        transport,
        discount,
        total,
        untilFreeTransport,
        hasUnavailable,
        priceChanges,
        quoteError,
        applyQuote,
        refreshQuote,
    }
}
