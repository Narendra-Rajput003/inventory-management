$(document).ready(function() {
    // Load products on page load
    loadProducts();
    
    // Handle form submission
    $('#product-form').on('submit', function(e) {
        e.preventDefault();
        
        // Validate form
        if (!validateForm()) {
            return;
        }
        
        // Get form data
        const productId = $('#edit-id').val();
        const productData = {
            product_name: $('#product-name').val(),
            quantity: parseInt($('#quantity').val()),
            price: parseFloat($('#price').val()),
            datetime_submitted: new Date().toISOString()
        };
        
        // Determine if we're adding or editing
        const isEdit = productId !== '';
        
    // Send AJAX request to Laravel API
    const url = isEdit ? '/api/products/' + encodeURIComponent(productId) : '/api/products';
    const method = isEdit ? 'PUT' : 'POST';
        $.ajax({
            url: url,
            type: method,
            contentType: 'application/json',
            data: JSON.stringify(productData),
            success: function(response) {
                showAlert('success', isEdit ? 'Product updated successfully!' : 'Product added successfully!');
                resetForm();
                loadProducts();
            },
            error: function(xhr) {
                showAlert('danger', 'Error: ' + (xhr.responseJSON ? xhr.responseJSON.message : 'An error occurred.'));
            }
        });
    });
    
    // Handle cancel button click
    $('#cancel-btn').on('click', function() {
        resetForm();
    });
    
    // Validate form
    function validateForm() {
        let isValid = true;
        
        // Reset previous validation states
        $('.form-control').removeClass('is-invalid');
        $('.invalid-feedback').hide();
        
        // Validate product name
        if ($('#product-name').val().trim() === '') {
            $('#product-name').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate quantity
        const quantity = $('#quantity').val();
        if (quantity === '' || isNaN(quantity) || parseInt(quantity) < 1) {
            $('#quantity').addClass('is-invalid');
            isValid = false;
        }
        
        // Validate price
        const price = $('#price').val();
        if (price === '' || isNaN(price) || parseFloat(price) < 0) {
            $('#price').addClass('is-invalid');
            isValid = false;
        }
        
        return isValid;
    }
    
    // Reset form
    function resetForm() {
        $('#product-form')[0].reset();
        $('#edit-id').val('');
        $('#cancel-btn').hide();
        $('.form-control').removeClass('is-invalid');
        $('.invalid-feedback').hide();
    }
    
    // Load products from JSON file
    function loadProducts() {
        $.ajax({
            url: '/api/products',
            type: 'GET',
            dataType: 'json',
            success: function(products) {
                displayProducts(products);
            },
            error: function(xhr) {
                showAlert('danger', 'Error loading products: ' + (xhr.responseJSON ? xhr.responseJSON.message : 'An error occurred.'));
            }
        });
    }
    
    // Display products in table
    function displayProducts(products) {
        const tbody = $('#products-tbody');
        tbody.empty();
        
        let grandTotal = 0;
        
        products.forEach(function(product, index) {
            const totalValue = product.quantity * product.price;
            grandTotal += totalValue;
            
            const row = `
                <tr>
                    <td>${product.product_name}</td>
                    <td>${product.quantity}</td>
                    <td>$${product.price.toFixed(2)}</td>
                    <td>${product.datetime_display ? product.datetime_display : new Date(product.datetime_submitted).toLocaleString()}</td>
                    <td>$${totalValue.toFixed(2)}</td>
                    <td>
                        <button class="btn btn-sm btn-primary edit-btn" data-index="${index}">Edit</button>
                        <button class="btn btn-sm btn-danger delete-btn" data-index="${index}">Delete</button>
                    </td>
                </tr>
            `;
            
            tbody.append(row);
        });
        
        // Update grand total
        $('#grand-total').text('$' + grandTotal.toFixed(2));
        
        // Add event listeners for edit and delete buttons
        $('.edit-btn').on('click', function() {
            const index = $(this).data('index');
            editProduct(products[index]);
        });
        
        $('.delete-btn').on('click', function() {
            const index = $(this).data('index');
            deleteProduct(products[index].id, index);
        });
    }
    
    // Edit product
    function editProduct(product) {
        $('#product-name').val(product.product_name);
        $('#quantity').val(product.quantity);
        $('#price').val(product.price);
        $('#edit-id').val(product.id);
        $('#cancel-btn').show();
        
        // Scroll to form
        $('html, body').animate({
            scrollTop: $("#product-form").offset().top - 20
        }, 500);
    }
    
    // Delete product
    function deleteProduct(productId, index) {
        if (confirm('Are you sure you want to delete this product?')) {
            $.ajax({
                url: '/api/products/' + encodeURIComponent(productId),
                type: 'DELETE',
                success: function(response) {
                    showAlert('success', 'Product deleted successfully!');
                    loadProducts();
                },
                error: function(xhr) {
                    showAlert('danger', 'Error deleting product: ' + (xhr.responseJSON ? xhr.responseJSON.message : 'An error occurred.'));
                }
            });
        }
    }
    
    // Show alert message
    function showAlert(type, message) {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        
        $('#alert-container').html(alertHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            $('.alert').alert('close');
        }, 5000);
    }
});