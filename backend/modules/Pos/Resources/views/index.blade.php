<x-app-layout>
    <main>
        <div class="mx-auto sm:px-6 lg:px-8 mt-2">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <!-- Modal (with animation) -->
                @include("inventory::modals.modal")

                <div class="mx-4 my-2 flex py-2 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6 py-2">
                    <div class="col-span-3">
                        <div class="flex py-2">
                            <button id="cancelTransaction" class="ml-2 flex items-center border px-2 py-1 border border-gray-400 rounded-lg hover:bg-gray-100">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                                    <path d="M3.375 3C2.339 3 1.5 3.84 1.5 4.875v.75c0 1.036.84 1.875 1.875 1.875h17.25c1.035 0 1.875-.84 1.875-1.875v-.75C22.5 3.839 21.66 3 20.625 3H3.375Z" />
                                    <path fill-rule="evenodd" d="m3.087 9 .54 9.176A3 3 0 0 0 6.62 21h10.757a3 3 0 0 0 2.995-2.824L20.913 9H3.087Zm6.133 2.845a.75.75 0 0 1 1.06 0l1.72 1.72 1.72-1.72a.75.75 0 1 1 1.06 1.06l-1.72 1.72 1.72 1.72a.75.75 0 1 1-1.06 1.06L12 15.685l-1.72 1.72a.75.75 0 1 1-1.06-1.06l1.72-1.72-1.72-1.72a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                </svg>
                                  
                                Cancel
                            </button>
                            <button id="openModalFinder" class="ml-2 flex items-center border px-2 py-1 border border-gray-400 rounded-lg hover:bg-gray-100">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                                    <path fill-rule="evenodd" d="M10.5 3.75a6.75 6.75 0 1 0 0 13.5 6.75 6.75 0 0 0 0-13.5ZM2.25 10.5a8.25 8.25 0 1 1 14.59 5.28l4.69 4.69a.75.75 0 1 1-1.06 1.06l-4.69-4.69A8.25 8.25 0 0 1 2.25 10.5Z" clip-rule="evenodd" />
                                </svg>
                                  
                                Find
                            </button>
                            </div>
                            <div class="mb-4">
                                <div class="col-span-2">
                                <label for="search_barcode" class="block mb-2 text-sm font-sm text-gray-900">Enter Barcode</label>
                                <input  tabindex="1" type="text" id="search_barcode" value="" class="block w-full text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-md focus:ring-blue-500 focus:border-blue-500" />    
                            </div>
                        </div>   
                        <div class="relative overflow-x-auto sm:rounded-lg max-h-[300px] overflow-y-auto mb-4 border">
                            <table class="w-full text-sm text-left rtl:text-right text-gray-500" id="dataTable">
                                <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3">
                                            Product
                                        </th>
                                        <th scope="col" class="px-6 py-3">
                                            Qty
                                        </th>
                                        <th scope="col" class="px-6 py-3">
                                            Price
                                        </th>
                                        <th scope="col" class="px-6 py-3">
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="text-center bg-white border-gray-200 hover:bg-gray-50">
                                        <td colspan="4" class="p-4">Enter Products</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <hr class="my-4">
                        <div>
                            <div class="col-span-2 mb-2">
                                <label for="customer" class="block mb-2 text-sm font-medium text-gray-900">Customer Name</label>
                                <input type="text" id="customer"  value="" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-lg focus:ring-blue-500 focus:border-blue-500" required/>
                            </div>

                            <div class="grid grid-cols-3 gap-4">
                                <div class="mb-2">
                                    <label for="payment_method" class="block mb-2 text-sm font-medium text-gray-900">Payment Type</label>
                                    <select id="payment_method" class="bg-gray-50 border border-gray-300 text-gray-900 text-lg rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5">
                                        <option selected value='cash'>Cash</option>
                                        <option value='gcash'>Gcash</option>
                                        <option value='maya'>Maya</option>
                                    </select>
                                </div>

                                <div class="mb-2">
                                    <label for="payment" class="block mb-2 text-sm font-medium text-gray-900"> Payment</label>
                                    <input type="number" id="payment" value="" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-lg focus:ring-blue-500 focus:border-blue-500" required />
                                </div>

                                <div class="mb-2">
                                    <label for="discount" class="block mb-2 text-sm font-medium text-gray-900"> Discount (%)</label>
                                    <input type="number" id="discount" value="" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-lg focus:ring-blue-500 focus:border-blue-500" />
                                </div>
                            </div>
                            <div class="col-span-2 text-xl font-bold flex justify-between">
                                <label for="description" class="text-gray-900">Grand Total: </label>
                                <input type="number" id="grndTotal"  value="0.00" class="border-none p-2 text-gray-900 text-right text-2xl" readonly />
                            </div>
                            
                            <div class="col-span-2 text-xl font-bold flex justify-between">
                                <label for="description" class="text-gray-900">Change: </label>
                                <input type="number" id="chnge"  value="0.00" class="border-none p-2 text-gray-900 text-right text-2xl" readonly />
                            </div>
                            
                            <div class="col-span-3 text-2xl font-bold">
                                <button id="confirm_payment" class="w-full text-3xl bg-blue-500 text-white py-2 shadow hover:bg-blue-600 rounded-lg ">
                                    Confirm
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-span-3 flex grid grid-cols-1 gap-x-6 gap-y-4">
                        <div class="col-span-2">
                            <!-- <h2 class="text-2xl font-bold mb-4">Products</h2> -->
                            <!-- Search Input -->
                            <div class="mb-4">
                                <input type="text" id="productSearch" placeholder="Search products..."  class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-md focus:ring-blue-500 focus:border-blue-500" />
                            </div>
                            <div class="mb-4 hidden">
                                <label for="quantity" class="block mb-2 text-sm font-medium text-gray-900">Enter Quantity</label>
                                <input type="number" id="quantity"  value="1" class="block w-full p-2 text-gray-900 border border-gray-300 rounded-lg bg-gray-50 text-lg focus:ring-blue-500 focus:border-blue-500" />
                            </div>
                            <!-- Product Grid -->
                            <div class="h-[600px]  overflow-y-auto" id="productGridContainer">
                            <div class="grid grid-cols-2 gap-4" id="productGrid">
                                @foreach ($products as $product)
                                    <div class="bg-white p-4 rounded-lg border flex flex-col justify-between product-item" 
                                         data-name="{{ strtolower($product->name) }}">
                                        <div>
                                            <h3 class="text-lg font-semibold">{{ $product->name }}</h3>
                                            <p class="text-gray-600">{{ $product->barcode }}</p>
                                            <p class="text-gray-600">{{ $product->description }}</p>
                                            <p class="text-gray-800 font-bold">Price: ₱{{ $product->selling_price }}</p>
                                            <p class="text-gray-800">Stock: {{ $product->actual_quantity }}</p>
                                            <p class="text-gray-800">Exp. Date: {{ $product->expiration_date }}</p>
                                        </div>
                                        <button class="mt-2 bg-gray-500 text-white px-4 py-2 rounded self-end add-to-cart" 
                                                data-id="{{ $product->id }}" 
                                                data-name="{{ $product->name }}" 
                                                data-price="{{ $product->selling_price }}" 
                                                data-stock="{{ $product->stock_quantity }}">
                                            Add to Cart
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            </div>
                        
                        </div>
                    </div>               
                </div>            
            </div>
        </div> 

        @include("pos::modals.modal")
     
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
$(function() {

    $('#search_barcode').focus();

    const productArray = [];

    $('#search_barcode').keypress(function(event) {
        if (event.which === 13) {
            event.preventDefault();
            const barcode = $(this).val().trim();
            if (barcode === "") {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'warning',
                    title: 'Please enter a barcode.',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
                return;
            }

            $.ajax({
                url: `{{ url('pos/barcode') }}/${encodeURIComponent(barcode.trim().replaceAll('/', ''))}`,
                method: 'GET',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    if (response.message) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'warning',
                            title: response.message,
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                    }

                    const item = response.data;
                    const qty = parseInt($('#quantity').val()) || 1;
                    const existingProduct = productArray.find(p => p.id === item.id);

                    if (existingProduct) {
                        existingProduct.quantity += qty;
                        existingProduct.total = Math.round(existingProduct.quantity * existingProduct.selling_price * 100) / 100;
                    } else {
                        productArray.push({
                            id: item.id,
                            name: item.name,
                            quantity: qty,
                            selling_price: item.selling_price,
                            total: Math.round(qty * item.selling_price * 100) / 100,
                        });
                    }
                    updateTable();
                    $('#search_barcode').val('');
                },
                error: function(xhr) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: xhr.responseJSON.message,
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                    $('#search_barcode').val('');
                }
            });
        }
    });

    function updateTable() {
        const tableBody = $('#dataTable tbody');
        tableBody.empty();

        $.each(productArray, function(index, item) {
            const row = `
                <tr>
                    <td class="px-6 py-4 font-semibold text-gray-900">${item.name}</td>
                    <td class="px-6 py-4">
                        <input type="number" class="prod-qty w-20 text-center border rounded" data-id="${item.id}" value="${item.quantity}">
                    </td>
                    <td class="px-6 py-4 font-semibold text-gray-900">${item.total}</td>
                    <td class="px-6 py-4">
                        <button class="bg-red-500 text-white text-sm px-2 py-1 rounded-md delete-product" data-id="${item.id}">
                            Remove
                        </button>
                    </td>
                </tr>`;
            tableBody.append(row);
        });

        updateTotal();
    }

    function updateTotal() {
        const totalSum = productArray.reduce((sum, item) => sum + item.total, 0);
        const discountPercentage = parseFloat($('#discount').val()) || 0;
        const discountAmount = (totalSum * discountPercentage) / 100;
        const grandTotal = totalSum - discountAmount;
        $('#grndTotal').val(grandTotal.toFixed(2));
        $('#payment').val(grandTotal.toFixed(2));
        updateChange();
    }

    function updateChange() {
        const payment = parseFloat($('#payment').val()) || 0;
        const grandTotal = parseFloat($('#grndTotal').val()) || 0;
        const change = payment - grandTotal;
        $('#chnge').val(change.toFixed(2));
    }

    $(document).on('click', '.delete-product', function() {
        const id = $(this).data('id');
        const index = productArray.findIndex(item => item.id === id);
        if (index !== -1) {
            productArray.splice(index, 1);
            updateTable();
        }
    });

    $(document).on('change', '.prod-qty', function() {
        const id = $(this).data('id');
        const newQty = parseInt($(this).val()) || 1;
        const product = productArray.find(item => item.id === id);
        if (product) {
            product.quantity = newQty;
            product.total = Math.round(product.quantity * product.selling_price * 100) / 100;
            updateTable();
        }
    });

    $('#payment').keyup(function() {
        updateChange();
    });

    $('#discount').keyup(function() {
        updateTotal();
    });

    $('#confirm_payment').on('click', function() {
        if (productArray.length === 0) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'No items in cart.',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
            return;
        }

        if ($('#chnge').val() < 0 ) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'The payment cannot be lower than the total amount.',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
            return;
        }

        Swal.fire({
            title: "Would you like to continue to payment?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Confirm",
            cancelButtonText: "Cancel!",
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('pos.store') }}",
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        products: productArray,
                        discount: $("#discount").val(),
                        amount: $('#payment').val(),
                        payment_method: $('#payment_method').val(),
                        customer: $('#customer').val(),
                    },
                    success: function(response) {
                        $('#dataTable tbody').empty();
                        $('#payment').val('0.00');
                        $('#chnge').val('0.00');
                        $('#grndTotal').val('0.00');
                        $('#payment_method').val('cash');
                        $('#customer').val('');

                        productArray.length = 0;

                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Transaction successful!',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });

                        var receiptUrl = "{{ url('/pos/receipt') }}/" + response.sales_id;
                        // You could use an iframe to display the receipt in the same window
                        var iframe = document.createElement('iframe');
                        iframe.style.width = '100%';
                        iframe.style.height = '100%';
                        iframe.src = receiptUrl;
                        document.body.appendChild(iframe);

                        // location.reload();
                        
                    },
                    error: function(xhr) {
                        alert(`Payment failed: ${xhr.responseJSON?.message ?? xhr.responseText}`);
                    }
                });
            }
        });
    });

    $('#openModalFinder').click(function() {
        $('#finderModal').removeClass('hidden');
    });

    $('#closeModalFinder').click(function() {
        $('#finderModal').addClass('hidden');
    });

    function showReceipt() {
        let totalAmount = 0;
        let productList = $('#product-list');
        productList.empty(); // Clear any previous content in the product list

        // Loop through productArray to create and append product rows
        productArray.forEach(item => {
            let productRow = `
                <div class="flex justify-between py-1 border-b">
                    <span>${item.name}</span>
                    <span>${item.quantity} x ${item.selling_price}</span>
                    <span>${item.total}</span>
                </div>
            `;
            productList.append(productRow); // Append the product row to the list
            totalAmount += item.total; // Add the item's total to the grand total
        });

        // Update the total amount in the modal
        $('#totalAmount').text(totalAmount.toFixed(2)); // Format the total to 2 decimal places

        // Optionally, log the data to check if everything is correct
        console.log(productArray);
    }

    let productFoundArray = [];

    var table = $('#finderDataTable').DataTable({
        data: productFoundArray,
        scrollCollapse: true,
        scroller: true,
        scrollY: 200,
        searching: false,
        lengthChange: false,
        columns: [
            { data: 'name' },
            { data: 'actual_quantity' },
            { data: 'selling_price' },
            { data: 'expiration_date' },
            {
                data: null,
                render: function(data, type, row) {
                    return `<button class="add-prod bg-red-500 text-white text-sm px-2 py-1 rounded delete-product" data-item='${JSON.stringify(row).replace(/'/g, "&#39;")}'>
                                Add
                            </button>`;
                }
            }
        ]
    });

    $('#btnSearchProduct').click(function() {
        const search = $("#inputProduct").val();

        if(!search){
            return;
        }
        
        $.ajax({
            url: `{{ url('pos/find') }}/${encodeURIComponent(search.replaceAll('/', ''))}`,
            method: 'GET',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) {
                    productFoundArray = response.data; // Wrap response in an array
                    table.clear().rows.add(productFoundArray).draw(); // Update DataTable
                } else {
                    alert(response.message); // Show error message
                }
            },
            error: function(xhr) {
                alert(`Error: ${xhr.responseText}`);
            }
        });
    });

    $('table').on('click', '.add-prod', function(){
        let itemData = JSON.parse($(this).attr('data-item')); // ✅ Convert JSON string back to object

        console.log(itemData); // ✅ See full object in console

        const item = itemData;
        const qty = parseInt($('#quantity').val()) || 1;
        const existingProduct = productArray.find(p => p.id === item.id);
          
        if (existingProduct) {
            existingProduct.quantity += qty;
            existingProduct.total = Math.round(existingProduct.quantity * existingProduct.selling_price * 100) / 100;
        } else {
            productArray.push({
                id: item.id,
                name: item.name,
                quantity: qty,
                selling_price: item.selling_price,
                total: Math.round(qty * item.selling_price * 100) / 100,
            });
        }
        updateTable();
    });

     $(document).on('click', '.add-to-cart', function() {
        const productId = $(this).data('id');
        const productName = $(this).data('name');
        const productPrice = $(this).data('price');
        const productStock = $(this).data('stock');
        const qty = parseInt($('#quantity').val()) || 1;

        const existingProduct = productArray.find(p => p.id === productId);

        if (existingProduct) {
            existingProduct.quantity += qty;
            existingProduct.total = Math.round(existingProduct.quantity * existingProduct.selling_price * 100) / 100;
        } else {
            productArray.push({
                id: productId,
                name: productName,
                quantity: qty,
                selling_price: productPrice,
                total: Math.round(qty * productPrice * 100) / 100,
            });
        }
        updateTable();
    });


    $('#cancelTransaction').click(function(){
        $('#dataTable tbody').empty();
        $('#payment').val('0.00');
        $('#chnge').val('0.00');
        $('#grndTotal').val('0.00');
        $('#payment_method').val('cash');
        $('#customer').val('');

        productArray.length = 0;
    });

    $('#productSearch').on('input', function() {
            const searchValue = $(this).val().toLowerCase();
            $('.product-item').each(function() {
                const productName = $(this).data('name');
                if (productName.includes(searchValue)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });
});
</script>

