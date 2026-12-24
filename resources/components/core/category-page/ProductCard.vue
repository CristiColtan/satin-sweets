<template>
    <RouterLink
        :to="`/produs/${product.slug}`"
        class="product-card group flex flex-col overflow-hidden rounded-2xl border-0 bg-white"
    >
        <div class="relative aspect-square overflow-hidden">
            <img
                v-if="product.media?.[0]?.full_url"
                :alt="product.media[0].alt_text || product.title"
                :src="product.media[0].full_url"
                class="h-full w-full rounded-md object-cover transition-transform duration-300 group-hover:scale-105"
            />
            <div
                v-else
                class="flex h-full w-full items-center justify-center bg-gray-100 text-gray-400"
            >
                <ImageOff class="h-24 w-24" />
            </div>

            <div
                v-if="product.badge"
                class="bg-rosegold-700 absolute top-4 left-4 rounded-full px-2 py-1 text-white"
            >
                <span class="font-serif text-lg">{{ product.badge }}</span>
            </div>

            <button
                aria-label="Adaugă la favorite"
                class="absolute top-4 right-4 bg-white/80 p-1 shadow-lg transition-transform duration-300 hover:scale-105"
                style="border-radius: 100px"
                type="button"
                @click.stop.prevent="$emit('toggle-favorite', product)"
            >
                <Heart
                    :class="
                        store.isFavorite(product.id)
                            ? 'fill-rosegold-700 text-rosegold-700'
                            : 'text-rosegold-700 hover:fill-rosegold-700'
                    "
                    class="h-6 w-6"
                />
            </button>
        </div>

        <div class="flex flex-1 flex-col items-center gap-2">
            <span
                class="text-rosegold-900 mt-4 mb-2 px-2 text-center font-serif text-xl font-medium lg:text-2xl"
            >
                {{ product.title }}
            </span>

            <div
                class="mt-auto pb-1 font-serif text-[17px] text-gray-500 lg:text-lg"
            >
                <span v-if="product.discounted_price" class="font-semibold">
                    {{ product.discounted_price }}
                </span>
                <span
                    :class="{ 'ml-2 line-through': product.discounted_price }"
                    >{{ product.price }}</span
                >
            </div>

            <span
                class="bg-rosegold-500 group-hover:bg-rosegold-700 mx-2 mb-3 px-6 py-2 text-center font-serif text-[17px] font-semibold text-white opacity-90 md:text-lg"
                style="border-radius: 20px"
                >Comandă acum!</span
            >
        </div>
    </RouterLink>
</template>

<script setup>
import {Heart, ImageOff} from 'lucide-vue-next'
import {useAppStore} from '../../../store/index.js'

const store = useAppStore()

defineProps({
    product: { type: Object, required: true },
})
defineEmits(['toggle-favorite'])
</script>

<style scoped>
.product-card {
    box-shadow: 0 0 0 rgba(0, 0, 0, 0);
    transition: box-shadow 0.3s ease-in-out;
}

.product-card:hover {
    box-shadow:
        0 20px 25px -5px rgba(0, 0, 0, 0.1),
        0 10px 10px -5px rgba(0, 0, 0, 0.04);
}
</style>
