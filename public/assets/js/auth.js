/**
 * Authentication JavaScript
 * Developed by: Isuru Sampath (sona.lk)
 */

class AuthManager {
    constructor() {
        this.currentUser = null;
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.checkAuthStatus();
    }
    
    bindEvents() {
        // Login form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => this.handleLogin(e));
        }
        
        // Register form
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', (e) => this.handleRegister(e));
        }
        
        // Password confirmation validation
        const confirmPassword = document.getElementById('confirm_password');
        if (confirmPassword) {
            confirmPassword.addEventListener('input', () => this.validatePasswordMatch());
        }
    }
    
    async handleLogin(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        // Show loading state
        this.setLoadingState(form, true);
        
        try {
            const response = await this.apiCall('/api/auth/login', {
                method: 'POST',
                body: JSON.stringify(data),
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            if (response.success) {
                this.currentUser = response.user;
                this.showSuccess('Login successful! Redirecting...');
                setTimeout(() => {
                    window.location.href = '/';
                }, 1000);
            } else {
                this.showError(response.errors?.general || 'Login failed');
            }
        } catch (error) {
            this.showError('Network error. Please try again.');
            console.error('Login error:', error);
        } finally {
            this.setLoadingState(form, false);
        }
    }
    
    async handleRegister(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        // Validate password match
        if (!this.validatePasswordMatch()) {
            return;
        }
        
        // Show loading state
        this.setLoadingState(form, true);
        
        try {
            const response = await this.apiCall('/api/auth/register', {
                method: 'POST',
                body: JSON.stringify(data),
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            if (response.success) {
                this.currentUser = response.user;
                this.showSuccess('Registration successful! Redirecting...');
                setTimeout(() => {
                    window.location.href = '/';
                }, 1000);
            } else {
                this.showErrors(response.errors);
            }
        } catch (error) {
            this.showError('Network error. Please try again.');
            console.error('Registration error:', error);
        } finally {
            this.setLoadingState(form, false);
        }
    }
    
    validatePasswordMatch() {
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        
        if (!password || !confirmPassword) return true;
        
        if (password.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Passwords do not match');
            return false;
        } else {
            confirmPassword.setCustomValidity('');
            return true;
        }
    }
    
    setLoadingState(form, isLoading) {
        const submitBtn = form.querySelector('button[type="submit"]');
        const btnText = submitBtn.querySelector('.btn-text');
        const btnLoader = submitBtn.querySelector('.btn-loader');
        
        if (isLoading) {
            submitBtn.disabled = true;
            btnText.style.display = 'none';
            btnLoader.style.display = 'flex';
        } else {
            submitBtn.disabled = false;
            btnText.style.display = 'inline';
            btnLoader.style.display = 'none';
        }
    }
    
    showError(message) {
        const errorElement = document.getElementById('errorMessage');
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.style.display = 'block';
            errorElement.scrollIntoView({ behavior: 'smooth' });
        }
    }
    
    showErrors(errors) {
        if (typeof errors === 'string') {
            this.showError(errors);
            return;
        }
        
        // Clear previous errors
        this.clearErrors();
        
        // Show field-specific errors
        Object.keys(errors).forEach(field => {
            const input = document.getElementById(field);
            if (input) {
                input.classList.add('error');
                const errorDiv = document.createElement('div');
                errorDiv.className = 'field-error';
                errorDiv.textContent = errors[field];
                input.parentNode.appendChild(errorDiv);
            }
        });
        
        // Show general error if exists
        if (errors.general) {
            this.showError(errors.general);
        }
    }
    
    showSuccess(message) {
        // Create success message element
        const successElement = document.createElement('div');
        successElement.className = 'success-message';
        successElement.textContent = message;
        successElement.style.cssText = `
            background-color: #d1fae5;
            color: #065f46;
            padding: 1rem;
            border-radius: 0.5rem;
            border: 1px solid #a7f3d0;
            margin-top: 1rem;
        `;
        
        const form = document.querySelector('form');
        if (form) {
            form.appendChild(successElement);
        }
    }
    
    clearErrors() {
        // Remove field errors
        document.querySelectorAll('.field-error').forEach(el => el.remove());
        document.querySelectorAll('.error').forEach(el => el.classList.remove('error'));
        
        // Clear general error
        const errorElement = document.getElementById('errorMessage');
        if (errorElement) {
            errorElement.style.display = 'none';
        }
    }
    
    async checkAuthStatus() {
        try {
            const response = await this.apiCall('/api/auth/profile');
            if (response.success && response.user) {
                this.currentUser = response.user;
                // Redirect to chat if already logged in
                if (window.location.pathname.includes('login.html') || 
                    window.location.pathname.includes('register.html')) {
                    window.location.href = '/';
                }
            }
        } catch (error) {
            console.error('Auth check error:', error);
        }
    }
    
    async apiCall(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            credentials: 'same-origin'
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return await response.json();
    }
    
    logout() {
        this.apiCall('/api/auth/logout', { method: 'POST' })
            .then(() => {
                this.currentUser = null;
                window.location.href = '/login.html';
            })
            .catch(error => {
                console.error('Logout error:', error);
                // Force redirect anyway
                window.location.href = '/login.html';
            });
    }
}

// Initialize auth manager
const authManager = new AuthManager();

// Export for use in other scripts
window.authManager = authManager;
