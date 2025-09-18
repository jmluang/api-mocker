<template>
    <div class="flex flex-col h-full">
        <header class="border-b border-slate-800 p-4 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold">{{ scenario.name }}</h1>
                <p class="text-xs text-slate-400">配置请求步骤、参数与断言。</p>
            </div>
            <div class="flex gap-2">
                <button class="px-3 py-1.5 rounded bg-slate-700 hover:bg-slate-600" @click="$emit('save')">保存</button>
                <button class="px-3 py-1.5 rounded bg-sky-600 hover:bg-sky-500" @click="$emit('run')">运行</button>
            </div>
        </header>
        <main class="grid grid-cols-[320px_1fr] flex-1 overflow-hidden">
            <aside class="border-r border-slate-800 overflow-y-auto p-4 space-y-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-300">步骤</h2>
                    <p class="text-xs text-slate-500">拖拽排序以定义执行顺序。</p>
                </div>
                <ul class="space-y-2">
                    <li v-for="step in steps" :key="step.id" class="p-3 rounded bg-slate-900/60">
                        <p class="text-sm font-medium">{{ step.name }}</p>
                        <p class="text-xs text-slate-500">{{ step.method.toUpperCase() }} {{ step.uri }}</p>
                    </li>
                </ul>
                <button class="w-full px-3 py-2 text-sm rounded bg-slate-700 hover:bg-slate-600" @click="$emit('add-step')">
                    添加步骤
                </button>
            </aside>
            <section class="overflow-y-auto p-6 space-y-6">
                <div class="bg-slate-900/60 border border-slate-800 rounded-lg p-4">
                    <h2 class="text-sm font-semibold text-slate-300">参数设置</h2>
                    <p class="text-xs text-slate-500">支持跨步骤变量引用，使用 <code>{{ '{' }}{{ 'step.variable' }}{{ '}' }}</code> 语法。</p>
                </div>
                <div class="bg-slate-900/60 border border-slate-800 rounded-lg p-4">
                    <h2 class="text-sm font-semibold text-slate-300">断言配置</h2>
                    <p class="text-xs text-slate-500">JSONPath、状态码、响应时间等断言将在此管理。</p>
                </div>
                <div class="bg-slate-900/60 border border-amber-500/60 rounded-lg p-4">
                    <h2 class="text-sm font-semibold text-amber-400">导出功能占位</h2>
                    <p class="text-xs text-amber-200/80">导出与导入功能将于后续版本实现。</p>
                </div>
            </section>
        </main>
    </div>
</template>

<script setup lang="ts">
import { defineProps } from 'vue';

defineProps({
    scenario: {
        type: Object,
        required: true,
    },
    steps: {
        type: Array,
        required: true,
        default: () => [],
    },
});
</script>
