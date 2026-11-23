<x-app-layout>
    <div class="mx-auto py-4 px-4 sm:px-6 lg:px-8">
        @include('inventory::layouts.breadcrumbs')
    </div>
    
    <!-- Page Content -->
    <main>
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="mx-4 my-2 flex justify-between border-b-2 py-2">
                    <div class="justify-start flex items-center">  <!-- Add flex and items-center here -->
                        <h1 class="font-bold mr-2">Inventory</h1>
                    </div>
                    <button id="addButton" class="flex items-center bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 border-blue-700">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4 mr-2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1-18 0Z" />
                        </svg>
                        Add
                    </button>
                </div>

                <div id="collapsibleDiv" class="hidden">
                    <div class="mx-4 my-2 flex py-2 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6 py-2">
                        <div class="col-span-1">
                            <label for="small-input" class="block mb-2 text-sm font-medium text-gray-900">Name</label>
                            <input type="text" id="search_name" name="name" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="col-span-1">
                            <label for="description" class="block mb-2 text-sm font-medium text-gray-900">Expiration Date</label>
                            <input type="text" id="search_exp_date" name="datefilter" value="" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500" />
                        </div>
                        <div class="col-span-1">
                            <label for="small-input" class="block mb-2 text-sm font-medium text-gray-900">Barcode</label>
                            <input type="text" id="search_barcode" name="name" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="col-span-1">
                            <label for="small-input" class="block mb-2 text-sm font-medium text-gray-900">Selling Price</label>
                            <input type="text" id="search_selling_price" name="name" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="col-span-1">
                            <label for="small-input" class="block mb-2 text-sm font-medium text-gray-900">Cost Price</label>
                            <input type="text" id="search_cost_price" name="name" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="col-span-2">
                            <div class="flex py-2 grid grid-cols-1 gap-x-2 gap-y-2 sm:grid-cols-6">
                                <button id="apply_search" class="text-white bg-blue-500 border px-2 py-1 rounded-lg hover:bg-blue-600">
                                    Apply
                                </button>
                                <button id="reset_search" class="border px-2 py-1 border border-gray-400 rounded-lg hover:bg-gray-100">
                                    Reset
                                </button>         
                            </div>               
                        </div>
                    </div>
                </div>

                <div class="mx-4 my-2 flex py-2">
                    <button id="toggleButton" class="ml-2 flex items-center border px-2 py-1 border border-gray-400 rounded-lg hover:bg-gray-100">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                            <path fill-rule="evenodd" d="M3.792 2.938A49.069 49.069 0 0 1 12 2.25c2.797 0 5.54.236 8.209.688a1.857 1.857 0 0 1 1.541 1.836v1.044a3 3 0 0 1-.879 2.121l-6.182 6.182a1.5 1.5 0 0 0-.439 1.061v2.927a3 3 0 0 1-1.658 2.684l-1.757.878A.75.75 0 0 1 9.75 21v-5.818a1.5 1.5 0 0 0-.44-1.06L3.13 7.938a3 3 0 0 1-.879-2.121V4.774c0-.897.64-1.683 1.542-1.836Z" clip-rule="evenodd" />
                        </svg>
                        Filter
                    </button>

                    @livewire('export-products')

                    <!-- <button id="addButton" class="ml-2 flex items-center border px-2 py-1 border border-gray-400 rounded-lg hover:bg-gray-100">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                            <path d="M9.97.97a.75.75 0 0 1 1.06 0l3 3a.75.75 0 0 1-1.06 1.06l-1.72-1.72v3.44h-1.5V3.31L8.03 5.03a.75.75 0 0 1-1.06-1.06l3-3ZM9.75 6.75v6a.75.75 0 0 0 1.5 0v-6h3a3 3 0 0 1 3 3v7.5a3 3 0 0 1-3 3h-7.5a3 3 0 0 1-3-3v-7.5a3 3 0 0 1 3-3h3Z" />
                            <path d="M7.151 21.75a2.999 2.999 0 0 0 2.599 1.5h7.5a3 3 0 0 0 3-3v-7.5c0-1.11-.603-2.08-1.5-2.599v7.099a4.5 4.5 0 0 1-4.5 4.5H7.151Z" />
                        </svg>
                        Upload
                    </button> -->
                </div>

                <!-- Modal (with animation) -->
                @include("inventory::modals.modal")
                @include("inventory::modals.modal-stock")

                <!-- Data Table -->
                <div class="mx-4 my-4">
                    <table id="data-table" class="table table-striped table-bordered" style="width:100%;font-size: small">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <th>Name</th>
                                <th>Expiration Date</th>
                                <th>Category</th>
                                <th>Generic Name</th>
                                <th>Cost Price</th>
                                <th>Selling Price</th>
                                <th>Stock</th>
                                <th>Barcode</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div> 
        
        {{-- <div role="status" class="absolute -translate-x-1/2 -translate-y-1/2 top-2/4 left-1/2">
            <svg aria-hidden="true" class="w-8 h-8 text-gray-200 animate-spin  fill-blue-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/><path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentFill"/></svg>
            <span class="sr-only">Loading...</span>
        </div> --}}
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

    const eC = [1, 2, 3, 4, 5, 6, 7, 8]; // Include index 4 for the "Generic Name" column
    let eR = null;

    let categories = []; // Initialize an empty array for categories

    // Function to fetch categories from the backend
    function fetchCategories() {
        $.ajax({
            url: "{{ route('categories.index') }}", // Replace with your backend route for fetching categories
            method: 'GET',
            success: function(response) {
                if (response.success) {
                    categories = response.data; // Assume the response contains a `data` array of categories

                    const options = categories.map(category => `
                        <option value="${category.id}">${category.description}</option>
                    `).join("");


                    $('#classification_id').html(
                        ` <option disabled selected>Select Category</option>${options}`);
                } else {
                    alert('Failed to fetch categories');
                }
            },
            error: function(xhr) {
                alert('Error fetching categories: ' + xhr.responseText);
            }
        });
    }

    
    // Call the fetchCategories function on page load
    $(document).ready(function() {
        fetchCategories();
    });

    $(function () {
        var table = $('#data-table').DataTable({
            processing: true,
            serverSide: true,
            scrollX: true,
            ajax: {
                url: "{{ route('inventory.index') }}",
                data: function(d){
                    return $.extend({}, d, {
                        "name": $('#search_name').val().toLowerCase(),
                        "expiration_date": $('#search_exp_date').val(),
                        "barcode": $('#search_barcode').val(),
                        "selling_price": $('#search_selling_price').val(),
                        "cost_price": $('#search_cost_price').val(),
                    });
                },

                error: function(xhr, status, error) {
                    table.ajax.reload(null, false);
                }
            },
          
            columns: [
                { data: 'id', name: 'id' },
                { data: 'name', name: 'name' },
                { data: 'expiration_date', name: 'expiration date' },
                { data: 'classification.description', name: 'description' },
                { data: 'generic_name', name: 'generic name' }, // New Column
                { data: 'cost_price', name: 'cost price' },
                { data: 'selling_price', name: 'selling price' },
                { data: 'actual_quantity', name: 'actual quantity' },
                { data: 'barcode', name: 'barcode' },
                { data: 'action', name: 'action', orderable: false, searchable: false },
            ],
            createdRow: function (row, data, dataIndex) {
                // Apply the background color based on the classification color
                if (data.classification && data.classification.color) {
                    $(row).css('color', data.classification.color);
                }
            }
        });

        $('#addButton').on('click', function() {
            $('#addModal').removeClass('hidden opacity-0 scale-95').addClass('opacity-100 scale-100');
        });

        $('#closeModal').on('click', function() {
            $('#addModal').removeClass('opacity-100 scale-100').addClass('opacity-0 scale-95');
            setTimeout(function() {
                $('#addModal').addClass('hidden');
            }, 500);
        });

        $('#apply_search').on('click', function(){
            table.draw();
        });

        $('#addItemForm').on('submit', function(e) {
            e.preventDefault(); // Prevent form from submitting normally

            var formData = $(this).serialize(); // Get form data

            $.ajax({
                url: "{{ route('inventory.store') }}", // Your store route
                method: 'POST',
                data: formData,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') // Add CSRF token from meta tag
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end', // Para sa top-right position
                            icon: 'success',
                            title: 'Product Added Successfully!',
                            showConfirmButton: false,
                            timer: 3000, // Auto-close after 3 seconds
                            timerProgressBar: true
                        });// Show success message
                        $('#addModal').removeClass('opacity-100 scale-100').addClass('opacity-0 scale-95');
                        setTimeout(function() {
                            $('#addModal').addClass('hidden');
                        }, 500);
                        table.ajax.reload(); // Reload the DataTable
                    } else {
                        alert('Failed to add item');
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseText);
                }
            });
        });

        $('table').on('click', '.delete-product', function(){
            const id = $(this).data('id');

            if(id) {
                if(confirm('Are you sure, you want to delete?')) {
                    $.ajax({
                        url: `{{ url('inventory/delete') }}/${id}`,
                        method: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}',
                        },
                        success: function(response) {
                            table.ajax.reload(null, false);
                            alert(response.message);
                        },
                        error: function(error) {
                            alert(error.responseJSON?.message ?? "Delete failed.");
                        }
                    });
                }
            }
        });

        $('table').on('click', '.edit-product', function(){
            const id = $(this).data('id');
            const currentRow = $(this).closest('tr');

            if(eR && eR !== currentRow) {
                resetRow(eR);
            }

            makeEditTableRow(currentRow);
            eR = currentRow;

            currentRow.find('td:last').html(`
                <button data-id="${id}" class="update-product bg-blue-500 text-white text-sm px-2 py-1 rounded">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4">
                        <path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                    </svg>
                </button>
                <button data-id="${id}" class="cancel-update bg-red-500 text-white text-sm px-2 py-1 rounded">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4">
                        <path fill-rule="evenodd" d="M5.47 5.47a.75.75 0 0 1 1.06 0L12 10.94l5.47-5.47a.75.75 0 1 1-1.06 1.06L13.06 12l5.47 5.47a.75.75 0 1 1-1.06 1.06L12 13.06l-5.47 5.47a.75.75 0 0 1-1.06-1.06L10.94 12 5.47 6.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>
            `);
        });

        $('table').on('click', '.cancel-update', function(){
            table.ajax.reload(null, false);
        });

        $('table').on('click', '.update-product', function() {
            const ProdId = $(this).data('id');
            const currentRow = $(this).closest('tr');
            const updateData = {};

            currentRow.find('td').each(function(index) {
                if (eC.includes(index)) {
                    let inputVal;

                    // Check if the cell contains a select element
                    if (index === 3) {
                        inputVal = $(this).find('select').val(); // Get the selected value for the Category
                    } else {
                        inputVal = $(this).find('input').val(); // Get the input value for other fields
                    }

                    if (index === 1) {
                        updateData.name = inputVal; // Name
                    }

                    if (index === 2) {
                        updateData.exp_date = inputVal; // Expiration Date
                    }

                    if (index === 3) {
                        updateData.description = inputVal; // Category
                    }

                    if (index === 4) {
                        updateData.generic_name = inputVal; // Generic Name
                    }

                    if (index === 5) {
                        updateData.cost_price = inputVal; // Cost Price
                    }

                    if (index === 6) {
                        updateData.selling_price = inputVal; // Selling Price
                    }

                    if (index === 7) {
                        updateData.quantity = inputVal; // Quantity
                    }

                    if (index === 8) {
                        updateData.barcode = inputVal; // Barcode
                    }
                }
            });


            $.ajax({
                url: '{{ route("inventory.update") }}',
                type: 'PUT',
                data: {
                    id: ProdId,
                    name: updateData.name,
                    expiration_date: updateData.exp_date,
                    classification_id: updateData.description, // Category
                    generic_name: updateData.generic_name, // Generic Name
                    cost_price: updateData.cost_price,
                    selling_price: updateData.selling_price,
                    quantity: updateData.quantity,
                    actual_quantity: updateData.remaining,
                    barcode: updateData.barcode,
                    _token: '{{ csrf_token() }}',
                },
                success: function(response) {
                    table.ajax.reload(null, false);
                    Swal.fire({
                            toast: true,
                            position: 'top-end', // Para sa top-right position
                            icon: 'success',
                            title: 'Product Updated Successfully!',
                            showConfirmButton: false,
                            timer: 3000, // Auto-close after 3 seconds
                            timerProgressBar: true
                        });
                }
            });
        });

        $('table').on('click', '.add-stock', function(){
            const ProdId = $(this).data('id');
            $('#product_id').val(ProdId);
            $('.addStockModal').removeClass('hidden opacity-0 scale-95').addClass('opacity-100 scale-100');
        });

        $('#closeStockModal').on('click', function() {
            $('.addStockModal').removeClass('opacity-100 scale-100').addClass('opacity-0 scale-95');
            setTimeout(function() {
                $('.addStockModal').addClass('hidden');
            }, 500);
        });

        $('#updateStockForm').on('submit', function(e) {
            e.preventDefault(); // Prevent form from submitting normally

            var formData = $(this).serialize(); // Get form data

            $.ajax({
                url: "{{ route('inventory.updateStock') }}", // Your store route
                method: 'POST',
                data: formData,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') // Add CSRF token from meta tag
                },
                success: function(response) {
                    if (response.success) {

                        Swal.fire({
                            toast: true,
                            position: 'top-end', // Para sa top-right position
                            icon: 'success',
                            title: 'Stock Updated!',
                            showConfirmButton: false,
                            timer: 3000, // Auto-close after 3 seconds
                            timerProgressBar: true
                        });// Show success message


                        $('#addStockModal').removeClass('opacity-100 scale-100').addClass('opacity-0 scale-95');
                        setTimeout(function() {
                            $('#addStockModal').addClass('hidden');
                        }, 500);

                        $('#change_type').val('restock');
                        $('#quantity_changed').val('');

                        table.ajax.reload(); // Reload the DataTable
                    } else {
                        alert('Failed to add item');
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseText);
                }
            });
        });
    });

    function resetRow(eR) {
        eR.find('td').each(function(index) {
            const currentCell = $(this);

            if (eC.includes(index)) {
                const currentText = currentCell.find('input').val();

                currentCell.html(`${currentText}`);
            }
        });

        const id = eR.find('.update-product').data('id');

        eR.find('td:last').html(`
            <button data-id="${id}" class="bg-red-500 text-white text-sm px-2 py-1 rounded delete-product">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                </svg>
            </button>
            <button data-id="${id}" class="bg-blue-500 text-white text-sm px-2 py-1 rounded edit-product">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                </svg>
            </button>
        `);
    }

    function makeEditTableRow(currentRow) {
        currentRow.find('td').each(function(index) {
            const currentCell = $(this);
            const currentText = currentCell.text().trim();

            if (eC.includes(index)) {
                const inputTypes = {
                    1: "text", // Name
                    2: "date", // Expiration Date
                    4: "text", // Generic Name
                    6: "text", // Barcode
                    8: "text", // Barcode
                    default: "number" // Default for numeric fields
                };

                if (index === 3) {
                    // Render a <select> input for the Category field
                    const options = categories.map(category => `
                        <option value="${category.id}" ${currentText === category.description ? "selected" : ""}>${category.description}</option>
                    `).join("");

                    currentCell.html(`
                        <select id="classification_id" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500">
                            ${options}
                        </select>
                    `);
                } else if(index === 7) {
                     // Render other input types
                    const inputType = inputTypes[index] || inputTypes.default;

                    currentCell.html(`
                        <input type="${inputType}" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500" editable-input value="${currentText}" readonly>
                        <span class="text-red-700 text-xs">Go to the stock and update the quantity.</span>
                    `);
                } 
                
                else {
                    // Render other input types
                    const inputType = inputTypes[index] || inputTypes.default;

                    currentCell.html(`
                        <input type="${inputType}" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500" editable-input value="${currentText}">
                    `);
                }
            }
        });
    }

    $(function() {
        $('input[name="datefilter"]').daterangepicker({
            autoUpdateInput: false,
            locale: {
                cancelLabel: 'Clear'
            }
        });

        $('input[name="datefilter"]').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('MM/DD/YYYY') + ' - ' + picker.endDate.format('MM/DD/YYYY'));
        });

        $('input[name="datefilter"]').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });
    });

    $('#toggleButton').click(function() {
        $('#collapsibleDiv').slideToggle();
    });
</script>

