<script setup>
import TaskCard from '@/Components/App/TaskCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { chat, dashboard } from '@/routes';
import { ChartBarIcon, ChatBubbleLeftRightIcon } from '@heroicons/vue/24/outline';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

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

const dashboardBreadcrumbs = [{ title: 'Dashboard' }];

const completionRate = computed(() => {
    if (props.stats.total === 0) return 0;
    return Math.round((props.stats.completed / props.stats.total) * 100);
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="dashboardBreadcrumbs">
        <div class="py-8 md:py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4 sm:gap-5">
                    <div class="overflow-hidden rounded-lg bg-card px-4 py-5 shadow-sm sm:p-6 border border-border transition-shadow duration-(--duration-normal) hover:shadow-md">
                        <dt class="truncate text-sm font-medium text-muted-foreground">Total Tasks</dt>
                        <dd class="mt-1 text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">{{ stats.total }}</dd>
                    </div>
                    <div class="overflow-hidden rounded-lg bg-card px-4 py-5 shadow-sm sm:p-6 border border-border transition-shadow duration-(--duration-normal) hover:shadow-md">
                        <dt class="truncate text-sm font-medium text-muted-foreground">Completed</dt>
                        <dd class="mt-1 text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">{{ stats.completed }}</dd>
                    </div>
                    <div class="overflow-hidden rounded-lg bg-card px-4 py-5 shadow-sm sm:p-6 border border-border transition-shadow duration-(--duration-normal) hover:shadow-md">
                        <dt class="truncate text-sm font-medium text-muted-foreground">Pending</dt>
                        <dd class="mt-1 text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">{{ stats.pending }}</dd>
                    </div>
                    <div class="overflow-hidden rounded-lg bg-card px-4 py-5 shadow-sm sm:p-6 border border-border transition-shadow duration-(--duration-normal) hover:shadow-md">
                        <dt class="truncate text-sm font-medium text-muted-foreground">Completion Rate</dt>
                        <dd class="mt-1 text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">{{ completionRate }}%</dd>
                    </div>
                </dl>

                <div class="bg-card overflow-hidden shadow-sm sm:rounded-lg border border-border">
                    <div class="p-6 text-card-foreground">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
                            <h2 class="text-lg font-semibold text-foreground">Recent Tasks</h2>
                            <div class="flex rounded-md shadow-sm ring-1 ring-inset ring-border" role="group" aria-label="Filter by period">
                                <Link
                                    :href="dashboard.url({ query: { period: 'week' } })"
                                    :class="[
                                        period === 'week'
                                            ? 'bg-brand text-brand-foreground'
                                            : 'bg-background text-muted-foreground hover:text-foreground hover:bg-muted',
                                        'relative inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-l-md px-3 py-2 text-sm font-medium ring-border transition-colors duration-(--duration-fast) focus:z-10 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2'
                                    ]"
                                >
                                    This Week
                                </Link>
                                <Link
                                    :href="dashboard.url({ query: { period: 'month' } })"
                                    :class="[
                                        period === 'month'
                                            ? 'bg-brand text-brand-foreground'
                                            : 'bg-background text-muted-foreground hover:text-foreground hover:bg-muted',
                                        '-ml-px relative inline-flex min-h-[44px] min-w-[44px] items-center justify-center px-3 py-2 text-sm font-medium ring-border transition-colors duration-(--duration-fast) focus:z-10 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2'
                                    ]"
                                >
                                    This Month
                                </Link>
                                <Link
                                    :href="dashboard.url({ query: { period: 'all' } })"
                                    :class="[
                                        period === 'all'
                                            ? 'bg-brand text-brand-foreground'
                                            : 'bg-background text-muted-foreground hover:text-foreground hover:bg-muted',
                                        '-ml-px relative inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-r-md px-3 py-2 text-sm font-medium ring-border transition-colors duration-(--duration-fast) focus:z-10 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2'
                                    ]"
                                >
                                    All Time
                                </Link>
                            </div>
                        </div>

                        <div v-if="tasks.length === 0" class="text-center py-16">
                            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-muted" aria-hidden="true">
                                <ChartBarIcon class="h-8 w-8 text-muted-foreground" />
                            </div>
                            <h3 class="mt-4 text-base font-semibold text-foreground">No tasks yet</h3>
                            <p class="mt-2 text-sm text-muted-foreground max-w-sm mx-auto">
                                Start a conversation to capture your first task. Tell your AI assistant what you're working on.
                            </p>
                            <div class="mt-8">
                                <Link
                                    :href="chat.url()"
                                    class="inline-flex min-h-[44px] items-center gap-2 rounded-md bg-brand px-4 py-2 text-sm font-semibold text-brand-foreground shadow-sm transition-colors duration-(--duration-normal) hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2"
                                >
                                    <ChatBubbleLeftRightIcon class="h-5 w-5" aria-hidden="true" />
                                    Open Cue
                                </Link>
                            </div>
                        </div>

                        <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
