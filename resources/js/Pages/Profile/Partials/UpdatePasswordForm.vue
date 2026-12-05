<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppIcon from '@/Components/AppIcon.vue';
import { usePasswordStrength } from '@/composables/usePasswordStrength';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showPasswordConfirm = ref(false);

const { passwordStrength } = usePasswordStrength();
const newPasswordStrength = computed(() => passwordStrength(form.password));

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-semibold text-brand-navy">
                Ubah kata sandi
            </h2>

            <p class="mt-1 text-sm leading-7 text-slate-500">
                Gunakan kata sandi yang kuat dan jangan dibagikan kepada petugas lain.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-6">
            <div>
                <InputLabel for="current_password" value="Kata sandi saat ini" />
                <div class="relative mt-1">
                    <TextInput
                        id="current_password"
                        ref="currentPasswordInput"
                        v-model="form.current_password"
                        :type="showCurrentPassword ? 'text' : 'password'"
                        class="block w-full rounded-lg pr-11"
                        autocomplete="current-password"
                    />
                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-700"
                        :title="showCurrentPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        :aria-label="showCurrentPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        @click="showCurrentPassword = !showCurrentPassword"
                    >
                        <AppIcon v-if="!showCurrentPassword" name="eye" :size="20" :stroke-width="1.8" class="h-5 w-5" decorative />
                        <AppIcon v-else name="eye-off" :size="20" :stroke-width="1.8" class="h-5 w-5" decorative />
                    </button>
                </div>
                <InputError
                    :message="form.errors.current_password"
                    class="mt-2"
                />
            </div>

            <div>
                <InputLabel for="password" value="Kata sandi baru" />
                <div class="relative mt-1">
                    <TextInput
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        :type="showNewPassword ? 'text' : 'password'"
                        class="block w-full rounded-lg pr-11"
                        autocomplete="new-password"
                    />
                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-700"
                        :title="showNewPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        :aria-label="showNewPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        @click="showNewPassword = !showNewPassword"
                    >
                        <AppIcon v-if="!showNewPassword" name="eye" :size="20" :stroke-width="1.8" class="h-5 w-5" decorative />
                        <AppIcon v-else name="eye-off" :size="20" :stroke-width="1.8" class="h-5 w-5" decorative />
                    </button>
                </div>
                <!-- Indikator kekuatan kata sandi -->
                <div class="mt-1.5">
                    <div v-if="form.password" class="flex items-center gap-2">
                        <div class="flex flex-1 gap-0.5">
                            <div class="h-1 flex-1 rounded-full" :class="newPasswordStrength.level >= 1 ? newPasswordStrength.color : 'bg-slate-200'" />
                            <div class="h-1 flex-1 rounded-full" :class="newPasswordStrength.level >= 2 ? newPasswordStrength.color : 'bg-slate-200'" />
                            <div class="h-1 flex-1 rounded-full" :class="newPasswordStrength.level >= 3 ? newPasswordStrength.color : 'bg-slate-200'" />
                        </div>
                        <span class="text-xs font-medium" :class="{
                            'text-rose-600': newPasswordStrength.level === 1,
                            'text-amber-600': newPasswordStrength.level === 2,
                            'text-emerald-600': newPasswordStrength.level === 3,
                        }">{{ newPasswordStrength.label }}</span>
                    </div>
                    <p v-else class="text-xs text-slate-500">Wajib minimal 10 karakter, huruf besar &amp; kecil, angka, serta karakter unik (!@#$...).</p>
                </div>
                <InputError :message="form.errors.password" class="mt-2" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Konfirmasi kata sandi baru"
                />
                <div class="relative mt-1">
                    <TextInput
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showPasswordConfirm ? 'text' : 'password'"
                        class="block w-full rounded-lg pr-11"
                        autocomplete="new-password"
                    />
                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-700"
                        :title="showPasswordConfirm ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        :aria-label="showPasswordConfirm ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        @click="showPasswordConfirm = !showPasswordConfirm"
                    >
                        <AppIcon v-if="!showPasswordConfirm" name="eye" :size="20" :stroke-width="1.8" class="h-5 w-5" decorative />
                        <AppIcon v-else name="eye-off" :size="20" :stroke-width="1.8" class="h-5 w-5" decorative />
                    </button>
                </div>
                <InputError
                    :message="form.errors.password_confirmation"
                    class="mt-2"
                />
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Simpan</PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-slate-500"
                    >
                        Tersimpan.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
