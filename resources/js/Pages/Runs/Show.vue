<template>
    <div class="p-6 space-y-6">
        <header class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold">运行详情 #{{ run.id }}</h1>
                <p class="text-sm text-slate-400">当前状态：{{ run.status }}</p>
            </div>
            <button class="px-3 py-1.5 rounded bg-slate-700 hover:bg-slate-600" @click="$emit('refresh')">
                刷新
            </button>
        </header>
        <section class="bg-slate-800/60 rounded-lg p-4 min-h-[240px]">
            <p v-if="run.logs.length === 0" class="text-sm text-slate-400">暂无日志记录。</p>
            <ul v-else class="space-y-2 text-xs font-mono text-slate-300">
                <li v-for="(line, idx) in run.logs" :key="idx">{{ line }}</li>
            </ul>
        </section>
    </div>
</template>

<script setup lang="ts">
import { defineProps } from 'vue';

defineProps({
    run: {
        type: Object,
        required: true,
    },
});
</script>
