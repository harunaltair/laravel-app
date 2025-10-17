<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-g">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Product CRUD with Axios</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Toastify CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
</head>
<body>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="float-start">Product Management</h5>
                        <button class="btn btn-primary float-end" id="btn-add-product">Add New Product</button>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th style="width: 15%">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="product-table-body">
                                <!-- Data akan diisi oleh JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="productModalLabel">Add Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="productForm">
                        <input type="hidden" id="product-id">
                        <div class="mb-3">
                            <label for="name" class="form-label">Product Name</label>
                            <input type="text" class="form-control" id="name" required>
                            <div class="invalid-feedback" id="name-error"></div>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="btn-save">Save</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Toastify JS -->
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

    <!-- Axios -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>

    <script>
        // Set default header CSRF token untuk semua request Axios
        axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const productModal = new bootstrap.Modal(document.getElementById('productModal'));
        const productForm = document.getElementById('productForm');
        const productModalLabel = document.getElementById('productModalLabel');
        const btnSave = document.getElementById('btn-save');

        // Fungsi untuk menampilkan notifikasi
        function showToast(message, type = 'success') {
            const backgroundColor = type === 'success' ? "linear-gradient(to right, #00b09b, #96c93d)" : "linear-gradient(to right, #ff5f6d, #ffc371)";
            Toastify({
                text: message,
                duration: 3000,
                close: true,
                gravity: "top",
                position: "right",
                backgroundColor: backgroundColor,
            }).showToast();
        }

        // Fungsi untuk merender data ke tabel
        function renderProducts(products) {
            const tableBody = document.getElementById('product-table-body');
            tableBody.innerHTML = '';
            if (products.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="3" class="text-center">No products found.</td></tr>';
                return;
            }
            products.forEach(product => {
                const row = `
                    <tr id="product-${product.id}">
                        <td>${product.name}</td>
                        <td>${product.description || ''}</td>
                        <td>
                            <button class="btn btn-sm btn-info btn-edit" data-id="${product.id}">Edit</button>
                            <button class="btn btn-sm btn-danger btn-delete" data-id="${product.id}">Delete</button>
                        </td>
                    </tr>
                `;
                tableBody.innerHTML += row;
            });
        }

        // Fungsi untuk mengambil semua produk
        async function fetchProducts() {
            try {
                const response = await axios.get('/products');
                renderProducts(response.data);
            } catch (error) {
                console.error('Failed to fetch products:', error);
                showToast('Failed to fetch products.', 'error');
            }
        }

        // Reset form dan error messages
        function resetForm() {
            productForm.reset();
            document.getElementById('product-id').value = '';
            document.getElementById('name').classList.remove('is-invalid');
            document.getElementById('name-error').textContent = '';
        }

        // Event listener untuk tombol "Add New Product"
        document.getElementById('btn-add-product').addEventListener('click', function() {
            resetForm();
            productModalLabel.textContent = 'Add New Product';
            productModal.show();
        });

        // Event listener untuk tombol Save di modal
        btnSave.addEventListener('click', async function() {
            const id = document.getElementById('product-id').value;
            const name = document.getElementById('name').value;
            const description = document.getElementById('description').value;
            const url = id ? `/products/${id}` : '/products';
            const method = id ? 'put' : 'post';

            try {
                const response = await axios[method](url, {
                    name, description
                });
                showToast(response.data.message);
                productModal.hide();
                fetchProducts(); // Refresh tabel
            } catch (error) {
                if (error.response && error.response.status === 422) {
                    // Handle validation errors
                    const errors = error.response.data.errors;
                    if (errors.name) {
                        document.getElementById('name').classList.add('is-invalid');
                        document.getElementById('name-error').textContent = errors.name[0];
                    }
                } else {
                    console.error('Failed to save product:', error);
                    showToast('Failed to save product.', 'error');
                }
            }
        });

        // Event delegation untuk tombol Edit dan Delete
        document.getElementById('product-table-body').addEventListener('click', async function(event) {
            const target = event.target;
            const id = target.dataset.id;

            // Handle Edit
            if (target.classList.contains('btn-edit')) {
                try {
                    const response = await axios.get(`/products/${id}`);
                    const product = response.data;

                    resetForm();
                    productModalLabel.textContent = 'Edit Product';
                    document.getElementById('product-id').value = product.id;
                    document.getElementById('name').value = product.name;
                    document.getElementById('description').value = product.description;
                    productModal.show();
                } catch (error) {
                    console.error('Failed to fetch product for editing:', error);
                    showToast('Failed to fetch product data.', 'error');
                }
            }

            // Handle Delete
            if (target.classList.contains('btn-delete')) {
                if (confirm('Are you sure you want to delete this product?')) {
                    try {
                        const response = await axios.delete(`/products/${id}`);
                        showToast(response.data.message);
                        fetchProducts(); // Refresh tabel
                    } catch (error) {
                        console.error('Failed to delete product:', error);
                        showToast('Failed to delete product.', 'error');
                    }
                }
            }
        });

        // Panggil fetchProducts saat halaman dimuat
        document.addEventListener('DOMContentLoaded', fetchProducts);
    </script>
</body>
</html>
