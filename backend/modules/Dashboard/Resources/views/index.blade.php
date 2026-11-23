<x-app-layout>
    <div class="mx-auto py-4 px-4 sm:px-6 lg:px-8">
        @include('dashboard::layouts.breadcrumbs')
    </div>
    
    <!-- Page Content -->
    <main>
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="mx-4 my-2 flex justify-between border-b-2 py-2 mb-8">
                    <div class="justify-start flex items-center">  <!-- Add flex and items-center here -->
                        <h1 class="font-bold mr-2">Dashboard</h1>
                    </div>
                </div>
                <div class="max-w-6xl mx-auto mb-8">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        <!-- Today Sales -->
                        <div class="bg-white p-6 rounded-lg border text-center">
                            <h2 class="text-lg font-semibold">Today's Sales</h2>
                            <p class="text-2xl font-bold text-green-600 mt-2">₱{{ number_format($salesData['today_sales'], 2) }}</p>
                        </div>
            
                        <!-- Weekly Sales -->
                        <div class="bg-white p-6 rounded-lg border text-center">
                            <h2 class="text-lg font-semibold">This Week</h2>
                            <p class="text-2xl font-bold text-blue-600 mt-2">₱{{ number_format($salesData['weekly_sales'], 2) }}</p>
                        </div>
            
                        <!-- Monthly Sales -->
                        <div class="bg-white p-6 rounded-lg border text-center">
                            <h2 class="text-lg font-semibold">This Month</h2>
                            <p class="text-2xl font-bold text-yellow-600 mt-2">₱{{ number_format($salesData['monthly_sales'], 2) }}</p>
                        </div>
            
                        <!-- Yearly Sales -->
                        <div class="bg-white p-6 rounded-lg border text-center">
                            <h2 class="text-lg font-semibold">This Year</h2>
                            <p class="text-2xl font-bold text-red-600 mt-2">₱{{ number_format($salesData['yearly_sales'], 2) }}</p>
                        </div>
                    </div>
                </div>


                <div class="max-w-7xl mx-auto">
            
                    <!-- Expiring Products Section -->
                    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
                        <h2 class="text-xl font-semibold mb-4 text-red-600">Expiring Soon (Next 30 Days)</h2>
                        <div class="overflow-x-auto">
                            <div class="max-h-60 overflow-y-auto">
                                <table class="w-full border-collapse border border-gray-300">
                                    <thead class="bg-red-100">
                                        <tr>
                                            <th class="border p-2">Product Name</th>
                                            <th class="border p-2">Expiration Date</th>
                                            <th class="border p-2">Stock Quantity</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($expiringProducts as $product)
                                            <tr class="bg-red-50">
                                                <td class="border p-2">{{ $product->name }}</td>
                                                <td class="border p-2 text-red-500">{{ \Carbon\Carbon::parse($product->expiration_date)->format('M d, Y') }}</td>
                                                <td class="border p-2">{{ $product->actual_quantity }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="border p-2 text-center text-gray-500">No expiring products</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
            
                    <!-- Low Stock Products Section -->
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <h2 class="text-xl font-semibold mb-4 text-yellow-600">Low Stock Products (Below 10)</h2>
                        <div class="overflow-x-auto">
                            <div class="max-h-60 overflow-y-auto">
                                <table class="w-full border-collapse border border-gray-300">
                                    <thead class="bg-yellow-100">
                                        <tr>
                                            <th class="border p-2">Product Name</th>
                                            <th class="border p-2">Stock Quantity</th>
                                            <th class="border p-2">Selling Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($lowStockProducts as $product)
                                            <tr class="bg-yellow-50">
                                                <td class="border p-2">{{ $product->name }}</td>
                                                <td class="border p-2 text-yellow-500">{{ $product->actual_quantity }}</td>
                                                <td class="border p-2">₱{{ number_format($product->selling_price, 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="border p-2 text-center text-gray-500">No low-stock products</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
            
                </div>
            </div>
            
        
        </div> 
        

    </main>
</x-app-layout>

<script src="https://code.jquery.com/jquery-3.7.1.js"></script>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.datatables.net/2.2.2/js/dataTables.js"></script>
<script src="https://cdn.datatables.net/2.2.2/js/dataTables.tailwindcss.js"></script>   

<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" /> 

<script type="text/javascript">

</script>

