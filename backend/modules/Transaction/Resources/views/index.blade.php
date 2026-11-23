<x-app-layout>
    <div class="mx-auto py-4 px-4 sm:px-6 lg:px-8">
        @include('transaction::layouts.breadcrumbs')
    </div>
    
    <!-- Page Content -->
    <main>
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="mx-4 my-2 flex justify-between border-b-2 py-2">
                    <div class="justify-start flex items-center">  <!-- Add flex and items-center here -->
                        <h1 class="font-bold mr-2">Transaction</h1>
                    </div>
                </div>

                <div id="collapsibleDiv" class="hidden">
                    <div class="mx-4 my-2 flex flex-col space-y-4">
                        <!-- Input Fields Grid -->
                        <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-6">
                            <div class="col-span-1">
                                <label for="search_invoice" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Invoice Number</label>
                                <input type="text" id="search_invoice" name="name" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                            </div>
                            <div class="col-span-1">
                                <label for="search_sale_date" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Sale Date</label>
                                <input type="text" id="search_sale_date" name="datefilter" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                            </div>
                            <div class="col-span-1">
                                <label for="payment_method" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Payment Method</label>
                                <select id="search_payment_method" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                                    <option value="" selected disabled>-- Select Payment Method --</option>
                                    <option value="cash">Cash</option>
                                    <option value="gcash">Gcash</option>
                                    <option value="maya">Maya</option>
                                </select>
                            </div>
                        </div>
                
                        <!-- Buttons Row (Moved Below Inputs) -->
                        <div class="flex justify-start space-x-2">
                            <button id="apply_search" class="text-white bg-blue-500 px-4 py-2 rounded-lg hover:bg-blue-600">
                                Apply
                            </button>
                            <button id="reset_search" class="border px-4 py-2 border-gray-400 rounded-lg hover:bg-gray-100">
                                Reset
                            </button>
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
                    @if (auth()->user()->role === 'admin') @livewire('export-transcations') @endif
                </div>

                <!-- Modal (with animation) -->
                @include("transaction::modals.modal")
     
               
                <div class="mx-4 my-2 flex flex-col space-y-4 border-t-2 py-2">
                        <!-- Input Fields Grid -->
                        <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-6">
                            <div class="col-span-1">
                                <label for="search_invoice" class="block mb-2 text-sm font-medium text-gray-900">Total Sales</label>
                                <input type="text" value="₱{{ number_format($total_sales, 2) }}" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-xs focus:ring-blue-500 focus:border-blue-500 " readonly>
                            </div>  
                        </div>
                    </div>
                

                <!-- Data Table -->
                <div class="mx-4 my-4">
                    <table id="data-table" class="table table-striped table-bordered" style="width:100%;font-size: small">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <th>Invoice No.</th>
                                <th>Sub Total</th>
                                <th>Cash</th>
                                <th>Payment Method</th>          
                                <th>Sale Date</th>
                                <th>Action</th> 
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div> 
        
        {{-- <div role="status" class="absolute -translate-x-1/2 -translate-y-1/2 top-2/4 left-1/2">
            <svg aria-hidden="true" class="w-8 h-8 text-gray-200 animate-spin dark:text-gray-600 fill-blue-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/><path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentFill"/></svg>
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

    $(function () {
        var table = $('#data-table').DataTable({
            processing: true,
            serverSide: true,
            scrollX: true,
            ajax: {
                url: "{{ route('transaction.index') }}",
                data: function(d){
                    return $.extend({}, d, {
                        "invoice_number": $('#search_invoice').val(),
                        "sale_date": $('#search_sale_date').val(),
                        "payment_method": $('#search_payment_method').val(),
                      
                    });
                },

                error: function(xhr, status, error) {
                    table.ajax.reload(null, false);
                }
            },
          
            columns: [
                {data: 'id', name: 'id'},
                {data: 'invoice_number', name: 'invoice number'},
                {data: 'total_amount', name: 'total amount'},
                {data: 'payments.amount', name: 'amount'},
                {data: 'payment_method', name: 'payment method'},
                {data: 'sale_date', name: 'stock quantity'},
                {data: 'action', name: 'action', orderable: false, searchable: false},
            ]
        });


        $('#apply_search').on('click', function(){
            table.draw();
        });

        $('#reset_search').on('click', function(){
            $('#search_invoice').val('')
            $('#search_sale_date').val('')
            $('#search_payment_method').val('')
            table.draw();
        });

        

        $('table').on('click', '.view-items', function(){    

            let saleId = $(this).data('id'); // Get the sale item ID from the button

            $.ajax({
                url: `{{ url('transaction/view') }}/${saleId}`,
                type: "GET",
                dataType: "json",
                success: function(response) {
                    if(response.success) {
                        let items = response.data;
                        
                        // Clear existing table rows
                        $('#itemsTableBody').empty();


                        // Corrected code for appending rows
                        let rows = ''; // Initialize rows as an empty string
                        items.forEach(item => {
                            rows += `
                                <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 border-gray-200">
                                    <td class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap dark:text-white">${item.product.name}</td>
                                    <td class="px-6 py-4">${item.quantity}</td>
                                    <td class="px-6 py-4">${item.price}</td>
                                    <td class="px-6 py-4">${item.subtotal}</td>
                                </tr>
                            `;
                        });

                        $('#itemsTableBody').append(rows);

                        // Show modal
                        $('#addModal').removeClass('hidden opacity-0 scale-95').addClass('opacity-100 scale-100');
                    } else {
                        alert("Product not found!");
                    }
                },
                error: function() {
                    alert("Error fetching product details!");
                }
            });        
        });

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

        $('#toggleButton').click(function() {
            $('#collapsibleDiv').slideToggle();
        });

        $('#closeModal').on('click', function() {
            $('#addModal').removeClass('opacity-100 scale-100').addClass('opacity-0 scale-95');
            setTimeout(function() {
                $('#addModal').addClass('hidden');
            }, 500);
        });


        $('table').on('click', '.print-receipt', function(){  
            let saleId = $(this).data('id');

            var receiptUrl = "{{ url('/pos/receipt') }}/" + saleId;
                        // You could use an iframe to display the receipt in the same window
                        var iframe = document.createElement('iframe');
                        iframe.style.width = '100%';
                        iframe.style.height = '100%';
                        iframe.src = receiptUrl;
                        document.body.appendChild(iframe);

        });
    
    });


</script>

