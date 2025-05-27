<template>
    <Head title="Edit Employee" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Edit Employee
                </h2>
                <Link :href="route('employees.index')" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Back to Employees
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div v-if="loading" class="text-center py-8">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mx-auto"></div>
                    <p class="mt-2 text-sm text-gray-500">Loading employee details...</p>
                </div>

                <div v-else-if="employee" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <form @submit.prevent="submit" class="p-6">
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <!-- Title -->
                            <div>
                                <label for="title" class="block text-sm font-medium text-gray-700">Title</label>
                                <select 
                                    id="title" 
                                    v-model="form.title" 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                    <option value="">Select title</option>
                                    <option value="Mr">Mr</option>
                                    <option value="Mrs">Mrs</option>
                                    <option value="Miss">Miss</option>
                                    <option value="Ms">Ms</option>
                                    <option value="Dr">Dr</option>
                                </select>
                                <div v-if="form.errors.title" class="mt-2 text-sm text-red-600">{{ form.errors.title }}</div>
                            </div>

                            <!-- Employee Number -->
                            <div>
                                <label for="employee_number" class="block text-sm font-medium text-gray-700">Employee Number *</label>
                                <input 
                                    type="text" 
                                    id="employee_number" 
                                    v-model="form.employee_number" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.employee_number" class="mt-2 text-sm text-red-600">{{ form.errors.employee_number }}</div>
                            </div>

                            <!-- First Name -->
                            <div>
                                <label for="first_name" class="block text-sm font-medium text-gray-700">First Name *</label>
                                <input 
                                    type="text" 
                                    id="first_name" 
                                    v-model="form.first_name" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.first_name" class="mt-2 text-sm text-red-600">{{ form.errors.first_name }}</div>
                            </div>

                            <!-- Last Name -->
                            <div>
                                <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name *</label>
                                <input 
                                    type="text" 
                                    id="last_name" 
                                    v-model="form.last_name" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.last_name" class="mt-2 text-sm text-red-600">{{ form.errors.last_name }}</div>
                            </div>

                            <!-- Email -->
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700">Email *</label>
                                <input 
                                    type="email" 
                                    id="email" 
                                    v-model="form.email" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.email" class="mt-2 text-sm text-red-600">{{ form.errors.email }}</div>
                            </div>

                            <!-- Phone -->
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700">Phone</label>
                                <input 
                                    type="tel" 
                                    id="phone" 
                                    v-model="form.phone" 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.phone" class="mt-2 text-sm text-red-600">{{ form.errors.phone }}</div>
                            </div>

                            <!-- Date of Birth -->
                            <div>
                                <label for="date_of_birth" class="block text-sm font-medium text-gray-700">Date of Birth *</label>
                                <input 
                                    type="date" 
                                    id="date_of_birth" 
                                    v-model="form.date_of_birth" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.date_of_birth" class="mt-2 text-sm text-red-600">{{ form.errors.date_of_birth }}</div>
                            </div>

                            <!-- National Insurance Number -->
                            <div>
                                <label for="national_insurance_number" class="block text-sm font-medium text-gray-700">National Insurance Number *</label>
                                <input 
                                    type="text" 
                                    id="national_insurance_number" 
                                    v-model="form.national_insurance_number" 
                                    required
                                    placeholder="AB123456C"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.national_insurance_number" class="mt-2 text-sm text-red-600">{{ form.errors.national_insurance_number }}</div>
                            </div>

                            <!-- Tax Code -->
                            <div>
                                <label for="tax_code" class="block text-sm font-medium text-gray-700">Tax Code *</label>
                                <input 
                                    type="text" 
                                    id="tax_code" 
                                    v-model="form.tax_code" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.tax_code" class="mt-2 text-sm text-red-600">{{ form.errors.tax_code }}</div>
                            </div>

                            <!-- Annual Salary -->
                            <div>
                                <label for="annual_salary" class="block text-sm font-medium text-gray-700">Annual Salary *</label>
                                <div class="mt-1 relative rounded-md shadow-sm">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-gray-500 sm:text-sm">£</span>
                                    </div>
                                    <input 
                                        type="number" 
                                        id="annual_salary" 
                                        v-model="form.annual_salary" 
                                        step="0.01"
                                        required
                                        class="pl-7 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                    >
                                </div>
                                <div v-if="form.errors.annual_salary" class="mt-2 text-sm text-red-600">{{ form.errors.annual_salary }}</div>
                            </div>

                            <!-- Employment Type -->
                            <div>
                                <label for="employment_type" class="block text-sm font-medium text-gray-700">Employment Type *</label>
                                <select 
                                    id="employment_type" 
                                    v-model="form.employment_type" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                    <option value="">Select employment type</option>
                                    <option value="full_time">Full Time</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="contract">Contract</option>
                                </select>
                                <div v-if="form.errors.employment_type" class="mt-2 text-sm text-red-600">{{ form.errors.employment_type }}</div>
                            </div>

                            <!-- Start Date -->
                            <div>
                                <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date *</label>
                                <input 
                                    type="date" 
                                    id="start_date" 
                                    v-model="form.start_date" 
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.start_date" class="mt-2 text-sm text-red-600">{{ form.errors.start_date }}</div>
                            </div>

                            <!-- End Date -->
                            <div>
                                <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
                                <input 
                                    type="date" 
                                    id="end_date" 
                                    v-model="form.end_date" 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.end_date" class="mt-2 text-sm text-red-600">{{ form.errors.end_date }}</div>
                            </div>

                            <!-- Active Status -->
                            <div>
                                <label class="flex items-center">
                                    <input 
                                        type="checkbox" 
                                        v-model="form.is_active"
                                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                    <span class="ml-2 text-sm text-gray-700">Employee is active</span>
                                </label>
                            </div>

                            <!-- Address -->
                            <div class="sm:col-span-2">
                                <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
                                <textarea 
                                    id="address" 
                                    v-model="form.address" 
                                    rows="3"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                ></textarea>
                                <div v-if="form.errors.address" class="mt-2 text-sm text-red-600">{{ form.errors.address }}</div>
                            </div>

                            <!-- Postcode -->
                            <div>
                                <label for="postcode" class="block text-sm font-medium text-gray-700">Postcode</label>
                                <input 
                                    type="text" 
                                    id="postcode" 
                                    v-model="form.postcode" 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.postcode" class="mt-2 text-sm text-red-600">{{ form.errors.postcode }}</div>
                            </div>

                            <!-- Bank Details Section -->
                            <div class="sm:col-span-2">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Bank Details</h3>
                            </div>

                            <!-- Bank Name -->
                            <div>
                                <label for="bank_name" class="block text-sm font-medium text-gray-700">Bank Name</label>
                                <input 
                                    type="text" 
                                    id="bank_name" 
                                    v-model="form.bank_name" 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.bank_name" class="mt-2 text-sm text-red-600">{{ form.errors.bank_name }}</div>
                            </div>

                            <!-- Bank Account Number -->
                            <div>
                                <label for="bank_account_number" class="block text-sm font-medium text-gray-700">Account Number</label>
                                <input 
                                    type="text" 
                                    id="bank_account_number" 
                                    v-model="form.bank_account_number" 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.bank_account_number" class="mt-2 text-sm text-red-600">{{ form.errors.bank_account_number }}</div>
                            </div>

                            <!-- Bank Sort Code -->
                            <div>
                                <label for="bank_sort_code" class="block text-sm font-medium text-gray-700">Sort Code</label>
                                <input 
                                    type="text" 
                                    id="bank_sort_code" 
                                    v-model="form.bank_sort_code" 
                                    placeholder="12-34-56"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.bank_sort_code" class="mt-2 text-sm text-red-600">{{ form.errors.bank_sort_code }}</div>
                            </div>

                            <!-- Pension Options -->
                            <div class="sm:col-span-2">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Pension Details</h3>
                            </div>

                            <!-- Pension Opted Out -->
                            <div>
                                <label class="flex items-center">
                                    <input 
                                        type="checkbox" 
                                        v-model="form.pension_opted_out"
                                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                    <span class="ml-2 text-sm text-gray-700">Opted out of pension</span>
                                </label>
                            </div>

                            <!-- Pension Contribution Percentage -->
                            <div v-if="!form.pension_opted_out">
                                <label for="pension_contribution_percentage" class="block text-sm font-medium text-gray-700">Pension Contribution %</label>
                                <input 
                                    type="number" 
                                    id="pension_contribution_percentage" 
                                    v-model="form.pension_contribution_percentage" 
                                    step="0.1"
                                    min="0"
                                    max="100"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                <div v-if="form.errors.pension_contribution_percentage" class="mt-2 text-sm text-red-600">{{ form.errors.pension_contribution_percentage }}</div>
                            </div>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="mt-6 flex items-center justify-end space-x-3">
                            <Link :href="route('employees.index')" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md text-sm font-medium">
                                Cancel
                            </Link>
                            <button 
                                type="submit" 
                                :disabled="form.processing"
                                class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white px-4 py-2 rounded-md text-sm font-medium"
                            >
                                <span v-if="form.processing">Updating...</span>
                                <span v-else>Update Employee</span>
                            </button>
                        </div>
                    </form>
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
import { Head, Link, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    employeeId: String
})

const employee = ref(null)
const loading = ref(true)

const form = useForm({
    title: '',
    employee_number: '',
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    address: '',
    postcode: '',
    date_of_birth: '',
    national_insurance_number: '',
    tax_code: '',
    annual_salary: '',
    employment_type: '',
    start_date: '',
    end_date: '',
    bank_name: '',
    bank_account_number: '',
    bank_sort_code: '',
    is_active: true,
    pension_opted_out: false,
    pension_contribution_percentage: 3
})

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
            
            // Populate form with employee data
            Object.keys(form.data()).forEach(key => {
                if (employee.value[key] !== undefined) {
                    form[key] = employee.value[key]
                }
            })
        }
    } catch (error) {
        console.error('Error loading employee:', error)
    } finally {
        loading.value = false
    }
}

const submit = () => {
    form.put(route('employees.update', props.employeeId), {
        onSuccess: () => {
            // Redirect will be handled by Inertia
        }
    })
}

onMounted(() => {
    loadEmployee()
})
</script> 