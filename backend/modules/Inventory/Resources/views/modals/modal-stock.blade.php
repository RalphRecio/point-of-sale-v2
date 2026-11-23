<!-- Modal (with animation) -->
<div class="fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 scale-95 transition-all duration-500 transform addStockModal">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-2xl w-full">
        <h3 class="text-xl font-semibold mb-4">Update Stock</h3>
        <form id="updateStockForm">
            <div class="mt-10 grid grid-cols-1 gap-y-6"> <!-- One column layout for all screens -->

                <input type="number" id="product_id" name="product_id"  class="hidden">

                <div class="col-span-1">
                    <label for="payment_method" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Change Type</label>
                    <select id="change_type" name="change_type" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        <option value="restock" selected>Restock</option>
                        <option value="return">Return</option>
                    </select>
                </div>
                <div class="col-span-1">
                    <label for="description" class="block text-sm font-medium text-gray-700">Stock</label>
                    <input type="number" id="quantity_changed" name="quantity_changed" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                </div>   
            </div>
            <div class="mt-6 flex items-center justify-end gap-x-6">
                <button type="button" id="closeStockModal" class="text-sm font-semibold text-gray-900">Cancel</button>
                <button type="submit" id="saveStock" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Save</button>
            </div>
        </form>
        
    </div>
</div>
