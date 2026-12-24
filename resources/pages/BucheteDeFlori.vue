<template>
    <NotFound v-if="notFound" />
    <div v-else class="mx-auto mt-1 mb-10 max-w-11/12 sm:mt-5 sm:max-w-10/12">
        <!--breadcrumb-->
        <div
            class="flex flex-wrap items-center gap-2 border-b border-b-gray-400"
        >
            <RouterLink class="group flex items-center" to="/">
                <ChevronLeft
                    class="group-hover:text-rosegold-500 text-rosegold-700 h-6 w-6"
                />
                <span
                    class="group-hover:text-rosegold-500 text-rosegold-700 font-serif text-lg"
                    >Acasă</span
                >
            </RouterLink>
            <span class="font-serif text-lg font-semibold text-gray-500"
                >/</span
            >
            <RouterLink
                :class="{ 'font-semibold': !slug }"
                class="text-rosegold-700 hover:text-rosegold-500 font-serif text-lg"
                to="/buchete-de-flori"
                >Buchete de flori</RouterLink
            >
            <template v-if="category">
                <span class="font-serif text-lg font-semibold text-gray-500"
                    >/</span
                >
                <span
                    class="text-rosegold-700 font-serif text-lg font-semibold"
                    >{{ category.name }}</span
                >
            </template>
        </div>

        <!--titlu-->
        <div class="mt-6 text-center">
            <div class="mb-1 flex items-center justify-center gap-4">
                <div class="w-full border-b-2"></div>
                <h1
                    class="font-serif text-3xl font-bold text-nowrap text-gray-800"
                >
                    {{ category?.name ?? 'Buchete de flori' }}
                </h1>
                <div class="w-full border-b-2"></div>
            </div>
            <p class="font-serif text-xl text-gray-600">
                Buchete pline de rafinament pentru momentele speciale
            </p>
        </div>

        <!--categorii-->
        <nav
            aria-label="Categorii"
            class="mt-3 flex gap-2 overflow-x-auto p-1 [scrollbar-width:none] sm:flex-wrap sm:justify-center"
        >
            <RouterLink
                v-for="link in categoryLinks"
                :key="link.to"
                :aria-current="link.active ? 'page' : null"
                :class="
                    link.active
                        ? 'bg-rosegold-700 text-white'
                        : 'hover:outline-rosegold-500 bg-white text-gray-600 hover:outline-2'
                "
                :to="{ path: link.to, query: route.query }"
                class="shrink-0 px-3 py-1 font-serif text-lg whitespace-nowrap transition-colors duration-300"
                style="border-radius: 100px"
                >{{ link.name }}</RouterLink
            >
        </nav>

        <!--sortare-->
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
            <p class="font-serif text-lg text-gray-600">
                <template v-if="total !== null">{{ totalLabel }}</template>
            </p>
            <div class="flex items-center gap-2">
                <label class="font-serif text-lg text-gray-600" for="sort"
                    >Sortează:</label
                >
                <select
                    id="sort"
                    :value="sort"
                    class="focus:ring-rosegold-500 hover:ring-rosegold-500 rounded-lg border border-gray-300 bg-gray-50 hover:ring-1"
                    name="sort"
                    style="font-size: 15px"
                    @change="changeSort($event.target.value)"
                >
                    <option
                        v-for="(option, key) in sortOptions"
                        :key="key"
                        :value="key"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
        </div>

        <!--produse-->
        <div
            v-if="products.length"
            :class="{ 'opacity-60': loading }"
            class="mt-3 grid grid-cols-2 gap-4 py-2 transition-opacity lg:grid-cols-3 lg:gap-10 xl:grid-cols-4"
        >
            <ProductCard
                v-for="product in products"
                :key="product.id"
                :product="product"
                @toggle-favorite="onToggleFavorite"
            />
        </div>
        <Spinner v-else-if="loading" text="Se încarcă..." />
        <p
            v-else-if="total === 0"
            class="py-12 text-center font-serif text-xl text-gray-600"
        >
            Nu avem încă buchete în această categorie.
        </p>

        <ErrorAlert :message="generalError || ''" />

        <div
            v-if="(hasMore && products.length) || generalError"
            class="mt-6 flex justify-center"
        >
            <button
                :disabled="loading"
                class="flex rounded-lg border border-gray-300 bg-gray-50 px-3 py-1 hover:bg-gray-100 disabled:opacity-60"
                type="button"
                @click="products.length ? fetchProducts(page + 1) : load()"
            >
                <span class="font-serif text-lg">{{
                    loading
                        ? 'Se încarcă...'
                        : generalError
                          ? 'Încearcă din nou'
                          : 'Încarcă mai multe'
                }}</span>
            </button>
        </div>
    </div>
</template>

<script setup>
import {computed, ref, watch} from 'vue'
import {useRoute, useRouter} from 'vue-router'
import {ChevronLeft} from 'lucide-vue-next'
import axiosClient from '../js/axios.js'
import {useAppStore} from '../store/index.js'
import {useFieldErrors} from '../utils/useFieldErrors.js'
import {slugify} from '../utils/utils.js'
import ErrorAlert from '../components/core/ErrorAlert.vue'
import Spinner from '../components/core/Spinner.vue'
import ProductCard from '../components/core/category-page/ProductCard.vue'
import NotFound from './NotFound.vue'

const BOUQUETS_CATEGORY_ID = 1

const route = useRoute()
const router = useRouter()
const store = useAppStore()
const { generalError, handleApiError } = useFieldErrors()

/* -------------- categorii --------------- */
const slug = computed(() => route.params.slug || null)
const category = computed(() =>
    store.bouquetCategories.find((c) => slugify(c.name) === slug.value),
)
const categoryLinks = computed(() => [
    { name: 'Toate', to: '/buchete-de-flori', active: !slug.value },
    ...store.visibleCategories.map((c) => ({
        name: c.name,
        to: `/categorie/${slugify(c.name)}`,
        active: c.id === category.value?.id,
    })),
])

/* -------------- sortare --------------- */
const sortOptions = {
    noi: { label: 'Cele mai noi', field: 'created_at', direction: 'desc' },
    'pret-crescator': {
        label: 'Preț crescător',
        field: 'final_price',
        direction: 'asc',
    },
    'pret-descrescator': {
        label: 'Preț descrescător',
        field: 'final_price',
        direction: 'desc',
    },
}
const sort = computed(() =>
    Object.hasOwn(sortOptions, route.query.sort ?? '')
        ? route.query.sort
        : 'noi',
)

function changeSort(value) {
    router.replace({ query: value === 'noi' ? {} : { sort: value } })
}

/* -------------- produse --------------- */
const products = ref([])
const page = ref(1)
const total = ref(null)
const hasMore = ref(false)
const loading = ref(false)
const notFound = ref(false)

const totalLabel = computed(() => {
    const n = total.value
    if (n === 1) return '1 buchet'
    const rest = n % 100
    return n === 0 || (rest > 0 && rest < 20)
        ? `${n} buchete`
        : `${n} de buchete`
})

let lastRequest = 0
async function fetchProducts(targetPage = 1) {
    const request = ++lastRequest
    loading.value = true
    generalError.value = null

    try {
        // categoria din adresă se caută în lista de categorii
        if (slug.value) {
            await store.fetchBouquetCategories()
            if (request !== lastRequest) return

            notFound.value = !category.value
            if (notFound.value) return
        }

        const { data } = await axiosClient.get('/products', {
            params: {
                ...(slug.value
                    ? { category_id: category.value.id }
                    : { top_category_id: BOUQUETS_CATEGORY_ID }),
                sort_field: sortOptions[sort.value].field,
                sort_direction: sortOptions[sort.value].direction,
                per_page: 12,
                page: targetPage,
            },
        })
        // între timp clientul a ales altă categorie
        if (request !== lastRequest) return

        products.value =
            targetPage === 1 ? data.data : [...products.value, ...data.data]
        page.value = data.current_page
        total.value = data.total
        hasMore.value = data.current_page < data.last_page
    } catch (err) {
        if (request === lastRequest) handleApiError(err)
    } finally {
        if (request === lastRequest) loading.value = false
    }
}

function load() {
    return fetchProducts(1)
}

watch(
    slug,
    () => {
        products.value = []
        total.value = null
        hasMore.value = false
        notFound.value = false
        load()
    },
    { immediate: true },
)
watch(sort, load)

function onToggleFavorite(product) {
    store.toggleFavorite(product).catch((err) => {
        console.error('Eroare toggle favorite', err)
        handleApiError(err)
    })
}
</script>
