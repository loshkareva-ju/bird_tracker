const API_BASE = 'http://localhost:8888/api/';

checkAuth();

document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const tab = btn.dataset.tab;
        
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        
        document.querySelectorAll('.auth-form').forEach(form => form.classList.remove('active'));
        document.getElementById(`${tab}Form`).classList.add('active');
    });
});

document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const login = document.getElementById('loginLogin').value;
    const password = document.getElementById('loginPassword').value;
    
    const messageDiv = document.getElementById('authMessage');
    messageDiv.innerHTML = '';
    
    try {
        const response = await fetch(`${API_BASE}login.php`, {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ login, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
            messageDiv.innerHTML = `<div class="success-message">${data.data.message}</div>`;
            setTimeout(() => {
                window.location.href = 'index.html';
            }, 1000);
        } else {
            messageDiv.innerHTML = `<div class="error-message">${data.error}</div>`;
        }
    } catch (error) {
        messageDiv.innerHTML = `<div class="error-message">Ошибка соединения</div>`;
    }
});

document.getElementById('registerForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const username = document.getElementById('regUsername').value;
    const email = document.getElementById('regEmail').value;
    const password = document.getElementById('regPassword').value;
    
    const messageDiv = document.getElementById('authMessage');
    messageDiv.innerHTML = '';
    
    try {
        const response = await fetch(`${API_BASE}register.php`, {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, email, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
            messageDiv.innerHTML = `<div class="success-message">${data.data.message}</div>`;
            setTimeout(() => {
                window.location.href = 'index.html';
            }, 1000);
        } else {
            messageDiv.innerHTML = `<div class="error-message">${data.error}</div>`;
        }
    } catch (error) {
        messageDiv.innerHTML = `<div class="error-message">Ошибка соединения</div>`;
    }
});

async function checkAuth() {
    try {
        const response = await fetch(`${API_BASE}check_auth.php`, {
            credentials: 'include'
        });
        const data = await response.json();
        
        if (data.success && data.data.authenticated) {
            if (window.location.pathname.includes('login.html')) {
                window.location.href = 'index.html';
            }
        } else if (!window.location.pathname.includes('login.html')) {
            window.location.href = 'login.html';
        }
    } catch (error) {
        console.error('Auth check failed:', error);
    }
}