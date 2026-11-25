<script setup>
import FormField from '@/components/common/FormField.vue';
import { moveItem } from '@/utils/list';
import { uid } from '@/utils/uid';

const props = defineProps({
    form: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
});

const MAX_MISSIONS = 10;

function addMission() {
    if (props.form.mission.length < MAX_MISSIONS) {
        props.form.mission.push({ uid: uid(), text: '' });
    }
}

function missionError() {
    const key = Object.keys(props.errors).find((k) => k === 'mission' || k.startsWith('mission.'));
    return key ? props.errors[key][0] : '';
}
</script>

<template>
    <div>
        <section class="panel__section">
            <h2 class="panel__title">Visi</h2>
            <p class="panel__lead">Kosongkan untuk menyembunyikan kartu visi di halaman publik.</p>

            <FormField label="Teks visi" for-id="vision" :error="errors.vision?.[0]">
                <textarea id="vision" v-model="form.vision" class="form-control" maxlength="600" rows="4"></textarea>
            </FormField>
        </section>

        <section class="panel__section">
            <h2 class="panel__title">Misi</h2>
            <p class="panel__lead">Maksimal {{ MAX_MISSIONS }} poin. Baris kosong diabaikan saat dipublikasikan.</p>

            <p v-if="missionError()" class="form-error">{{ missionError() }}</p>

            <div class="item-list">
                <div v-for="(item, index) in form.mission" :key="item.uid" class="row-input">
                    <span class="item-card__number">{{ index + 1 }}</span>
                    <input v-model="item.text" class="form-control" maxlength="300" :aria-label="`Misi ${index + 1}`" />
                    <button type="button" class="icon-btn" :disabled="index === 0" aria-label="Naikkan" @click="moveItem(form.mission, index, -1)">
                        <i class="bi bi-arrow-up"></i>
                    </button>
                    <button type="button" class="icon-btn" :disabled="index === form.mission.length - 1" aria-label="Turunkan" @click="moveItem(form.mission, index, 1)">
                        <i class="bi bi-arrow-down"></i>
                    </button>
                    <button type="button" class="icon-btn icon-btn--danger" aria-label="Hapus" @click="form.mission.splice(index, 1)">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>

            <button type="button" class="btn btn--ghost btn--sm add-row" :disabled="form.mission.length >= MAX_MISSIONS" @click="addMission">
                <i class="bi bi-plus-lg"></i> Tambah misi
            </button>
        </section>
    </div>
</template>
