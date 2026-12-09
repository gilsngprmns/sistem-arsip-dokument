<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, useId, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);
const dialog = ref();
const showSlot = ref(props.show);
const modalId = `modal-${useId().replace(/:/g, '')}`;
let returnFocusElement = null;
let previousBodyOverflow = '';
let closeTimer = null;

const modalTitle = () => dialog.value?.querySelector('[data-modal-title], h1, h2, h3, h4, h5, h6');

const syncAccessibleName = () => {
    const title = modalTitle();
    if (title) {
        if (!title.id) title.id = `${modalId}-title`;
        if (!title.hasAttribute('tabindex')) title.setAttribute('tabindex', '-1');
        dialog.value?.setAttribute('aria-labelledby', title.id);
    } else {
        dialog.value?.setAttribute('aria-label', 'Dialog');
    }

    const description = dialog.value?.querySelector('[data-modal-description], p');
    if (description) {
        if (!description.id) description.id = `${modalId}-description`;
        dialog.value?.setAttribute('aria-describedby', description.id);
    } else {
        dialog.value?.removeAttribute('aria-describedby');
    }
};

const openDialog = async () => {
    if (!dialog.value) return;
    if (!dialog.value.open) {
        returnFocusElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        showSlot.value = true;
        await nextTick();
        if (!props.show) return;
        dialog.value.showModal();
    }

    syncAccessibleName();
    await nextTick();
    (modalTitle() ?? dialog.value.querySelector('[data-modal-panel]'))?.focus();
};

const restoreFocus = () => {
    if (returnFocusElement?.isConnected) returnFocusElement.focus();
    returnFocusElement = null;
};

watch(
    () => props.show,
    async (isShowing) => {
        clearTimeout(closeTimer);
        if (isShowing) {
            await openDialog();
        } else {
            document.body.style.overflow = previousBodyOverflow;
            closeTimer = setTimeout(() => {
                if (dialog.value?.open) dialog.value.close();
                showSlot.value = false;
                restoreFocus();
            }, 200);
        }
    },
);

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

const handleCancel = (event) => {
    event.preventDefault();
    close();
};

onMounted(() => {
    if (props.show) openDialog();
});

onUnmounted(() => {
    clearTimeout(closeTimer);
    document.body.style.overflow = previousBodyOverflow;
    restoreFocus();
});

const maxWidthClass = computed(() => {
    return {
        sm: 'sm:max-w-sm',
        md: 'sm:max-w-md',
        lg: 'sm:max-w-lg',
        xl: 'sm:max-w-xl',
        '2xl': 'sm:max-w-2xl',
    }[props.maxWidth];
});
</script>

<template>
    <dialog
        :id="modalId"
        class="z-50 m-0 min-h-full min-w-full overflow-y-auto bg-transparent backdrop:bg-transparent"
        ref="dialog"
        @cancel="handleCancel"
    >
        <div
            class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0"
            scroll-region
        >
            <Transition
                enter-active-class="ease-out duration-300"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="ease-in duration-200"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-show="show"
                    class="fixed inset-0 transform transition-all"
                    @click="close"
                >
                    <div
                        class="absolute inset-0 bg-gray-500 opacity-75"
                    />
                </div>
            </Transition>

            <Transition
                enter-active-class="ease-out duration-300"
                enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                leave-active-class="ease-in duration-200"
                leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            >
                <div
                    v-show="show"
                    data-modal-panel
                    tabindex="-1"
                    class="mb-6 flex max-h-[90dvh] transform flex-col overflow-hidden rounded-lg bg-white shadow-xl transition-all sm:mx-auto sm:w-full"
                    :class="maxWidthClass"
                >
                    <div class="flex-1 overflow-y-auto">
                        <slot v-if="showSlot" />
                    </div>
                </div>
            </Transition>
        </div>
    </dialog>
</template>
