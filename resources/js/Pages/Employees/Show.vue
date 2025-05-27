<template>
    <Head title="Employee Details" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Employee Details
                </h2>
                <div class="flex space-x-2">
                    <Link :href="route('employees.edit', employeeId)" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                        Edit Employee
                    </Link>
                    <Link :href="route('employees.index')" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                        Back to Employees
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div v-if="loading" class="text-center py-8">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mx-auto"></div>
                    <p class="mt-2 text-sm text-gray-500">Loading employee details...</p>
                </div>
                
                <div v-else-if="employee" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <!-- Employee Header -->
                        <div class="flex items-center mb-6">
                            <div class="h-16 w-16 rounded-full bg-indigo-500 flex items-center justify-center">
                                <span class="text-xl font-medium text-white">
                                    {{ getInitials(employee.first_name, employee.last_name) }}
                                </span>
                            </div>
                            <div class="ml-6">
                                <h3 class="text-2xl font-bold text-gray-900">
                                    {{ employee.full_name || `${employee.first_name} ${employee.last_name}` }}
                                </h3>
                                <p class="text-sm text-gray-500">{{ employee.title || '' }} • Employee #{{ employee.employee_number }}</p>
                                <span :class="[
                                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mt-2',
                                    employee.is_active 
                                        ? 'bg-green-100 text-green-800' 
                                        : 'bg-red-100 text-red-800'
                                ]">
                                    {{ employee.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>

                        <!-- Employee Details Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Personal Information -->
                            <div>
                                <h4 class="text-lg font-medium text-gray-900 mb-4">Personal Information</h4>
                                <dl class="space-y-3">
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Email</dt>
                                        <dd class="text-sm text-gray-900">{{ employee.email }}</dd>
                                    </div>
                                    <div v-if="employee.phone">
                                        <dt class="text-sm font-medium text-gray-500">Phone</dt>
                                        <dd class="text-sm text-gray-900">{{ employee.phone }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Date of Birth</dt>
                                        <dd class="text-sm text-gray-900">{{ formatDate(employee.date_of_birth) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">National Insurance Number</dt>
                                        <dd class="text-sm text-gray-900">{{ employee.national_insurance_number }}</dd>
                                    </div>
                                    <div v-if="employee.address">
                                        <dt class="text-sm font-medium text-gray-500">Address</dt>
                                        <dd class="text-sm text-gray-900">{{ employee.address }}</dd>
                                    </div>
                                    <div v-if="employee.postcode">
                                        <dt class="text-sm font-medium text-gray-500">Postcode</dt>
                                        <dd class="text-sm text-gray-900">{{ employee.postcode }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <!-- Employment Information -->
                            <div>
                                <h4 class="text-lg font-medium text-gray-900 mb-4">Employment Information</h4>
                                <dl class="space-y-3">
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Tax Code</dt>
                                        <dd class="text-sm text-gray-900">{{ employee.tax_code }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Annual Salary</dt>
                                        <dd class="text-sm text-gray-900">£{{ formatCurrency(employee.annual_salary) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Employment Type</dt>
                                        <dd class="text-sm text-gray-900">{{ formatEmploymentType(employee.employment_type) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Start Date</dt>
                                        <dd class="text-sm text-gray-900">{{ formatDate(employee.start_date) }}</dd>
                                    </div>
                                    <div v-if="employee.end_date">
                                        <dt class="text-sm font-medium text-gray-500">End Date</dt>
                                        <dd class="text-sm text-gray-900">{{ formatDate(employee.end_date) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Pension</dt>
                                        <dd class="text-sm text-gray-900">
                                            {{ employee.pension_opted_out ? 'Opted Out' : `${employee.pension_contribution_percentage}% Contribution` }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <!-- Bank Details -->
                            <div v-if="employee.bank_name || employee.bank_account_number || employee.bank_sort_code">
                                <h4 class="text-lg font-medium text-gray-900 mb-4">Bank Details</h4>
                                <dl class="space-y-3">
                                    <div v-if="employee.bank_name">
                                        <dt class="text-sm font-medium text-gray-500">Bank Name</dt>
                                        <dd class="text-sm text-gray-900">{{ employee.bank_name }}</dd>
                                    </div>
                                    <div v-if="employee.bank_account_number">
                                        <dt class="text-sm font-medium text-gray-500">Account Number</dt>
                                        <dd class="text-sm text-gray-900">{{ employee.bank_account_number }}</dd>
                                    </div>
                                    <div v-if="employee.bank_sort_code">
                                        <dt class="text-sm font-medium text-gray-500">Sort Code</dt>
                                        <dd class="text-sm text-gray-900">{{ employee.bank_sort_code }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-center">
                        <p class="text-gray-500">Employee not found</p>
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

const props = defineProps({
    employeeId: String
})

const employee = ref(null)
const loading = ref(true)

const loadEmployee = async () => {
    try {
        loading.value = true
        const response = await fetch(`/api/employees/${props.employeeId}`, {
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            employee.value = data.data
        }
    } catch (error) {
        console.error('Error loading employee:', error)
    } finally {
        loading.value = false
    }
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

const formatDate = (dateString) => {
    if (!dateString) return ''
    return new Date(dateString).toLocaleDateString('en-GB')
}

const formatEmploymentType = (type) => {
    const types = {
        'full_time': 'Full Time',
        'part_time': 'Part Time',
        'contract': 'Contract'
    }
    return types[type] || type
}

onMounted(() => {
    loadEmployee()
})
</script> 