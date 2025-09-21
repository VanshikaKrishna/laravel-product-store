@extends('layout')
@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Product Store</h1>
    <div>
        @if (auth()->check())
            <span class="me-2">Logged in as: <strong>{{ auth()->user()->email }}</strong>
                @if (auth()->user()->is_admin)
                    (Admin)
                @endif
            </span>
            <form method="POST" action="/logout" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">Logout</button>
            </form>
        @else
            <a href="/login" class="btn btn-primary btn-sm">Login</a>
            <a href="/register" class="btn btn-secondary btn-sm">Register</a>
        @endif
    </div>
</div>

@if (auth()->check() && auth()->user()->is_admin)
<button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#productModal" id="addProductBtn">
    Add Product
</button>
@endif

<h3>Products List</h3>
<table id="products-table" class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>S.No</th>
            <th>Name</th>
            <th>Description</th>
            <th>Price</th>
            <th>Stock</th>
            @if(auth()->check() && auth()->user()->is_admin)
                <th>Actions</th>
            @endif
        </tr>
    </thead>
    <tbody></tbody>
</table>

<!-- Modal -->
<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="product-form">
        <div class="modal-header">
          <h5 class="modal-title" id="productModalLabel">Add / Edit Product</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="id" id="prod-id" />
            <div class="mb-3">
                <label>Name</label>
                <input id="prod-name" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Description</label>
                <textarea id="prod-desc" name="description" class="form-control"></textarea>
            </div>
            <div class="mb-3">
                <label>Price</label>
                <input id="prod-price" name="price" type="number" step="0.01" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Stock</label>
                <input id="prod-stock" name="stock" type="number" class="form-control" required>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="clearBtn">Clear</button>
          <button type="submit" class="btn btn-success">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- CSS for Validation Messages -->
<style>
    label.error {
        color: red;
        font-size: 0.875em;
        margin-top: 0.25rem;
        display: block;
    }
    input.error, textarea.error {
        border-color: red;
    }
</style>

<!-- Include jQuery, Bootstrap JS, DataTables, SweetAlert2, jQuery Validation -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>

<script>
$(document).ready(function() {
    const csrf = $('meta[name="csrf-token"]').attr('content');
    let table;

    async function loadProducts() {
        const res = await fetch('/api/products');
        const products = await res.json();

        if ($.fn.DataTable.isDataTable('#products-table')) table.destroy();
        const tbody = $('#products-table tbody');
        tbody.empty();

        products.forEach((p, index) => {
            let row = `
                <tr>
                    <td>${index + 1}</td>
                    <td>${p.name}</td>
                    <td>${p.description || ''}</td>
                    <td>₹${parseFloat(p.price).toFixed(2)}</td>
                    <td>${p.stock}</td>
                    @if(auth()->check() && auth()->user()->is_admin)
                    <td>
                        <button class="btn btn-sm btn-warning edit" data-id="${p.id}">Edit</button>
                        <button class="btn btn-sm btn-danger delete" data-id="${p.id}">Delete</button>
                    </td>
                    @endif
                </tr>
            `;
            tbody.append(row);
        });

        table = $('#products-table').DataTable();

        // Edit product
        $('.edit').click(async function() {
            const id = $(this).data('id');
            const r = await fetch('/api/products/' + id);
            const p = await r.json();
            $('#prod-id').val(p.id);
            $('#prod-name').val(p.name);
            $('#prod-desc').val(p.description);
            $('#prod-price').val(p.price);
            $('#prod-stock').val(p.stock);
            const modal = new bootstrap.Modal(document.getElementById('productModal'));
            modal.show();
        });

        // Delete product
        $('.delete').click(async function() {
            if(!confirm('Delete product?')) return;
            const id = $(this).data('id');
            await fetch('/api/products/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf }
            });
            Swal.fire('Deleted!', 'Product has been deleted.', 'success');
            loadProducts();
        });
    }

    loadProducts();

    // jQuery Validation
    $('#product-form').validate({
        rules: {
            name: { required: true, minlength: 2 },
            price: { required: true, number: true, min: 0 },
            stock: { required: true, digits: true, min: 0 },
        },
        messages: {
            name: { required: "Please enter product name", minlength: "Name must be at least 2 characters" },
            price: { required: "Please enter price", number: "Enter a valid number", min: "Price must be >= 0" },
            stock: { required: "Please enter stock", digits: "Enter valid stock", min: "Stock must be >= 0" },
        },
        submitHandler: async function(form) {
            const id = $('#prod-id').val();
            const payload = {
                name: $('#prod-name').val(),
                description: $('#prod-desc').val(),
                price: $('#prod-price').val(),
                stock: $('#prod-stock').val(),
            };

            try {
                const res = await fetch(id ? '/api/products/' + id : '/api/products', {
                    method: id ? 'PUT' : 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify(payload)
                });

                if(!res.ok) throw new Error('Failed to save product');

                // Close modal and remove backdrop
                const modalEl = document.getElementById('productModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
                $('.modal-backdrop').remove();
                $('body').removeClass('modal-open');

                // Reset form & reload table
                $('#product-form')[0].reset();
                $('#product-form').validate().resetForm();
                loadProducts();

                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: `Product ${id ? 'updated' : 'added'} successfully.`,
                    timer: 2000,
                    showConfirmButton: false
                });

            } catch(err) {
                Swal.fire('Error!', err.message, 'error');
            }
        }
    });

    // Clear modal form
    $('#clearBtn').click(function(){
        $('#product-form')[0].reset();
        $('#product-form').validate().resetForm();
    });

    // Open Add Product modal
    $('#addProductBtn').click(function(){
        $('#prod-id').val('');
        $('#product-form')[0].reset();
        $('#product-form').validate().resetForm();
    });
});
</script>
@endsection

