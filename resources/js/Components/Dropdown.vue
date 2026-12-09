<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, useId, watch } from 'vue';

const props = defineProps({
    align: {
        type: String,
        default: 'right',
    },
    width: {
        type: String,
        default: '48',
    },
    contentClasses: {
        type: String,
        default: 'py-1 bg-white',
    },
    autoFlip: {
        type: Boolean,
        default: false,
    },
});

const open = ref(false);
const dropUp = ref(false);
const triggerRef = ref(null);
const menuRef = ref(null);
const menuStyle = ref({ top: 0, left: 0 });
const dropdownId = `dropdown-${useId().replace(/:/g, '')}`;

const syncTriggerState = () => {
    const trigger = triggerRef.value?.querySelector('button, [role="button"], a');
    if (!trigger) return;
    trigger.setAttribute('aria-haspopup', 'menu');
    trigger.setAttribute('aria-expanded', String(open.value));
    trigger.setAttribute('aria-controls', dropdownId);
};

const menuItems = () => Array.from(menuRef.value?.querySelectorAll('[role="menuitem"]') ?? [])
    .filter((item) => !item.hasAttribute('disabled') && item.getAttribute('aria-disabled') !== 'true');

const onMenuKeydown = (event) => {
    const items = menuItems();
    const index = items.indexOf(document.activeElement);
    if (!items.length) return;

    let nextIndex;
    if (event.key === 'ArrowDown') nextIndex = (index + 1 + items.length) % items.length;
    else if (event.key === 'ArrowUp') nextIndex = (index - 1 + items.length) % items.length;
    else if (event.key === 'Home') nextIndex = 0;
    else if (event.key === 'End') nextIndex = items.length - 1;
    else return;

    event.preventDefault();
    items[nextIndex].focus();
};

const GAP = 8;
const EDGE_MARGIN = 8;

let resizeObserver = null;

const close = (restoreFocus = false) => {
    open.value = false;
    if (restoreFocus) nextTick(() => triggerRef.value?.querySelector('button, [role="button"], a')?.focus());
};

const positionMenu = () => {
    if (!triggerRef.value || !menuRef.value) return;

    const triggerRect = triggerRef.value.getBoundingClientRect();
    const menuRect = menuRef.value.getBoundingClientRect();

    const fitsBelow =
        triggerRect.top + triggerRect.height + GAP + menuRect.height + EDGE_MARGIN <= window.innerHeight;
    const fitsAbove = triggerRect.top - GAP - menuRect.height - EDGE_MARGIN >= 0;

    const shouldDropUp = props.autoFlip ? !fitsBelow : false;
    dropUp.value = shouldDropUp;

    const top = shouldDropUp
        ? triggerRect.top - GAP - menuRect.height
        : triggerRect.bottom + GAP;

    let left;
    if (props.align === 'left') {
        left = triggerRect.left;
    } else {
        left = triggerRect.right - menuRect.width;
    }
    left = Math.max(EDGE_MARGIN, Math.min(left, window.innerWidth - menuRect.width - EDGE_MARGIN));

    // Jangan reposition jika menu tak terlihat (sambil ter-flip) agar
    // ResizeObserver tak memicu loop.
    if (menuRect.height === 0) return;
    menuStyle.value = { top, left };
};

const toggle = async () => {
    if (open.value) {
        close();
        return;
    }
    open.value = true;
    await nextTick();
    positionMenu();
    if (menuItems()[0]) menuItems()[0].focus();
    else menuRef.value?.focus();
};

const closeOnKey = (event) => {
    if (event.key === 'Escape' && open.value) {
        event.preventDefault();
        close(true);
    }
};

const closeOnBlur = (event) => {
    if (!open.value) return;
    const menuEl = menuRef.value;
    const triggerEl = triggerRef.value;
    const contains = (node, element) =>
        Boolean(element) && (element === node || element.contains(node));
    if (contains(event.relatedTarget, menuEl) || contains(event.relatedTarget, triggerEl)) return;
    close();
};

// Tutup menu ketika trigger ter-scroll keluar area yang terlihat. Menu
// fixed-position tetap di layar sementara tombolnya hilang - pengalaman
// membingungkan bila dibiarkan terbuka.
const checkTriggerVisibility = () => {
    if (!open.value) return;
    if (!triggerRef.value) {
        close();
        return;
    }
    const rect = triggerRef.value.getBoundingClientRect();
    const visible =
        rect.bottom > 0 &&
        rect.right > 0 &&
        rect.top < window.innerHeight &&
        rect.left < window.innerWidth;
    if (!visible) close();
};

onMounted(() => {
    syncTriggerState();
    document.addEventListener('keydown', closeOnKey, true);
    document.addEventListener('blur', closeOnBlur, true);
    window.addEventListener('resize', checkTriggerVisibility);
    window.addEventListener('scroll', checkTriggerVisibility, { passive: true, capture: true });
    // ResizeObserver memantau tinggi menu; dipicu pertama kali saat menu
    // dirender sehingga auto-flip memakai tinggi nyata, bukan estimasi.
    resizeObserver = new ResizeObserver(() => {
        if (open.value) positionMenu();
    });
});

watch(open, async () => {
    await nextTick();
    syncTriggerState();
});

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnKey, true);
    document.removeEventListener('blur', closeOnBlur, true);
    window.removeEventListener('resize', checkTriggerVisibility);
    window.removeEventListener('scroll', checkTriggerVisibility, true);
    if (resizeObserver && menuRef.value) resizeObserver.unobserve(menuRef.value);
    resizeObserver = null;
});

// Observasi ResizeObserver setelah menu dirender (menuRef terisi saat
// open.value = true).
const observeMenu = () => {
    if (resizeObserver && menuRef.value && open.value) {
        resizeObserver.observe(menuRef.value);
    }
};

const widthClass = computed(() => {
    return {
        48: 'w-48',
    }[props.width.toString()];
});

const alignmentClasses = computed(() => {
    const origin = dropUp.value
        ? (props.align === 'left'
            ? 'ltr:origin-bottom-left rtl:origin-bottom-right'
            : 'ltr:origin-bottom-right rtl:origin-bottom-left')
        : (props.align === 'left'
            ? 'ltr:origin-top-left rtl:origin-top-right'
            : 'ltr:origin-top-right rtl:origin-top-left');
    return origin;
});
</script>

<template>
    <div ref="triggerRef" class="relative">
        <div @click.stop="toggle">
            <slot name="trigger" />
        </div>
    </div>

    <!-- Full Screen Dropdown Overlay -->
    <div
        v-show="open"
        class="fixed inset-0 z-40"
        @click="close"
    ></div>

    <Teleport to="body">
        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition ease-in duration-75"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
            @after-enter="observeMenu"
        >
            <div
                v-show="open"
                :id="dropdownId"
                tabindex="-1"
                role="menu"
                ref="menuRef"
                class="fixed z-[70] rounded-md shadow-lg"
                :class="[widthClass, alignmentClasses]"
                :style="{
                    top: `${menuStyle.top}px`,
                    left: `${menuStyle.left}px`,
                }"
                @click="close"
                @keydown="onMenuKeydown"
            >
                <div
                    class="rounded-md ring-1 ring-black ring-opacity-5"
                    :class="contentClasses"
                >
                    <slot name="content" />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
