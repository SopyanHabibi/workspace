<script setup lang="ts">
import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string | null;
        placeholder?: string;
        withTime?: boolean;
    }>(),
    { placeholder: 'Select date', withTime: false },
);

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

// ---------- Konstanta ----------
const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
];
const weekdays = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];
const hours = Array.from({ length: 24 }, (_, i) => i);

const navBtnClass =
    'rounded-lg p-1.5 text-slate-600 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42]';
const selectClass =
    'h-8 rounded-lg border border-slate-300 bg-white px-2 text-sm text-[#0F1F42] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30';

// ---------- Helper ----------
const pad = (n: number) => String(n).padStart(2, '0');
const toISO = (y: number, m: number, d: number) => `${y}-${pad(m + 1)}-${pad(d)}`; // m dimulai dari 0

function parse(value: string | null) {
    if (!value) return null;
    const [y, m, d] = value.slice(0, 10).split('-').map(Number);
    return y && m && d ? { y, m: m - 1, d } : null;
}

// ---------- State ----------
const now = new Date();
const todayISO = toISO(now.getFullYear(), now.getMonth(), now.getDate());

const open = ref(false);
const root = ref<HTMLElement | null>(null);
const view = ref({ y: now.getFullYear(), m: now.getMonth() });

// ---------- Computed ----------
const selected = computed(() => parse(props.modelValue));
const selectedISO = computed(() => (props.modelValue ? props.modelValue.slice(0, 10) : null));

const timePart = computed(() =>
    props.modelValue && props.modelValue.length > 10 ? props.modelValue.slice(11, 16) : '17:00',
);
const hour = computed(() => Number(timePart.value.slice(0, 2)));
const minute = computed(() => Number(timePart.value.slice(3, 5)));

const minutes = computed(() => {
    const list = Array.from({ length: 12 }, (_, i) => i * 5);
    return list.includes(minute.value) ? list : [...list, minute.value].sort((a, b) => a - b);
});

const label = computed(() => {
    const s = selected.value;
    if (!s) return props.placeholder;

    const date = new Date(s.y, s.m, s.d).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

    return props.withTime ? `${date}, ${timePart.value}` : date;
});

const cells = computed(() => {
    const { y, m } = view.value;
    const offset = (new Date(y, m, 1).getDay() + 6) % 7; // minggu dimulai hari Senin
    const daysInMonth = new Date(y, m + 1, 0).getDate();
    const list: { iso: string | null; day: number | null }[] = [];

    for (let i = 0; i < offset; i++) list.push({ iso: null, day: null });
    for (let d = 1; d <= daysInMonth; d++) list.push({ iso: toISO(y, m, d), day: d });

    return list;
});

// ---------- Aksi ----------
function emitValue(iso: string, h = hour.value, m = minute.value) {
    emit('update:modelValue', props.withTime ? `${iso}T${pad(h)}:${pad(m)}` : iso);
}

function currentISO() {
    const s = selected.value;
    return s ? toISO(s.y, s.m, s.d) : todayISO;
}

function setTime(h: number, m: number) {
    emitValue(currentISO(), h, m);
}

function shiftMonth(delta: number) {
    const d = new Date(view.value.y, view.value.m + delta, 1);
    view.value = { y: d.getFullYear(), m: d.getMonth() };
}

function pick(iso: string) {
    emitValue(iso);

    // Dalam mode jam, popup tetap terbuka supaya jam bisa diatur
    if (!props.withTime) {
        open.value = false;
    }
}

function clear() {
    emit('update:modelValue', '');
    open.value = false;
}

function dayClasses(iso: string): string[] {
    const isSelected = iso === selectedISO.value;

    return [
        isSelected ? 'bg-[#0F1F42] font-semibold text-[#D4A843]' : 'text-[#0F1F42] hover:bg-[#FBF8F1]',
        iso === todayISO && !isSelected ? 'border border-[#D4A843] font-semibold text-[#9A721C]' : '',
    ];
}

// ---------- Tutup popup (listener hanya dipasang saat popup terbuka) ----------
function onOutside(e: MouseEvent) {
    if (root.value && !root.value.contains(e.target as Node)) {
        open.value = false;
    }
}

function onKey(e: KeyboardEvent) {
    if (e.key === 'Escape') open.value = false;
}

watch(open, (isOpen) => {
    if (isOpen) {
        // Tampilkan bulan dari tanggal terpilih (atau bulan ini)
        view.value = {
            y: selected.value?.y ?? now.getFullYear(),
            m: selected.value?.m ?? now.getMonth(),
        };
        document.addEventListener('mousedown', onOutside);
        document.addEventListener('keydown', onKey);
    } else {
        document.removeEventListener('mousedown', onOutside);
        document.removeEventListener('keydown', onKey);
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onOutside);
    document.removeEventListener('keydown', onKey);
});
</script>

<template>
    <div ref="root" class="relative inline-block">
        <button
            type="button"
            @click="open = !open"
            aria-haspopup="dialog"
            :aria-expanded="open"
            class="flex h-11! items-center gap-2.5 rounded-lg border bg-white px-3.5 text-sm transition-all focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
            :class="
                open
                    ? 'border-[#D4A843] ring-2 ring-[#D4A843]/30'
                    : 'border-slate-300 hover:border-[#D4A843]/70 hover:bg-[#FBF8F1]/60'
            "
        >
            <CalendarDays class="h-4 w-4 shrink-0 text-[#B88B28]" />
            <span :class="selected ? 'font-medium text-[#0F1F42]' : 'text-slate-400'">
                {{ label }}
            </span>
        </button>

        <div
            v-if="open"
            role="dialog"
            class="absolute left-0 top-full z-50 mt-2 w-72 rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-xl shadow-[#0F1F42]/10"
        >
            <!-- Navigasi bulan -->
            <div class="mb-2.5 flex items-center justify-between">
                <button type="button" @click="shiftMonth(-1)" aria-label="Previous month" :class="navBtnClass">
                    <ChevronLeft class="h-4 w-4" />
                </button>
                <p class="font-serif text-sm font-semibold text-[#0F1F42]">
                    {{ monthNames[view.m] }} {{ view.y }}
                </p>
                <button type="button" @click="shiftMonth(1)" aria-label="Next month" :class="navBtnClass">
                    <ChevronRight class="h-4 w-4" />
                </button>
            </div>

            <!-- Hari -->
            <div class="mb-1 grid grid-cols-7 text-center text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                <span v-for="w in weekdays" :key="w" class="py-1">{{ w }}</span>
            </div>

            <!-- Tanggal -->
            <div class="grid grid-cols-7 gap-y-1 text-center text-sm">
                <template v-for="(c, i) in cells" :key="i">
                    <span v-if="!c.iso" />
                    <button
                        v-else
                        type="button"
                        @click="pick(c.iso)"
                        class="mx-auto flex h-8 w-8 items-center justify-center rounded-lg transition-colors"
                        :class="dayClasses(c.iso)"
                    >
                        {{ c.day }}
                    </button>
                </template>
            </div>

            <!-- Jam (hanya mode with-time) -->
            <div v-if="withTime" class="mt-3 flex items-center gap-2 border-t border-slate-100 pt-3">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Time</span>
                <select
                    :value="hour"
                    @change="setTime(Number(($event.target as HTMLSelectElement).value), minute)"
                    :class="selectClass"
                    aria-label="Hour"
                >
                    <option v-for="h in hours" :key="h" :value="h">{{ pad(h) }}</option>
                </select>
                <span class="font-semibold text-[#0F1F42]">:</span>
                <select
                    :value="minute"
                    @change="setTime(hour, Number(($event.target as HTMLSelectElement).value))"
                    :class="selectClass"
                    aria-label="Minute"
                >
                    <option v-for="m in minutes" :key="m" :value="m">{{ pad(m) }}</option>
                </select>
            </div>

            <!-- Footer -->
            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 text-xs">
                <button
                    type="button"
                    @click="clear"
                    class="font-medium text-slate-500 transition-colors hover:text-rose-600"
                >
                    Clear
                </button>
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="pick(todayISO)"
                        class="font-semibold text-[#B88B28] transition-colors hover:text-[#0F1F42]"
                    >
                        Today
                    </button>
                    <button
                        v-if="withTime"
                        type="button"
                        @click="open = false"
                        class="rounded-md bg-[#0F1F42] px-2.5 py-1 font-semibold text-[#D4A843] transition-colors hover:bg-[#0F1F42]/90"
                    >
                        Done
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>