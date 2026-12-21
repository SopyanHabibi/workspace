<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    // @ts-expect-error
    layout: null,
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const inputClass =
    '!h-11 !border-slate-300 !bg-white !text-[#0F1F42] placeholder:!text-slate-400 transition-colors focus-visible:!border-[#D4A843] focus-visible:!ring-2 focus-visible:!ring-[#D4A843]/30';
</script>

<template>
    <Head title="Masuk — StudySync" />

    <div class="initial-load-enter grid min-h-screen bg-[#FBF8F1] text-[#111D35] lg:grid-cols-12">
        <!-- Left Brand Panel (Navy) -->
        <div class="relative hidden overflow-hidden bg-[#0F1F42] p-12 text-white lg:col-span-5 lg:flex lg:flex-col lg:justify-between">
            <div
                class="pointer-events-none absolute inset-0 opacity-[0.07]"
                style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 48px 48px;"
            ></div>

            <div class="relative">
                <Link href="/" class="group inline-flex items-center gap-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-md border border-[#D4A843]/70 bg-[#142548] text-sm font-bold text-[#D4A843] transition-transform duration-300 group-hover:scale-105">
                        S
                    </div>
                    <span class="text-lg font-semibold tracking-tight text-white">StudySync</span>
                </Link>
            </div>

            <div class="relative max-w-md">
                <div class="mb-4 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-[#D4A843]">
                    <span class="h-[1px] w-6 bg-[#D4A843]"></span>
                    Ruang Kerja Akademik
                </div>
                <h1 class="font-serif text-4xl font-semibold leading-tight text-white">
                    Kembali ke jadwal dan project yang terstruktur.
                </h1>
                <p class="mt-4 text-sm leading-relaxed text-slate-300">
                    Pantau deadline, selesaikan task harian, dan lanjutkan catatan kuliahmu tanpa kehilangan konteks.
                </p>
            </div>

            <div class="relative text-xs text-slate-400">
                © 2026 StudySync
            </div>
        </div>

        <!-- Right Form Panel (Warm Cream) -->
        <div class="flex items-center justify-center px-6 py-12 lg:col-span-7">
            <div class="auth-card w-full max-w-md rounded-2xl border border-slate-200/90 bg-white p-8 shadow-lg shadow-[#0F1F42]/5 transition-all duration-300 hover:border-[#D4A843]/40 hover:shadow-xl sm:p-10">
                <!-- Mobile Logo -->
                <div class="mb-8 flex items-center justify-between lg:hidden">
                    <Link href="/" class="inline-flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-md border border-[#D4A843]/70 bg-[#0F1F42] text-sm font-bold text-[#D4A843]">
                            S
                        </div>
                        <span class="text-base font-semibold text-[#0F1F42]">StudySync</span>
                    </Link>
                </div>

                <div class="mb-7">
                    <h2 class="font-serif text-3xl font-semibold text-[#0F1F42]">Masuk ke akunmu</h2>
                    <p class="mt-2 text-sm text-slate-500">
                        Masukkan email dan password untuk melanjutkan ke dashboard.
                    </p>
                </div>

                <div
                    v-if="status"
                    class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700"
                >
                    {{ status }}
                </div>

                <div class="mb-6">
                    <PasskeyVerify />
                </div>

                <Form
                    v-bind="store.form()"
                    :reset-on-success="['password']"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-2">
                        <Label for="email" class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Email
                        </Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            v-focus
                            :tabindex="1"
                            autocomplete="email"
                            placeholder="nama@email.com"
                            :class="inputClass"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between">
                            <Label for="password" class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                                Password
                            </Label>
                            <Link
                                v-if="canResetPassword"
                                :href="request()"
                                class="text-xs font-medium text-[#B88B28] transition-colors hover:text-[#0F1F42]"
                                :tabindex="5"
                            >
                                Lupa password?
                            </Link>
                        </div>
                        <PasswordInput
                            id="password"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            :class="inputClass"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <div class="flex items-center justify-between">
                        <Label for="remember" class="flex cursor-pointer items-center space-x-2.5 text-sm text-slate-600">
                            <Checkbox id="remember" name="remember" :tabindex="3" />
                            <span>Ingat saya</span>
                        </Label>
                    </div>

                    <button
                        type="submit"
                        :tabindex="4"
                        :disabled="processing"
                        data-test="login-button"
                        class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#D4A843] px-5 py-3 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/25 active:translate-y-0 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <Spinner v-if="processing" class="h-4 w-4" />
                        <span>{{ processing ? 'Memproses...' : 'Masuk' }}</span>
                    </button>

                    <div class="pt-2 text-center text-sm text-slate-500">
                        Belum punya akun?
                        <Link
                            :href="register()"
                            :tabindex="5"
                            class="font-semibold text-[#0F1F42] underline decoration-[#D4A843] underline-offset-4 transition-colors hover:text-[#B88B28]"
                        >
                            Daftar sekarang
                        </Link>
                    </div>
                </Form>
            </div>
        </div>
    </div>
</template>