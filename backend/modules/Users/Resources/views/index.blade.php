<x-app-layout>
    <div class="mx-auto py-4 px-4 sm:px-6 lg:px-8">
        @include('user::layouts.breadcrumbs')
    </div>
    
    <!-- Page Content -->
    <main>
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="mx-4 my-2 flex justify-between border-b-2 py-2">
                    <div class="justify-start flex items-center">  <!-- Add flex and items-center here -->
                        <h1 class="font-bold mr-2">Users</h1>
                    </div>
                    <button id="addButton" class="flex items-center bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600 border-blue-700">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4 mr-2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1-18 0Z" />
                        </svg>
                        Add User
                    </button>
                </div>

                <!-- <div class="mx-4 my-2 flex py-2">
                    <button id="addButton" class="ml-2 flex items-center border px-2 py-1 border border-gray-400 rounded-lg hover:bg-gray-100">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                            <path fill-rule="evenodd" d="M9.75 6.75h-3a3 3 0 0 0-3 3v7.5a3 3 0 0 0 3 3h7.5a3 3 0 0 0 3-3v-7.5a3 3 0 0 0-3-3h-3V1.5a.75.75 0 0 0-1.5 0v5.25Zm0 0h1.5v5.69l1.72-1.72a.75.75 0 1 1 1.06 1.06l-3 3a.75.75 0 0 1-1.06 0l-3-3a.75.75 0 1 1 1.06-1.06l1.72 1.72V6.75Z" clip-rule="evenodd" />
                            <path d="M7.151 21.75a2.999 2.999 0 0 0 2.599 1.5h7.5a3 3 0 0 0 3-3v-7.5c0-1.11-.603-2.08-1.5-2.599v7.099a4.5 4.5 0 0 1-4.5 4.5H7.151Z" />
                        </svg>
                        Export
                    </button>
                </div> -->

                <!-- Modal (with animation) -->
                @include("user::modals.modal")

                <!-- Data Table -->
                <div class="mx-4 my-4">
                    <table id="data-table" class="table table-striped table-bordered" style="width:100%;font-size: small">
                        <thead>
                            <tr>
                                <th>Id</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Date Created</th>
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

    const eC = [1,2,3,4,5,6,7];
    let eR = null;

    $(function () {
        var table = $('#data-table').DataTable({
            processing: true,
            serverSide: true,
            scrollX: true,
            ajax: {
                url: "{{ route('user.index') }}", 

                error: function(xhr, status, error) {
                    table.ajax.reload(null, false);
                }
            },
          
            columns: [
                {data: 'id', name: 'id'},
                {data: 'name', name: 'name'},
                {data: 'email', name: 'email'},
                {data: 'created_at', name: 'date created'},
                {data: 'action', name: 'action', orderable: false, searchable: false},
            ]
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

        $('#addUserForm').on('submit', function(e) {
            e.preventDefault(); // Prevent form from submitting normally
    
            var formData = $(this).serialize(); // Get form data
            var userId = $('#userId').val(); // Get user ID

            var url = userId ? `{{ url('user/update') }}/${userId}` : "{{ route('user.store') }}";
            var method = userId ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                method: method,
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
                            title: response.message,
                            showConfirmButton: false,
                            timer: 3000, // Auto-close after 3 seconds
                            timerProgressBar: true
                        });
                        $('#addModal').removeClass('opacity-100 scale-100').addClass('opacity-0 scale-95');
                        setTimeout(function() {
                            $('#addModal').addClass('hidden');
                        }, 500);
                        table.ajax.reload(); // Reload the DataTable
                    } else {
                        alert('Failed to save user');
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseText);
                }
            });
        });

        $('table').on('click', '.delete-user', function(){
            const id = $(this).data('id');

            if(id) {
                if(confirm('Are you sure, you want to delete?')) {
                    $.ajax({
                        url: `{{ url('user/delete') }}/${id}`,
                        method: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}',
                        },
                        success: function(response) {
                            table.ajax.reload(null, false);
                            // alert(response.message);

                            Swal.fire({
                                toast: true,
                                position: 'top-end', // Para sa top-right position
                                icon: 'error',
                                title: response.message,
                                showConfirmButton: false,
                                timer: 3000, // Auto-close after 3 seconds
                                timerProgressBar: true
                            });
                        },
                        error: function(error) {
                            alert(error.responseJSON?.message ?? "Delete failed.");
                        }
                    });
                }
            }
        });

        $('table').on('click', '.cancel-update', function(){
            table.ajax.reload(null, false);
        });

        $('table').on('click', '.update-product', function(){
            const ProdId = $(this).data('id');
            const currentRow = $(this).closest('tr');
            const updateData = {};

            currentRow.find('td').each(function(index){
                if(eC.includes(index)) {
                    const inputVal = $(this).find('input').val();

                    if(index === 1) {
                        updateData.name = inputVal;
                    }

                    if(index === 2) {
                        updateData.email = inputVal;
                    }

                    if(index === 3) {
                        updateData.cost_price = inputVal;
                    }

                    if(index === 4) {
                        updateData.selling_price = inputVal;
                    }

                    if(index === 5) {
                        updateData.quantity = inputVal;
                    }

                    if(index === 6) {
                        updateData.remaining = inputVal;
                    }

                    if(index === 7) {
                        updateData.barcode = inputVal;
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
                    cost_price: updateData.cost_price,
                    selling_price: updateData.selling_price,
                    quantity: updateData.quantity,
                    actual_quantity: updateData.remaining,
                    barcode: updateData.barcode,
                    _token: '{{ csrf_token() }}',
                },
                success: function(response){
                    table.ajax.reload(null, false);
                    alert(response.message);
                }
            });
        });

        $('table').on('click', '.edit-user', function(){
            const product = $(this).data('product');

            // Populate the modal form fields with product data
            $('#userId').val(product.id);
            $('#name').val(product.name);
            $('#email').val(product.email);
            $('#role').val(product.role);
            $('#password').val(''); // Clear the password field

            // Change the modal title to "Edit Item"
            $('#addModal h3').text('Edit Item');

            // Show the modal
            $('#addModal').removeClass('hidden opacity-0 scale-95').addClass('opacity-100 scale-100');
        });

        $('#closeModal').on('click', function() {
            $('#addModal').removeClass('opacity-100 scale-100').addClass('opacity-0 scale-95');
            setTimeout(function() {
                $('#addModal').addClass('hidden');
            }, 500);
        });

    });

</script>

