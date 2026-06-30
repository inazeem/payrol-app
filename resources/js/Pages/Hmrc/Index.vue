<template>
    <Head title="HMRC Submissions" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                        HMRC Submissions
                        <span v-if="hmrcEnvironment.mode === 'local_demo'" class="ml-2 px-2 py-1 bg-yellow-100 text-yellow-800 text-sm rounded">
                            Local demo
                        </span>
                        <span v-else-if="hmrcEnvironment.mode === 'hmrc_test'" class="ml-2 px-2 py-1 bg-blue-100 text-blue-800 text-sm rounded">
                            HMRC test (ETS)
                        </span>
                        <span v-else class="ml-2 px-2 py-1 bg-green-100 text-green-800 text-sm rounded">
                            HMRC live
                        </span>
                    </h2>
                    <div class="mt-1 flex items-center space-x-2">
                        <span class="text-sm text-gray-500">{{ hmrcEnvironment.description }}</span>
                    </div>
                </div>
                <div class="flex space-x-3">
                    <button
                        @click="pollPendingSubmissions"
                        :disabled="pollingAll"
                        class="bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white px-4 py-2 rounded-md text-sm font-medium"
                    >
                        {{ pollingAll ? 'Polling...' : 'Poll Pending' }}
                    </button>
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
                <!-- Authorization Status (for live API) -->
                <div class="mb-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6 bg-white border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                Authorization Status
                                <span v-if="sandboxMode" class="ml-2 px-2 py-1 bg-yellow-100 text-yellow-800 text-sm rounded">
                                    Demo Mode - Authorization Not Required
                                </span>
                            </h3>
                            
                            <div v-if="authStatus.authorized" class="flex items-center text-green-600">
                                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span>Authorized with HMRC</span>
                            </div>
                            
                            <div v-else class="space-y-4">
                                <div class="flex items-center text-red-600">
                                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                    </svg>
                                    <span>Not authorized with HMRC</span>
                                </div>
                                
                                <button 
                                    @click="authorize"
                                    :disabled="authorizing || sandboxMode"
                                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50"
                                >
                                    <span v-if="authorizing">Authorizing...</span>
                                    <span v-else-if="sandboxMode">Authorize with HMRC (Demo)</span>
                                    <span v-else>Authorize with HMRC</span>
                                </button>
                                
                                <div v-if="sandboxMode" class="text-sm text-gray-500">
                                    In sandbox mode, authorization is simulated locally. Switch to test mode for real HMRC authorization.
                                </div>
                            </div>
                            
                            <div v-if="authStatus.authorized" class="mt-4">
                                <button 
                                    @click="clearAuthorization"
                                    class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded text-sm"
                                >
                                    Clear Authorization
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RTI Information (for XML submissions) -->
                <div class="mb-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6 bg-white border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                RTI Submission Method
                                <span v-if="sandboxMode" class="ml-2 px-2 py-1 bg-yellow-100 text-yellow-800 text-sm rounded">
                                    Demo Mode - XML Simulation
                                </span>
                                <span v-else class="ml-2 px-2 py-1 bg-blue-100 text-blue-800 text-sm rounded">
                                    Live RTI XML Submissions
                                </span>
                            </h3>
                            
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h4 class="text-sm font-medium text-blue-800">
                                            Real Time Information (RTI) Submissions
                                        </h4>
                                        <div class="mt-2 text-sm text-blue-700">
                                            <p class="mb-2">RTI submissions use <strong>XML documents</strong> sent to HMRC's Government Gateway, not OAuth APIs.</p>
                                            <ul class="list-disc list-inside space-y-1">
                                                <li><strong>FPS (Full Payment Submission):</strong> Employee payment details</li>
                                                <li><strong>EPS (Employer Payment Summary):</strong> Employer liability summary</li>
                                                <li><strong>IRMark Authentication:</strong> XML digital signatures for security</li>
                                                <li><strong>Government Gateway:</strong> Direct XML submission portal</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="!sandboxMode" class="bg-green-50 border border-green-200 rounded-lg p-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                        </svg>
                                    </div>
                                    <div class="ml-3 flex-1">
                                        <h4 class="text-sm font-medium text-green-800">
                                            RTI Configuration Ready
                                        </h4>
                                        <p class="mt-1 text-sm text-green-700">
                                            Your application is configured for RTI XML submissions to HMRC's Government Gateway.
                                            <br>
                                            <strong>Endpoint:</strong> {{ hmrcEndpoints.submission_url || authStatus.base_url || 'Not configured' }}
                                        </p>
                                        <div class="mt-3">
                                            <button 
                                                @click="testRtiSubmission"
                                                :disabled="testingRti"
                                                class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50"
                                            >
                                                <svg v-if="testingRti" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                {{ testingRti ? 'Testing...' : 'Test RTI Submission' }}
                                            </button>
                                        </div>
                                        <div v-if="testRtiResult" class="mt-3 rounded-md p-3" :class="testRtiResult.success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                                            <p class="text-sm font-medium">{{ testRtiResult.title }}</p>
                                            <p class="mt-1 text-sm">{{ testRtiResult.message }}</p>
                                            <p v-if="testRtiResult.correlationId" class="mt-1 text-xs">
                                                Correlation ID: {{ testRtiResult.correlationId }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h4 class="text-sm font-medium text-yellow-800">
                                            Demo Mode Active
                                        </h4>
                                        <p class="mt-1 text-sm text-yellow-700">
                                            RTI submissions are simulated. No real data is sent to HMRC.
                                            <br>
                                            To enable live RTI: <code class="bg-yellow-100 px-1 rounded">php artisan hmrc:mode test</code>
                                        </p>
                                    </div>
                                </div>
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
                                                class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-900"
                                            >
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                View
                                            </button>
                                            <button
                                                @click="downloadFullResponse(submission.id)"
                                                class="inline-flex items-center gap-1 text-slate-700 hover:text-slate-900"
                                            >
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M7 4h8l4 4v12a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z" />
                                                </svg>
                                                Download Response
                                            </button>
                                            <button 
                                                v-if="canPollSubmission(submission)"
                                                @click="checkStatus(submission.id)"
                                                :disabled="pollingIds.has(submission.id)"
                                                class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-900"
                                            >
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v6h6M20 20v-6h-6" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 10a8 8 0 00-14-5.3L4 10m16 4l-2 5.3A8 8 0 014 14" />
                                                </svg>
                                                {{ pollingIds.has(submission.id) ? 'Polling...' : 'Poll' }}
                                            </button>
                                            <button 
                                                v-if="canRetrySubmission(submission)"
                                                @click="retrySubmission(submission.id)"
                                                class="inline-flex items-center gap-1 text-yellow-600 hover:text-yellow-900"
                                            >
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v6h6" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 20a8 8 0 00-2.34-5.66A8 8 0 006 8H4" />
                                                </svg>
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
                        <div class="flex items-center gap-2">
                            <button
                                @click="downloadSubmissionXml(selectedSubmission.id)"
                                class="inline-flex items-center gap-1 bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-md text-xs font-medium"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16V4m0 12l-3-3m3 3l3-3M4 20h16" />
                                </svg>
                                Download XML
                            </button>
                            <button
                                @click="downloadFullResponse(selectedSubmission.id)"
                                class="inline-flex items-center gap-1 bg-slate-700 hover:bg-slate-800 text-white px-3 py-1.5 rounded-md text-xs font-medium"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M7 4h8l4 4v12a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z" />
                                </svg>
                                Download Full Response
                            </button>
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
const pollingAll = ref(false)
const pollingIds = ref(new Set())
const sandboxMode = ref(false)
const hmrcEnvironment = ref({
    mode: 'hmrc_test',
    label: 'HMRC test (ETS)',
    description: 'Real submissions to HMRC External Test Service',
    badge_class: 'blue',
})

const authStatus = ref({
    required: false,
    authorized: false,
    message: ''
})
const hmrcEndpoints = ref({
    base_url: '',
    submission_url: '',
    poll_url: ''
})
const authorizing = ref(false)
const testingRti = ref(false)
const testRtiResult = ref(null)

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

const getTaxYearFromPayPeriod = (payPeriod) => {
    const [yearStr, monthStr] = payPeriod.split('-')
    const year = parseInt(yearStr, 10)
    const month = parseInt(monthStr, 10)

    if (Number.isNaN(year) || Number.isNaN(month)) {
        return ''
    }

    const taxYearStart = month >= 4 ? year : year - 1
    const taxYearEndShort = String((taxYearStart + 1) % 100).padStart(2, '0')

    return `${taxYearStart}-${taxYearEndShort}`
}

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
            submissions.value = data.submissions?.data || data.data || []
            
            // Update sandbox mode and auth status from backend
            sandboxMode.value = data.sandbox_mode || false
            hmrcEnvironment.value = data.hmrc_environment || data.authorization_status?.hmrc_environment || hmrcEnvironment.value
            authStatus.value = data.authorization_status || {
                required: false,
                authorized: false,
                message: ''
            }
            hmrcEndpoints.value = {
                base_url: data.authorization_status?.base_url || hmrcEndpoints.value.base_url,
                submission_url: data.authorization_status?.submission_url || hmrcEndpoints.value.submission_url,
                poll_url: data.authorization_status?.poll_url || hmrcEndpoints.value.poll_url
            }
            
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
            pay_period: submitForm.value.pay_period,
            tax_year: getTaxYearFromPayPeriod(submitForm.value.pay_period)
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
            
            const envLabel = sandboxMode.value ? 'Sandbox Mode' : 'HMRC Test/Live Mode'
            alert(`${statusIcon} ${submitForm.value.type} submitted successfully!\n\n${envLabel}\nStatus: ${data.submission.status}\nCorrelation ID: ${data.submission.correlation_id || 'N/A'}`)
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
    if (pollingIds.value.has(submissionId)) {
        return
    }

    try {
        pollingIds.value.add(submissionId)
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
            
            const envLabel = sandboxMode.value ? 'Sandbox Mode' : 'HMRC Test/Live Mode'
            alert(`${statusIcon} Status Update\n\n${envLabel}\nStatus: ${data.submission.status}\nMessage: ${data.poll_result?.message || data.message || 'No message returned'}`)
            loadSubmissions() // Reload to get updated status
        } else {
            alert('❌ Error checking status')
        }
    } catch (error) {
        console.error('Error checking status:', error)
        alert('❌ Error checking status')
    } finally {
        pollingIds.value.delete(submissionId)
        pollingIds.value = new Set(pollingIds.value)
    }
}

const pollPendingSubmissions = async () => {
    const pendingSubmissions = submissions.value.filter(s => canPollSubmission(s))

    if (pendingSubmissions.length === 0) {
        alert('No pending/submitted submissions available to poll.')
        return
    }

    pollingAll.value = true

    let successCount = 0
    let failedCount = 0

    for (const submission of pendingSubmissions) {
        try {
            await checkStatus(submission.id)
            successCount++
        } catch (error) {
            failedCount++
            console.error('Error polling submission', submission.id, error)
        }
    }

    pollingAll.value = false

    alert(`Polling complete. Updated: ${successCount}, Failed polls: ${failedCount}`)
}

const retrySubmission = async (submissionId) => {
    const envLabel = sandboxMode.value ? 'Sandbox Mode' : 'HMRC Test/Live Mode'
    if (!confirm(`${envLabel}\n\nAre you sure you want to retry this submission?`)) {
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
            
            alert(`${statusIcon} Submission retry initiated\n\n${envLabel}\nNew Status: ${data.submission.status}`)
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
                const envLabel = hmrcEnvironment.value.label || (data.sandbox_mode ? 'Local demo' : 'HMRC test/live')
                alert(`✅ ${data.message}\n\n${envLabel}\nSubmission Endpoint: ${data.data.endpoint}\nPoll Endpoint: ${data.data.poll_endpoint}`)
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

const downloadSubmissionXml = (submissionId) => {
    window.open(`/api/hmrc/submissions/${submissionId}/download-xml`, '_blank')
}

const downloadFullResponse = (submissionId) => {
    window.open(`/api/hmrc/submissions/${submissionId}/download-response`, '_blank')
}

const loadHmrcConfig = async () => {
    try {
        const response = await fetch('/test-hmrc-config', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            sandboxMode.value = data.sandbox_mode || false
            hmrcEnvironment.value = data.hmrc_environment || data.authorization_status?.hmrc_environment || hmrcEnvironment.value
            authStatus.value = data.authorization_status || {
                required: false,
                authorized: false,
                message: ''
            }
            hmrcEndpoints.value = {
                base_url: data.base_url || '',
                submission_url: data.endpoints?.submission || '',
                poll_url: data.endpoints?.polling || ''
            }
            console.log('HMRC Config loaded:', { sandboxMode: sandboxMode.value, authStatus: authStatus.value })
        }
    } catch (error) {
        console.error('Error loading HMRC config:', error)
    }
}

const getSubmissionTypeLabel = (type) => {
    return {
        'FPS': 'Full Payment Submission',
        'EPS': 'Employer Payment Summary'
    }[type] || type
}

const canPollSubmission = (submission) => {
    return !!submission?.correlation_id && ['pending', 'submitted', 'processing'].includes(submission?.status)
}

const canRetrySubmission = (submission) => {
    if (!submission || (submission.retry_count ?? 0) >= 3) {
        return false
    }

    const hasGovTalkErrors = Array.isArray(submission.response_data?.govtalk_errors)
        && submission.response_data.govtalk_errors.length > 0

    return ['failed', 'rejected'].includes(submission.status)
        || !!submission.error_message
        || !!submission.error_code
        || hasGovTalkErrors
}

const getStatusClass = (status) => {
    return {
        'pending': 'bg-yellow-100 text-yellow-800',
        'submitted': 'bg-blue-100 text-blue-800',
        'accepted': 'bg-green-100 text-green-800',
        'rejected': 'bg-orange-100 text-orange-800',
        'failed': 'bg-red-100 text-red-800'
    }[status] || 'bg-gray-100 text-gray-800'
}

const getStatusText = (status) => {
    return {
        'pending': 'Pending',
        'submitted': 'Submitted',
        'accepted': 'Accepted',
        'rejected': 'Rejected',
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

const authorize = async () => {
    if (sandboxMode.value) {
        // Demo mode - show informational message
        alert(`🧪 Demo Mode - HMRC Authorization\n\nThis is a demonstration of the HMRC authorization process.\n\nIn live mode, this would:\n1. Redirect you to HMRC's authorization page\n2. Ask you to log in with your Government Gateway credentials\n3. Grant permissions to your application\n4. Return with an authorization code\n5. Exchange the code for access tokens\n\nTo test real authorization:\n1. Run: php artisan hmrc:mode test\n2. Add your HMRC test credentials to .env\n3. Restart the application`)
        return
    }
    
    authorizing.value = true
    try {
        const response = await fetch('/api/hmrc/auth-url', {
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
                // Open authorization URL in new window
                window.open(data.auth_url, 'hmrc-auth', 'width=600,height=700')
                
                // Listen for authorization completion
                const checkAuth = setInterval(async () => {
                    try {
                        await loadSubmissions()
                        if (authStatus.value.authorized) {
                            clearInterval(checkAuth)
                            alert('Successfully authorized with HMRC')
                        }
                    } catch (error) {
                        // Continue checking
                    }
                }, 2000)
                
                // Stop checking after 5 minutes
                setTimeout(() => clearInterval(checkAuth), 300000)
            } else {
                alert(data.message)
            }
        } else {
            alert('❌ Error authorizing with HMRC')
        }
    } catch (error) {
        console.error('Authorization error:', error)
        alert('❌ Error authorizing with HMRC')
    } finally {
        authorizing.value = false
    }
}

const clearAuthorization = async () => {
    try {
        const response = await fetch('/api/hmrc/clear-auth', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            await loadSubmissions()
            alert('Authorization cleared')
        } else {
            alert('❌ Error clearing authorization')
        }
    } catch (error) {
        console.error('Clear auth error:', error)
        alert('❌ Error clearing authorization')
    }
}

const testRtiSubmission = async () => {
    if (sandboxMode.value) {
        testRtiResult.value = {
            success: false,
            title: 'Demo mode active',
            message: 'RTI test submission is simulated in sandbox mode. Switch to HMRC test/live mode to send real XML submissions.',
            correlationId: null
        }
        return
    }
    
    if (!confirm('⚠️ RTI Test Submission\n\nThis will submit a test FPS to HMRC with sample data.\n\nAre you sure you want to proceed?')) {
        return
    }
    
    testingRti.value = true
    testRtiResult.value = null
    
    try {
        const response = await fetch('/api/hmrc/test-rti', {
            method: 'POST',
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
            const result = data.result

            testRtiResult.value = {
                success: !!result.success,
                title: `RTI Test: ${result.status || 'unknown'}`,
                message: result.message || 'No message returned',
                correlationId: result.correlation_id || null
            }
            
            if (result.success) {
                loadSubmissions() // Reload the list
            }
        } else {
            const error = await response.json()
            testRtiResult.value = {
                success: false,
                title: 'RTI test failed',
                message: error.message || 'Unknown error',
                correlationId: null
            }
        }
    } catch (error) {
        console.error('RTI test error:', error)
        testRtiResult.value = {
            success: false,
            title: 'RTI test failed',
            message: 'Network error while testing RTI submission',
            correlationId: null
        }
    } finally {
        testingRti.value = false
    }
}

onMounted(() => {
    loadSubmissions()
    loadHmrcConfig()
})
</script> 