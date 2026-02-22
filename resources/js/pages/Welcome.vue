<script setup>
import { dashboard, login, register } from '@/routes';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canRegister: {
        type: Boolean,
        default: true
    }
});
</script>

<template>
    <Head title="Welcome to Cue" />

    <div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8 bg-gradient-to-b from-muted/25 to-background">
        <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
            <h1 class="text-3xl font-bold tracking-tight text-foreground sm:text-4xl">
                Your task assistant
            </h1>
            <p class="mt-4 text-base text-muted-foreground sm:text-lg">
                Manage tasks through conversation. Tell your assistant what you need to do—no forms, no friction.
            </p>
        </div>

        <div class="mt-10 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-card py-8 px-4 shadow-sm sm:rounded-xl sm:px-10 border border-border flex flex-col gap-4 text-center">
                <template v-if="$page.props.auth.user">
                    <Link
                        :href="dashboard.url()"
                        class="inline-flex min-h-[44px] w-full items-center justify-center rounded-md bg-brand px-4 py-3 text-sm font-semibold text-brand-foreground shadow-sm transition-colors duration-[var(--duration-normal)] hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2"
                    >
                        Go to Dashboard
                    </Link>
                </template>
                <template v-else>
                    <Link
                        :href="login.url()"
                        class="inline-flex min-h-[44px] w-full items-center justify-center rounded-md bg-brand px-4 py-3 text-sm font-semibold text-brand-foreground shadow-sm transition-colors duration-[var(--duration-normal)] hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2"
                    >
                        Log in
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="register.url()"
                        class="inline-flex min-h-[44px] w-full items-center justify-center rounded-md border border-border bg-background px-4 py-3 text-sm font-medium text-foreground shadow-sm transition-colors duration-[var(--duration-fast)] hover:bg-muted focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2"
                    >
                        Register
                    </Link>
                </template>
            </div>
        </div>

        <p class="mt-8 text-center text-sm text-muted-foreground">
            Powered by Laravel + AI
        </p>
    </div>
</template>
