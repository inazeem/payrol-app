<template>
    <Head title="Payroll Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Payroll Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-indigo-500 rounded-md flex items-center justify-center">
                                        <UsersIcon class="w-5 h-5 text-white" />
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Total Employees</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ stats.total_employees || '-' }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                                        <CurrencyPoundIcon class="w-5 h-5 text-white" />
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">This Month's Payroll</dt>
                                        <dd class="text-lg font-medium text-gray-900">£{{ formatCurrency(stats.monthly_payroll) }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-yellow-500 rounded-md flex items-center justify-center">
                                        <DocumentTextIcon class="w-5 h-5 text-white" />
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Pending Submissions</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ stats.pending_submissions || '-' }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-red-500 rounded-md flex items-center justify-center">
                                        <ExclamationTriangleIcon class="w-5 h-5 text-white" />
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Failed Submissions</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ stats.failed_submissions || '-' }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <Link :href="route('employees.index')" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow">
                        <div class="p-6">
                            <div class="flex items-center">
                                <UsersIcon class="w-8 h-8 text-indigo-500" />
                                <div class="ml-4">
                                    <h3 class="text-lg font-medium text-gray-900">Manage Employees</h3>
                                    <p class="text-sm text-gray-500">Add, edit, and manage employee records</p>
                                </div>
                            </div>
                        </div>
                    </Link>

                    <Link :href="route('payrolls.index')" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow">
                        <div class="p-6">
                            <div class="flex items-center">
                                <CurrencyPoundIcon class="w-8 h-8 text-green-500" />
                                <div class="ml-4">
                                    <h3 class="text-lg font-medium text-gray-900">Process Payroll</h3>
                                    <p class="text-sm text-gray-500">Calculate and manage payroll runs</p>
                                </div>
                            </div>
                        </div>
                    </Link>

                    <Link :href="route('hmrc.index')" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow">
                        <div class="p-6">
                            <div class="flex items-center">
                                <DocumentTextIcon class="w-8 h-8 text-blue-500" />
                                <div class="ml-4">
                                    <h3 class="text-lg font-medium text-gray-900">HMRC Submissions</h3>
                                    <p class="text-sm text-gray-500">Submit FPS and EPS to HMRC</p>
                                </div>
                            </div>
                        </div>
                    </Link>
                </div>

                <!-- Recent Activity -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Recent Payroll Activity</h3>
                        <div v-if="loading" class="text-center py-4">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mx-auto"></div>
                            <p class="mt-2 text-sm text-gray-500">Loading recent activity...</p>
                        </div>
                        <div v-else-if="recentActivity.length === 0" class="text-center py-4">
                            <p class="text-gray-500">No recent payroll activity</p>
                        </div>
                        <div v-else class="flow-root">
                            <ul class="-mb-8">
                                <li v-for="(activity, index) in recentActivity" :key="activity.id">
                                    <div class="relative pb-8">
                                        <span v-if="index !== recentActivity.length - 1" class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200"></span>
                                        <div class="relative flex space-x-3">
                                            <div>
                                                <span class="h-8 w-8 rounded-full bg-green-500 flex items-center justify-center ring-8 ring-white">
                                                    <CheckIcon class="h-5 w-5 text-white" />
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                                <div>
                                                    <p class="text-sm text-gray-500">
                                                        Payroll processed for 
                                                        <span class="font-medium text-gray-900">{{ activity.employee?.full_name || 'Employee' }}</span>
                                                    </p>
                                                    <p class="text-sm text-gray-500">Net pay: £{{ formatCurrency(activity.net_pay) }}</p>
                                                </div>
                                                <div class="text-right text-sm whitespace-nowrap text-gray-500">
                                                    <time>{{ formatDate(activity.pay_date) }}</time>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    UsersIcon, 
    CurrencyPoundIcon, 
    DocumentTextIcon, 
    ExclamationTriangleIcon,
    CheckIcon 
} from '@heroicons/vue/24/outline'

const stats = ref({})
const recentActivity = ref([])
const loading = ref(true)

const loadDashboardData = async () => {
    try {
        loading.value = true
        
        const [statsResponse, activityResponse] = await Promise.all([
            fetch('/api/dashboard/stats', {
                headers: {
                    'Authorization': `Bearer ${document.querySelector('meta[name="csrf-token"]').getAttribute('content')}`,
                    'Accept': 'application/json',
                }
            }),
            fetch('/api/payrolls?limit=10', {
                headers: {
                    'Authorization': `Bearer ${document.querySelector('meta[name="csrf-token"]').getAttribute('content')}`,
                    'Accept': 'application/json',
                }
            })
        ])
        
        if (statsResponse.ok) {
            const statsData = await statsResponse.json()
            stats.value = statsData.data || {}
        }
        
        if (activityResponse.ok) {
            const activityData = await activityResponse.json()
            recentActivity.value = activityData.data?.slice(0, 10) || []
        }
        
    } catch (error) {
        console.error('Error loading dashboard data:', error)
    } finally {
        loading.value = false
    }
}

const formatCurrency = (amount) => {
    if (!amount) return '0'
    return parseFloat(amount).toLocaleString('en-GB', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    })
}

const formatDate = (dateString) => {
    if (!dateString) return ''
    return new Date(dateString).toLocaleDateString('en-GB')
}

onMounted(() => {
    loadDashboardData()
})
</script> 