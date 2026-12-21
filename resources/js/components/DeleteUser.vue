<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

const passwordInput = useTemplateRef('passwordInput');
</script>

<template>
    <div class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-6 text-[#111D35] shadow-sm">
        <Heading
            variant="small"
            title="Delete account"
            description="Delete your account and all of its resources"
            class="[&_h3]:font-serif [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-[#0F1F42] [&_p]:text-slate-500"
        />

        <div class="space-y-4 rounded-lg border border-rose-200 bg-rose-50/80 p-4">
            <div class="relative space-y-0.5 text-[#0F1F42]">
                <p class="font-semibold text-rose-900">Warning</p>
                <p class="text-sm text-rose-800/90">
                    Please proceed with caution, this cannot be undone.
                </p>
            </div>

            <Dialog>
                <DialogTrigger as-child>
                    <Button
                        type="button"
                        variant="destructive"
                        data-test="delete-user-button"
                        class="rounded-md bg-rose-600 font-semibold text-white shadow-sm transition-colors hover:bg-rose-700"
                    >
                        Delete account
                    </Button>
                </DialogTrigger>

                <DialogContent class="border border-slate-200 bg-white text-[#111D35] shadow-2xl sm:max-w-md">
                    <Form
                        v-bind="ProfileController.destroy.form()"
                        reset-on-success
                        @error="() => passwordInput?.focus()"
                        :options="{
                            preserveScroll: true,
                        }"
                        class="space-y-6"
                        v-slot="{ errors, processing, reset, clearErrors }"
                    >
                        <DialogHeader class="space-y-2.5 text-left">
                            <DialogTitle class="font-serif text-xl font-semibold text-[#0F1F42]">
                                Are you sure you want to delete your account?
                            </DialogTitle>
                            <DialogDescription class="text-sm leading-relaxed text-slate-600">
                                Once your account is deleted, all of its
                                resources and data will also be permanently
                                deleted. Please enter your password to confirm
                                you would like to permanently delete your
                                account.
                            </DialogDescription>
                        </DialogHeader>

                        <div class="grid gap-2">
                            <Label for="password" class="sr-only">
                                Password
                            </Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                ref="passwordInput"
                                placeholder="Password"
                                class="!h-11 w-full rounded-lg border-slate-300 bg-white text-[#0F1F42] placeholder:text-slate-400 focus:border-[#D4A843] focus:ring-2 focus:ring-[#D4A843]/30"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button
                                    type="button"
                                    variant="secondary"
                                    class="rounded-md border border-slate-300 bg-white text-[#0F1F42] hover:bg-slate-50"
                                    @click="
                                        () => {
                                            clearErrors();
                                            reset();
                                        }
                                    "
                                >
                                    Cancel
                                </Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing"
                                data-test="confirm-delete-user-button"
                                class="rounded-md bg-rose-600 font-semibold text-white hover:bg-rose-700 disabled:opacity-50"
                            >
                                Delete account
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>
    </div>
</template>