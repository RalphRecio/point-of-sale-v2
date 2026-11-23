<!-- Modal (with animation) -->
<div id="addModal" class="fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 scale-95 transition-all duration-500 transform">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-2xl w-full">
        <h3 class="text-xl font-semibold mb-4">Items</h3>
        <div class="relative overflow-x-auto">
          <table class="w-full text-sm text-left rtl:text-right text-gray-500 dark:text-gray-400">
              <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                  <tr>
                      <th scope="col" class="px-6 py-3">
                          Name
                      </th>
                      <th scope="col" class="px-6 py-3">
                          Quantity
                      </th>
                      <th scope="col" class="px-6 py-3">
                          Price
                      </th>
                      <th scope="col" class="px-6 py-3">
                          Sub total
                      </th>
                  </tr>
              </thead>
              <tbody id="itemsTableBody">        
              </tbody>
          </table>
        </div>


        <div class="mt-6 flex items-center justify-end gap-x-6">
          <button type="button" id="closeModal" class="text-sm/6 font-semibold text-gray-900">Close</button>
      </div>
    </div>
</div>
