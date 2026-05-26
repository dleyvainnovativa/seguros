import {
    auth,
    signInWithEmailAndPassword,
    createUserWithEmailAndPassword,
    updateProfile,
    sendPasswordResetEmail,
    signOut,
} from './firebase-config';
import { http } from './main';

console.log('Auth module loaded');

// ===== LOGIN PAGE =====
function initLoginForm() {
    const form = document.getElementById('loginForm');
    console.log('Initializing login form:', form);
    if (!form) return;

    const alertBox = document.getElementById('loginAlert');
    const loginBtn = document.getElementById('loginBtn');
    const forgotLink = document.getElementById('forgotPasswordLink');

    function showAlert(message, type = 'danger') {
        alertBox.className = `alert alert-${type}`;
        alertBox.textContent = message;
        alertBox.classList.remove('d-none');
    }

    function setLoading(isLoading) {
        loginBtn.disabled = isLoading;
        loginBtn.querySelector('span').textContent = isLoading ? 'Ingresando...' : 'Ingresar';
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('d-none');
        setLoading(true);

        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;

        try {
            // 1. Sign in with Firebase
            const cred = await signInWithEmailAndPassword(auth, email, password);

            // 2. Get the fresh ID token
            const idToken = await cred.user.getIdToken();

            // 3. Send to Laravel to start a session
            const result = await http.post('/auth/firebase', { id_token: idToken });

            if (!result.ok) {
                throw new Error(result.error || 'Error al iniciar sesión en el servidor');
            }

            // 4. Redirect
            window.location.href = result.data.redirect || '/dashboard';

        } catch (err) {
            console.error(err);
            const msg = mapFirebaseError(err);
            showAlert(msg);
            setLoading(false);
        }
    });

    // Forgot password
    forgotLink?.addEventListener('click', async (e) => {
        e.preventDefault();
        const email = document.getElementById('email').value.trim();
        if (!email) {
            showAlert('Ingresa tu email primero para recuperar la contraseña.', 'warning');
            return;
        }
        try {
            await sendPasswordResetEmail(auth, email);
            showAlert('Te enviamos un correo para restablecer tu contraseña.', 'success');
        } catch (err) {
            showAlert(mapFirebaseError(err));
        }
    });
}

// ===== REGISTER PAGE =====
function initRegisterForm() {
    const form = document.getElementById('registerForm');
    if (!form) return;

    const alertBox = document.getElementById('registerAlert');
    const registerBtn = document.getElementById('registerBtn');

    function showAlert(message, type = 'danger') {
        alertBox.className = `alert alert-${type}`;
        alertBox.textContent = message;
        alertBox.classList.remove('d-none');
    }

    function setLoading(isLoading) {
        registerBtn.disabled = isLoading;
        registerBtn.querySelector('span').textContent = isLoading ? 'Creando...' : 'Crear cuenta';
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('d-none');

        const name = document.getElementById('name').value.trim();
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const passwordConfirm = document.getElementById('password_confirm').value;

        if (password !== passwordConfirm) {
            showAlert('Las contraseñas no coinciden.');
            return;
        }

        if (password.length < 6) {
            showAlert('La contraseña debe tener al menos 6 caracteres.');
            return;
        }

        setLoading(true);

        try {
            const cred = await createUserWithEmailAndPassword(auth, email, password);
            await updateProfile(cred.user, { displayName: name });

            const idToken = await cred.user.getIdToken(true); // force refresh after profile update

            const result = await http.post('/auth/firebase', { id_token: idToken, name });

            if (!result.ok) {
                throw new Error(result.error || 'Error al registrar en el servidor');
            }

            window.location.href = result.data.redirect || '/dashboard';

        } catch (err) {
            console.error(err);
            showAlert(mapFirebaseError(err));
            setLoading(false);
        }
    });
}

// ===== LOGOUT BUTTON (in header) =====
function initLogoutButton() {
    const btn = document.getElementById('logoutBtn');
    if (!btn) return;

    btn.addEventListener('click', async () => {
        try {
            await signOut(auth);
            await http.post('/logout', {});
        } catch (err) {
            console.error('Logout error:', err);
        } finally {
            window.location.href = '/login';
        }
    });
}

// ===== Friendly Firebase error messages =====
function mapFirebaseError(err) {
    const code = err?.code || '';
    const map = {
        'auth/invalid-email':           'Email no válido.',
        'auth/user-disabled':           'Esta cuenta está deshabilitada.',
        'auth/user-not-found':          'No existe una cuenta con ese email.',
        'auth/wrong-password':          'Contraseña incorrecta.',
        'auth/invalid-credential':      'Email o contraseña incorrectos.',
        'auth/email-already-in-use':    'Ya existe una cuenta con ese email.',
        'auth/weak-password':           'La contraseña es muy débil (mínimo 6 caracteres).',
        'auth/too-many-requests':       'Demasiados intentos. Intenta más tarde.',
        'auth/network-request-failed':  'Error de conexión. Revisa tu internet.',
    };
    return map[code] || err.message || 'Ocurrió un error inesperado.';
}

// ===== Init on DOM ready =====
document.addEventListener('DOMContentLoaded', () => {
    initLoginForm();
    initRegisterForm();
    initLogoutButton();
});