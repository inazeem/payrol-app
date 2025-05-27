<template>
    <Head title="Employees" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Employees
                </h2>
                <Link :href="route('employees.create')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Add Employee
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Search and Filter -->
                <div class="bg-white shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex flex-col sm:flex-row gap-4">
                            <div class="flex-1">
                                <input 
                                    v-model="searchTerm" 
                                    @input="debouncedSearch"
                                    type="text" 
                                    placeholder="Search employees..." 
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                            </div>
                            <div>
                                <select 
                                    v-model="statusFilter" 
                                    @change="filterEmployees"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                    <option value="">All Employees</option>
                                    <option value="active">Active Only</option>
                                    <option value="inactive">Inactive Only</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Employees Table -->
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div v-if="loading" class="text-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mx-auto"></div>
                        <p class="mt-2 text-sm text-gray-500">Loading employees...</p>
                    </div>
                    <div v-else-if="filteredEmployees.length === 0" class="text-center py-8">
                        <UsersIcon class="mx-auto h-12 w-12 text-gray-400" />
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No employees found</h3>
                        <p class="mt-1 text-sm text-gray-500">Get started by adding a new employee.</p>
                        <div class="mt-6">
                            <Link :href="route('employees.create')" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
                                <PlusIcon class="-ml-1 mr-2 h-5 w-5" />
                                Add Employee
                            </Link>
                        </div>
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee Number</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Annual Salary</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="employee in filteredEmployees" :key="employee.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="h-10 w-10 flex-shrink-0">
                                                <div class="h-10 w-10 rounded-full bg-indigo-500 flex items-center justify-center">
                                                    <span class="text-sm font-medium text-white">
                                                        {{ getInitials(employee.first_name, employee.last_name) }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900">
                                                    {{ employee.full_name || `${employee.first_name} ${employee.last_name}` }}
                                                </div>
                                                <div class="text-sm text-gray-500">{{ employee.title || '' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ employee.employee_number }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ employee.email }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        £{{ formatCurrency(employee.annual_salary) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="[
                                            'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                            employee.is_active 
                                                ? 'bg-green-100 text-green-800' 
                                                : 'bg-red-100 text-red-800'
                                        ]">
                                            {{ employee.is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <Link 
                                                :href="route('employees.show', employee.id)" 
                                                class="text-indigo-600 hover:text-indigo-900"
                                            >
                                                View
                                            </Link>
                                            <Link 
                                                :href="route('employees.edit', employee.id)" 
                                                class="text-green-600 hover:text-green-900"
                                            >
                                                Edit
                                            </Link>
                                            <button 
                                                @click="toggleEmployeeStatus(employee)"
                                                class="text-yellow-600 hover:text-yellow-900"
                                            >
                                                {{ employee.is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                            <button 
                                                @click="calculatePayroll(employee)"
                                                class="text-blue-600 hover:text-blue-900"
                                            >
                                                Calculate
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
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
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

const getInitials = (firstName, lastName) => {
    return (firstName?.charAt(0) || '') + (lastName?.charAt(0) || '')
}

const formatCurrency = (amount) => {
    if (!amount) return '0'
    return parseFloat(amount).toLocaleString('en-GB', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    })
}

onMounted(() => {
    loadEmployees()
})
</script> 