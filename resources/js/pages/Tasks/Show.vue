<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import StatusBadge from '@/Components/App/StatusBadge.vue';
import { dashboard } from '@/routes';
import { ArrowLeftIcon, ClipboardDocumentIcon, DocumentTextIcon } from '@heroicons/vue/24/outline';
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
const copyFeedback = ref(false);

async function copyReportToClipboard() {
    if (!reportContent.value) return;
    try {
        await navigator.clipboard.writeText(reportContent.value);
        copyFeedback.value = true;
        setTimeout(() => { copyFeedback.value = false; }, 2000);
    } catch {
        copyFeedback.value = false;
    }
}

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
                class="inline-flex min-h-[44px] items-center gap-2 text-sm text-muted-foreground transition-colors duration-(--duration-fast) hover:text-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 rounded-md mb-6"
            >
                <ArrowLeftIcon class="h-4 w-4" aria-hidden="true" />
                Back to Dashboard
            </Link>

            <div class="bg-card rounded-xl border border-border shadow-sm overflow-hidden">
                <div class="p-6 border-b border-border">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <StatusBadge :status="task.status" />
                        <span
                            v-if="task.project"
                            class="text-xs font-medium text-accent-foreground bg-accent px-2.5 py-1 rounded-full"
                        >
                            {{ task.project.name }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            Created {{ task.created_at ? format(new Date(task.created_at), 'PPp') : '' }}
                        </span>
                    </div>
                    <h1 class="text-xl font-semibold text-foreground">
                        {{ task.title }}
                    </h1>
                    <p v-if="task.description" class="mt-2 text-sm text-muted-foreground whitespace-pre-wrap">
                        {{ task.description }}
                    </p>
                    <div v-if="task.tags?.length" class="flex flex-wrap gap-1.5 mt-3">
                        <span
                            v-for="tag in task.tags"
                            :key="tag.id"
                            class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-muted text-muted-foreground"
                        >
                            #{{ tag.name }}
                        </span>
                    </div>
                </div>

                <div v-if="task.subtasks?.length" class="p-6 border-b border-border">
                    <h2 class="text-sm font-semibold text-foreground mb-3">Subtasks</h2>
                    <ul class="space-y-2">
                        <li
                            v-for="sub in task.subtasks"
                            :key="sub.id"
                            class="flex items-center gap-2"
                        >
                            <StatusBadge :status="sub.status" />
                            <Link
                                :href="`/tasks/${sub.id}`"
                                class="text-sm font-medium text-brand hover:underline focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 rounded"
                            >
                                {{ sub.title }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <div class="p-6 border-b border-border">
                    <h2 class="text-sm font-semibold text-foreground mb-4">History</h2>
                    <ul v-if="orderedUpdates.length" class="relative space-y-0">
                        <li
                            v-for="(update, index) in orderedUpdates"
                            :key="update.id"
                            class="relative flex gap-4 pb-6 last:pb-0"
                        >
                            <div
                                v-if="index < orderedUpdates.length - 1"
                                class="absolute left-[7px] top-5 bottom-0 w-px bg-border"
                                aria-hidden="true"
                            />
                            <div class="relative z-0 flex h-4 w-4 shrink-0 rounded-full border-2 border-brand bg-card mt-0.5" aria-hidden="true" />
                            <div class="min-w-0 flex-1 pt-0">
                                <div class="text-xs text-muted-foreground">
                                    {{ update.created_at ? format(new Date(update.created_at), 'PPp') : '' }}
                                </div>
                                <div class="mt-0.5 text-sm font-medium text-foreground">
                                    {{ update.previous_status }} → {{ update.new_status }}
                                </div>
                                <p v-if="update.note" class="mt-1 text-sm text-muted-foreground">
                                    {{ update.note }}
                                </p>
                                <p v-if="update.root_cause" class="mt-1 text-sm text-muted-foreground">
                                    <span class="font-medium text-foreground">Root cause:</span> {{ update.root_cause }}
                                </p>
                                <p v-if="update.resolution_summary" class="mt-1 text-sm text-muted-foreground">
                                    <span class="font-medium text-foreground">Resolution:</span> {{ update.resolution_summary }}
                                </p>
                            </div>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">No updates yet.</p>
                </div>

                <div class="p-6">
                    <button
                        type="button"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-md bg-brand px-4 py-2 text-sm font-semibold text-brand-foreground shadow-sm transition-colors duration-(--duration-normal) hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="reportLoading"
                        @click="generateReport"
                    >
                        <DocumentTextIcon class="h-4 w-4" aria-hidden="true" />
                        {{ reportLoading ? 'Generating…' : 'Generate report for this task' }}
                    </button>
                    <p v-if="reportError" class="mt-2 text-sm text-destructive">
                        {{ reportError }}
                    </p>
                    <div v-if="reportContent" class="mt-6 rounded-lg border border-border bg-muted/30 overflow-hidden">
                        <div class="flex items-center justify-end gap-2 border-b border-border bg-muted/50 px-4 py-2">
                            <button
                                type="button"
                                class="inline-flex min-h-[36px] items-center gap-2 rounded-md border border-border bg-background px-3 py-1.5 text-xs font-medium text-foreground shadow-sm transition-colors duration-(--duration-fast) hover:bg-muted focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2"
                                @click="copyReportToClipboard"
                                :aria-label="copyFeedback ? 'Copied' : 'Copy report'"
                            >
                                <ClipboardDocumentIcon class="h-4 w-4" aria-hidden="true" />
                                {{ copyFeedback ? 'Copied' : 'Copy' }}
                            </button>
                        </div>
                        <div
                            class="p-4 prose prose-sm max-w-none prose-headings:text-foreground prose-p:text-card-foreground prose-a:text-brand prose-a:no-underline hover:prose-a:underline"
                            v-html="reportHtml"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
