// js/auth.js → FINAL & PRODUCTION-READY (2025 Edition)
const API = 'api/';

// Helper: Force user.id to be a real integer (fixes 99% of API bugs)
function saveUserToStorage(user) {
    if (user && user.id) {
        user.id = parseInt(user.id,); // ← CRITICAL FIX
    }
    localStorage.setItem('user', JSON.stringify(user));
    return user;
}

async function login(email, password) {
    try {
        const res = await fetch(API + 'login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });

        const data = await res.json();

        if (data.success && data.user) {
            saveUserToStorage(data.user);

            if (data.user.role === 'admin') {
                window.location.href = 'admin.html';
            } else if (data.user.role === 'tutor') {
                window.location.href = 'dashboard-tutor.html';
            } else {
                window.location.href = 'dashboard.html';
            }
            return true;
        } else {
            alert(data.message || 'Login failed');
            return false;
        }
    } catch (err) {
        console.error('Login error:', err);
        alert('Cannot connect to server. Is XAMPP running?');
        return false;
    }
}

async function registerStudent(fullName, email, password, phone, school) {
    try {
        const res = await fetch(API + 'register.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                fullName: fullName.trim(),
                email: email.trim().toLowerCase(),
                password: password,
                phone: phone,
                school: school,
                role: 'student'
            })
        });

        const data = await res.json();

        if (data.success && data.user) {
            saveUserToStorage(data.user);
            window.location.href = 'dashboard.html';
            return true;
        } else {
            alert(data.message || 'Registration failed');
            return false;
        }
    } catch (err) {
        console.error('Register error:', err);
        alert('Cannot connect to server');
        return false;
    }
}

// BONUS: Utility functions (use anywhere!)
function getCurrentUser() {
    try {
        const user = localStorage.getItem('user');
        if (!user) return null;
        const parsed = JSON.parse(user);
        parsed.id = parseInt(parsed.id, 10); // Always safe
        return parsed;
    } catch (e) {
        logout();
        return null;
    }
}

function isLoggedIn() {
    return !!getCurrentUser();
}

function logout() {
    localStorage.removeItem('user');
    window.location.href = 'login.html';
}