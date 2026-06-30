<template>
    <Head title="Payrolls" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Payrolls"
                subtitle="Step 2 — Calculate pay, tax, and NI. Download payslips when done."
            >
                <template #actions>
                    <button @click="bulkCalculatePayroll" class="btn-secondary">
                        Bulk process
                    </button>
                    <Link :href="route('payrolls.create')" class="btn-primary">
                        Process payroll
                    </Link>
                </template>
            </PageHeader>
        </template>

        <div class="space-y-6">
            <WorkflowStepper :current-step="2" />

            <HelpCard title="After processing" variant="tip">
                Once payroll is processed, go to <strong>HMRC</strong> (step 3) to submit your FPS for the pay period.
                Wait ~10 seconds after submit, then click <strong>Poll</strong> until status shows Accepted.
            </HelpCard>

                <!-- Summary Cards -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Total gross" :value="`£${formatCurrency(summary.total_gross_pay)}`" accent="brand" />
                    <StatCard label="Total net" :value="`£${formatCurrency(summary.total_net_pay)}`" accent="emerald" />
                    <StatCard label="Total tax" :value="`£${formatCurrency(summary.total_tax)}`" accent="rose" />
                    <StatCard label="Records" :value="summary.total_employees" accent="slate" />
                </div>

                <!-- Filters -->
                <div class="app-card p-5">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-2">Pay period</label>
                                <input 
                                    v-model="filters.pay_period" 
                                    @input="debouncedFilter"
                                    type="month" 
                                    class="app-input"
                                >
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-2">Employee</label>
                                <select 
                                    v-model="filters.employee_id" 
                                    @change="loadPayrolls"
                                    class="app-input"
                                >
                                    <option value="">All employees</option>
                                    <option v-for="employee in employees" :key="employee.id" :value="employee.id">
                                        {{ employee.full_name || `${employee.first_name} ${employee.last_name}` }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-2">Status</label>
                                <select 
                                    v-model="filters.status" 
                                    @change="loadPayrolls"
                                    class="app-input"
                                >
                                    <option value="">All statuses</option>
                                    <option value="processed">Processed</option>
                                    <option value="pending">Pending</option>
                                    <option value="submitted">Submitted to HMRC</option>
                                </select>
                            </div>
                        </div>
                </div>

                <!-- Payrolls Table -->
                <div class="app-card overflow-hidden">
                    <LoadingSpinner v-if="loading" message="Loading payrolls…" />
                    <EmptyState
                        v-else-if="payrolls.length === 0"
                        title="No payrolls for this period"
                        description="Process payroll for your employees to see records here."
                    >
                        <template #action>
                            <Link :href="route('payrolls.create')" class="btn-primary">
                                Process payroll
                            </Link>
                        </template>
                    </EmptyState>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/80">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Employee</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Period</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Pay date</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Gross</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Net</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="payroll in payrolls" :key="payroll.id" class="transition hover:bg-slate-50/50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100">
                                                <span class="text-sm font-semibold text-brand-700">
                                                    {{ getInitials(payroll.employee?.first_name, payroll.employee?.last_name) }}
                                                </span>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-slate-900">
                                                    {{ payroll.employee?.full_name || `${payroll.employee?.first_name} ${payroll.employee?.last_name}` }}
                                                </div>
                                                <div class="text-sm text-slate-500">{{ payroll.employee?.employee_number }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">
                                        {{ formatPayPeriod(payroll.pay_period) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                        {{ formatDate(payroll.pay_date) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900">
                                        £{{ formatCurrency(payroll.gross_pay) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900">
                                        £{{ formatCurrency(payroll.net_pay) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <StatusBadge :status="getStatusKey(payroll)" />
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex flex-wrap gap-2">
                                            <Link 
                                                :href="route('payrolls.show', payroll.id)" 
                                                class="text-brand-600 hover:text-brand-800"
                                            >
                                                View
                                            </Link>
                                            <button 
                                                @click="downloadPayslip(payroll.id)"
                                                class="text-emerald-600 hover:text-emerald-800"
                                            >
                                                Payslip
                                            </button>
                                            <button 
                                                v-if="!payroll.is_submitted_to_hmrc"
                                                @click="deletePayroll(payroll.id)"
                                                class="text-rose-600 hover:text-rose-800"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Components/PageHeader.vue'
import WorkflowStepper from '@/Components/WorkflowStepper.vue'
import HelpCard from '@/Components/HelpCard.vue'
import StatCard from '@/Components/StatCard.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import EmptyState from '@/Components/EmptyState.vue'
import LoadingSpinner from '@/Components/LoadingSpinner.vue'
import { formatCurrency, formatDate, getInitials } from '@/utils/format'

const payrolls = ref([])
const employees = ref([])
const loading = ref(true)
const summary = ref({
    total_employees: 0,
    total_gross_pay: 0,
    total_net_pay: 0,
    total_tax: 0
})

const filters = ref({
    pay_period: '',
    employee_id: '',
    status: ''
})

const loadPayrolls = async () => {
    try {
        loading.value = true
        const params = new URLSearchParams()
        
        if (filters.value.pay_period) params.append('pay_period', filters.value.pay_period)
        if (filters.value.employee_id) params.append('employee_id', filters.value.employee_id)
        if (filters.value.status) params.append('status', filters.value.status)
        
        const response = await fetch(`/api/payrolls?${params.toString()}`, {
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
            payrolls.value = data.payrolls?.data || []
            employees.value = data.employees || []
            
            // Calculate summary
            summary.value = {
                total_employees: payrolls.value.length,
                total_gross_pay: payrolls.value.reduce((sum, p) => sum + parseFloat(p.gross_pay || 0), 0),
                total_net_pay: payrolls.value.reduce((sum, p) => sum + parseFloat(p.net_pay || 0), 0),
                total_tax: payrolls.value.reduce((sum, p) => sum + parseFloat(p.income_tax || 0), 0)
            }
        } else {
            console.error('Failed to load payrolls:', response.status, response.statusText)
        }
    } catch (error) {
        console.error('Error loading payrolls:', error)
    } finally {
        loading.value = false
    }
}

const bulkCalculatePayroll = async () => {
    if (!confirm('This will process payroll for all eligible employees. Continue?')) {
        return
    }
    
    try {
        const currentMonth = new Date().toISOString().slice(0, 7) // YYYY-MM format
        const response = await fetch('/api/payrolls/bulk-calculate', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                pay_period: currentMonth,
                pay_date: new Date().toISOString().split('T')[0]
            })
        })
        
        if (response.ok) {
            const data = await response.json()
            alert(`Bulk payroll processing completed. ${data.results?.length || 0} employees processed.`)
            loadPayrolls() // Reload the list
        } else {
            const error = await response.json()
            alert(`Error: ${error.message}`)
        }
    } catch (error) {
        console.error('Error in bulk calculation:', error)
        alert('Error processing bulk payroll')
    }
}

const downloadPayslip = async (payrollId) => {
    try {
        const response = await fetch(`/api/payrolls/${payrollId}/payslip`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            const blob = await response.blob()
            const url = window.URL.createObjectURL(blob)
            const a = document.createElement('a')
            a.href = url
            a.download = `payslip-${payrollId}.pdf`
            document.body.appendChild(a)
            a.click()
            window.URL.revokeObjectURL(url)
            document.body.removeChild(a)
        } else {
            alert('Error downloading payslip')
        }
    } catch (error) {
        console.error('Error downloading payslip:', error)
        alert('Error downloading payslip')
    }
}

const deletePayroll = async (payrollId) => {
    if (!confirm('Are you sure you want to delete this payroll record?')) {
        return
    }
    
    try {
        const response = await fetch(`/api/payrolls/${payrollId}`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            loadPayrolls() // Reload the list
        } else {
            const error = await response.json()
            alert(`Error: ${error.message}`)
        }
    } catch (error) {
        console.error('Error deleting payroll:', error)
        alert('Error deleting payroll')
    }
}

// Debounced filter function
let filterTimeout
const debouncedFilter = () => {
    clearTimeout(filterTimeout)
    filterTimeout = setTimeout(() => {
        loadPayrolls()
    }, 300)
}

const getStatusKey = (payroll) => {
    if (payroll.is_submitted_to_hmrc) return 'submitted'
    if (payroll.is_processed) return 'processed'
    return 'pending'
}

const formatPayPeriod = (period) => {
    if (!period) return ''
    const [year, month] = period.split('-')
    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
    return `${monthNames[parseInt(month) - 1]} ${year}`
}

onMounted(() => {
    // Set default filter to current month
    filters.value.pay_period = new Date().toISOString().slice(0, 7)
    loadPayrolls()
})
</script> 