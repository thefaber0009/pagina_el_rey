// Login functionality for Buñuelos Admin
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const errorMessage = document.getElementById('error-message');
    const loading = document.getElementById('loading');
    const submitBtn = loginForm.querySelector('button[type="submit"]');

    // Check if already logged in
    checkAuthStatus();

    loginForm.addEventListener('submit', handleLogin);

    function handleLogin(e) {
        e.preventDefault();
        
        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;
        
        // Clear previous errors
        hideError();
        showLoading();
        
        // Perform login
        fetch('/../api/auth', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'login',
                username: username,
                password: password
            })
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                // Login successful - redirect to admin panel
                window.location.href = '/admin';
            } else {
                // Show error
                showError(data.error || 'Error de autenticación');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Login error:', error);
            showError('Error de conexión. Por favor intenta de nuevo.');
        });
    }

    function checkAuthStatus() {
        fetch('/api/auth?action=check')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.authenticated) {
                // Already logged in - redirect to admin
                window.location.href = '/admin';
            }
        })
        .catch(error => {
            console.log('Auth check failed:', error);
            // Continue with login page
        });
    }

    function showError(message) {
        errorMessage.textContent = message;
        errorMessage.style.display = 'block';
    }

    function hideError() {
        errorMessage.style.display = 'none';
        errorMessage.textContent = '';
    }

    function showLoading() {
        loading.style.display = 'block';
        submitBtn.disabled = true;
        submitBtn.textContent = 'Verificando...';
    }

    function hideLoading() {
        loading.style.display = 'none';
        submitBtn.disabled = false;
        submitBtn.textContent = 'Iniciar Sesión';
    }

    // Auto-focus username field
    document.getElementById('username').focus();
});

// Test credentials helper
function fillTestCredentials() {
    document.getElementById('username').value = 'admin';
    document.getElementById('password').value = 'BunuelosAdmin2025!';
}