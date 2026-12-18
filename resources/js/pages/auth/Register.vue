<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    // @ts-expect-error
    layout: null,
});
</script>

<template>
    <Head title="Daftar — StudySync" />

    <div class="grid min-h-screen bg-[#FBF8F1] text-[#111D35] lg:grid-cols-12">
        <!-- Left Brand Panel (Navy) -->
        <div class="relative hidden overflow-hidden bg-[#0F1F42] p-12 text-white lg:col-span-5 lg:flex lg:flex-col lg:justify-between">
            <div
                class="pointer-events-none absolute inset-0 opacity-[0.07]"
                style="background-image: linear-gradient(to right, #ffffff 1px, transparent 1px), linear-gradient(to bottom, #ffffff 1px, transparent 1px); background-size: 48px 48px;"
            ></div>

            <div class="relative">
                <Link href="/" class="inline-flex items-center gap-2.5 group">
                    <div class="flex h-9 w-9 items-center justify-center rounded-md border border-[#D4A843]/70 bg-[#142548] text-sm font-bold text-[#D4A843] transition-transform duration-300 group-hover:scale-105">
                        S
                    </div>
                    <span class="text-lg font-semibold tracking-tight text-white">StudySync</span>
                </Link>
            </div>

            <div class="relative max-w-md">
                <div class="mb-4 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-[#D4A843]">
                    <span class="h-[1px] w-6 bg-[#D4A843]"></span>
                    Mulai Gratis
                </div>
                <h1 class="font-serif text-4xl font-semibold leading-tight text-white">
                    Satukan semua urusan kuliah di satu tempat.
                </h1>
                <p class="mt-4 text-sm leading-relaxed text-slate-300">
                    Buat akun gratis untuk mulai mengatur kalender, task, catatan, dan progres project dengan tenang.
                </p>
            </div>

            <div class="relative text-xs text-slate-400">
                © 2026 StudySync
            </div>
        </div>

        <!-- Right Form Panel (Warm Cream) -->
        <div class="flex items-center justify-center px-6 py-12 lg:col-span-7">
            <div class="w-full max-w-md rounded-2xl border border-slate-200/80 bg-white p-8 shadow-lg shadow-[#0F1F42]/5 transition-all duration-300 hover:border-[#D4A843]/40 hover:shadow-xl sm:p-10">
                <!-- Mobile Logo -->
                <div class="mb-8 flex items-center justify-between lg:hidden">
                    <Link href="/" class="inline-flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-md border border-[#D4A843]/70 bg-[#0F1F42] text-sm font-bold text-[#D4A843]">
                            S
                        </div>
                        <span class="text-base font-semibold text-[#0F1F42]">StudySync</span>
                    </Link>
                </div>

                <div class="mb-8">
                    <h2 class="font-serif text-3xl font-semibold text-[#0F1F42]">Buat akun baru</h2>
                    <p class="mt-2 text-sm text-slate-500">
                        Lengkapi data di bawah ini untuk memulai ruang kerja studimu.
                    </p>
                </div>

                <Form
                    v-bind="store.form()"
                    :reset-on-success="['password', 'password_confirmation']"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-2">
                        <Label for="name" class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Nama lengkap
                        </Label>
                        <Input
                            id="name"
                            type="text"
                            required
                            v-focus
                            :tabindex="1"
                            autocomplete="name"
                            name="name"
                            placeholder="Nama lengkap"
                            class="border-slate-200 bg-[#FBF8F1]/40 text-[#0F1F42] focus-visible:border-[#D4A843] focus-visible:ring-[#D4A843]/30"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email" class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Email
                        </Label>
                        <Input
                            id="email"
                            type="email"
                            required
                            :tabindex="2"
                            autocomplete="email"
                            name="email"
                            placeholder="nama@email.com"
                            class="border-slate-200 bg-[#FBF8F1]/40 text-[#0F1F42] focus-visible:border-[#D4A843] focus-visible:ring-[#D4A843]/30"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password" class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Password
                        </Label>
                        <PasswordInput
                            id="password"
                            required
                            :tabindex="3"
                            autocomplete="new-password"
                            name="password"
                            placeholder="Minimal 8 karakter"
                            :passwordrules="passwordRules"
                            class="border-slate-200 bg-[#FBF8F1]/40 text-[#0F1F42] focus-visible:border-[#D4A843] focus-visible:ring-[#D4A843]/30"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password_confirmation" class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Konfirmasi password
                        </Label>
                        <PasswordInput
                            id="password_confirmation"
                            required
                            :tabindex="4"
                            autocomplete="new-password"
                            name="password_confirmation"
                            placeholder="Ulangi password"
                            :passwordrules="passwordRules"
                            class="border-slate-200 bg-[#FBF8F1]/40 text-[#0F1F42] focus-visible:border-[#D4A843] focus-visible:ring-[#D4A843]/30"
                        />
                        <InputError :message="errors.password_confirmation" />
                    </div>

                    <button
                        type="submit"
                        tabindex="5"
                        :disabled="processing"
                        data-test="register-user-button"
                        class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#D4A843] px-5 py-3 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/25 active:translate-y-0 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <Spinner v-if="processing" class="h-4 w-4" />
                        <span>{{ processing ? 'Mendaftarkan...' : 'Buat akun' }}</span>
                    </button>

                    <div class="pt-2 text-center text-sm text-slate-500">
                        Sudah punya akun?
                        <Link
                            :href="login()"
                            :tabindex="6"
                            class="font-semibold text-[#0F1F42] underline decoration-[#D4A843] underline-offset-4 transition-colors hover:text-[#B88B28]"
                        >
                            Masuk
                        </Link>
                    </div>
                </Form>
            </div>
        </div>
    </div>
</template>