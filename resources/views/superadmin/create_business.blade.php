@extends('superadmin.layout')

@section('content')
<div class="max-w-2xl mx-auto bg-white rounded-lg shadow-md overflow-hidden mt-6">
    <div class="px-6 py-6 border-b border-gray-200">
        <h2 class="text-xl font-bold text-gray-800">Register New Client / Farm Business</h2>
        <p class="text-sm text-gray-600 mt-1">This will create the business entity and provision the primary Farm Owner account.</p>
    </div>
    
    <form method="POST" action="/superadmin/business/create" class="px-6 py-6 space-y-6">
        @csrf
        
        <div>
            <h3 class="text-lg font-medium text-gray-900 border-b pb-2 mb-4">Farm Details</h3>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="farm_name">
                    Farm Name (Organization)
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="farm_name" type="text" name="farm_name" value="{{ old('farm_name') }}" required>
            </div>
            
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">
                    Active Modules / Enterprises
                </label>
                <div class="flex flex-col space-y-2 mt-2">
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="enterprises[]" value="livestock" class="form-checkbox h-5 w-5 text-indigo-600" checked>
                        <span class="ml-2 text-gray-700">Livestock (Cattle, Goats, etc)</span>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="enterprises[]" value="poultry" class="form-checkbox h-5 w-5 text-indigo-600" checked>
                        <span class="ml-2 text-gray-700">Poultry (Birds, Eggs)</span>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="enterprises[]" value="crop" class="form-checkbox h-5 w-5 text-indigo-600" checked>
                        <span class="ml-2 text-gray-700">Crop (Fields, Harvests)</span>
                    </label>
                </div>
            </div>
        </div>

        <div>
            <h3 class="text-lg font-medium text-gray-900 border-b pb-2 mb-4">Admin Account Details</h3>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="admin_first_name">
                        First Name
                    </label>
                    <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="admin_first_name" type="text" name="admin_first_name" value="{{ old('admin_first_name') }}" required>
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="admin_last_name">
                        Last Name
                    </label>
                    <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="admin_last_name" type="text" name="admin_last_name" value="{{ old('admin_last_name') }}" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="admin_email">
                    Email Address (Login)
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="admin_email" type="email" name="admin_email" value="{{ old('admin_email') }}" required>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="admin_password">
                    Temporary Password
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="admin_password" type="text" name="admin_password" required>
                <p class="text-xs text-gray-500 mt-1">Provide this to the client. They should change it upon first login.</p>
            </div>
        </div>

        <div class="flex items-center justify-end pt-4">
            <button class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded focus:outline-none focus:shadow-outline" type="submit">
                Register Business
            </button>
        </div>
    </form>
</div>
@endsection
