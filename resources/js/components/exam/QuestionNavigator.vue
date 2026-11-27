<script setup>
defineProps({
    flags: { type: Array, required: true }, // true = sudah dijawab
    current: { type: Number, required: true },
});

defineEmits(['go']);
</script>

<template>
    <div>
        <div class="qnav" role="group" aria-label="Navigasi nomor soal">
            <button
                v-for="(answered, index) in flags"
                :key="index"
                type="button"
                class="qnav__item"
                :class="{ 'is-answered': answered, 'is-current': index === current }"
                :aria-label="`Soal ${index + 1}${answered ? ', sudah dijawab' : ', belum dijawab'}`"
                :aria-current="index === current ? 'true' : undefined"
                @click="$emit('go', index)"
            >
                {{ index + 1 }}
            </button>
        </div>

        <div class="qnav-legend">
            <span><i class="is-answered"></i> Sudah dijawab</span>
            <span><i></i> Belum dijawab</span>
        </div>
    </div>
</template>
