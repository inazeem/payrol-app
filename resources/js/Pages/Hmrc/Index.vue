<template>
    <Head title="HMRC Submissions" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                        HMRC Submissions
                    </h2>
                    <div class="mt-1 flex items-center space-x-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            🧪 Sandbox Mode
                        </span>
                        <span class="text-sm text-gray-500">Testing environment - no real submissions</span>
                    </div>
                </div>
                <div class="flex space-x-3">
                    <button 
                        @click="showSubmitModal = true"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-medium"
                    >
                        New Submission
                    </button>
                    <button 
                        @click="checkHmrcConnection"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium"
                    >
                        Test Connection
                    </button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Sandbox Notice -->
                <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-yellow-800">
                                Sandbox Environment
                            </h3>
                            <div class="mt-2 text-sm text-yellow-700">
                                <p>
                                    This is a testing environment that simulates HMRC API responses. 
                                    No real submissions are made to HMRC. All data and responses are simulated for development and testing purposes.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Summary Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">#</span>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Total Submissions</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ stats.total_submissions }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-yellow-500 rounded-md flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">⏳</span>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Pending</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ stats.pending_submissions }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">✓</span>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Successful</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ stats.successful_submissions }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-red-500 rounded-md flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">✗</span>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Failed</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ stats.failed_submissions }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Submission Type</label>
                                <select 
                                    v-model="filters.type" 
                                    @change="loadSubmissions"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                    <option value="">All Types</option>
                                    <option value="FPS">FPS (Full Payment Submission)</option>
                                    <option value="EPS">EPS (Employer Payment Summary)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                                <select 
                                    v-model="filters.status" 
                                    @change="loadSubmissions"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                    <option value="">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="submitted">Submitted</option>
                                    <option value="accepted">Accepted</option>
                                    <option value="failed">Failed</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tax Year</label>
                                <select 
                                    v-model="filters.tax_year" 
                                    @change="loadSubmissions"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                    <option value="">All Years</option>
                                    <option value="2024-25">2024-25</option>
                                    <option value="2025-26">2025-26</option>
                                </select>
                            </div>
                            <div class="flex items-end">
                                <button 
                                    @click="refreshSubmissions"
                                    class="w-full bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium"
                                >
                                    Refresh
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submissions Table -->
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div v-if="loading" class="text-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mx-auto"></div>
                        <p class="mt-2 text-sm text-gray-500">Loading submissions...</p>
                    </div>
                    <div v-else-if="submissions.length === 0" class="text-center py-8">
                        <div class="mx-auto h-12 w-12 text-gray-400">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No submissions found</h3>
                        <p class="mt-1 text-sm text-gray-500">Get started by creating your first HMRC submission.</p>
                        <div class="mt-6">
                            <button 
                                @click="showSubmitModal = true"
                                class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700"
                            >
                                New Submission
                            </button>
                        </div>
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tax Year</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pay Period</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employees</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="submission in submissions" :key="submission.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <div :class="[
                                                    'h-10 w-10 rounded-full flex items-center justify-center text-white text-sm font-medium',
                                                    submission.submission_type === 'FPS' ? 'bg-blue-500' : 'bg-purple-500'
                                                ]">
                                                    {{ submission.submission_type }}
                                                </div>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900">
                                                    {{ getSubmissionTypeLabel(submission.submission_type) }}
                                                </div>
                                                <div class="text-sm text-gray-500">ID: {{ submission.id }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ submission.tax_year }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ formatPayPeriod(submission.pay_period) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ submission.employee_ids?.length || 0 }} employees
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="[
                                            'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                            getStatusClass(submission.status)
                                        ]">
                                            {{ getStatusText(submission.status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ formatDate(submission.submitted_at) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <button 
                                                @click="viewSubmission(submission)"
                                                class="text-indigo-600 hover:text-indigo-900"
                                            >
                                                View
                                            </button>
                                            <button 
                                                v-if="submission.status === 'pending'"
                                                @click="checkStatus(submission.id)"
                                                class="text-blue-600 hover:text-blue-900"
                                            >
                                                Check Status
                                            </button>
                                            <button 
                                                v-if="submission.status === 'failed' && submission.retry_count < 3"
                                                @click="retrySubmission(submission.id)"
                                                class="text-yellow-600 hover:text-yellow-900"
                                            >
                                                Retry
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- New Submission Modal -->
        <div v-if="showSubmitModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">New HMRC Submission</h3>
                    <form @submit.prevent="submitToHmrc">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Submission Type</label>
                                <select 
                                    v-model="submitForm.type" 
                                    required
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                    <option value="">Select type...</option>
                                    <option value="FPS">FPS - Full Payment Submission</option>
                                    <option value="EPS">EPS - Employer Payment Summary</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Pay Period</label>
                                <input 
                                    v-model="submitForm.pay_period" 
                                    type="month" 
                                    required
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                            </div>
                            <div v-if="submitForm.type === 'EPS'">
                                <label class="flex items-center">
                                    <input 
                                        v-model="submitForm.no_payment_for_period" 
                                        type="checkbox"
                                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                    <span class="ml-2 text-sm text-gray-700">No payment for this period</span>
                                </label>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end space-x-3">
                            <button 
                                type="button"
                                @click="showSubmitModal = false"
                                class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-md text-sm font-medium"
                            >
                                Cancel
                            </button>
                            <button 
                                type="submit"
                                :disabled="submitting"
                                class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white px-4 py-2 rounded-md text-sm font-medium"
                            >
                                {{ submitting ? 'Submitting...' : 'Submit to HMRC' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- View Submission Modal -->
        <div v-if="showViewModal && selectedSubmission" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-10 mx-auto p-5 border w-4xl max-w-4xl shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">
                            {{ getSubmissionTypeLabel(selectedSubmission.submission_type) }} Details
                        </h3>
                        <button 
                            @click="showViewModal = false"
                            class="text-gray-400 hover:text-gray-600"
                        >
                            <span class="sr-only">Close</span>
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Status</dt>
                                <dd>
                                    <span :class="[
                                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                        getStatusClass(selectedSubmission.status)
                                    ]">
                                        {{ getStatusText(selectedSubmission.status) }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Tax Year</dt>
                                <dd class="text-sm text-gray-900">{{ selectedSubmission.tax_year }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Pay Period</dt>
                                <dd class="text-sm text-gray-900">{{ formatPayPeriod(selectedSubmission.pay_period) }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Employees</dt>
                                <dd class="text-sm text-gray-900">{{ selectedSubmission.employee_ids?.length || 0 }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Submitted At</dt>
                                <dd class="text-sm text-gray-900">{{ formatDateTime(selectedSubmission.submitted_at) }}</dd>
                            </div>
                            <div v-if="selectedSubmission.correlation_id">
                                <dt class="text-sm font-medium text-gray-500">Correlation ID</dt>
                                <dd class="text-sm text-gray-900">{{ selectedSubmission.correlation_id }}</dd>
                            </div>
                        </div>
                        
                        <div v-if="selectedSubmission.error_message" class="bg-red-50 border border-red-200 rounded-md p-4">
                            <h4 class="text-sm font-medium text-red-800">Error Details</h4>
                            <p class="mt-1 text-sm text-red-700">{{ selectedSubmission.error_message }}</p>
                        </div>
                        
                        <div v-if="selectedSubmission.submission_data" class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-gray-700 mb-2">Submission Data</h4>
                            <pre class="text-xs text-gray-600 whitespace-pre-wrap max-h-64 overflow-y-auto">{{ JSON.stringify(selectedSubmission.submission_data, null, 2) }}</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const submissions = ref([])
const loading = ref(true)
const showSubmitModal = ref(false)
const showViewModal = ref(false)
const selectedSubmission = ref(null)
const submitting = ref(false)

const stats = ref({
    total_submissions: 0,
    pending_submissions: 0,
    successful_submissions: 0,
    failed_submissions: 0
})

const filters = ref({
    type: '',
    status: '',
    tax_year: ''
})

const submitForm = ref({
    type: '',
    pay_period: new Date().toISOString().slice(0, 7),
    no_payment_for_period: false
})

const loadSubmissions = async () => {
    try {
        loading.value = true
        const params = new URLSearchParams()
        
        if (filters.value.type) params.append('type', filters.value.type)
        if (filters.value.status) params.append('status', filters.value.status)
        if (filters.value.tax_year) params.append('tax_year', filters.value.tax_year)
        
        const response = await fetch(`/api/hmrc/submissions?${params.toString()}`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            submissions.value = data.data || []
            
            // Calculate stats
            stats.value = {
                total_submissions: submissions.value.length,
                pending_submissions: submissions.value.filter(s => s.status === 'pending').length,
                successful_submissions: submissions.value.filter(s => ['submitted', 'accepted'].includes(s.status)).length,
                failed_submissions: submissions.value.filter(s => s.status === 'failed').length
            }
        } else {
            console.error('Failed to load submissions:', response.status, response.statusText)
        }
    } catch (error) {
        console.error('Error loading submissions:', error)
    } finally {
        loading.value = false
    }
}

const submitToHmrc = async () => {
    if (!submitForm.value.type || !submitForm.value.pay_period) return
    
    try {
        submitting.value = true
        
        const endpoint = submitForm.value.type === 'FPS' ? '/api/hmrc/submit-fps' : '/api/hmrc/submit-eps'
        const payload = {
            pay_period: submitForm.value.pay_period
        }
        
        if (submitForm.value.type === 'EPS') {
            payload.no_payment_for_period = submitForm.value.no_payment_for_period
        }
        
        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        })
        
        if (response.ok) {
            const data = await response.json()
            const statusIcon = data.submission.status === 'accepted' ? '✅' : 
                             data.submission.status === 'submitted' ? '⏳' : '❌'
            
            alert(`${statusIcon} ${submitForm.value.type} submitted successfully!\n\n🧪 Sandbox Mode\nStatus: ${data.submission.status}\nCorrelation ID: ${data.submission.correlation_id}`)
            showSubmitModal.value = false
            submitForm.value = {
                type: '',
                pay_period: new Date().toISOString().slice(0, 7),
                no_payment_for_period: false
            }
            loadSubmissions() // Reload the list
        } else {
            const error = await response.json()
            alert(`❌ Error: ${error.message}`)
        }
    } catch (error) {
        console.error('Error submitting to HMRC:', error)
        alert('❌ Error submitting to HMRC')
    } finally {
        submitting.value = false
    }
}

const checkStatus = async (submissionId) => {
    try {
        const response = await fetch(`/api/hmrc/submissions/${submissionId}/status`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            const statusIcon = data.submission.status === 'accepted' ? '✅' : 
                             data.submission.status === 'processing' ? '⚙️' : 
                             data.submission.status === 'submitted' ? '⏳' : '❌'
            
            alert(`${statusIcon} Status Update\n\n🧪 Sandbox Mode\nStatus: ${data.submission.status}\nMessage: ${data.status_response.message}`)
            loadSubmissions() // Reload to get updated status
        } else {
            alert('❌ Error checking status')
        }
    } catch (error) {
        console.error('Error checking status:', error)
        alert('❌ Error checking status')
    }
}

const retrySubmission = async (submissionId) => {
    if (!confirm('🧪 Sandbox Mode\n\nAre you sure you want to retry this submission?\n\nThis will simulate a new submission attempt.')) {
        return
    }
    
    try {
        const response = await fetch(`/api/hmrc/submissions/${submissionId}/retry`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            const statusIcon = data.submission.status === 'accepted' ? '✅' : 
                             data.submission.status === 'submitted' ? '⏳' : '❌'
            
            alert(`${statusIcon} Submission retry initiated\n\n🧪 Sandbox Mode\nNew Status: ${data.submission.status}`)
            loadSubmissions() // Reload the list
        } else {
            const error = await response.json()
            alert(`❌ Error: ${error.message}`)
        }
    } catch (error) {
        console.error('Error retrying submission:', error)
        alert('❌ Error retrying submission')
    }
}

const checkHmrcConnection = async () => {
    try {
        const response = await fetch('/api/hmrc/test-connection', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            if (data.success) {
                alert(`✅ ${data.message}\n\n🧪 Sandbox Environment\nAPI Version: ${data.data.api_version}\nRate Limit: ${data.data.rate_limit?.remaining} requests remaining`)
            } else {
                alert(`❌ ${data.message}`)
            }
        } else {
            alert('❌ HMRC connection test failed')
        }
    } catch (error) {
        console.error('Error testing connection:', error)
        alert('❌ Error testing HMRC connection')
    }
}

const viewSubmission = (submission) => {
    selectedSubmission.value = submission
    showViewModal.value = true
}

const refreshSubmissions = () => {
    loadSubmissions()
}

const getSubmissionTypeLabel = (type) => {
    return {
        'FPS': 'Full Payment Submission',
        'EPS': 'Employer Payment Summary'
    }[type] || type
}

const getStatusClass = (status) => {
    return {
        'pending': 'bg-yellow-100 text-yellow-800',
        'submitted': 'bg-blue-100 text-blue-800',
        'accepted': 'bg-green-100 text-green-800',
        'failed': 'bg-red-100 text-red-800'
    }[status] || 'bg-gray-100 text-gray-800'
}

const getStatusText = (status) => {
    return {
        'pending': 'Pending',
        'submitted': 'Submitted',
        'accepted': 'Accepted',
        'failed': 'Failed'
    }[status] || status
}

const formatDate = (date) => {
    if (!date) return ''
    return new Date(date).toLocaleDateString('en-GB')
}

const formatDateTime = (date) => {
    if (!date) return ''
    return new Date(date).toLocaleString('en-GB')
}

const formatPayPeriod = (period) => {
    if (!period) return ''
    const [year, month] = period.split('-')
    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
    return `${monthNames[parseInt(month) - 1]} ${year}`
}

onMounted(() => {
    loadSubmissions()
})
</script> 