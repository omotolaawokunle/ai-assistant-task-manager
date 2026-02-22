<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import StatusBadge from '@/Components/App/StatusBadge.vue';
import { dashboard } from '@/routes';
import { ArrowLeftIcon, DocumentTextIcon } from '@heroicons/vue/24/outline';
import { Head, Link } from '@inertiajs/vue3';
import { format } from 'date-fns';
import { computed, ref } from 'vue';
import { marked } from 'marked';
import DOMPurify from 'dompurify';

const props = defineProps({
    task: {
        type: Object,
        required: true,
    },
});

const reportContent = ref(null);
const reportLoading = ref(false);
const reportError = ref(null);

async function generateReport() {
    reportError.value = null;
    reportContent.value = null;
    reportLoading.value = true;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    try {
        const res = await fetch('/api/reports', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf || '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'include',
            body: JSON.stringify({ type: 'task', task_id: props.task.id }),
        });
        if (!res.ok) {
            const data = await res.json().catch(() => ({}));
            throw new Error(data.message || 'Failed to generate report');
        }
        const report = await res.json();
        const maxAttempts = 30;
        for (let i = 0; i < maxAttempts; i++) {
            const getRes = await fetch(`/api/reports/${report.id}`, {
                headers: { Accept: 'application/json' },
                credentials: 'include',
            });
            const r = await getRes.json();
            if (r.generated_at && r.content) {
                reportContent.value = r.content;
                break;
            }
            await new Promise((resolve) => setTimeout(resolve, 1000));
        }
        if (!reportContent.value && report.id) {
            const getRes = await fetch(`/api/reports/${report.id}`, {
                headers: { Accept: 'application/json' },
                credentials: 'include',
            });
            const r = await getRes.json();
            reportContent.value = r.content || 'Report is still generating. Please try again in a moment.';
        }
    } catch (e) {
        reportError.value = e.message || 'Something went wrong';
    } finally {
        reportLoading.value = false;
    }
}

const orderedUpdates = computed(() => {
    if (!props.task.updates) return [];
    return [...props.task.updates].sort(
        (a, b) => new Date(a.created_at) - new Date(b.created_at)
    );
});

const reportHtml = computed(() => {
    if (!reportContent.value) return '';
    const raw = marked.parse(reportContent.value);
    return DOMPurify.sanitize(raw);
});
</script>

<template>
    <Head :title="task.title" />

    <AppLayout :breadcrumbs="[{ title: 'Dashboard', href: dashboard.url() }, { title: task.title }]">
        <div class="py-6 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <Link
                :href="dashboard.url()"
                class="inline-flex items-center gap-1 text-sm text-gray-600 hover:text-gray-900 mb-6"
            >
                <ArrowLeftIcon class="h-4 w-4" />
                Back to Dashboard
            </Link>

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <StatusBadge :status="task.status" />
                        <span
                            v-if="task.project"
                            class="text-xs font-medium text-purple-600 bg-purple-50 px-2 py-0.5 rounded-full"
                        >
                            {{ task.project.name }}
                        </span>
                        <span class="text-xs text-gray-400">
                            Created {{ task.created_at ? format(new Date(task.created_at), 'PPp') : '' }}
                        </span>
                    </div>
                    <h1 class="text-xl font-semibold text-gray-900">
                        {{ task.title }}
                    </h1>
                    <p v-if="task.description" class="mt-2 text-sm text-gray-600 whitespace-pre-wrap">
                        {{ task.description }}
                    </p>
                    <div v-if="task.tags?.length" class="flex flex-wrap gap-1 mt-3">
                        <span
                            v-for="tag in task.tags"
                            :key="tag.id"
                            class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-600"
                        >
                            #{{ tag.name }}
                        </span>
                    </div>
                </div>

                <div v-if="task.subtasks?.length" class="p-6 border-b border-gray-100">
                    <h2 class="text-sm font-semibold text-gray-900 mb-3">Subtasks</h2>
                    <ul class="space-y-2">
                        <li
                            v-for="sub in task.subtasks"
                            :key="sub.id"
                            class="flex items-center gap-2"
                        >
                            <StatusBadge :status="sub.status" />
                            <Link
                                :href="`/tasks/${sub.id}`"
                                class="text-sm font-medium text-blue-600 hover:text-blue-800"
                            >
                                {{ sub.title }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-sm font-semibold text-gray-900 mb-3">History</h2>
                    <ul v-if="orderedUpdates.length" class="space-y-4">
                        <li
                            v-for="update in orderedUpdates"
                            :key="update.id"
                            class="border-l-2 border-gray-200 pl-4"
                        >
                            <div class="text-xs text-gray-500">
                                {{ update.created_at ? format(new Date(update.created_at), 'PPp') : '' }}
                            </div>
                            <div class="text-sm font-medium text-gray-700">
                                {{ update.previous_status }} → {{ update.new_status }}
                            </div>
                            <p v-if="update.note" class="text-sm text-gray-600 mt-1">
                                {{ update.note }}
                            </p>
                            <p v-if="update.root_cause" class="text-sm text-gray-600 mt-1">
                                <span class="font-medium">Root cause:</span> {{ update.root_cause }}
                            </p>
                            <p v-if="update.resolution_summary" class="text-sm text-gray-600 mt-1">
                                <span class="font-medium">Resolution:</span> {{ update.resolution_summary }}
                            </p>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-gray-500">No updates yet.</p>
                </div>

                <div class="p-6">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-md bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 disabled:opacity-50"
                        :disabled="reportLoading"
                        @click="generateReport"
                    >
                        <DocumentTextIcon class="h-4 w-4" />
                        {{ reportLoading ? 'Generating…' : 'Generate report for this task' }}
                    </button>
                    <p v-if="reportError" class="mt-2 text-sm text-red-600">
                        {{ reportError }}
                    </p>
                    <div
                        v-if="reportContent"
                        class="mt-6 p-4 bg-gray-50 rounded-lg prose prose-sm max-w-none"
                        v-html="reportHtml"
                    />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
