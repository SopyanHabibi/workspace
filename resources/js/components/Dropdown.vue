<script setup lang="ts">
import { Check, ChevronDown } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

export interface SelectOption {
    label: string;
    value: string | number | null;
    description?: string;
}

const props = withDefaults(
    defineProps<{
        modelValue: string | number | null;
        options: SelectOption[];
        placeholder?: string;
        disabled?: boolean;
        size?: 'sm' | 'md';
        menuWidth?: number;
    }>(),
    {
        placeholder: 'Select...',
        disabled: false,
        size: 'md',
        menuWidth: 220,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | number | null];
    change: [value: string | number | null];
}>();

const open = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const menuStyle = ref<Record<string, string>>({});

const selectedOption = computed(() =>
    props.options.find((o) => o.value === props.modelValue) ?? null,
);

function updatePosition() {
    if (!triggerRef.value) return;
    const rect = triggerRef.value.getBoundingClientRect();
    const width = Math.max(rect.width, props.menuWidth);
    const clampedWidth = Math.min(width, window.innerWidth - 24);
    const left = Math.min(
        Math.max(12, rect.left),
        window.innerWidth - clampedWidth - 12,
    );
    const estimatedHeight = Math.min(props.options.length * 40 + 12, 260);
    const openUpward =
        window.innerHeight - rect.bottom < estimatedHeight &&
        rect.top > estimatedHeight;

    menuStyle.value = {
        position: 'fixed',
        width: `${clampedWidth}px`,
        left: `${left}px`,
        ...(openUpward
            ? { bottom: `${window.innerHeight - rect.top + 6}px` }
            : { top: `${rect.bottom + 6}px` }),
    };
}

function toggle() {
    if (props.disabled) return;
    if (!open.value) {
        updatePosition();
        open.value = true;
    } else {
        open.value = false;
    }
}

function choose(opt: SelectOption) {
    emit('update:modelValue', opt.value);
    emit('change', opt.value);
    open.value = false;
}

function onKeydown(e: KeyboardEvent) {
    if (e.key === 'Escape') open.value = false;
}

function onViewportChange() {
    if (open.value) updatePosition();
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
    window.addEventListener('resize', onViewportChange);
    window.addEventListener('scroll', onViewportChange, true);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    window.removeEventListener('resize', onViewportChange);
    window.removeEventListener('scroll', onViewportChange, true);
});
</script>

<template>
    <div class="relative inline-block">
        <button
            ref="triggerRef"
            type="button"
            :disabled="disabled"
            @click="toggle"
            class="inline-flex w-full items-center justify-between gap-2 rounded-md border border-slate-200 bg-white text-left text-[#111D35] transition-colors hover:border-[#D4A843]/70 focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25 disabled:cursor-not-allowed disabled:opacity-50"
            :class="size === 'sm' ? 'px-2.5 py-1 text-xs' : 'px-3 py-2 text-sm'"
        >
            <span
                class="truncate"
                :class="selectedOption ? 'font-medium text-[#0F1F42]' : 'text-slate-400'"
            >
                {{ selectedOption?.label ?? placeholder }}
            </span>
            <ChevronDown
                class="h-3.5 w-3.5 shrink-0 text-[#B88B28] transition-transform duration-150"
                :class="{ 'rotate-180': open }"
            />
        </button>

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-100 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="open"
                    class="fixed inset-0 z-[80]"
                    @click="open = false"
                />
            </Transition>

            <Transition
                enter-active-class="transition duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]"
                enter-from-class="opacity-0 -translate-y-1 scale-[0.98]"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 translate-y-0 scale-100"
                leave-to-class="opacity-0 -translate-y-1 scale-[0.98]"
            >
                <div
                    v-if="open"
                    :style="menuStyle"
                    role="listbox"
                    class="z-[90] max-h-60 overflow-y-auto rounded-xl border border-slate-200/90 bg-white p-1 text-[#0F1F42] shadow-2xl shadow-[#0F1F42]/15"
                >
                    <button
                        v-for="opt in options"
                        :key="String(opt.value)"
                        type="button"
                        role="option"
                        :aria-selected="opt.value === modelValue"
                        @click="choose(opt)"
                        class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-xs transition-colors sm:text-sm"
                        :class="
                            opt.value === modelValue
                                ? 'bg-[#0F1F42] font-medium text-[#E0B756]'
                                : 'text-[#111D35] hover:bg-[#FBF8F1]'
                        "
                    >
                        <span class="truncate">{{ opt.label }}</span>
                        <Check
                            v-if="opt.value === modelValue"
                            class="h-3.5 w-3.5 shrink-0 text-[#D4A843]"
                        />
                    </button>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>