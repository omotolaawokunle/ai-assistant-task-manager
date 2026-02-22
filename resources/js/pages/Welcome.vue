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
    <Head title="Welcome to AI Task Manager" />

    <div class="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
            <h1 class="text-4xl font-extrabold text-gray-900 tracking-tight sm:text-5xl">
                AI Task Manager
            </h1>
            <p class="mt-4 text-lg text-gray-500">
                Manage your tasks conversationally with the power of AI. Just tell your assistant what you need to do, and it handles the rest.
            </p>
        </div>

        <div class="mt-10 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-white py-8 px-4 shadow-sm sm:rounded-xl sm:px-10 border border-gray-100 flex flex-col gap-4 text-center">
                
                <template v-if="$page.props.auth.user">
                    <Link
                        :href="dashboard.url()"
                        class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Go to Dashboard
                    </Link>
                </template>
                <template v-else>
                    <Link
                        :href="login.url()"
                        class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Log in
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="register.url()"
                        class="w-full flex justify-center py-3 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Register
                    </Link>
                </template>

            </div>
        </div>
        
        <div class="mt-8 text-center">
            <p class="text-sm text-gray-400">
                Powered by Laravel + AI Agents
            </p>
        </div>
    </div>
</template>
