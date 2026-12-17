/**
 * assets/app.js - Single-Page Application (SPA) Engine for Library System
 * Supports both HTTP (via api.php) and offline file:// protocol with zero-config fallback.
 */

// Default sample data used as fallback when opened via file:// or when PHP server is unreachable
const defaultSampleData = {
    user: { id: 1, name: 'Sara Admin', email: 'admin@library.test', role: 'admin' },
    users: [
        { id: 1, name: 'Sara Admin', email: 'admin@library.test', role: 'admin', status: 'active' },
        { id: 2, name: 'Omar Librarian', email: 'librarian@library.test', role: 'librarian', status: 'active' },
        { id: 3, name: 'Mona Member', email: 'member@library.test', role: 'member', status: 'active' },
        { id: 4, name: 'Khaled Hassan', email: 'khaled@library.test', role: 'member', status: 'active' },
        { id: 5, name: 'Laila Youssef', email: 'laila@library.test', role: 'member', status: 'blocked' }
    ],
    books: [
        { id: 1, title: 'Clean Code', author: 'Robert C. Martin', isbn: '9780132350884', total_copies: 5, available_copies: 3, category: 'Programming' },
        { id: 2, title: 'Introduction to Algorithms', author: 'Thomas H. Cormen', isbn: '9780262046305', total_copies: 4, available_copies: 0, category: 'Computer Science' },
        { id: 3, title: 'Software Engineering', author: 'Ian Sommerville', isbn: '9780133943030', total_copies: 6, available_copies: 4, category: 'Software Engineering' },
        { id: 4, title: 'Database System Concepts', author: 'Abraham Silberschatz', isbn: '9780078022159', total_copies: 3, available_copies: 1, category: 'Databases' },
        { id: 5, title: 'Learning PHP, MySQL & JavaScript', author: 'Robin Nixon', isbn: '9781491978917', total_copies: 4, available_copies: 2, category: 'Web Development' },
        { id: 6, title: 'The Pragmatic Programmer', author: 'Andrew Hunt', isbn: '9780135957059', total_copies: 2, available_copies: 0, category: 'Programming' }
    ],
    loans: [
        { id: 1, book_id: 1, user_id: 3, book_title: 'Clean Code', user_name: 'Mona Member', loan_date: '2026-10-01', due_date: '2026-10-15', return_date: null, status: 'overdue' },
        { id: 2, book_id: 3, user_id: 3, book_title: 'Software Engineering', user_name: 'Mona Member', loan_date: '2026-10-10', due_date: '2026-10-24', return_date: null, status: 'active' },
        { id: 3, book_id: 4, user_id: 4, book_title: 'Database System Concepts', user_name: 'Khaled Hassan', loan_date: '2026-10-05', due_date: '2026-10-19', return_date: null, status: 'active' },
        { id: 4, book_id: 2, user_id: 4, book_title: 'Introduction to Algorithms', user_name: 'Khaled Hassan', loan_date: '2026-09-20', due_date: '2026-10-04', return_date: '2026-10-09', status: 'returned' },
        { id: 5, book_id: 6, user_id: 5, book_title: 'The Pragmatic Programmer', user_name: 'Laila Youssef', loan_date: '2026-09-28', due_date: '2026-10-12', return_date: null, status: 'overdue' }
    ],
    fines: [
        { id: 1, loan_id: 1, user_id: 3, user_name: 'Mona Member', book_title: 'Clean Code', amount: 6.00, status: 'unpaid' },
        { id: 2, loan_id: 4, user_id: 4, user_name: 'Khaled Hassan', book_title: 'Introduction to Algorithms', amount: 5.00, status: 'paid' },
        { id: 3, loan_id: 5, user_id: 5, user_name: 'Laila Youssef', book_title: 'The Pragmatic Programmer', amount: 15.00, status: 'unpaid' }
    ],
    reservations: [
        { id: 1, book_id: 2, user_id: 3, book_title: 'Introduction to Algorithms', user_name: 'Mona Member', reserved_on: '2026-10-12', status: 'waiting' },
        { id: 2, book_id: 6, user_id: 4, book_title: 'The Pragmatic Programmer', user_name: 'Khaled Hassan', reserved_on: '2026-10-14', status: 'waiting' },
        { id: 3, book_id: 4, user_id: 3, book_title: 'Database System Concepts', user_name: 'Mona Member', reserved_on: '2026-10-15', status: 'ready' }
    ],
    interlibrary: [
        { id: 1, user_id: 3, user_name: 'Mona Member', title: 'Compilers: Principles and Techniques', partner_library: 'Cairo University Library', requested_on: '2026-10-08', status: 'pending' },
        { id: 2, user_id: 4, user_name: 'Khaled Hassan', title: 'Operating System Concepts', partner_library: 'AUC Library', requested_on: '2026-10-03', status: 'approved' },
        { id: 3, user_id: 3, user_name: 'Mona Member', title: 'Computer Networks', partner_library: 'Ain Shams Library', requested_on: '2026-09-25', status: 'received' }
    ],
    roles: ['admin', 'librarian', 'member']
};

const state = {
    user: null,
    data: JSON.parse(JSON.stringify(defaultSampleData)),
    currentTab: 'Dashboard'
};

// === API CALL WITH RESILIENT FALLBACK ===
async function apiCall(action, body = null) {
    // If running directly from file:// (no web server), run local emulation directly
    if (window.location.protocol === 'file:') {
        return emulateLocalAction(action, body);
    }

    try {
        const isPost = body !== null;
        const url = isPost ? 'api.php' : `api.php?action=${encodeURIComponent(action)}`;
        const options = {
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }
        };
        if (isPost) {
            options.method = 'POST';
            options.body = JSON.stringify({ action, ...body });
        }
        const res = await fetch(url, options);
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (data.success === false) throw new Error(data.error || 'Action failed');
        return data;
    } catch (err) {
        console.warn('API call failed, falling back to local state:', err);
        return emulateLocalAction(action, body);
    }
}

// Emulate backend responses when offline or on file://
function emulateLocalAction(action, body) {
    body = body || {};
    switch (action) {
        case 'init':
            return { success: true, ...state.data };
        case 'switch_role':
            const foundUser = state.data.users.find(u => u.role === body.role) || state.data.users[0];
            state.user = foundUser;
            return { success: true, user: foundUser };
        case 'login':
            const loginUser = state.data.users.find(u => u.email.toLowerCase() === (body.email || '').toLowerCase());
            if (loginUser) {
                state.user = loginUser;
                return { success: true, user: loginUser };
            }
            throw new Error('Invalid email or password.');
        case 'logout':
            state.user = null;
            return { success: true, message: 'Logged out.' };
        case 'save_book':
            return { success: true, message: 'Book saved successfully (prototype).' };
        case 'delete_book':
            return { success: true, message: 'Book deleted (prototype).' };
        case 'checkout_book':
            return { success: true, message: 'Book checked out successfully for 14 days (prototype).' };
        case 'return_book':
            return { success: true, message: 'Book returned on time, no fine (prototype).' };
        case 'renew_loan':
            return { success: true, message: 'Renewed for +14 days (prototype).' };
        case 'pay_fine':
            return { success: true, message: 'Fine paid successfully (prototype).' };
        case 'waive_fine':
            return { success: true, message: 'Fine waived (prototype).' };
        case 'mark_fine_paid':
            return { success: true, message: 'Fine marked as paid (prototype).' };
        case 'reserve_book':
            return { success: true, message: 'Book reserved (prototype).' };
        case 'cancel_reservation':
            return { success: true, message: 'Reservation cancelled (prototype).' };
        case 'ready_reservation':
            return { success: true, message: 'Reservation marked as ready (prototype).' };
        case 'save_ill':
            return { success: true, message: 'Inter-library request sent (prototype).' };
        case 'ill_action':
            return { success: true, message: 'Request status updated (prototype).' };
        case 'save_user_role':
            return { success: true, message: 'User role updated (prototype).' };
        case 'toggle_user_block':
            return { success: true, message: 'User status updated (prototype).' };
        case 'add_user':
            return { success: true, message: 'User added successfully (prototype).' };
        case 'update_account':
            return { success: true, message: 'Account details updated (prototype).' };
        default:
            return { success: true, message: 'Action completed.' };
    }
}

// === TOAST NOTIFICATIONS ===
function toast(msg, type = 'success') {
    let box = document.getElementById('toast-box');
    if (!box) {
        box = document.createElement('div');
        box.id = 'toast-box';
        document.body.appendChild(box);
    }
    const t = document.createElement('div');
    t.className = `toast toast-${type}`;
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(() => {
        t.style.opacity = '0';
        t.style.transform = 'translateX(40px)';
        t.style.transition = 'all 0.2s';
        setTimeout(() => t.remove(), 200);
    }, 3200);
}

// === INITIALIZE APP ===
async function initApp() {
    try {
        const res = await apiCall('init');
        state.data = res;
        state.user = res.user || res.users[0];
    } catch (e) {
        state.data = JSON.parse(JSON.stringify(defaultSampleData));
        state.user = state.data.users[0];
    }
    renderLayout();
    switchTab('Dashboard');
}

// === ROLE MENUS CONFIG ===
const roleMenus = {
    admin: [
        { name: 'Dashboard', icon: '📊' },
        { name: 'Manage books', icon: '📚' },
        { name: 'Manage users', icon: '👥' },
        { name: 'Manage fines', icon: '💳' },
        { name: 'Reports', icon: '📈' },
        { name: 'All loans', icon: '📖' }
    ],
    librarian: [
        { name: 'Dashboard', icon: '📊' },
        { name: 'Checkout', icon: '📤' },
        { name: 'Return', icon: '📥' },
        { name: 'All loans', icon: '📖' },
        { name: 'Reservations', icon: '🔖' },
        { name: 'Search (assist)', icon: '🔍' },
        { name: 'Inter-library', icon: '🌐' }
    ],
    member: [
        { name: 'Dashboard', icon: '📊' },
        { name: 'Search catalog', icon: '🔍' },
        { name: 'Reserve', icon: '🔖' },
        { name: 'My loans', icon: '📖' },
        { name: 'Renew', icon: '🔄' },
        { name: 'Pay fines', icon: '💳' },
        { name: 'My account', icon: '👤' }
    ]
};

// === RENDER SHELL LAYOUT ===
function renderLayout() {
    const u = state.user || state.data.users[0];
    const initial = (u.name || 'U').charAt(0).toUpperCase();

    // Sidebar Profile
    const avatar = document.getElementById('user-avatar');
    if (avatar) avatar.textContent = initial;
    const nameEl = document.getElementById('user-name');
    if (nameEl) nameEl.textContent = u.name;
    const badge = document.getElementById('user-role-badge');
    if (badge) {
        badge.textContent = u.role;
        badge.className = `role-badge role-${u.role}`;
    }

    // Role Switcher in Topbar
    const roleSelect = document.getElementById('role-select');
    if (roleSelect) {
        roleSelect.value = u.role;
    }

    // Render Navigation Menu
    const nav = document.getElementById('nav-menu');
    if (nav) {
        const menu = roleMenus[u.role] || roleMenus.member;
        nav.innerHTML = menu.map(item => `
            <li class="nav-item ${item.name === state.currentTab ? 'active' : ''}" onclick="switchTab('${item.name}')">
                <span>${item.icon}</span>
                <span>${item.name}</span>
            </li>
        `).join('');
    }
}

// === SWITCH TAB (ZERO PAGE RELOAD) ===
function switchTab(tabName) {
    state.currentTab = tabName;
    renderLayout();

    const titleEl = document.getElementById('header-title');
    const iconEl = document.getElementById('header-icon');
    const menu = roleMenus[state.user.role] || [];
    const item = menu.find(m => m.name === tabName) || { icon: '📄' };

    if (titleEl) titleEl.textContent = tabName;
    if (iconEl) iconEl.textContent = item.icon;

    const container = document.getElementById('view-content');
    if (!container) return;
    container.innerHTML = '';

    switch (tabName) {
        case 'Dashboard': renderDashboard(container); break;
        case 'Manage books': renderBooks(container); break;
        case 'Manage users': renderUsers(container); break;
        case 'Manage fines':
        case 'Pay fines': renderFines(container); break;
        case 'Reports': renderReports(container); break;
        case 'All loans': renderAllLoans(container); break;
        case 'Checkout': renderCheckout(container); break;
        case 'Return': renderReturn(container); break;
        case 'Reservations':
        case 'Reserve': renderReservations(container); break;
        case 'Search (assist)':
        case 'Search catalog': renderSearch(container); break;
        case 'Inter-library': renderInterlibrary(container); break;
        case 'My loans': renderMyLoans(container); break;
        case 'Renew': renderRenew(container); break;
        case 'My account': renderMyAccount(container); break;
        default: container.innerHTML = `<p>View not found.</p>`;
    }
}

// === QUICK ROLE SWITCHER ===
async function switchRole(newRole) {
    try {
        const res = await apiCall('switch_role', { role: newRole });
        state.user = res.user;
        toast(`Switched profile to ${newRole}`);
        renderLayout();
        switchTab('Dashboard');
    } catch (e) {
        toast(e.message, 'error');
    }
}

// === LOGOUT ===
async function logout() {
    await apiCall('logout', {});
    toast('Logged out.');
    showLoginModal();
}

function showLoginModal() {
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.id = 'login-modal';
    modal.innerHTML = `
        <div class="modal-card">
            <h2 style="font-size: 20px; font-weight: 700; margin-bottom: 6px;">Library System</h2>
            <p style="color:var(--text-muted); font-size: 13px; margin-bottom: 20px;">Choose an account to sign in:</p>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <button class="btn" onclick="quickLogin('admin@library.test')">Sign in as Admin (Sara Admin)</button>
                <button class="btn btn-sec" onclick="quickLogin('librarian@library.test')">Sign in as Librarian (Omar)</button>
                <button class="btn btn-sec" onclick="quickLogin('member@library.test')">Sign in as Member (Mona)</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

async function quickLogin(email) {
    try {
        const res = await apiCall('login', { email, password: '1234' });
        state.user = res.user;
        const modal = document.getElementById('login-modal');
        if (modal) modal.remove();
        toast('Logged in successfully!');
        renderLayout();
        switchTab('Dashboard');
    } catch (e) {
        toast(e.message, 'error');
    }
}

// ========================================================
// === VIEW RENDERERS ===
// ========================================================

function renderDashboard(c) {
    const u = state.user;
    const books = state.data.books || [];
    const users = state.data.users || [];
    const loans = state.data.loans || [];
    const fines = state.data.fines || [];
    const res = state.data.reservations || [];
    const ill = state.data.interlibrary || [];

    const activeLoans = loans.filter(l => l.status !== 'returned').length;
    const overdue = loans.filter(l => l.status === 'overdue').length;
    const unpaidFines = fines.reduce((sum, f) => sum + (f.status === 'unpaid' ? parseFloat(f.amount) : 0), 0);
    const waitingRes = res.filter(r => r.status === 'waiting').length;
    const pendingIll = ill.filter(i => i.status === 'pending').length;

    let statsHtml = '';
    let quickActionsHtml = '';

    if (u.role === 'admin') {
        statsHtml = `
            <div class="stat-card"><div class="stat-label">Book titles</div><div class="stat-num">${books.length}</div></div>
            <div class="stat-card"><div class="stat-label">Total users</div><div class="stat-num">${users.length}</div></div>
            <div class="stat-card"><div class="stat-label">Open loans</div><div class="stat-num">${activeLoans}</div></div>
            <div class="stat-card"><div class="stat-label">Unpaid fines</div><div class="stat-num" style="color:var(--danger);">${unpaidFines.toFixed(2)} EGP</div></div>
        `;
        quickActionsHtml = `
            <button class="btn" onclick="openBookModal()">+ Add book</button>
            <button class="btn btn-sec" onclick="switchTab('Manage users')">Manage users</button>
            <button class="btn btn-sec" onclick="switchTab('Manage fines')">Manage fines</button>
            <button class="btn btn-sec" onclick="switchTab('Reports')">View reports</button>
        `;
    } else if (u.role === 'librarian') {
        statsHtml = `
            <div class="stat-card"><div class="stat-label">Books on loan</div><div class="stat-num">${activeLoans}</div></div>
            <div class="stat-card"><div class="stat-label">Overdue</div><div class="stat-num" style="color:var(--danger);">${overdue}</div></div>
            <div class="stat-card"><div class="stat-label">Waiting reservations</div><div class="stat-num">${waitingRes}</div></div>
            <div class="stat-card"><div class="stat-label">Pending Inter-library</div><div class="stat-num">${pendingIll}</div></div>
        `;
        quickActionsHtml = `
            <button class="btn" onclick="switchTab('Checkout')">Check out a book</button>
            <button class="btn btn-sec" onclick="switchTab('Return')">Return a book</button>
            <button class="btn btn-sec" onclick="switchTab('Reservations')">Reservations</button>
            <button class="btn btn-sec" onclick="switchTab('Search (assist)')">Search for a member</button>
        `;
    } else {
        // Member
        const myLoans = loans.filter(l => l.user_id === u.id && l.status !== 'returned');
        const myFines = fines.reduce((sum, f) => sum + (f.user_id === u.id && f.status === 'unpaid' ? parseFloat(f.amount) : 0), 0);
        const myRes = res.filter(r => r.user_id === u.id && r.status !== 'cancelled').length;

        statsHtml = `
            <div class="stat-card"><div class="stat-label">Books I have</div><div class="stat-num">${myLoans.length}</div></div>
            <div class="stat-card"><div class="stat-label">My reservations</div><div class="stat-num">${myRes}</div></div>
            <div class="stat-card"><div class="stat-label">Fines to pay</div><div class="stat-num" style="color:var(--danger);">${myFines.toFixed(2)} EGP</div></div>
        `;
        quickActionsHtml = `
            <button class="btn" onclick="switchTab('Search catalog')">Search catalog</button>
            <button class="btn btn-sec" onclick="switchTab('My loans')">My loans</button>
            ${myFines > 0 ? `<button class="btn btn-danger" onclick="switchTab('Pay fines')">Pay fines now</button>` : ''}
        `;
    }

    c.innerHTML = `
        <div style="margin-bottom: 20px;">
            <h2 style="font-size: 19px; font-weight: 700;">Welcome back, <span style="color:var(--primary);">${escapeHtml(u.name)}</span></h2>
            <p style="color:var(--text-muted); font-size: 13px;">Everything operates in this single view without any page reloads.</p>
        </div>
        <div class="stat-grid">${statsHtml}</div>
        <div class="card">
            <div class="card-header"><span class="card-title">Quick actions</span></div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">${quickActionsHtml}</div>
        </div>
        <div class="card">
            <div class="card-header"><span class="card-title">Library Books Catalog Preview</span></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Copies</th></tr></thead>
                    <tbody>
                        ${books.slice(0, 5).map(b => `
                            <tr>
                                <td style="font-weight:600;">${escapeHtml(b.title)}</td>
                                <td>${escapeHtml(b.author)}</td>
                                <td><code>${escapeHtml(b.isbn)}</code></td>
                                <td><span class="badge ${b.available_copies > 0 ? 'st-active' : 'st-out'}">${b.available_copies} of ${b.total_copies} available</span></td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

// === BOOKS VIEW ===
function renderBooks(c) {
    const books = state.data.books || [];
    c.innerHTML = `
        <div class="card">
            <div class="card-header">
                <span class="card-title">Manage Books</span>
                <button class="btn btn-sm" onclick="openBookModal()">+ Add book</button>
            </div>
            <div style="margin-bottom:14px; display:flex; gap:10px;">
                <input type="text" id="book-search-input" placeholder="Search title, author, or ISBN..." style="flex:1;" oninput="filterBooksTable(this.value)">
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Title</th><th>Author</th><th>ISBN</th><th>Available</th><th>Actions</th></tr></thead>
                    <tbody id="books-tbody">
                        ${renderBookRows(books)}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

function renderBookRows(books) {
    return books.map(b => `
        <tr>
            <td><code>#${b.id}</code></td>
            <td style="font-weight:600;">${escapeHtml(b.title)}</td>
            <td>${escapeHtml(b.author)}</td>
            <td><code>${escapeHtml(b.isbn)}</code></td>
            <td><span class="badge ${b.available_copies > 0 ? 'st-active' : 'st-out'}">${b.available_copies} / ${b.total_copies}</span></td>
            <td>
                <div style="display:flex; gap:6px;">
                    <button class="btn btn-sec btn-sm" onclick="openBookModal(${b.id})">Edit</button>
                    <button class="btn btn-danger btn-sm" onclick="deleteBook(${b.id})">Delete</button>
                </div>
            </td>
        </tr>
    `).join('');
}

function filterBooksTable(q) {
    const term = q.toLowerCase();
    const filtered = (state.data.books || []).filter(b => 
        b.title.toLowerCase().includes(term) ||
        b.author.toLowerCase().includes(term) ||
        b.isbn.includes(term)
    );
    document.getElementById('books-tbody').innerHTML = renderBookRows(filtered);
}

function openBookModal(id = 0) {
    const b = id ? state.data.books.find(x => x.id === id) : null;
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.id = 'book-modal';
    modal.innerHTML = `
        <div class="modal-card">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 16px;">${b ? 'Edit Book' : 'Add Book'}</h3>
            <form onsubmit="saveBook(event, ${id})">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" id="bm-title" required value="${b ? escapeHtml(b.title) : ''}">
                </div>
                <div class="form-group">
                    <label>Author</label>
                    <input type="text" id="bm-author" required value="${b ? escapeHtml(b.author) : ''}">
                </div>
                <div class="form-group">
                    <label>ISBN</label>
                    <input type="text" id="bm-isbn" required value="${b ? escapeHtml(b.isbn) : ''}">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Total Copies</label>
                        <input type="number" id="bm-total" min="1" required value="${b ? b.total_copies : 1}">
                    </div>
                    <div class="form-group">
                        <label>Available Copies</label>
                        <input type="number" id="bm-avail" min="0" required value="${b ? b.available_copies : 1}">
                    </div>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:16px;">
                    <button type="button" class="btn btn-sec" onclick="document.getElementById('book-modal').remove()">Cancel</button>
                    <button type="submit" class="btn">Save book</button>
                </div>
            </form>
        </div>
    `;
    document.body.appendChild(modal);
}

async function saveBook(e, id) {
    e.preventDefault();
    const title = document.getElementById('bm-title').value.trim();
    const author = document.getElementById('bm-author').value.trim();
    try {
        const res = await apiCall('save_book', { id, title, author });
        toast(res.message);
        document.getElementById('book-modal').remove();
    } catch (err) { toast(err.message, 'error'); }
}

async function deleteBook(id) {
    if (!confirm('Delete this book?')) return;
    try {
        const res = await apiCall('delete_book', { id });
        toast(res.message);
    } catch (err) { toast(err.message, 'error'); }
}

// === USERS VIEW ===
function renderUsers(c) {
    const users = state.data.users || [];
    const roles = state.data.roles || ['admin', 'librarian', 'member'];
    c.innerHTML = `
        <div class="card">
            <div class="card-header"><span class="card-title">Manage Users</span></div>
            <div class="table-wrap" style="margin-bottom: 20px;">
                <table>
                    <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        ${users.map(u => `
                            <tr>
                                <td><code>#${u.id}</code></td>
                                <td style="font-weight:600;">${escapeHtml(u.name)}</td>
                                <td>${escapeHtml(u.email)}</td>
                                <td>
                                    <select onchange="updateUserRole(${u.id}, this.value)" style="padding:4px 8px; font-size:12px;">
                                        ${roles.map(r => `<option value="${r}" ${u.role === r ? 'selected' : ''}>${r}</option>`).join('')}
                                    </select>
                                </td>
                                <td><span class="badge st-${escapeHtml(u.status)}">${u.status}</span></td>
                                <td>
                                    <button class="btn btn-sm ${u.status === 'blocked' ? 'btn-sec' : 'btn-danger'}" onclick="toggleUserBlock(${u.id}, '${u.status === 'blocked' ? 'unblock' : 'block'}')">
                                        ${u.status === 'blocked' ? 'Unblock' : 'Block'}
                                    </button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>

            <div class="card-title" style="margin-bottom:12px;">Add a new user</div>
            <form onsubmit="addUser(event)">
                <div class="form-row">
                    <div class="form-group"><label>Full Name</label><input type="text" id="new-user-name" required></div>
                    <div class="form-group"><label>Email</label><input type="email" id="new-user-email" required></div>
                    <div class="form-group"><label>Role</label><select id="new-user-role">${roles.map(r => `<option value="${r}">${r}</option>`).join('')}</select></div>
                </div>
                <button type="submit" class="btn" style="margin-top:4px;">Add user</button>
            </form>
        </div>
    `;
}

async function updateUserRole(id, role) {
    try {
        const res = await apiCall('save_user_role', { id, role });
        toast(res.message);
    } catch (e) { toast(e.message, 'error'); }
}

async function toggleUserBlock(id, status) {
    try {
        const res = await apiCall('toggle_user_block', { id, status });
        toast(res.message);
    } catch (e) { toast(e.message, 'error'); }
}

async function addUser(e) {
    e.preventDefault();
    const name = document.getElementById('new-user-name').value.trim();
    const email = document.getElementById('new-user-email').value.trim();
    try {
        const res = await apiCall('add_user', { name, email });
        toast(res.message);
        e.target.reset();
    } catch (err) { toast(err.message, 'error'); }
}

// === FINES VIEW ===
function renderFines(c) {
    const u = state.user;
    const allFines = state.data.fines || [];
    const list = u.role === 'member' ? allFines.filter(f => f.user_id === u.id) : allFines;
    const unpaidSum = list.reduce((s, f) => s + (f.status === 'unpaid' ? parseFloat(f.amount) : 0), 0);

    c.innerHTML = `
        <div class="stat-card" style="max-width:300px; margin-bottom:20px;">
            <div class="stat-label">${u.role === 'member' ? 'You Owe' : 'Total Unpaid Fines'}</div>
            <div class="stat-num" style="color:var(--danger);">${unpaidSum.toFixed(2)} EGP</div>
        </div>

        <div class="card">
            <div class="card-header"><span class="card-title">${u.role === 'member' ? 'Pay Fines' : 'Manage Fines'}</span></div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fine</th>
                            ${u.role === 'admin' ? `<th>Member</th>` : ''}
                            <th>Book</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${list.length === 0 ? '<tr><td colspan="6" style="text-align:center; color:var(--text-muted);">No fines.</td></tr>' : list.map(f => `
                            <tr>
                                <td><code>#${f.id}</code></td>
                                ${u.role === 'admin' ? `<td>${escapeHtml(f.user_name)}</td>` : ''}
                                <td style="font-weight:600;">${escapeHtml(f.book_title)}</td>
                                <td style="font-weight:700; color:var(--danger);">${parseFloat(f.amount).toFixed(2)} EGP</td>
                                <td><span class="badge st-${f.status}">${f.status}</span></td>
                                <td>
                                    ${f.status === 'unpaid' ? (
                                        u.role === 'member' ? `<button class="btn btn-sm" onclick="payFine(${f.id})">Pay now</button>` : `
                                            <button class="btn btn-sm" onclick="markFinePaid(${f.id})">Mark paid</button>
                                            <button class="btn btn-danger btn-sm" onclick="waiveFine(${f.id})">Waive</button>
                                        `
                                    ) : '<span style="color:var(--text-dim);">-</span>'}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

async function payFine(id) {
    try { const res = await apiCall('pay_fine', { id }); toast(res.message); } catch (e) { toast(e.message, 'error'); }
}
async function markFinePaid(id) {
    try { const res = await apiCall('mark_fine_paid', { id }); toast(res.message); } catch (e) { toast(e.message, 'error'); }
}
async function waiveFine(id) {
    try { const res = await apiCall('waive_fine', { id }); toast(res.message); } catch (e) { toast(e.message, 'error'); }
}

// === REPORTS VIEW ===
function renderReports(c) {
    const loans = state.data.loans || [];
    const fines = state.data.fines || [];
    const overdue = loans.filter(l => l.status === 'overdue');
    const finesPaid = fines.reduce((s, f) => s + (f.status === 'paid' ? parseFloat(f.amount) : 0), 0);
    const finesUnpaid = fines.reduce((s, f) => s + (f.status === 'unpaid' ? parseFloat(f.amount) : 0), 0);

    c.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:10px;">
            <div style="display:flex; gap:10px; align-items:center;">
                <label style="font-size:12px; color:var(--text-muted);">From:</label><input type="date" value="2026-09-01">
                <label style="font-size:12px; color:var(--text-muted);">To:</label><input type="date" value="2026-10-31">
                <button class="btn btn-sec" onclick="toast('Report refreshed')">Filter</button>
            </div>
            <button class="btn btn-sec" onclick="window.print()">Print Report</button>
        </div>

        <div class="stat-grid">
            <div class="stat-card"><div class="stat-label">Total Loans in period</div><div class="stat-num">${loans.length}</div></div>
            <div class="stat-card"><div class="stat-label">Overdue Now</div><div class="stat-num" style="color:var(--danger);">${overdue.length}</div></div>
            <div class="stat-card"><div class="stat-label">Fines Collected</div><div class="stat-num" style="color:var(--success);">${finesPaid.toFixed(2)} EGP</div></div>
            <div class="stat-card"><div class="stat-label">Fines Outstanding</div><div class="stat-num" style="color:var(--warning);">${finesUnpaid.toFixed(2)} EGP</div></div>
        </div>

        <div class="card">
            <div class="card-header"><span class="card-title">Overdue Loans Details</span></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Member</th><th>Book</th><th>Due Date</th></tr></thead>
                    <tbody>
                        ${overdue.map(l => `<tr><td>${escapeHtml(l.user_name)}</td><td style="font-weight:600;">${escapeHtml(l.book_title)}</td><td><span class="badge st-overdue">${l.due_date}</span></td></tr>`).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

// === CHECKOUT VIEW ===
function renderCheckout(c) {
    const books = state.data.books || [];
    const members = (state.data.users || []).filter(u => u.role === 'member');

    c.innerHTML = `
        <div class="card" style="max-width: 600px;">
            <div class="card-header"><span class="card-title">Check Out a Book</span></div>
            <form onsubmit="handleCheckout(event)">
                <div class="form-group">
                    <label>Select Member</label>
                    <select id="co-member" required>
                        <option value="">- choose member -</option>
                        ${members.map(m => `<option value="${m.id}">${escapeHtml(m.name)} (${m.email})${m.status === 'blocked' ? ' - blocked' : ''}</option>`).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label>Select Book</label>
                    <select id="co-book" required>
                        <option value="">- choose book -</option>
                        ${books.map(b => `<option value="${b.id}">${escapeHtml(b.title)} (${b.available_copies} available)</option>`).join('')}
                    </select>
                    <div class="help">Loan period is 14 days.</div>
                </div>
                <button type="submit" class="btn" style="margin-top:10px;">Check out book</button>
            </form>
        </div>
    `;
}

async function handleCheckout(e) {
    e.preventDefault();
    const userId = document.getElementById('co-member').value;
    const bookId = document.getElementById('co-book').value;
    try {
        const res = await apiCall('checkout_book', { user_id: userId, book_id: bookId });
        toast(res.message);
    } catch (err) { toast(err.message, 'error'); }
}

// === RETURN VIEW ===
function renderReturn(c) {
    const openLoans = (state.data.loans || []).filter(l => l.status !== 'returned');

    c.innerHTML = `
        <div class="card" style="max-width: 600px;">
            <div class="card-header"><span class="card-title">Return a Book</span></div>
            <form onsubmit="handleReturn(event)">
                <div class="form-group">
                    <label>Select Active Loan</label>
                    <select id="ret-loan" required>
                        <option value="">- choose open loan -</option>
                        ${openLoans.map(l => `<option value="${l.id}">#${l.id} - ${escapeHtml(l.book_title)} - ${escapeHtml(l.user_name)} (due ${l.due_date})</option>`).join('')}
                    </select>
                    <div class="help">Late returns automatically calculate fines at 3.00 EGP per day.</div>
                </div>
                <button type="submit" class="btn" style="margin-top:10px;">Return book</button>
            </form>
        </div>
    `;
}

async function handleReturn(e) {
    e.preventDefault();
    const loanId = document.getElementById('ret-loan').value;
    try {
        const res = await apiCall('return_book', { loan_id: loanId });
        toast(res.message);
    } catch (err) { toast(err.message, 'error'); }
}

// === ALL LOANS VIEW ===
function renderAllLoans(c) {
    const loans = state.data.loans || [];
    const isLibrarian = state.user.role === 'librarian';

    c.innerHTML = `
        <div class="card">
            <div class="card-header">
                <span class="card-title">All Library Loans</span>
                <select onchange="filterLoans(this.value)" style="width:auto;">
                    <option value="all">Show: All</option>
                    <option value="active">Show: Active</option>
                    <option value="overdue">Show: Overdue</option>
                    <option value="returned">Show: Returned</option>
                </select>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Loan</th><th>Member</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Status</th>${isLibrarian ? `<th>Action</th>` : ''}</tr></thead>
                    <tbody id="loans-tbody">
                        ${renderLoanRows(loans, isLibrarian)}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

function renderLoanRows(loans, isLibrarian) {
    return loans.map(l => `
        <tr>
            <td><code>#${l.id}</code></td>
            <td>${escapeHtml(l.user_name)}</td>
            <td style="font-weight:600;">${escapeHtml(l.book_title)}</td>
            <td>${l.loan_date}</td>
            <td>${l.due_date}</td>
            <td><span class="badge st-${l.status}">${l.status}</span></td>
            ${isLibrarian ? `<td>${l.status !== 'returned' ? `<button class="btn btn-sm" onclick="switchTab('Return')">Return</button>` : '-'}</td>` : ''}
        </tr>
    `).join('');
}

function filterLoans(status) {
    const all = state.data.loans || [];
    const filtered = status === 'all' ? all : all.filter(l => l.status === status);
    document.getElementById('loans-tbody').innerHTML = renderLoanRows(filtered, state.user.role === 'librarian');
}

// === RESERVATIONS VIEW ===
function renderReservations(c) {
    const u = state.user;
    const allRes = state.data.reservations || [];
    const list = u.role === 'member' ? allRes.filter(r => r.user_id === u.id) : allRes;
    const unavailableBooks = (state.data.books || []).filter(b => b.available_copies < 1);

    c.innerHTML = `
        ${u.role === 'member' ? `
            <div class="card" style="max-width:550px; margin-bottom:20px;">
                <div class="card-header"><span class="card-title">Reserve a Book</span></div>
                <form onsubmit="handleReserve(event)">
                    <div class="form-group">
                        <label>Book (Only out-of-stock items can be reserved)</label>
                        <select id="res-book" required>
                            <option value="">- choose book -</option>
                            ${unavailableBooks.map(b => `<option value="${b.id}">${escapeHtml(b.title)} - ${escapeHtml(b.author)}</option>`).join('')}
                        </select>
                    </div>
                    <button type="submit" class="btn" style="margin-top:10px;">Reserve book</button>
                </form>
            </div>
        ` : ''}

        <div class="card">
            <div class="card-header"><span class="card-title">${u.role === 'member' ? 'My Reservations' : 'All Reservations'}</span></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Book</th>${u.role === 'librarian' ? `<th>Member</th>` : ''}<th>Reserved On</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        ${list.map(r => `
                            <tr>
                                <td style="font-weight:600;">${escapeHtml(r.book_title)}</td>
                                ${u.role === 'librarian' ? `<td>${escapeHtml(r.user_name)}</td>` : ''}
                                <td>${r.reserved_on}</td>
                                <td><span class="badge st-${r.status}">${r.status}</span></td>
                                <td>
                                    ${r.status !== 'cancelled' ? `
                                        ${u.role === 'librarian' && r.status === 'waiting' ? `<button class="btn btn-sm" onclick="readyRes(${r.id})">Mark ready</button>` : ''}
                                        <button class="btn btn-danger btn-sm" onclick="cancelRes(${r.id})">Cancel</button>
                                    ` : '<span style="color:var(--text-dim);">-</span>'}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

async function handleReserve(e) {
    e.preventDefault();
    const bookId = document.getElementById('res-book').value;
    try { const res = await apiCall('reserve_book', { book_id: bookId }); toast(res.message); } catch (err) { toast(err.message, 'error'); }
}
async function cancelRes(id) {
    try { const res = await apiCall('cancel_reservation', { id }); toast(res.message); } catch (err) { toast(err.message, 'error'); }
}
async function readyRes(id) {
    try { const res = await apiCall('ready_reservation', { id }); toast(res.message); } catch (err) { toast(err.message, 'error'); }
}

// === SEARCH VIEW ===
function renderSearch(c) {
    const books = state.data.books || [];
    const isLibrarian = state.user.role === 'librarian';

    c.innerHTML = `
        <div class="card">
            <div class="card-header"><span class="card-title">Search Catalog</span></div>
            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:16px;">
                <input type="text" id="search-q" placeholder="Type title, author, or ISBN..." style="flex:1; min-width:200px;" oninput="applyCatalogSearch()">
                <select id="search-field" onchange="applyCatalogSearch()">
                    <option value="all">Everything</option>
                    <option value="title">Title</option>
                    <option value="author">Author</option>
                    <option value="isbn">ISBN</option>
                </select>
                <label style="display:inline-flex; align-items:center; gap:6px; font-size:12px; cursor:pointer;">
                    <input type="checkbox" id="search-avail" onchange="applyCatalogSearch()"> Available only
                </label>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Availability</th><th>Action</th></tr></thead>
                    <tbody id="catalog-tbody">
                        ${renderCatalogRows(books, isLibrarian)}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

function renderCatalogRows(books, isLibrarian) {
    return books.map(b => {
        const inStock = b.available_copies > 0;
        let action = '';
        if (state.user.role === 'member' && !inStock) {
            action = `<button class="btn btn-sm" onclick="switchTab('Reserve')">Reserve</button>`;
        } else if (isLibrarian && inStock) {
            action = `<button class="btn btn-sm" onclick="switchTab('Checkout')">Check out</button>`;
        } else if (isLibrarian) {
            action = `<button class="btn btn-sec btn-sm" onclick="switchTab('Reservations')">Reservations</button>`;
        } else {
            action = `<span class="help">Ask at desk</span>`;
        }
        return `
            <tr>
                <td style="font-weight:600;">${escapeHtml(b.title)}</td>
                <td>${escapeHtml(b.author)}</td>
                <td><code>${escapeHtml(b.isbn)}</code></td>
                <td><span class="badge ${inStock ? 'st-active' : 'st-out'}">${inStock ? `${b.available_copies} of ${b.total_copies} available` : 'Out of stock'}</span></td>
                <td>${action}</td>
            </tr>
        `;
    }).join('');
}

function applyCatalogSearch() {
    const q = (document.getElementById('search-q').value || '').toLowerCase();
    const field = document.getElementById('search-field').value;
    const onlyAvail = document.getElementById('search-avail').checked;

    const filtered = (state.data.books || []).filter(b => {
        if (onlyAvail && b.available_copies < 1) return false;
        if (!q) return true;
        if (field === 'title') return b.title.toLowerCase().includes(q);
        if (field === 'author') return b.author.toLowerCase().includes(q);
        if (field === 'isbn') return b.isbn.includes(q);
        return (b.title + ' ' + b.author + ' ' + b.isbn).toLowerCase().includes(q);
    });

    document.getElementById('catalog-tbody').innerHTML = renderCatalogRows(filtered, state.user.role === 'librarian');
}

// === INTER-LIBRARY VIEW ===
function renderInterlibrary(c) {
    const list = state.data.interlibrary || [];
    const members = (state.data.users || []).filter(u => u.role === 'member');

    c.innerHTML = `
        <div class="card">
            <div class="card-header"><span class="card-title">Inter-Library Requests</span></div>
            <div class="table-wrap" style="margin-bottom:20px;">
                <table>
                    <thead><tr><th>ID</th><th>Member</th><th>Book Title</th><th>Partner Library</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        ${list.map(r => `
                            <tr>
                                <td><code>#${r.id}</code></td>
                                <td>${escapeHtml(r.user_name)}</td>
                                <td style="font-weight:600;">${escapeHtml(r.title)}</td>
                                <td>${escapeHtml(r.partner_library)}</td>
                                <td>${r.requested_on}</td>
                                <td><span class="badge st-${r.status}">${r.status}</span></td>
                                <td>
                                    ${r.status === 'pending' ? `
                                        <button class="btn btn-sm" onclick="illAction(${r.id}, 'approved')">Approve</button>
                                        <button class="btn btn-danger btn-sm" onclick="illAction(${r.id}, 'rejected')">Reject</button>
                                    ` : r.status === 'approved' ? `
                                        <button class="btn btn-sm" onclick="illAction(${r.id}, 'received')">Mark received</button>
                                    ` : '<span style="color:var(--text-dim);">-</span>'}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>

            <div class="card-title" style="margin-bottom:12px;">New Inter-Library Request</div>
            <form onsubmit="handleNewIll(event)" style="max-width:550px;">
                <div class="form-group">
                    <label>Member</label>
                    <select id="ill-member" required>
                        <option value="">- choose member -</option>
                        ${members.map(m => `<option value="${m.id}">${escapeHtml(m.name)}</option>`).join('')}
                    </select>
                </div>
                <div class="form-group"><label>Book Title</label><input type="text" id="ill-title" required></div>
                <div class="form-group"><label>Partner Library</label><input type="text" id="ill-partner" required placeholder="e.g. Cairo University Library"></div>
                <button type="submit" class="btn" style="margin-top:4px;">Send request</button>
            </form>
        </div>
    `;
}

async function handleNewIll(e) {
    e.preventDefault();
    const title = document.getElementById('ill-title').value.trim();
    const partner = document.getElementById('ill-partner').value.trim();
    try {
        const res = await apiCall('save_ill', { title, partner_library: partner });
        toast(res.message);
        e.target.reset();
    } catch (err) { toast(err.message, 'error'); }
}

async function illAction(id, type) {
    try { const res = await apiCall('ill_action', { id, type }); toast(res.message); } catch (err) { toast(err.message, 'error'); }
}

// === MY LOANS & RENEW ===
function renderMyLoans(c) {
    const loans = (state.data.loans || []).filter(l => l.user_id === state.user.id);
    c.innerHTML = `
        <div class="card">
            <div class="card-header"><span class="card-title">My Loans History</span></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        ${loans.length === 0 ? '<tr><td colspan="6" style="text-align:center; color:var(--text-muted);">No borrowed books yet.</td></tr>' : loans.map(l => `
                            <tr>
                                <td style="font-weight:600;">${escapeHtml(l.book_title)}</td>
                                <td>${l.loan_date}</td>
                                <td>${l.due_date}</td>
                                <td>${l.return_date || '-'}</td>
                                <td><span class="badge st-${l.status}">${l.status}</span></td>
                                <td>
                                    ${l.status === 'active' ? `<button class="btn btn-sm" onclick="renewLoan(${l.id})">Renew</button>` : l.status === 'overdue' ? `<span class="help" style="color:var(--danger);">Return it first</span>` : '-'}
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        </div>
    `;
}

function renderRenew(c) {
    const loans = (state.data.loans || []).filter(l => l.user_id === state.user.id && l.status !== 'returned');
    c.innerHTML = `
        <div class="card">
            <div class="card-header"><span class="card-title">Renew Books</span></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Book</th><th>Due Date</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        ${loans.length === 0 ? '<tr><td colspan="4" style="text-align:center; color:var(--text-muted);">No books to renew.</td></tr>' : loans.map(l => `
                            <tr>
                                <td style="font-weight:600;">${escapeHtml(l.book_title)}</td>
                                <td>${l.due_date}</td>
                                <td><span class="badge st-${l.status}">${l.status}</span></td>
                                <td><button class="btn btn-sm" onclick="renewLoan(${l.id})">Renew +14 days</button></td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
            <div class="help" style="margin-top:10px;">Books can be renewed if not currently overdue.</div>
        </div>
    `;
}

async function renewLoan(id) {
    try { const res = await apiCall('renew_loan', { loan_id: id }); toast(res.message); } catch (err) { toast(err.message, 'error'); }
}

// === MY ACCOUNT VIEW ===
function renderMyAccount(c) {
    const u = state.user;
    const loans = (state.data.loans || []).filter(l => l.user_id === u.id);
    const fines = (state.data.fines || []).filter(f => f.user_id === u.id && f.status === 'unpaid');
    const owed = fines.reduce((s, f) => s + parseFloat(f.amount), 0);

    c.innerHTML = `
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:20px;">
            <div class="card">
                <div class="card-header"><span class="card-title">My Profile Details</span></div>
                <form onsubmit="handleAccountUpdate(event)">
                    <div class="form-group"><label>Full Name</label><input type="text" id="acc-name" value="${escapeHtml(u.name)}" required></div>
                    <div class="form-group"><label>Email Address</label><input type="email" value="${escapeHtml(u.email)}" disabled style="opacity:0.6;"></div>
                    <div class="form-group"><label>New Password (Optional)</label><input type="password" id="acc-pw" placeholder="••••••••"></div>
                    <button type="submit" class="btn" style="margin-top:8px;">Save changes</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><span class="card-title">Account Summary</span></div>
                <p style="font-size:14px; margin-bottom:10px;">Total books borrowed: <strong style="color:var(--primary);">${loans.length}</strong></p>
                <p style="font-size:14px; margin-bottom:20px;">Fines owed: <strong style="color:var(--danger);">${owed.toFixed(2)} EGP</strong></p>
                <div style="display:flex; gap:10px;">
                    <button class="btn btn-sec" onclick="switchTab('My loans')">My loans</button>
                    <button class="btn btn-sec" onclick="switchTab('Pay fines')">Pay fines</button>
                </div>
            </div>
        </div>
    `;
}

async function handleAccountUpdate(e) {
    e.preventDefault();
    const name = document.getElementById('acc-name').value.trim();
    try {
        const res = await apiCall('update_account', { name });
        state.user.name = name;
        renderLayout();
        toast(res.message);
    } catch (err) { toast(err.message, 'error'); }
}

// === UTILS ===
function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// Start application
window.addEventListener('DOMContentLoaded', initApp);
