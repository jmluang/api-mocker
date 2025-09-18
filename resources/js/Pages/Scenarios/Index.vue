<template>
    <div class="p-6 space-y-6">
        <header class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold">API 场景</h1>
                <p class="text-sm text-slate-400">管理并编排 API 运行步骤。</p>
            </div>
            <button class="px-3 py-1.5 rounded bg-sky-600 hover:bg-sky-500" @click="$emit('create')">
                新建场景
            </button>
        </header>
        <section class="bg-slate-800/60 rounded-lg p-4">
            <p v-if="scenarios.length === 0" class="text-sm text-slate-400">
                暂无场景，点击右上角创建。
            </p>
            <ul v-else class="space-y-3">
                <li v-for="scene in scenarios" :key="scene.id" class="p-4 rounded bg-slate-900/60">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-medium">{{ scene.name }}</h2>
                            <p class="text-xs text-slate-400">更新于 {{ scene.updated_at }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button class="text-sm text-sky-400 hover:text-sky-300" @click="$emit('open', scene)">编辑</button>
                            <button class="text-sm text-rose-400 hover:text-rose-300" @click="$emit('run', scene)">运行</button>
                        </div>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>

<script setup lang="ts">
import { defineProps } from 'vue';

defineProps({
    scenarios: {
        type: Array,
        required: true,
        default: () => [],
    },
});
</script>
