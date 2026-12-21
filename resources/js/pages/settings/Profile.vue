<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { Camera } from "lucide-vue-next";
import { computed, onBeforeUnmount, ref } from "vue";
import { update } from "@/actions/App/Http/Controllers/Settings/ProfileController";
import DeleteUser from "@/components/DeleteUser.vue";
import Heading from "@/components/Heading.vue";
import InputError from "@/components/InputError.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { edit } from "@/routes/profile";
import { send } from "@/routes/verification";

defineOptions({
    layout: {
        breadcrumbs: [{ title: "Profile settings", href: edit() }],
    },
});

const page = usePage();

interface AuthUser {
    name: string;
    username: string | null;
    email: string;
    email_verified_at: string | null;
    avatar_url: string;
}

const user = computed(() => {
    const auth = page.props.auth as unknown as { user: AuthUser };
    return auth.user;
});

const avatarInput = ref<HTMLInputElement | null>(null);
const avatarPreview = ref<string | null>(null);
const avatarError = ref("");
const uploadingAvatar = ref(false);

const profileForm = useForm({
    name: user.value.name,
    username: user.value.username ?? "",
    email: user.value.email,
});

function saveProfile() {
    profileForm.patch(update.url(), {
        preserveScroll: true,
    });
}

function triggerAvatarInput() {
    avatarInput.value?.click();
}

function revokePreview() {
    if (avatarPreview.value) {
        URL.revokeObjectURL(avatarPreview.value);
        avatarPreview.value = null;
    }
}

function handleAvatarChange(e: Event) {
    const target = e.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;

    avatarError.value = "";

    if (file.size > 2 * 1024 * 1024) {
        avatarError.value = "Avatar must be under 2MB.";
        target.value = "";
        return;
    }

    revokePreview();
    avatarPreview.value = URL.createObjectURL(file);
    uploadingAvatar.value = true;

    const formData = new FormData();
    formData.append("avatar", file);

    router.post("/settings/profile/avatar", formData, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            avatarError.value = "";
        },
        onError: (errors: Record<string, string>) => {
            avatarError.value = errors.avatar ?? "Failed to upload avatar.";
        },
        onFinish: () => {
            uploadingAvatar.value = false;
            target.value = "";
        },
    });
}

onBeforeUnmount(() => {
    revokePreview();
});
</script>

<template>
    <Head title="Profile settings — StudySync" />
    <h1 class="sr-only">Profile settings</h1>

    <div class="initial-load-enter flex flex-col space-y-6 text-[#111D35]">
        <!-- Avatar -->
        <div
            class="space-y-4 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm"
        >
            <Heading
                variant="small"
                title="Avatar"
                description="Click on your avatar to upload a new photo (max 2MB)"
            />

            <div class="flex flex-wrap items-center gap-4">
                <div class="relative">
                    <img
                        :src="avatarPreview ?? user.avatar_url"
                        :alt="user.name"
                        class="h-20 w-20 rounded-full border-2 border-[#D4A843]/50 object-cover shadow-xs"
                    />
                    <button
                        type="button"
                        @click="triggerAvatarInput"
                        :disabled="uploadingAvatar"
                        class="absolute bottom-0 right-0 flex h-7 w-7 items-center justify-center rounded-full bg-[#0F1F42] text-[#D4A843] shadow-sm transition-colors hover:bg-[#162B5A] disabled:opacity-60"
                        title="Upload avatar"
                    >
                        <Camera class="h-3.5 w-3.5" />
                    </button>
                    <input
                        ref="avatarInput"
                        type="file"
                        accept="image/*"
                        class="hidden"
                        @change="handleAvatarChange"
                    />
                </div>

                <div class="min-w-0 space-y-0.5">
                    <p
                        class="font-serif text-base font-semibold text-[#0F1F42]"
                    >
                        {{ user.name }}
                    </p>
                    <p
                        v-if="user.username"
                        class="text-sm font-medium text-[#B88B28]"
                    >
                        @{{ user.username }}
                    </p>
                    <p class="text-xs text-slate-500">
                        {{ user.email }}
                    </p>
                </div>
            </div>

            <p v-if="avatarError" class="text-sm text-rose-600">
                {{ avatarError }}
            </p>
        </div>

        <!-- Profile form -->
        <div
            class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm"
        >
            <Heading
                variant="small"
                title="Profile"
                description="Update your name, username, and email address"
            />

            <form @submit.prevent="saveProfile" class="space-y-5">
                <div class="grid gap-1.5">
                    <Label
                        for="name"
                        class="text-xs font-semibold uppercase tracking-wider text-slate-600"
                    >
                        Name
                    </Label>
                    <input
                        id="name"
                        v-model="profileForm.name"
                        type="text"
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-[#0F1F42] placeholder:text-slate-400 transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        required
                        autocomplete="name"
                        placeholder="Full name"
                    />
                    <InputError :message="profileForm.errors.name" />
                </div>

                <div class="grid gap-1.5">
                    <Label
                        for="username"
                        class="text-xs font-semibold uppercase tracking-wider text-slate-600"
                    >
                        Username
                    </Label>
                    <div class="relative">
                        <span
                            class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-semibold text-[#B88B28]"
                        >
                            @
                        </span>
                        <input
                            id="username"
                            v-model="profileForm.username"
                            type="text"
                            class="h-11 w-full rounded-lg border border-slate-300 bg-white pl-8 pr-3.5 text-sm font-medium text-[#0F1F42] placeholder:text-slate-400 transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                            autocomplete="username"
                            placeholder="your_username"
                        />
                    </div>
                    <p class="text-xs text-slate-500">
                        Letters, numbers, dashes and underscores only. Max 30
                        characters.
                    </p>
                    <InputError :message="profileForm.errors.username" />
                </div>

                <div class="grid gap-1.5">
                    <Label
                        for="email"
                        class="text-xs font-semibold uppercase tracking-wider text-slate-600"
                    >
                        Email address
                    </Label>
                    <input
                        id="email"
                        v-model="profileForm.email"
                        type="email"
                        class="h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-[#0F1F42] placeholder:text-slate-400 transition-colors focus:border-[#D4A843] focus:outline-none focus:ring-2 focus:ring-[#D4A843]/30"
                        required
                        autocomplete="email"
                        placeholder="Email address"
                    />
                    <InputError :message="profileForm.errors.email" />
                </div>

                <div
                    v-if="page.props.mustVerifyEmail && !user.email_verified_at"
                    class="rounded-lg border border-[#D4A843]/40 bg-[#FBF8F1] p-3.5"
                >
                    <p class="text-sm text-slate-600">
                        Your email address is unverified.
                        <Link
                            :href="send()"
                            as="button"
                            class="font-semibold text-[#0F1F42] underline decoration-[#D4A843] underline-offset-4 transition-colors hover:text-[#B88B28]"
                        >
                            Click here to re-send the verification email.
                        </Link>
                    </p>
                    <div
                        v-if="page.props.status === 'verification-link-sent'"
                        class="mt-2 text-sm font-medium text-emerald-700"
                    >
                        A new verification link has been sent to your email
                        address.
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-1">
                    <Button
                        :disabled="profileForm.processing"
                        class="!h-11 rounded-md bg-[#D4A843] px-5 text-sm font-semibold text-[#0F1F42] shadow-sm transition-all hover:-translate-y-0.5 hover:bg-[#E0B756] hover:shadow-lg hover:shadow-[#D4A843]/20 active:translate-y-0 active:scale-95 disabled:opacity-50"
                    >
                        {{ profileForm.processing ? "Saving..." : "Save" }}
                    </Button>
                </div>
            </form>
        </div>

        <DeleteUser />
    </div>
</template>
