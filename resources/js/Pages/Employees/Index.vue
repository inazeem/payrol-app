<template>
    <Head title="Employees" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Employees"
                subtitle="Step 1 — Add staff with NINO, tax code, and salary before running payroll."
            >
                <template #actions>
                    <Link :href="route('employees.create')" class="btn-primary">
                        <PlusIcon class="h-4 w-4" />
                        Add employee
                    </Link>
                </template>
            </PageHeader>
        </template>

        <div class="space-y-6">
            <WorkflowStepper :current-step="1" />

            <HelpCard title="What you need for each employee" variant="info">
                Enter a valid UK National Insurance number, tax code, date of birth, and annual salary.
                HMRC will reject RTI submissions if the NINO format is wrong.
            </HelpCard>

                <!-- Search and Filter -->
                <div class="app-card p-5">
                        <div class="flex flex-col sm:flex-row gap-4">
                            <div class="flex-1">
                                <input 
                                    v-model="searchTerm" 
                                    @input="debouncedSearch"
                                    type="text" 
                                    placeholder="Search by name, email or employee number…" 
                                    class="app-input"
                                >
                            </div>
                            <div class="sm:w-48">
                                <select 
                                    v-model="statusFilter" 
                                    @change="filterEmployees"
                                    class="app-input"
                                >
                                    <option value="">All employees</option>
                                    <option value="active">Active only</option>
                                    <option value="inactive">Inactive only</option>
                                </select>
                            </div>
                        </div>
                </div>

                <!-- Employees Table -->
                <div class="app-card overflow-hidden">
                    <LoadingSpinner v-if="loading" message="Loading employees…" />
                    <EmptyState
                        v-else-if="filteredEmployees.length === 0"
                        title="No employees yet"
                        description="Add your first employee to start processing payroll."
                        :icon="UsersIcon"
                    >
                        <template #action>
                            <Link :href="route('employees.create')" class="btn-primary">
                                <PlusIcon class="h-4 w-4" />
                                Add employee
                            </Link>
                        </template>
                    </EmptyState>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50/80">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Employee</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Number</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Salary</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="employee in filteredEmployees" :key="employee.id" class="transition hover:bg-slate-50/50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="h-10 w-10 flex-shrink-0">
                                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-100">
                                                    <span class="text-sm font-semibold text-brand-700">
                                                        {{ getInitials(employee.first_name, employee.last_name) }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-slate-900">
                                                    {{ employee.full_name || `${employee.first_name} ${employee.last_name}` }}
                                                </div>
                                                <div class="text-sm text-slate-500">{{ employee.title || '' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900">
                                        {{ employee.employee_number }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                        {{ employee.email }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900">
                                        £{{ formatCurrency(employee.annual_salary) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <StatusBadge :status="employee.is_active ? 'active' : 'inactive'" />
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex flex-wrap gap-2">
                                            <Link 
                                                :href="route('employees.show', employee.id)" 
                                                class="text-brand-600 hover:text-brand-800"
                                            >
                                                View
                                            </Link>
                                            <Link 
                                                :href="route('employees.edit', employee.id)" 
                                                class="text-slate-600 hover:text-slate-900"
                                            >
                                                Edit
                                            </Link>
                                            <button 
                                                @click="toggleEmployeeStatus(employee)"
                                                class="text-amber-600 hover:text-amber-800"
                                            >
                                                {{ employee.is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                            <button 
                                                @click="calculatePayroll(employee)"
                                                class="font-medium text-emerald-600 hover:text-emerald-800"
                                            >
                                                Run pay →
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
import StatusBadge from '@/Components/StatusBadge.vue'
import EmptyState from '@/Components/EmptyState.vue'
import LoadingSpinner from '@/Components/LoadingSpinner.vue'
import { formatCurrency, getInitials } from '@/utils/format'
import { UsersIcon, PlusIcon } from '@heroicons/vue/24/outline'

const employees = ref([])
const loading = ref(true)
const searchTerm = ref('')
const statusFilter = ref('')

const filteredEmployees = computed(() => {
    let filtered = employees.value

    // Apply search filter
    if (searchTerm.value) {
        const search = searchTerm.value.toLowerCase()
        filtered = filtered.filter(employee => 
            employee.first_name?.toLowerCase().includes(search) ||
            employee.last_name?.toLowerCase().includes(search) ||
            employee.email?.toLowerCase().includes(search) ||
            employee.employee_number?.toLowerCase().includes(search) ||
            employee.full_name?.toLowerCase().includes(search)
        )
    }

    // Apply status filter
    if (statusFilter.value === 'active') {
        filtered = filtered.filter(employee => employee.is_active)
    } else if (statusFilter.value === 'inactive') {
        filtered = filtered.filter(employee => !employee.is_active)
    }

    return filtered
})

const loadEmployees = async () => {
    try {
        loading.value = true
        const response = await fetch('/api/employees', {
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
            employees.value = data.data || []
        } else {
            console.error('Failed to load employees:', response.status, response.statusText)
        }
    } catch (error) {
        console.error('Error loading employees:', error)
    } finally {
        loading.value = false
    }
}

const toggleEmployeeStatus = async (employee) => {
    try {
        const response = await fetch(`/api/employees/${employee.id}/toggle-status`, {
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
            // Update the employee in the list
            const index = employees.value.findIndex(emp => emp.id === employee.id)
            if (index !== -1) {
                employees.value[index] = data.data
            }
        } else {
            console.error('Failed to toggle employee status:', response.status, response.statusText)
        }
    } catch (error) {
        console.error('Error toggling employee status:', error)
    }
}

const calculatePayroll = (employee) => {
    router.visit(route('payrolls.create'), {
        data: { employee_id: employee.id }
    })
}

const filterEmployees = () => {
    // Filtering is handled by computed property
}

// Debounced search function
let searchTimeout
const debouncedSearch = () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        // Search is handled by computed property
    }, 300)
}

onMounted(() => {
    loadEmployees()
})
</script> 