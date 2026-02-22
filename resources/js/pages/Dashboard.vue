<script setup>
    import TaskCard from '@/Components/App/TaskCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { chat, dashboard } from '@/routes';
import { ChartBarIcon, ChatBubbleLeftRightIcon } from '@heroicons/vue/24/outline';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    tasks: {
        type: Array,
        required: true
    },
    stats: {
        type: Object,
        required: true
    },
    period: {
        type: String,
        required: true
    }
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
                
                <!-- Quick actions -->
                <div class="flex gap-3">
                    <Link
                        :href="chat.url()"
                        class="inline-flex items-center gap-x-1.5 rounded-md bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                    >
                        <ChatBubbleLeftRightIcon class="-ml-0.5 h-5 w-5" aria-hidden="true" />
                        AI Assistant
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <!-- Stats row -->
                <dl class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div class="overflow-hidden rounded-lg bg-white px-4 py-5 shadow sm:p-6 border border-gray-100">
                        <dt class="truncate text-sm font-medium text-gray-500">Total Tasks</dt>
                        <dd class="mt-1 text-3xl font-semibold tracking-tight text-gray-900">{{ stats.total }}</dd>
                    </div>
                    <div class="overflow-hidden rounded-lg bg-white px-4 py-5 shadow sm:p-6 border border-gray-100">
                        <dt class="truncate text-sm font-medium text-gray-500">Completed</dt>
                        <dd class="mt-1 text-3xl font-semibold tracking-tight text-green-600">{{ stats.completed }}</dd>
                    </div>
                    <div class="overflow-hidden rounded-lg bg-white px-4 py-5 shadow sm:p-6 border border-gray-100">
                        <dt class="truncate text-sm font-medium text-gray-500">Pending Overview</dt>
                        <dd class="mt-1 text-3xl font-semibold tracking-tight text-blue-600">{{ stats.pending }}</dd>
                    </div>
                </dl>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-100">
                    <div class="p-6 text-gray-900">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-medium">Recent Tasks</h3>
                            
                            <!-- Filters -->
                            <div class="flex rounded-md shadow-sm">
                                <Link
                                    :href="dashboard.url({ query: { period: 'week' } })"
                                    :class="[
                                        period === 'week' ? 'bg-gray-100 text-gray-900' : 'bg-white text-gray-700 hover:text-gray-900',
                                        'relative inline-flex items-center rounded-l-md px-3 py-2 text-sm font-semibold ring-1 ring-inset ring-gray-300 focus:z-10'
                                    ]"
                                >
                                    This Week
                                </Link>
                                <Link
                                    :href="dashboard.url({ query: { period: 'month' } })"
                                    :class="[
                                        period === 'month' ? 'bg-gray-100 text-gray-900' : 'bg-white text-gray-700 hover:text-gray-900',
                                        '-ml-px relative inline-flex items-center bg-white px-3 py-2 text-sm font-semibold text-gray-900 ring-1 ring-inset ring-gray-300 focus:z-10'
                                    ]"
                                >
                                    This Month
                                </Link>
                                <Link
                                    :href="dashboard.url({ query: { period: 'all' } })"
                                    :class="[
                                        period === 'all' ? 'bg-gray-100 text-gray-900' : 'bg-white text-gray-700 hover:text-gray-900',
                                        '-ml-px relative inline-flex items-center rounded-r-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 ring-1 ring-inset ring-gray-300 focus:z-10'
                                    ]"
                                >
                                    All Time
                                </Link>
                            </div>
                        </div>

                        <div v-if="tasks.length === 0" class="text-center py-12">
                            <ChartBarIcon class="mx-auto h-12 w-12 text-gray-300" aria-hidden="true" />
                            <h3 class="mt-2 text-sm font-semibold text-gray-900">No tasks</h3>
                            <p class="mt-1 text-sm text-gray-500">Get started by creating a new task using the AI assistant.</p>
                            <div class="mt-6">
                                <Link
                                    :href="chat.url()"
                                    class="inline-flex items-center rounded-md bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                >
                                    <ChatBubbleLeftRightIcon class="-ml-0.5 mr-1.5 h-5 w-5" aria-hidden="true" />
                                    Open Assistant
                                </Link>
                            </div>
                        </div>

                        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <TaskCard 
                                v-for="task in tasks" 
                                :key="task.id" 
                                :task="task" 
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
