<!--
OAuth2 Passport Server — a centralized, modular authorization server
implementing OAuth 2.0 and OpenID Connect specifications.

Copyright (c) 2026 Elvis Yerel Roman Concha
SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
    <v-main-layout>
        <v-head
            :title="__('Available scopes')"
            :description="__('Review the scopes available to this system and their permissions')"
            icon="mdi mdi-shield-key-outline"
        >
            <template #bottom>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="w-full sm:max-w-md">
                        <label for="scope-search" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('Search scopes') }}
                        </label>
                        <div class="relative">
                            <i class="mdi mdi-magnify absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input
                                id="scope-search"
                                v-model="search"
                                type="search"
                                :placeholder="__('Search by scope name or description')"
                                class="w-full rounded-lg border border-gray-300 bg-white py-2 pl-10 pr-3 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-400" aria-live="polite">
                        {{ filteredScopes.length }} {{ __('of') }} {{ scopes.length }} {{ __('scopes') }}
                    </div>
                </div>
            </template>
        </v-head>

        <main class="p-6">
            <div v-if="pageScopes.length" class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    <li
                        v-for="scope in pageScopes"
                        :key="scope.id"
                        class="flex items-start justify-between gap-4 px-4 py-4 transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/40 sm:px-6"
                    >
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                                <i class="mdi mdi-key-variant text-lg"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="break-all font-mono text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ scope.id }}
                                    </h2>
                                    <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                        {{ scope.id?.includes(':') ? __('System permission') : __('OAuth / OpenID Connect') }}
                                    </span>
                                </div>
                                <p class="mt-1 break-words text-sm leading-6 text-gray-600 dark:text-gray-300">
                                    {{ scope.description || __('No description available') }}
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="shrink-0 rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-blue-400"
                            :aria-label="__('Copy scope name')"
                            :title="__('Copy scope name')"
                            @click="copyScope(scope.id)"
                        >
                            <i class="mdi mdi-content-copy"></i>
                        </button>
                    </li>
                </ul>
            </div>

            <div v-else class="rounded-xl border border-dashed border-gray-300 px-6 py-16 text-center dark:border-gray-700">
                <i class="mdi mdi-shield-off-outline text-5xl text-gray-300 dark:text-gray-600"></i>
                <h2 class="mt-3 text-lg font-medium text-gray-800 dark:text-gray-200">
                    {{ search ? __('No matching scopes') : __('No scopes available') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ search ? __('Try another search term.') : __('There are no scopes available for this account.') }}
                </p>
            </div>

            <v-paginate
                v-if="totalPages > 1"
                v-model="currentPage"
                :total-pages="totalPages"
                class="mt-6"
            />
        </main>
    </v-main-layout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import VMainLayout from '@/components/VMainLayout.vue';
import VHead from '@/components/VHead.vue';
import VPaginate from '@/components/VPaginate.vue';
import { __ } from '@/config/locale.js';

const props = defineProps({
    scopes: { type: Array, default: () => [] },
});

const pageSize = 30;
const search = ref('');
const currentPage = ref(1);

const scopes = computed(() => (props.scopes ?? []).map((scope) => ({
    id: String(scope.id ?? ''),
    description: String(scope.description ?? ''),
})));

const filteredScopes = computed(() => {
    const query = search.value.trim().toLocaleLowerCase();
    const items = query
        ? scopes.value.filter((scope) => `${scope.id} ${scope.description}`.toLocaleLowerCase().includes(query))
        : scopes.value;

    return [...items].sort((a, b) => a.id.localeCompare(b.id));
});

const totalPages = computed(() => Math.ceil(filteredScopes.value.length / pageSize));
const pageScopes = computed(() => {
    const start = (currentPage.value - 1) * pageSize;
    return filteredScopes.value.slice(start, start + pageSize);
});

watch(search, () => {
    currentPage.value = 1;
});

watch(totalPages, (total) => {
    if (currentPage.value > total) currentPage.value = Math.max(total, 1);
});

async function copyScope(id) {
    try {
        await navigator.clipboard.writeText(id);
        window.$notify?.success(__('Scope copied to clipboard'));
    } catch {
        window.$notify?.error(__('Failed to copy to clipboard'));
    }
}
</script>
