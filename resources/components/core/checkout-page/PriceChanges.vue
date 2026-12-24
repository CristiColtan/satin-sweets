<template>
    <div
        v-if="changes.length"
        class="mb-3 rounded bg-yellow-100 p-2 text-center font-sans text-lg text-yellow-800"
    >
        <p v-for="(change, i) in changes" :key="i">
            Prețul pentru {{ change.title }} s-a schimbat:
            {{ money(change.from) }} →
            <span class="font-semibold">{{ money(change.to) }} RON</span>
        </p>
    </div>
</template>

<script setup>
import {money} from '../../../utils/utils.js'

defineProps({
    changes: { type: Array, default: () => [] },
})
</script>
