<script setup lang="ts">
import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { usePasskeyVerify } from '@laravel/passkeys/vue';
import { KeyRound } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';

type Props = {
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    label?: string;
    loadingLabel?: string;
    separator?: string;
};

const props = defineProps<Props>();

const { verify, isLoading, error, isSupported } = usePasskeyVerify({
    ...(props.routes
        ? {
              routes: {
                  options: props.routes.options.url,
                  submit: props.routes.submit.url,
              },
          }
        : {}),
    onSuccess: (response) => {
        router.visit(response.redirect ?? '/dashboard');
    },
});
</script>

<template>
    <div v-if="isSupported">
        <div class="grid gap-2">
            <Button
                type="button"
                variant="outline"
                class="!h-11 !w-full !border-slate-300 !bg-[#FBF8F1] !text-sm !font-medium !text-[#0F1F42] transition-all duration-200 hover:!border-[#D4A843] hover:!bg-[#FBF8F1]/80"
                @click="verify"
                :disabled="isLoading"
            >
                <Spinner v-if="isLoading" class="h-4 w-4 text-[#0F1F42]" />
                <KeyRound v-else class="h-4 w-4 text-[#B88B28]" />
                {{
                    isLoading
                        ? (props.loadingLabel ?? 'Memverifikasi...')
                        : (props.label ?? 'Masuk dengan passkey')
                }}
            </Button>

            <div v-if="error" class="text-center">
                <InputError :message="error" />
            </div>
        </div>

        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <Separator class="w-full !bg-slate-200" />
            </div>
            <div class="relative flex justify-center text-[11px] font-medium uppercase tracking-wider">
                <span class="!bg-white px-3 !text-slate-400">
                    {{ props.separator ?? 'Atau lanjutkan dengan email' }}
                </span>
            </div>
        </div>
    </div>
</template>