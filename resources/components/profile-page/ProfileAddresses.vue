<template>
    <div>
        <!--header-->
        <div class="mb-3 flex items-center justify-between">
            <p
                class="font-serif text-2xl font-medium text-gray-900 sm:text-2xl"
            >
                {{ formTitle }}
            </p>

            <template v-if="!isFormOpen">
                <button
                    class="hover:bg-rosegold-300 rounded-lg border border-gray-300 bg-gray-50 px-4 py-1"
                    type="button"
                    @click="openForm()"
                >
                    <span class="font-sans text-[15px] sm:text-lg">Adaugă</span>
                </button>
            </template>

            <template v-else>
                <div class="flex -translate-y-1 gap-2">
                    <button
                        :disabled="saving"
                        class="hover:bg-rosegold-700 bg-rosegold-500 rounded-lg border border-gray-300 px-2 py-1 text-white disabled:opacity-60 sm:px-4"
                        type="button"
                        @click="saveAddress"
                    >
                        <span
                            class="font-sans text-[15px] font-medium sm:text-lg"
                            >Salvează</span
                        >
                    </button>
                    <button
                        :disabled="saving"
                        class="rounded-lg border border-gray-300 bg-gray-50 px-2 py-1 hover:bg-gray-100 sm:px-4"
                        type="button"
                        @click="closeForm"
                    >
                        <span class="font-sans text-[15px] sm:text-lg"
                            >Anulează</span
                        >
                    </button>
                </div>
            </template>
        </div>

        <!--formular-->
        <div
            v-if="isFormOpen"
            class="grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-4"
        >
            <div
                v-for="field in fields"
                :key="field.name"
                :class="{ 'md:col-span-2': field.wide }"
            >
                <label :for="field.name" class="font-serif text-lg">
                    {{ field.label }}
                    <span class="text-red-600">*</span>
                </label>
                <select
                    v-if="field.name === 'state'"
                    id="state"
                    v-model="formData.state"
                    class="focus:ring-rosegold-500 hover:ring-rosegold-500 mt-1 w-full flex-1 rounded-lg border border-gray-300 bg-gray-50 hover:ring-1"
                    name="state"
                    style="font-size: 15px"
                    @change="formErrors.state = null"
                >
                    <option disabled value="">Selectează județul</option>
                    <option
                        v-for="state in states"
                        :key="state.code"
                        :value="state.name"
                    >
                        {{ state.name }}
                    </option>
                </select>
                <input
                    v-else
                    :id="field.name"
                    v-model="formData[field.name]"
                    :name="field.name"
                    class="focus:ring-rosegold-500 hover:ring-rosegold-500 mt-1 w-full flex-1 rounded-lg border border-gray-300 bg-gray-50 hover:ring-1"
                    style="font-size: 15px"
                    type="text"
                    @input="formErrors[field.name] = null"
                />
                <p
                    v-if="formErrors[field.name]"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ formErrors[field.name] }}
                </p>
            </div>

            <div
                v-if="canSetDefault"
                class="flex items-center gap-2 md:col-span-2"
            >
                <input
                    id="is_default"
                    v-model="formData.is_default"
                    class="text-rosegold-700 focus:ring-rosegold-500 h-5 w-5 rounded border-gray-300"
                    name="is_default"
                    type="checkbox"
                />
                <label class="font-serif text-lg" for="is_default"
                    >Folosește ca adresă implicită</label
                >
            </div>
        </div>

        <!--lista-->
        <template v-else>
            <Spinner v-if="loading" text="Se încarcă..." />
            <div v-else class="flex flex-col items-center space-y-3">
                <div
                    v-for="address in addresses"
                    :key="address.id"
                    class="flex w-full flex-col gap-2 rounded-lg border border-gray-200 bg-white/40 px-3 py-2 hover:bg-white/60 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
                >
                    <div class="flex min-w-0 flex-col gap-1">
                        <p class="font-serif text-lg font-semibold break-words">
                            {{ address.last_name }} {{ address.first_name }}
                        </p>
                        <span
                            v-if="address.is_default"
                            class="bg-rosegold-100 text-rosegold-900 border-rosegold-500 self-start rounded-full border px-2 py-0.5 text-sm font-semibold"
                        >
                            Implicită
                        </span>
                        <div class="flex items-center gap-2">
                            <MapPin
                                class="h-4 w-4 shrink-0 text-gray-500 lg:h-5 lg:w-5"
                            />
                            <span
                                class="min-w-0 font-serif text-base break-words lg:text-lg"
                                >{{ address.address }}, {{ address.city }},
                                {{ address.state }}, {{ address.zipcode }}</span
                            >
                        </div>
                        <div class="flex items-center gap-2">
                            <Phone
                                class="h-4 w-4 shrink-0 text-gray-500 lg:h-5 lg:w-5"
                            />
                            <span class="font-serif text-base lg:text-lg">{{
                                formatPhone(address.phone_number)
                            }}</span>
                        </div>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <button
                            class="hover:bg-rosegold-300 rounded-lg border border-gray-300 bg-gray-50 px-2 py-1"
                            type="button"
                            @click="openForm(address)"
                        >
                            <span class="font-serif text-lg">Editează</span>
                        </button>
                        <button
                            class="rounded-lg border border-red-600 px-2 py-1 text-red-600 transition-colors hover:bg-red-100"
                            type="button"
                            @click="askDelete(address)"
                        >
                            <span class="font-serif text-lg">Șterge</span>
                        </button>
                    </div>
                </div>
                <p
                    v-if="!addresses.length && !generalError"
                    class="py-2 font-serif text-lg text-gray-600"
                >
                    Nu ai încă nicio adresă salvată.
                </p>
            </div>
        </template>
        <ErrorAlert :message="generalError" />

        <ConfirmModal
            v-model="confirmOpen"
            :loading="deleting"
            :message="`Adresa „${toDelete?.address}” va fi ștearsă din contul tău.`"
            cancelText="Renunță"
            confirmText="Da, șterge"
            loadingText="Se șterge..."
            title="Ștergi adresa?"
            @confirm="confirmDelete"
        />
    </div>
</template>

<script setup>
import {computed, onMounted, reactive, ref} from 'vue'
import {MapPin, Phone} from 'lucide-vue-next'
import axiosClient from '../../js/axios.js'
import {useAppStore} from '../../store/index.js'
import {useFieldErrors} from '../../utils/useFieldErrors.js'
import {extractApiError} from '../../utils/apiError.js'
import {useToast} from '../../utils/myToast.js'
import {formatPhone} from '../../utils/utils.js'
import ConfirmModal from '../core/ConfirmModal.vue'
import ErrorAlert from '../core/ErrorAlert.vue'
import Spinner from '../core/Spinner.vue'

const store = useAppStore()
const { showToast } = useToast()
const { formErrors, generalError, handleApiError } = useFieldErrors()

const fields = [
    { name: 'last_name', label: 'Nume' },
    { name: 'first_name', label: 'Prenume' },
    { name: 'email', label: 'E-mail' },
    { name: 'phone_number', label: 'Telefon' },
    { name: 'state', label: 'Județ' },
    { name: 'city', label: 'Oraș / Sat' },
    { name: 'zipcode', label: 'Cod poștal' },
    { name: 'address', label: 'Adresă', wide: true },
]

const addresses = ref([])
const states = ref([])
const loading = ref(false)

/* -------------- lista --------------- */
async function fetchAddresses() {
    loading.value = true
    try {
        const { data } = await axiosClient.get('/addresses')
        addresses.value = data
    } catch (err) {
        handleApiError(err)
    } finally {
        loading.value = false
    }
}

async function fetchCounties() {
    try {
        const { data } = await axiosClient.get('/countries/RO/states')
        states.value = data
    } catch (err) {
        handleApiError(err)
    }
}

onMounted(() => {
    fetchAddresses()
    fetchCounties()
})

/* -------------- formular --------------- */
const isFormOpen = ref(false)
const editing = ref(null)
const saving = ref(false)
const formData = reactive({ is_default: false })

const formTitle = computed(() => {
    if (!isFormOpen.value) return 'Adrese livrare'
    return editing.value ? 'Editează adresa' : 'Adresă nouă'
})

// prima adresă devine automat implicită, iar cea implicită se schimbă alegând alta
const canSetDefault = computed(
    () => addresses.value.length > 0 && !editing.value?.is_default,
)

function openForm(address = null) {
    const source = address ?? store.user.data ?? {}

    editing.value = address
    formErrors.value = {}
    generalError.value = null
    fields.forEach(({ name }) => (formData[name] = source[name] ?? ''))
    formData.is_default = address?.is_default ?? false
    isFormOpen.value = true
}

function closeForm() {
    isFormOpen.value = false
    editing.value = null
    formErrors.value = {}
    generalError.value = null
}

async function saveAddress() {
    if (saving.value) return
    saving.value = true
    formErrors.value = {}
    generalError.value = null

    try {
        if (editing.value) {
            await axiosClient.put(`/addresses/${editing.value.id}`, formData)
        } else {
            await axiosClient.post('/addresses', formData)
        }
        showToast('Adresa a fost salvată.')
        closeForm()
        await fetchAddresses()
    } catch (err) {
        handleApiError(err)
    } finally {
        saving.value = false
    }
}

/* -------------- stergere --------------- */
const confirmOpen = ref(false)
const toDelete = ref(null)
const deleting = ref(false)

function askDelete(address) {
    toDelete.value = address
    confirmOpen.value = true
}

async function confirmDelete() {
    if (deleting.value) return
    deleting.value = true

    try {
        await axiosClient.delete(`/addresses/${toDelete.value.id}`)
        showToast('Adresa a fost ștearsă.')
        await fetchAddresses()
    } catch (err) {
        showToast(extractApiError(err).message, 'error')
    } finally {
        deleting.value = false
        confirmOpen.value = false
    }
}
</script>

<style scoped>
input:hover {
    -webkit-box-shadow: none;
    -moz-box-shadow: none;
}
</style>
