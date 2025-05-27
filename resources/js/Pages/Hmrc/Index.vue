<template>
    <Head title="HMRC Submissions" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                HMRC Submissions
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-center py-8">
                            <h3 class="text-lg font-medium text-gray-900">HMRC Integration</h3>
                            <p class="mt-2 text-sm text-gray-500">
                                Submit FPS and EPS returns to HMRC and track submission status.
                            </p>
                            <div class="mt-6">
                                <p class="text-sm text-gray-600">HMRC submission functionality will be implemented here.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
</script> 