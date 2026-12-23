<script setup lang="ts">
import { Head, router, useForm } from "@inertiajs/vue3";
import { ChevronLeft, ChevronRight, Plus, X, Trash2 } from "lucide-vue-next";
import { computed, onBeforeUnmount, onMounted, ref, type Directive } from "vue";
import { toast } from "vue-sonner";
import DatePicker from "@/components/DatePicker.vue";
import Dropdown, { type SelectOption } from "@/components/Dropdown.vue";

interface CalendarEntry {
    id: number;
    title: string;
    date: string;
    starts_at: string;
    ends_at: string | null;
    type: "event" | "deadline";
    project: string;
}

interface ProjectOption {
    id: number;
    name: string;
}

const props = defineProps<{
    year: number;
    month: number;
    entries: CalendarEntry[];
    projects: ProjectOption[];
}>();

const showForm = ref(false);
const selectedEntry = ref<CalendarEntry | null>(null);
const eventToDelete = ref<CalendarEntry | null>(null);
const deleting = ref(false);
const isNavigating = ref(false);

const form = useForm({
    title: "",
    project_id: null as number | null,
    starts_at: "",
    ends_at: "",
    task_id: null,
});

const monthNames = [
    "January",
    "February",
    "March",
    "April",
    "May",
    "June",
    "July",
    "August",
    "September",
    "October",
    "November",
    "December",
];

const dayNames = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

const calendarDays = computed(() => {
    const firstDay = new Date(props.year, props.month - 1, 1).getDay();
    const daysInMonth = new Date(props.year, props.month, 0).getDate();
    const days: { date: string | null; day: number | null }[] = [];

    for (let i = 0; i < firstDay; i++) {
        days.push({ date: null, day: null });
    }

    for (let d = 1; d <= daysInMonth; d++) {
        const dateStr = `${props.year}-${String(props.month).padStart(2, "0")}-${String(d).padStart(2, "0")}`;
        days.push({ date: dateStr, day: d });
    }

    return days;
});

const projectOptions = computed<SelectOption[]>(() => [
    { label: "Select project...", value: null },
    ...props.projects.map((p) => ({ label: p.name, value: p.id })),
]);

function entriesForDate(date: string): CalendarEntry[] {
    return props.entries.filter((e) => e.date === date);
}

function isToday(date: string): boolean {
    return date === new Date().toISOString().slice(0, 10);
}

function prevMonth() {
    const d = new Date(props.year, props.month - 2, 1);
    router.get(
        "/calendar",
        { year: d.getFullYear(), month: d.getMonth() + 1 },
        { preserveState: true },
    );
}

function nextMonth() {
    const d = new Date(props.year, props.month, 1);
    router.get(
        "/calendar",
        { year: d.getFullYear(), month: d.getMonth() + 1 },
        { preserveState: true },
    );
}

function goToday() {
    router.get("/calendar", {}, { preserveState: true });
}

function openForm(date?: string) {
    if (date) form.starts_at = `${date}T00:00`;
    showForm.value = true;
}

function submit() {
    form.post("/calendar", {
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });
}

function destroy(entry: CalendarEntry) {
    if (entry.type === "deadline") return;
    eventToDelete.value = entry;
}

function cancelDelete() {
    if (deleting.value) return;
    eventToDelete.value = null;
}

function confirmDelete() {
    const event = eventToDelete.value;
    if (!event || deleting.value) return;

    deleting.value = true;

    router.delete(`/calendar/${event.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success("Event deleted successfully.");
            eventToDelete.value = null;
            selectedEntry.value = null;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}

function formatTime(value: string): string {
    return new Date(value).toLocaleTimeString("id-ID", {
        hour: "2-digit",
        minute: "2-digit",
    });
}

let observer: IntersectionObserver | null = null;

const vReveal: Directive<HTMLElement, number | undefined> = {
    mounted(el, binding) {
        const delayMs = binding.value ?? 0;
        el.style.setProperty("--stagger-delay", `${delayMs}ms`);
        el.classList.add("reveal-item");

        if (!observer) {
            observer = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add("is-visible");
                            observer?.unobserve(entry.target);
                        }
                    }
                },
                { threshold: 0.12, rootMargin: "0px 0px -24px 0px" },
            );
        }

        observer.observe(el);

        requestAnimationFrame(() => {
            if (!el.isConnected) return;
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                window.setTimeout(() => {
                    el.classList.add("is-visible");
                    observer?.unobserve(el);
                }, delayMs);
            }
        });
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};

const unsubStart = router.on("start", (event) => {
    const targetUrl = event.detail.visit.url;
    if (targetUrl.pathname === window.location.pathname && targetUrl.hash) {
        return;
    }
    isNavigating.value = true;
});

const unsubFinish = router.on("finish", () => {
    isNavigating.value = false;
});

const unsubError = router.on("error", () => {
    isNavigating.value = false;
});

onMounted(() => {
    isNavigating.value = false;
});

onBeforeUnmount(() => {
    observer?.disconnect();
    unsubStart();
    unsubFinish();
    unsubError();
});
</script>

<template>
    <Head title="Calendar — StudySync" />

    <!-- Top Page Transition Bar -->
    <div
        v-if="isNavigating"
        class="fixed inset-x-0 top-0 z-[70] h-0.5 overflow-hidden bg-[#0F1F42]/30"
    >
        <div
            class="ss-bar-slide h-full w-1/3 bg-gradient-to-r from-transparent via-[#D4A843] to-[#E0B756]"
        />
    </div>

    <div class="page-enter min-h-screen bg-[#FBF8F1] text-[#111D35]">
        <div class="mx-auto w-full max-w-6xl space-y-6 p-6 sm:p-8">
            <!-- Header -->
            <div
                v-reveal="0"
                class="flex flex-wrap items-start justify-between gap-4"
            >
                <div>
                    <div
                        class="mb-1.5 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.2em] text-[#B88B28]"
                    >
                        <span class="h-[1px] w-5 bg-[#B88B28]"></span>
                        Jadwal Akademik
                    </div>
                    <h1
                        class="font-serif text-3xl font-semibold tracking-tight text-[#0F1F42]"
                    >
                        Calendar
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Track events and task deadlines.
                    </p>
                </div>
                <button
                    type="button"
                    @click="openForm()"
                    class="inline-flex items-center gap-2 rounded-md bg-[#D4A843] px-4 py-2.5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95"
                >
                    <Plus class="h-4 w-4" />
                    New Event
                </button>
            </div>

            <!-- Form tambah event -->
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <div
                    v-if="showForm"
                    class="space-y-4 rounded-xl border border-[#D4A843]/40 bg-white p-5 shadow-sm"
                >
                    <div
                        class="flex items-center justify-between border-b border-slate-100 pb-3"
                    >
                        <h2
                            class="font-serif text-lg font-semibold text-[#0F1F42]"
                        >
                            New Event
                        </h2>
                        <button
                            type="button"
                            @click="showForm = false"
                            class="text-slate-400 transition-colors hover:text-[#0F1F42]"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1 sm:col-span-2">
                            <label class="text-xs font-medium text-slate-600"
                                >Title *</label
                            >
                            <input
                                v-model="form.title"
                                placeholder="Event title"
                                class="w-full rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-2 text-sm text-[#111D35] placeholder:text-slate-400 focus:border-[#D4A843] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                            />
                            <p
                                v-if="form.errors.title"
                                class="text-xs text-rose-600"
                            >
                                {{ form.errors.title }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium text-slate-600"
                                >Project *</label
                            >
                            <Dropdown
                                v-model="form.project_id"
                                :options="projectOptions"
                                placeholder="Select project..."
                                :menu-width="260"
                                class="w-full"
                            />
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium text-slate-600"
                                >Start *</label
                            >
                            <DatePicker
                                v-model="form.starts_at"
                                with-time
                                class="w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-[#111D35] focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                            />
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium text-slate-600"
                                >End</label
                            >
                            <DatePicker
                                v-model="form.ends_at"
                                with-time
                                class="w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-[#111D35] focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/25"
                            />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button
                            type="button"
                            @click="showForm = false"
                            class="rounded-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="rounded-md bg-[#0F1F42] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#162B5A] active:scale-95 disabled:opacity-50"
                        >
                            Save Event
                        </button>
                    </div>
                </div>
            </Transition>

            <!-- Navigasi bulan -->
            <div
                v-reveal="80"
                class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-white px-4 py-3 shadow-sm shadow-slate-900/5"
            >
                <button
                    type="button"
                    @click="prevMonth"
                    class="rounded-md p-1.5 text-slate-600 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42] active:scale-95"
                >
                    <ChevronLeft class="h-5 w-5" />
                </button>

                <div class="flex items-center gap-3">
                    <h2 class="font-serif text-lg font-semibold text-[#0F1F42]">
                        {{ monthNames[month - 1] }} {{ year }}
                    </h2>
                    <button
                        type="button"
                        @click="goToday"
                        class="rounded-md border border-slate-200 bg-[#FBF8F1]/60 px-3 py-1 text-xs font-medium text-[#0F1F42] transition-colors hover:border-[#D4A843]/60 hover:bg-[#D4A843]/15"
                    >
                        Today
                    </button>
                </div>

                <button
                    type="button"
                    @click="nextMonth"
                    class="rounded-md p-1.5 text-slate-600 transition-colors hover:bg-[#FBF8F1] hover:text-[#0F1F42] active:scale-95"
                >
                    <ChevronRight class="h-5 w-5" />
                </button>
            </div>

            <!-- Grid kalender -->
            <div
                v-reveal="160"
                class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/5"
            >
                <!-- Header hari -->
                <div
                    class="grid grid-cols-7 border-b border-slate-100 bg-[#FBF8F1]/70"
                >
                    <div
                        v-for="day in dayNames"
                        :key="day"
                        class="py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-slate-500"
                    >
                        {{ day }}
                    </div>
                </div>

                <!-- Grid tanggal -->
                <div class="grid grid-cols-7">
                    <div
                        v-for="(cell, i) in calendarDays"
                        :key="i"
                        class="min-h-24 border-b border-r border-slate-100 p-1.5 transition-colors last:border-r-0"
                        :class="[
                            cell.date
                                ? 'cursor-pointer hover:bg-[#FBF8F1]'
                                : 'bg-slate-50/70',
                            (i + 1) % 7 === 0 ? 'border-r-0' : '',
                        ]"
                        @click="cell.date && openForm(cell.date)"
                    >
                        <!-- Nomor tanggal -->
                        <div
                            v-if="cell.day"
                            class="mb-1 flex h-6 w-6 items-center justify-center rounded-full text-xs font-medium"
                            :class="
                                isToday(cell.date!)
                                    ? 'bg-[#0F1F42] font-semibold text-[#E0B756]'
                                    : 'text-slate-700'
                            "
                        >
                            {{ cell.day }}
                        </div>

                        <!-- Entry di tanggal ini -->
                        <div v-if="cell.date" class="space-y-0.5">
                            <button
                                v-for="entry in entriesForDate(cell.date).slice(
                                    0,
                                    3,
                                )"
                                :key="entry.id"
                                type="button"
                                @click.stop="selectedEntry = entry"
                                class="w-full truncate rounded px-1.5 py-0.5 text-left text-xs font-medium transition-colors"
                                :class="
                                    entry.type === 'deadline'
                                        ? 'border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100'
                                        : 'border border-[#D4A843]/40 bg-[#D4A843]/15 text-[#9C731B] hover:bg-[#D4A843]/25'
                                "
                            >
                                {{ entry.title }}
                            </button>
                            <p
                                v-if="entriesForDate(cell.date).length > 3"
                                class="px-1 text-xs text-slate-400"
                            >
                                +{{ entriesForDate(cell.date).length - 3 }} more
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Legend -->
            <div
                v-reveal="220"
                class="flex items-center gap-5 text-xs text-slate-600"
            >
                <div class="flex items-center gap-1.5">
                    <div
                        class="h-2.5 w-2.5 rounded-sm border border-[#D4A843]/60 bg-[#D4A843]/35"
                    />
                    <span>Event</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <div
                        class="h-2.5 w-2.5 rounded-sm border border-rose-300 bg-rose-100"
                    />
                    <span>Task deadline</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail popup -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="selectedEntry"
                class="fixed inset-0 z-50 flex items-center justify-center bg-[#0B1730]/60 p-4 backdrop-blur-sm"
                @click.self="selectedEntry = null"
            >
                <div
                    class="mx-4 w-full max-w-sm space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-2xl"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span
                                class="text-xs font-semibold uppercase tracking-wide"
                                :class="
                                    selectedEntry.type === 'deadline'
                                        ? 'text-rose-600'
                                        : 'text-[#B88B28]'
                                "
                            >
                                {{
                                    selectedEntry.type === "deadline"
                                        ? "Task Deadline"
                                        : "Event"
                                }}
                            </span>
                            <h3
                                class="mt-1 font-serif text-lg font-semibold text-[#0F1F42]"
                            >
                                {{ selectedEntry.title }}
                            </h3>
                        </div>
                        <button
                            type="button"
                            @click="selectedEntry = null"
                            class="text-slate-400 transition-colors hover:text-[#0F1F42]"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="space-y-2 text-sm text-slate-600">
                        <p>📁 {{ selectedEntry.project }}</p>
                        <p>
                            🕐 {{ formatTime(selectedEntry.starts_at) }}
                            <span v-if="selectedEntry.ends_at">
                                – {{ formatTime(selectedEntry.ends_at) }}</span
                            >
                        </p>
                    </div>

                    <div
                        class="flex justify-end border-t border-slate-100 pt-3"
                    >
                        <button
                            v-if="selectedEntry.type === 'event'"
                            type="button"
                            @click="destroy(selectedEntry!)"
                            class="rounded-md border border-rose-200 bg-white px-3 py-1.5 text-xs font-medium text-rose-600 transition-colors hover:bg-rose-50"
                        >
                            Delete Event
                        </button>
                        <p v-else class="text-xs italic text-slate-400">
                            Delete from the task's project page.
                        </p>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>

    <!-- Delete Event Confirmation Modal -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="eventToDelete"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-[#0B1730]/60 p-4 backdrop-blur-sm"
                @click.self="cancelDelete"
            >
                <div
                    class="w-full max-w-md space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="delete-event-title"
                >
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600"
                    >
                        <Trash2 class="h-6 w-6" />
                    </div>

                    <div class="space-y-2">
                        <h2
                            id="delete-event-title"
                            class="font-serif text-xl font-semibold text-[#0F1F42]"
                        >
                            Delete Event?
                        </h2>

                        <p class="text-sm leading-relaxed text-slate-600">
                            Are you sure you want to delete
                            <span class="font-semibold text-[#0F1F42]">
                                "{{ eventToDelete.title }}" </span
                            >? This action cannot be undone.
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            @click="cancelDelete"
                            :disabled="deleting"
                            class="rounded-md border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 disabled:opacity-50"
                        >
                            Cancel
                        </button>

                        <button
                            type="button"
                            @click="confirmDelete"
                            :disabled="deleting"
                            class="flex items-center gap-2 rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-rose-700 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Trash2 class="h-4 w-4" />
                            {{ deleting ? "Deleting..." : "Delete Event" }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
@keyframes ssPageEnter {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes ssBarSlide {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(350%);
    }
}

.page-enter {
    animation: ssPageEnter 0.38s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.ss-bar-slide {
    animation: ssBarSlide 0.9s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}

.reveal-item {
    opacity: 0;
    transform: translateY(14px);
    transition:
        opacity 0.5s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--stagger-delay, 0ms);
}

.reveal-item.is-visible {
    opacity: 1;
    transform: translateY(0);
}

@media (prefers-reduced-motion: reduce) {
    .page-enter,
    .ss-bar-slide,
    .reveal-item {
        animation: none !important;
        transition: none !important;
        opacity: 1 !important;
        transform: none !important;
    }
}
</style>
