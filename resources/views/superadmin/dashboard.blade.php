@extends('superadmin.layout')

@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Registered Farm Businesses</h1>
    <a href="/superadmin/business/create" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">
        + Register New Business
    </a>
</div>

<div class="bg-white shadow-md rounded my-6 overflow-x-auto">
    <table class="min-w-full table-auto">
        <thead>
            <tr class="bg-gray-200 text-gray-600 uppercase text-sm leading-normal">
                <th class="py-3 px-6 text-left">ID</th>
                <th class="py-3 px-6 text-left">Farm Name</th>
                <th class="py-3 px-6 text-left">Owner Name</th>
                <th class="py-3 px-6 text-left">Owner Email</th>
                <th class="py-3 px-6 text-center">Status</th>
                <th class="py-3 px-6 text-center">Joined</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 text-sm font-light">
            @forelse($businesses as $business)
            <tr class="border-b border-gray-200 hover:bg-gray-100">
                <td class="py-3 px-6 text-left whitespace-nowrap">
                    <span class="font-medium">{{ $business->id }}</span>
                </td>
                <td class="py-3 px-6 text-left">
                    {{ $business->name }}
                    <div class="text-xs text-gray-500 mt-1">
                        Modules: {{ implode(', ', $business->active_enterprises ?? []) }}
                    </div>
                </td>
                <td class="py-3 px-6 text-left">
                    {{ optional($business->user)->first_name }} {{ optional($business->user)->last_name }}
                </td>
                <td class="py-3 px-6 text-left">
                    {{ optional($business->user)->email }}
                </td>
                <td class="py-3 px-6 text-center">
                    @if($business->status == 1)
                        <span class="bg-green-200 text-green-600 py-1 px-3 rounded-full text-xs">Active</span>
                    @else
                        <span class="bg-red-200 text-red-600 py-1 px-3 rounded-full text-xs">Inactive</span>
                    @endif
                </td>
                <td class="py-3 px-6 text-center">
                    {{ $business->created_at->format('M d, Y') }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="py-6 px-6 text-center text-gray-500">
                    No businesses registered yet.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
