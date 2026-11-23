
<div id="finderModal" class="fixed inset-0 bg-gray-800 bg-opacity-50 flex justify-center items-center hidden">
    <div class="bg-white p-6 rounded-lg w-[800px]"> <!-- Increased width -->
        <div class="text-center">
        

            <div class="w-full max-w-sm min-w-[200px]">
                <div class="relative flex items-center">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="absolute w-5 h-5 top-2.5 left-2.5 text-slate-600">
                    <path fill-rule="evenodd" d="M10.5 3.75a6.75 6.75 0 1 0 0 13.5 6.75 6.75 0 0 0 0-13.5ZM2.25 10.5a8.25 8.25 0 1 1 14.59 5.28l4.69 4.69a.75.75 0 1 1-1.06 1.06l-4.69-4.69A8.25 8.25 0 0 1 2.25 10.5Z" clip-rule="evenodd" />
                  </svg>
               
                  <input
                  id="inputProduct"
                  class="w-full bg-transparent placeholder:text-slate-400 text-slate-700 text-sm border border-slate-200 rounded-md pl-10 pr-3 py-2 transition duration-300 ease focus:outline-none focus:border-slate-400 hover:border-slate-300"
                  placeholder="Search product" 
                  />
                  
                  <button
                    id="btnSearchProduct"
                    class="rounded-md bg-slate-800 py-2 px-4 border border-transparent text-center text-sm text-white transition-all focus:bg-slate-700 active:bg-slate-700 hover:bg-slate-700 disabled:pointer-events-none disabled:opacity-50 ml-2"
                    type="button"
                  >
                    Search
                  </button> 
                </div>
              </div>
    
              <div class="mt-4">


                <table id="finderDataTable" class="display nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th class="border border-gray-300 px-4 py-2">Product</th>
                            <th class="border border-gray-300 px-4 py-2">Remaining</th>
                            <th class="border border-gray-300 px-4 py-2">Price</th>
                            <th class="border border-gray-300 px-4 py-2">Exp. Date</th>
                            <th class="border border-gray-300 px-4 py-2">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
        <div class="mt-4 flex justify-end">
            <button id="closeModalFinder" class="bg-blue-500 text-white px-2 py-1 rounded-lg">Close</button>
        </div>
    </div>
</div>
