(() => {
    'use strict';

    const storageKey = 'crownpeak.frontend-demo.v1';
    const roleKey = 'crownpeak.frontend-demo.role';
    const themeKey = 'crownpeak.frontend-demo.home-theme';
    const page = document.body.dataset.demoPage || 'dashboard';
    const roleLabels = { super_admin: 'Super administrator', admin: 'Administrator', student: 'Student', developer: 'Developer', referrer: 'Referrer' };
    const people = [
        { id: 1, name: 'Jordan Admin', email: 'admin@crownpeak.demo', phone: '+233 24 111 2233', role: 'super_admin', status: 'active' },
        { id: 6, name: 'Mariam Admin', email: 'mariam@crownpeak.demo', phone: '+233 26 111 2244', role: 'admin', status: 'active' },
        { id: 2, name: 'Ama Boateng', email: 'amara@example.demo', phone: '+233 55 222 3344', role: 'student', status: 'active' },
        { id: 3, name: 'Daniel Mensah', email: 'daniel@example.demo', phone: '+233 20 333 4455', role: 'developer', status: 'active' },
        { id: 4, name: 'Grace Asante', email: 'grace@example.demo', phone: '+233 27 444 5566', role: 'referrer', referralCode: 'GRACE24', status: 'active' },
        { id: 5, name: 'Akosua Owusu', email: 'chika@example.demo', phone: '+233 59 555 6677', role: 'student', status: 'active' },
    ];
    const initialData = {
        projects: [
            { id: 1042, title: 'Student Results Portal', student: 'Ama Boateng', referrer: 'Grace Asante', package: 'Web Application', category: 'Software', status: 'in_progress', progress: 68, total: 185000, paid: 92500, developer: 'Daniel Mensah', deadline: '2026-12-28', description: 'A responsive portal for managing student results, profiles and academic records.', milestones: [{ title: 'Requirements & planning', done: true }, { title: 'Interface and system design', done: true }, { title: 'Core development', done: false }, { title: 'Testing and handover', done: false }], assignment: { status: 'accepted', role: 'lead', developer: 'Daniel Mensah' }, assignments: [{ role: 'lead', developer: 'Daniel Mensah', status: 'accepted', date: '2026-12-06' }], timeline: [], notes: [], files: [], correctionsUsed: 0 },
            { id: 1037, title: 'Community Health Research', student: 'Akosua Owusu', referrer: 'Grace Asante', package: 'Research Support', category: 'Research', status: 'in_review', progress: 82, total: 95000, paid: 95000, developer: 'Daniel Mensah', deadline: '2026-12-19', description: 'Research support and a clear presentation of findings for community health outreach.', milestones: [{ title: 'Topic approval', done: true }, { title: 'Literature review', done: true }, { title: 'Draft review', done: false }, { title: 'Final corrections', done: false }], assignment: { status: 'accepted', role: 'lead', developer: 'Daniel Mensah' }, assignments: [{ role: 'lead', developer: 'Daniel Mensah', status: 'accepted', date: '2026-12-04' }], timeline: [], notes: [], files: [], correctionsUsed: 0 },
            { id: 1028, title: 'Retail Sales Dashboard', student: 'Ama Boateng', package: 'Data Dashboard', category: 'Data & analytics', status: 'delivered', progress: 100, total: 125000, paid: 125000, developer: 'Daniel Mensah', deadline: '2026-11-25', description: 'Interactive sales summaries for product and monthly revenue trends.', milestones: [{ title: 'Requirements', done: true }, { title: 'Dashboard build', done: true }, { title: 'Quality review', done: true }, { title: 'Delivery', done: true }], assignment: { status: 'accepted', role: 'lead', developer: 'Daniel Mensah' }, assignments: [{ role: 'lead', developer: 'Daniel Mensah', status: 'accepted', date: '2026-11-01' }], timeline: [], notes: [], files: [], correctionsUsed: 0 },
        ],
        users: people,
        packages: [
            { id: 1, name: 'Web Application', category: 'Software', description: 'A tailored, responsive web application with core features and handover support.', price: 185000, days: 30, plan: 'deposit', depositPercent: 50, correctionRounds: 2, milestones: ['Requirements & planning', 'Interface and system design', 'Core development', 'Testing and handover'], status: 'active' },
            { id: 2, name: 'Research Support', category: 'Research', description: 'Structured guidance, review and presentation of your project research.', price: 95000, days: 21, plan: 'full', depositPercent: 100, correctionRounds: 2, milestones: ['Topic approval', 'Literature review', 'Draft review', 'Final corrections'], status: 'active' },
            { id: 3, name: 'Data Dashboard', category: 'Data & analytics', description: 'A clear dashboard that turns your project data into useful insights.', price: 125000, days: 25, plan: 'deposit', depositPercent: 50, correctionRounds: 2, milestones: ['Requirements', 'Dashboard build', 'Quality review', 'Delivery'], status: 'active' },
            { id: 4, name: 'Mobile App Prototype', category: 'Software', description: 'A polished, clickable prototype for your mobile product concept.', price: 145000, days: 24, plan: 'deposit', depositPercent: 50, correctionRounds: 2, milestones: ['Requirements', 'Wireframes', 'Prototype', 'Handover'], status: 'hidden' },
        ],
        addons: [
            { id: 1, name: 'Priority delivery', description: 'Move eligible work to the priority queue.', price: 18000, status: 'active' },
            { id: 2, name: 'Presentation coaching', description: 'Prepare for a confident project presentation.', price: 12000, status: 'active' },
        ],
        discounts: [
            { id: 1, code: 'WELCOME10', type: 'percentage', value: 10, limit: 30, used: 8, status: 'active' },
            { id: 2, code: 'CAMPUS5', type: 'fixed', value: 5000, limit: 20, used: 20, status: 'inactive' },
        ],
        payments: [
            { id: 'CPH-2026-00918', project: 'Student Results Portal', student: 'Ama Boateng', amount: 92500, method: 'Paystack', status: 'successful', date: '2026-12-09' },
            { id: 'CPH-2026-00886', project: 'Community Health Research', student: 'Akosua Owusu', amount: 95000, method: 'Bank transfer', status: 'successful', date: '2026-12-06' },
            { id: 'CPH-2026-00822', project: 'Retail Sales Dashboard', student: 'Ama Boateng', amount: 125000, method: 'Paystack', status: 'successful', date: '2026-11-24' },
        ],
        refunds: [{ id: 'REF-DEMO-104', payment: 'CPH-2026-00886', project: 'Community Health Research', student: 'Akosua Owusu', amount: 12000, status: 'pending', reason: 'Duplicate transfer review' }],
        commissions: [{ id: 1, referrer: 'Grace Asante', student: 'Akosua Owusu', project: 'Community Health Research', amount: 9500, status: 'pending' }, { id: 2, referrer: 'Grace Asante', student: 'Ama Boateng', project: 'Student Results Portal', amount: 9250, status: 'approved' }],
        commissionRules: [],
        payoutDetails: { bankName: 'Demo Bank', accountNumber: '0123456789', accountName: 'Grace Asante' },
        payoutProfiles: { 'Grace Asante': { bankName: 'Demo Bank', accountNumber: '0123456789', accountName: 'Grace Asante' } },
        notifications: [
            { title: 'Milestone in progress', body: 'Core development is underway for Student Results Portal.', date: 'Today · 10:20 AM', read: false },
            { title: 'Payment received', body: 'Your payment of GH₵92,500 has been verified.', date: '9 Dec · 2:14 PM', read: false },
            { title: 'Project draft ready', body: 'Community Health Research is ready for your review.', date: '6 Dec · 11:05 AM', read: true },
        ],
        templates: [{ key: 'payment_success', channel: 'SMS', body: 'Your payment has been received.' }, { key: 'project_update', channel: 'Email', body: 'There is a new update on your project.' }],
        broadcasts: [],
        accountSetupTokens: [],
        categories: [{ id: 1, name: 'Software', status: 'active' }, { id: 2, name: 'Research', status: 'active' }, { id: 3, name: 'Data & analytics', status: 'active' }],
        settings: { responseHours: 24, commissionHoldDays: 7, admin2fa: true, smsEnabled: false },
        reportRange: { from: '', to: '' },
        preferences: { sms: true, email: true },
        activity: [
            { title: 'Milestone moved to in progress', detail: 'Student Results Portal · 2 hours ago', icon: 'fa-code-branch' },
            { title: 'Payment verified', detail: 'Community Health Research · 1 day ago', icon: 'fa-credit-card' },
            { title: 'Developer assigned', detail: 'Student Results Portal · 3 days ago', icon: 'fa-user-check' },
        ],
    };

    const clone = (value) => JSON.parse(JSON.stringify(value));
    const loadData = () => {
        try {
            const parsed = JSON.parse(localStorage.getItem(storageKey) || 'null');
            if (!parsed || !Array.isArray(parsed.projects)) return clone(initialData);
            const base = clone(initialData);
            const merged = { ...base, ...parsed, settings: { ...base.settings, ...parsed.settings }, preferences: { ...base.preferences, ...parsed.preferences } };
            Object.keys(base).forEach((key) => {
                if (Array.isArray(base[key]) && !Array.isArray(merged[key])) merged[key] = base[key];
            });
            if (!merged.users.some((person) => person.role === 'admin')) {
                merged.users.push(...base.users.filter((person) => person.role === 'admin'));
            }
            merged.users = merged.users.map((person) => ({
                ...person,
                referralCode: person.referralCode || (person.role === 'referrer' ? (person.name === 'Grace Asante' ? 'GRACE24' : `CP${String(person.id).slice(-6)}`) : ''),
            }));
            merged.projects = merged.projects.map((project) => {
                const assignment = project.assignment || (project.developer && project.developer !== 'Not assigned' ? { status: 'accepted', role: 'lead', developer: project.developer } : null);
                const assignments = Array.isArray(project.assignments) ? project.assignments : [];
                const packageItem = merged.packages.find((item) => item.name === project.package);
                const deadlineTime = new Date(`${project.deadline || ''}T12:00:00`).getTime();
                const fallbackCreatedAt = Number.isFinite(deadlineTime) ? new Date(deadlineTime - Number(packageItem?.days || 30) * 86400000).toISOString().slice(0, 10) : '';
                if (!assignments.length && assignment) assignments.push(assignment);
                return {
                    ...project,
                    createdAt: project.createdAt || fallbackCreatedAt,
                    assignment,
                    assignments,
                    paymentPlan: project.paymentPlan || 'deposit',
                    depositPercent: Number(project.depositPercent || 50),
                    correctionRounds: Number(project.correctionRounds ?? 2),
                    referrer: project.referrer || ([1042, 1037].includes(project.id) ? 'Grace Asante' : ''),
                    milestones: Array.isArray(project.milestones) ? project.milestones : [],
                    timeline: Array.isArray(project.timeline) ? project.timeline : [],
                    notes: Array.isArray(project.notes) ? project.notes : [],
                    files: Array.isArray(project.files) ? project.files : [],
                    correctionsUsed: Number(project.correctionsUsed || 0),
                };
            });
            if (!Array.isArray(merged.commissionRules)) merged.commissionRules = [];
            merged.payoutDetails = { ...base.payoutDetails, ...merged.payoutDetails };
            merged.payoutProfiles = { ...base.payoutProfiles, ...(parsed.payoutProfiles || {}) };
            if (!parsed.payoutProfiles && parsed.payoutDetails) merged.payoutProfiles['Grace Asante'] = { ...base.payoutDetails, ...parsed.payoutDetails };
            return merged;
        } catch {
            return clone(initialData);
        }
    };
    let data = loadData();
    if (!Array.isArray(data.users)) data.users = clone(people);
    let role = localStorage.getItem(roleKey) || 'super_admin';
    if (!roleLabels[role]) role = 'super_admin';
    const isAdmin = () => role === 'super_admin' || role === 'admin';
    const isSuperAdmin = () => role === 'super_admin';
    const userKey = 'crownpeak.frontend-demo.user';
    let activeUserId = Number(localStorage.getItem(userKey)) || null;
    const content = document.querySelector('[data-demo-content]');
    const money = (amount) => new Intl.NumberFormat('en-GH', { style: 'currency', currency: 'GHS', maximumFractionDigits: 0 }).format(Number(amount || 0));
    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
    const save = () => localStorage.setItem(storageKey, JSON.stringify(data));
    const currentPerson = () => data.users.find((person) => person.id === activeUserId && person.role === role) || data.users.find((person) => person.role === role) || data.users[0];
    const notify = (message, isError = false) => {
        const toast = document.querySelector('[data-demo-toast]');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.toggle('is-error', isError);
        toast.classList.add('is-visible');
        window.clearTimeout(notify.timeout);
        notify.timeout = window.setTimeout(() => toast.classList.remove('is-visible'), 2800);
    };
    const showFormDialog = (title, fields, submitLabel = 'Save', message = '') => new Promise((resolve) => {
        const dialog = document.createElement('dialog');
        dialog.className = 'demo-dialog';
        const inputs = fields.map((field) => {
            const control = field.type === 'select'
                ? `<select class="form-select" name="${esc(field.name)}" ${field.required ? 'required' : ''}>${field.options.map((option) => `<option value="${esc(option.value)}" ${option.value === field.value ? 'selected' : ''}>${esc(option.label)}</option>`).join('')}</select>`
                : field.type === 'textarea'
                    ? `<textarea class="form-control" name="${esc(field.name)}" rows="${field.rows || 3}" ${field.required ? 'required' : ''} placeholder="${esc(field.placeholder || '')}">${esc(field.value || '')}</textarea>`
                    : `<input class="form-control" type="${esc(field.type || 'text')}" name="${esc(field.name)}" value="${esc(field.value || '')}" placeholder="${esc(field.placeholder || '')}" ${field.required ? 'required' : ''} ${field.min !== undefined ? `min="${esc(String(field.min))}"` : ''} ${field.max !== undefined ? `max="${esc(String(field.max))}"` : ''}>`;
            return `<label class="form-label">${esc(field.label)}${control}</label>`;
        }).join('');
        dialog.innerHTML = `<form method="dialog" class="demo-dialog-card"><div class="demo-dialog-heading"><span class="demo-dialog-icon"><i class="fa-solid fa-pen-to-square"></i></span><div><h2>${esc(title)}</h2>${message ? `<p>${esc(message)}</p>` : ''}</div><button type="button" class="demo-dialog-close" aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div><div class="demo-dialog-fields">${inputs}</div><div class="demo-dialog-actions"><button type="button" class="btn btn-outline-secondary" data-dialog-cancel>Cancel</button><button type="submit" class="btn btn-primary">${esc(submitLabel)}</button></div></form>`;
        let settled = false;
        const finish = (result) => {
            if (settled) return;
            settled = true;
            if (dialog.open) dialog.close();
            dialog.remove();
            resolve(result);
        };
        dialog.querySelector('form').addEventListener('submit', (event) => {
            event.preventDefault();
            const formData = new FormData(event.currentTarget);
            finish(Object.fromEntries(formData.entries()));
        });
        dialog.querySelector('[data-dialog-cancel]').addEventListener('click', () => finish(null));
        dialog.querySelector('.demo-dialog-close').addEventListener('click', () => finish(null));
        dialog.addEventListener('cancel', (event) => { event.preventDefault(); finish(null); });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) finish(null);
        });
        document.body.append(dialog);
        dialog.showModal();
        dialog.querySelector('input,select,textarea')?.focus();
    });
    const status = (value) => `<span class="status-badge status-${esc(({ pending_payment: 'warning', in_progress: 'info', in_review: 'warning', delivered: 'success', completed: 'success', paid: 'success', successful: 'success', refunded: 'success', partially_refunded: 'warning', pending: 'warning', approved: 'info', active: 'success', hidden: 'secondary', inactive: 'secondary', failed: 'danger', cancelled: 'danger', declined: 'danger', reversed: 'danger', accepted: 'success', assigned: 'info', ended: 'secondary' })[value] || 'secondary')}">${esc(value.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()))}</span>`;
    const link = (target, label, icon = '') => `<a class="btn btn-outline-primary btn-sm" href="index.php?page=${target}">${icon ? `<i class="fa-solid ${icon} me-1"></i>` : ''}${label}</a>`;
    const actionButton = (action, label, id = '', style = 'outline-primary') => `<button type="button" class="btn btn-${style} btn-sm" data-demo-action="${action}" data-id="${esc(id)}">${label}</button>`;
    const navConfig = {
        super_admin: [['dashboard', 'Overview', 'fa-chart-pie'], ['projects', 'Projects', 'fa-folder-open'], ['packages', 'Packages & pricing', 'fa-boxes-stacked'], ['users', 'People & access', 'fa-users'], ['payments', 'Payments', 'fa-credit-card'], ['referrals', 'Referrals', 'fa-share-nodes'], ['reports', 'Reports & activity', 'fa-chart-line'], ['settings', 'Settings', 'fa-sliders'], ['preferences', 'Message preferences', 'fa-bell']],
        admin: [['dashboard', 'Overview', 'fa-chart-pie'], ['projects', 'Projects', 'fa-folder-open'], ['packages', 'Packages & pricing', 'fa-boxes-stacked'], ['users', 'People & access', 'fa-users'], ['payments', 'Payments', 'fa-credit-card'], ['referrals', 'Referrals', 'fa-share-nodes'], ['reports', 'Reports & activity', 'fa-chart-line'], ['preferences', 'Message preferences', 'fa-bell']],
        student: [['dashboard', 'Overview', 'fa-chart-pie'], ['projects', 'My projects', 'fa-folder-open'], ['new_project', 'New project', 'fa-circle-plus'], ['payments', 'Payments', 'fa-credit-card'], ['referrals', 'Referrals', 'fa-share-nodes'], ['preferences', 'Message preferences', 'fa-bell']],
        developer: [['dashboard', 'Overview', 'fa-chart-pie'], ['projects', 'Assigned projects', 'fa-folder-open'], ['payments', 'Payments', 'fa-credit-card']],
        referrer: [['dashboard', 'Overview', 'fa-chart-pie'], ['referrals', 'Referrals', 'fa-share-nodes'], ['payments', 'Payments', 'fa-credit-card']],
    };
    const requiredPayment = (project) => project.paymentPlan === 'full' ? project.total : Math.round(project.total * (Number(project.depositPercent || 50) / 100));
    const isAssignedDeveloper = (project, name = currentPerson().name) => (project.assignments || []).some((assignment) => assignment.developer === name && assignment.status === 'accepted');
    const hasActiveLead = (project) => (project.assignments || []).some((assignment) => assignment.role === 'lead' && ['pending', 'accepted'].includes(assignment.status));
    const projectRows = () => data.projects.filter((project) => isAdmin()
        || (role === 'student' && (page === 'referrals' ? project.referrer === currentPerson().name : project.student === currentPerson().name))
        || (role === 'developer' && ((project.assignments || []).some((assignment) => assignment.developer === currentPerson().name && ['pending', 'accepted'].includes(assignment.status)) || project.developer === currentPerson().name))
        || (role === 'referrer' && project.referrer === currentPerson().name));
    const renderNav = () => {
        const links = [...navConfig[role], ['notifications', 'Notifications', 'fa-bell'], ['profile', 'My profile', 'fa-user']];
        const unreadCount = data.notifications.filter((item) => !item.read).length;
        document.querySelector('[data-demo-nav]').innerHTML = links.map(([target, label, icon]) => `<a class="nav-link ${page === target || (page === 'project' && target === 'projects') ? 'active' : ''}" href="index.php?page=${target}"><i class="fa-solid ${icon}"></i><span>${label}</span>${target === 'notifications' && unreadCount ? `<span class="nav-count">${unreadCount}</span>` : ''}</a>`).join('');
        document.querySelector('[data-help-link]').href = `index.php?page=${role === 'referrer' ? 'referrals' : 'projects'}`;
        document.querySelector('[data-demo-role]').value = role;
        const person = currentPerson();
        document.querySelector('[data-demo-name]').textContent = person.name;
        document.querySelector('[data-demo-avatar]').textContent = person.name[0];
        document.querySelector('[data-demo-role-name]').textContent = roleLabels[role];
        document.querySelector('[data-demo-unread]').textContent = unreadCount || '';
    };

    const heading = (eyebrow, title, description, action = '') => `<div class="page-intro"><div><p class="eyebrow text-gold">${eyebrow}</p><h1>${title}</h1><p class="text-muted">${description}</p></div>${action}</div>`;
    const metric = (label, value, note, icon) => `<article class="demo-metric"><div class="demo-metric-top"><span>${label}</span><span class="demo-metric-icon"><i class="fa-solid ${icon}"></i></span></div><strong>${value}</strong><small>${note}</small></article>`;
    const projectTable = (projects) => projects.length ? `<div class="table-responsive"><table class="table app-table"><thead><tr><th>Project</th><th>${role === 'student' ? 'Team' : 'Student'}</th><th>Due</th><th>Progress</th><th>Status</th><th></th></tr></thead><tbody>${projects.map((project) => `<tr><td class="demo-project-title">${esc(project.title)}<small>#${project.id} · ${esc(project.package)}</small></td><td>${role === 'student' ? esc(project.developer) : esc(project.student)}</td><td>${new Date(`${project.deadline}T12:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })}</td><td><div class="d-flex align-items-center gap-2"><div class="demo-progress"><span style="width:${project.progress}%"></span></div><small>${project.progress}%</small></div></td><td>${status(project.status)}</td><td><a href="index.php?page=project&id=${project.id}" class="icon-link" aria-label="Open project"><i class="fa-solid fa-arrow-up-right-from-square"></i></a></td></tr>`).join('')}</tbody></table></div>` : '<div class="demo-empty">Nothing to show in this view yet.</div>';
    const activityList = () => `<div>${data.activity.slice(0, 4).map((item) => `<div class="demo-activity"><i class="fa-solid ${esc(item.icon)}"></i><div><strong>${esc(item.title)}</strong><small>${esc(item.detail)}</small></div></div>`).join('')}</div>`;
    const dash = () => {
        const projects = projectRows();
        const open = projects.filter((item) => !['delivered', 'cancelled'].includes(item.status));
        if (role === 'student') return `${heading('YOUR WORKSPACE', `Welcome back, ${esc(currentPerson().name.split(' ')[0])}`, 'Your projects, progress and next steps — all in one place.', link('new_project', 'Start a project', 'fa-plus'))}<div class="demo-card-grid">${metric('Active projects', open.length, 'Across your workspace', 'fa-folder-open')}${metric('Outstanding balance', money(projects.reduce((sum, item) => sum + item.total - item.paid, 0)), 'Keep payments on track', 'fa-wallet')}${metric('Next milestone', 'Core build', 'Student Results Portal', 'fa-flag-checkered')}${metric('Overall progress', `${Math.round(projects.reduce((sum, item) => sum + item.progress, 0) / Math.max(1, projects.length))}%`, 'Across your projects', 'fa-chart-line')}</div><div class="demo-grid-two"><section class="panel-card"><div class="demo-heading-row"><div><h2>Your projects</h2><p>Here is the latest from your project team.</p></div>${link('projects', 'All projects')}</div>${projectTable(projects.slice(0, 3))}</section><section class="panel-card"><div class="demo-heading-row"><div><h2>Recent updates</h2><p>Everything important, at a glance.</p></div></div>${activityList()}</section></div>`;
        if (role === 'developer') return `${heading('DEVELOPER WORKSPACE', 'Your delivery queue', 'Stay focused on the next milestone and keep project owners informed.') }<div class="demo-card-grid">${metric('Assigned projects', projects.length, 'Projects in your queue', 'fa-folder-open')}${metric('Awaiting review', projects.filter((item) => item.status === 'in_review').length, 'Ready for client feedback', 'fa-eye')}${metric('Due this week', 1, 'Keep your timeline updated', 'fa-calendar-days')}${metric('Completed this month', 3, 'Great work, Daniel', 'fa-circle-check')}</div><section class="panel-card"><div class="demo-heading-row"><div><h2>My assignments</h2><p>Keep your project status up to date.</p></div></div>${projectTable(projects)}</section>`;
        if (role === 'referrer') return `${heading('PARTNER WORKSPACE', 'Your referrals are moving forward', 'A transparent view of the students and commissions connected to your referral code.') }<div class="demo-card-grid">${metric('Referred students', 2, 'Across active projects', 'fa-user-group')}${metric('Commission earned', money(0), 'Paid to date', 'fa-coins')}${metric('Pending commission', money(data.commissions.reduce((sum, item) => sum + item.amount, 0)), 'Subject to hold period', 'fa-hourglass-half')}${metric('Referral code', 'GRACE24', 'Share with your network', 'fa-link')}</div><div class="demo-grid-two"><section class="panel-card"><div class="demo-heading-row"><div><h2>Recent referrals</h2><p>High-level status only; student files stay private.</p></div></div>${projectTable(projects.slice(0, 3))}</section><section class="panel-card"><div class="demo-heading-row"><div><h2>Your referral link</h2></div></div><div class="demo-hint">Share your code and follow each project as it progresses.</div><input class="form-control mt-3" readonly value="https://crownpeak.example/register?ref=GRACE24"><button class="btn btn-outline-primary btn-sm mt-2" data-demo-action="copy" data-value="https://crownpeak.example/register?ref=GRACE24"><i class="fa-regular fa-copy me-1"></i>Copy link</button></section></div>`;
        return `${heading('WORKSPACE OVERVIEW', 'Good afternoon, Jordan', 'Here is a clear view of what is happening across your workspace.', link('projects', 'Review projects', 'fa-arrow-right'))}<div class="demo-card-grid">${metric('Active projects', open.length, 'Across all workspaces', 'fa-folder-open')}${metric('Awaiting assignment', projects.filter((item) => item.status === 'paid').length, 'Ready for your team', 'fa-user-clock')}${metric('Revenue this month', money(312500), 'Verified payments', 'fa-chart-line')}${metric('Pending refunds', data.refunds.filter((item) => item.status === 'pending').length, 'Needs reconciliation', 'fa-rotate-left')}</div><div class="demo-grid-two"><section class="panel-card"><div class="demo-heading-row"><div><h2>Projects in motion</h2><p>Quick access to recent requests and delivery.</p></div>${link('projects', 'View all')}</div>${projectTable(projects.slice(0, 4))}</section><section class="panel-card"><div class="demo-heading-row"><div><h2>Recent activity</h2><p>Latest changes across the workspace.</p></div></div>${activityList()}</section></div>`;
    };

    const renderProjectsLegacy = () => `${heading(role === 'student' ? 'YOUR WORK' : 'DELIVERY WORKSPACE', role === 'student' ? 'My projects' : role === 'developer' ? 'Assigned projects' : 'All projects', 'Track status, milestones, payment and team updates.', role === 'student' ? link('new_project', 'New project', 'fa-plus') : '')}<section class="panel-card"><div class="demo-heading-row"><div><h2>Project list</h2><p>${projectRows().length} projects shown for ${esc(roleLabels[role].toLowerCase())} view.</p></div><input class="form-control form-control-sm demo-table-search" data-demo-filter placeholder="Search projects" aria-label="Search projects"></div><div data-project-table>${projectTable(projectRows())}</div></section>`;
    const renderProjectLegacy = () => {
        const requestedProject = data.projects.find((item) => item.id === Number(new URLSearchParams(location.search).get('id')));
        const project = requestedProject || projectRows()[0];
        if (role === 'referrer' || !project || !projectRows().some((item) => item.id === project.id)) {
            return `${heading('PROJECT WORKSPACE', 'Project details unavailable', 'This role can only view the project information available in its workspace.')}<section class="panel-card empty-state"><div class="empty-icon"><i class="fa-solid fa-lock"></i></div><h3>Project access is restricted</h3><p>Return to your workspace to continue.</p>${link(role === 'referrer' ? 'referrals' : 'projects', 'Back to workspace')}</section>`;
        }
        return `${heading('PROJECT #'+project.id, esc(project.title), `${esc(project.package)} · ${esc(project.student)} · Due ${new Date(`${project.deadline}T12:00:00`).toLocaleDateString('en-GB')}`, link('projects', 'Back to projects'))}<div class="demo-card-grid">${metric('Project status', status(project.status), 'Updated in demo workspace', 'fa-bars-progress')}${metric('Progress', `${project.progress}%`, 'Milestones completed', 'fa-chart-simple')}${metric('Paid to date', money(project.paid), 'Verified demo payments', 'fa-credit-card')}${metric('Remaining balance', money(project.total - project.paid), 'Payment balance', 'fa-wallet')}</div><div class="demo-grid-two"><section class="panel-card"><div class="demo-heading-row"><div><h2>Project overview</h2><p>${esc(project.description)}</p></div></div><div class="profile-details"><div><dt>Student</dt><dd>${esc(project.student)}</dd></div><div><dt>Assigned developer</dt><dd>${esc(project.developer)}</dd></div><div><dt>Package</dt><dd>${esc(project.package)}</dd></div><div><dt>Project total</dt><dd>${money(project.total)}</dd></div></div><div class="demo-inline-actions mt-4">${actionButton('advance-project', 'Advance status', String(project.id), 'primary')} ${actionButton('add-update', 'Add progress update', String(project.id))} ${actionButton('demo-upload', 'Attach a file', String(project.id))}${isAdmin() ? ` ${actionButton('assign-project', 'Assign developer', String(project.id))}` : ''}${role === 'student' && project.total > project.paid ? ` ${actionButton('pay-demo', 'Record demo payment', String(project.id), 'primary')}` : ''}</div><p class="demo-muted mt-3">Actions update this browser demo only. Real files, payment processing and team notifications require a backend.</p></section><section class="panel-card"><div class="demo-heading-row"><div><h2>Milestones</h2><p>Clear checkpoints from start to handover.</p></div></div><div class="demo-timeline">${project.milestones.map((item, index) => `<div class="demo-timeline-row"><span class="demo-timeline-dot ${item.done ? 'done' : ''}">${item.done ? '<i class="fa-solid fa-check"></i>' : ''}</span><div><strong>${esc(item.title)}</strong><small>${item.done ? 'Completed' : 'Upcoming'}</small></div>${isAdmin() || role === 'developer' ? actionButton('toggle-milestone', item.done ? 'Undo' : 'Complete', `${project.id}:${index}`, 'outline-secondary') : ''}</div>`).join('')}</div><form class="d-flex gap-2 mt-2" data-demo-form="milestone" data-project-id="${project.id}"><input class="form-control form-control-sm" name="title" required placeholder="Add a milestone"><button class="btn btn-outline-primary btn-sm">Add</button></form></section></div><section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>Project updates & files</h2><p>Conversation and shared documents for this project.</p></div>${actionButton('add-update', 'Add update', String(project.id))}</div>${data.activity.slice(0, 3).map((item) => `<div class="demo-activity"><i class="fa-solid ${esc(item.icon)}"></i><div><strong>${esc(item.title)}</strong><small>${esc(item.detail)}</small></div></div>`).join('')}<div class="demo-hint mt-3"><i class="fa-solid fa-paperclip me-1"></i>Sample files: project-brief.pdf · design-review.png · progress-report.docx</div></section>`;
    };

    const projectVisibleUpdates = (project) => (project.timeline || []).filter((item) => item.visibility !== 'internal' || isAdmin() || (role === 'developer' && isAssignedDeveloper(project)));
    const renderProjects = () => {
        const projects = projectRows().slice().sort((a, b) => new Date(a.createdAt || a.deadline).getTime() - new Date(b.createdAt || b.deadline).getTime());
        const unassigned = projects.filter((item) => item.paid >= requiredPayment(item) && !hasActiveLead(item) && !['cancelled', 'delivered', 'completed'].includes(item.status));
        const projectItems = projects.map((item) => `<tr><td class="demo-project-title">${esc(item.title)}<small>#${item.id} · ${esc(item.package)}</small></td><td>${esc(item.student)}</td><td>${money(item.paid)} / ${money(item.total)}</td><td>${esc(item.developer || 'Not assigned')}</td><td>${status(item.status)}</td><td class="text-nowrap"><a href="index.php?page=project&id=${item.id}" class="btn btn-outline-primary btn-sm">Open</a>${isAdmin() && item.paid >= requiredPayment(item) && !['cancelled', 'delivered', 'completed'].includes(item.status) ? ` ${actionButton('assign-project', hasActiveLead(item) ? 'Manage team' : 'Assign team', String(item.id))}` : ''}${isAdmin() && item.paid < requiredPayment(item) && item.status === 'pending_payment' ? ` <span class="demo-muted">Awaiting ${esc(money(requiredPayment(item) - item.paid))}</span>` : ''}</td></tr>`).join('');
        const queue = isAdmin() ? `<section class="panel-card mb-4"><div class="demo-heading-row"><div><h2>Ready for assignment</h2><p>Paid requests are listed oldest first. Projects need a deposit before assignment.</p></div><span class="status-badge status-info">${unassigned.length} ready</span></div>${unassigned.length ? `<div class="table-responsive"><table class="table app-table"><thead><tr><th>Project</th><th>Student</th><th>Paid</th><th>Payment status</th><th></th></tr></thead><tbody>${unassigned.map((item) => `<tr><td>${esc(item.title)}<small class="demo-muted">#${item.id} · ${esc(item.package)}</small></td><td>${esc(item.student)}</td><td>${money(item.paid)} / ${money(item.total)}</td><td>${status(item.paid >= item.total ? 'paid' : 'pending')}</td><td><a class="btn btn-primary btn-sm" href="index.php?page=project&id=${item.id}">Assign developer</a></td></tr>`).join('')}</tbody></table></div>` : '<div class="demo-empty">No paid projects are waiting for an assignment.</div>'}</section>` : '';
        const developerQueue = role === 'developer' ? `<section class="panel-card mb-4"><div class="demo-heading-row"><div><h2>Assignment requests</h2><p>Accept or decline pending project assignments.</p></div></div>${projects.filter((item) => item.assignments?.some((assignment) => assignment.developer === currentPerson().name && assignment.status === 'pending')).length ? projectTable(projects.filter((item) => item.assignments?.some((assignment) => assignment.developer === currentPerson().name && assignment.status === 'pending'))) : '<div class="demo-empty">No new assignment requests.</div>'}</section>` : '';
        return `${heading(role === 'student' ? 'YOUR WORK' : 'DELIVERY WORKSPACE', role === 'student' ? 'My projects' : role === 'developer' ? 'Assigned projects' : 'All projects', isAdmin() ? 'Review new requests, check payment readiness and coordinate the project team.' : 'Track status, milestones, payment and team updates.', role === 'student' ? link('new_project', 'New project', 'fa-plus') : '')}${queue}${developerQueue}<section class="panel-card"><div class="demo-heading-row"><div><h2>${isAdmin() ? 'Project register' : role === 'developer' ? 'My assignments' : 'Project list'}</h2><p>${projects.length} projects shown for ${esc(roleLabels[role].toLowerCase())} view.</p></div><input class="form-control form-control-sm demo-table-search" data-demo-filter placeholder="Search projects" aria-label="Search projects"></div><div class="table-responsive"><table class="table app-table"><thead><tr><th>Project</th><th>Student</th><th>Paid / total</th><th>Lead developer</th><th>Status</th><th>Actions</th></tr></thead><tbody data-project-table>${projectItems || '<tr><td colspan="6" class="demo-empty">Nothing to show in this view yet.</td></tr>'}</tbody></table></div></section>`;
    };
    const renderProject = () => {
        const project = data.projects.find((item) => item.id === Number(new URLSearchParams(location.search).get('id')));
        if (!project || !projectRows().some((item) => item.id === project.id)) {
            return `${heading('PROJECT WORKSPACE', 'Project details unavailable', 'This role can only view the project information available in its workspace.')}<section class="panel-card empty-state"><div class="empty-icon"><i class="fa-solid fa-lock"></i></div><h3>Project access is restricted</h3><p>Return to your workspace to continue.</p>${link(role === 'referrer' ? 'referrals' : 'projects', 'Back to workspace')}</section>`;
        }
        const balance = Math.max(0, project.total - project.paid);
        const canAssign = isAdmin() && project.paid >= requiredPayment(project) && !['cancelled', 'delivered', 'completed'].includes(project.status);
        const myAssignment = project.assignments.find((assignment) => assignment.developer === currentPerson().name && ['pending', 'accepted'].includes(assignment.status));
        const pendingAssignment = role === 'developer' && myAssignment?.status === 'pending';
        const timeline = projectVisibleUpdates(project).slice().reverse();
        const team = project.assignments || [];
        const mayRequestCorrection = role === 'student' && project.status === 'delivered' && Number(project.correctionsUsed || 0) < Number(project.correctionRounds || 2);
        return `${heading('PROJECT #'+project.id, esc(project.title), `${esc(project.package)} · ${esc(project.student)} · Due ${new Date(`${project.deadline}T12:00:00`).toLocaleDateString('en-GB')}`, link('projects', 'Back to projects'))}
            <div class="demo-card-grid">${metric('Project status', status(project.status), 'Project timeline', 'fa-bars-progress')}${metric('Progress', `${project.progress}%`, `${project.milestones.filter((item) => item.done).length} of ${project.milestones.length} milestones complete`, 'fa-chart-simple')}${metric('Paid to date', money(project.paid), 'Sample payment records', 'fa-credit-card')}${metric('Remaining balance', money(balance), 'Delivery download requires full payment', 'fa-wallet')}</div>
            <div class="demo-grid-two">
                <section class="panel-card"><div class="demo-heading-row"><div><h2>Project overview</h2><p>${esc(project.description)}</p></div></div>
                    <dl class="profile-details"><div><dt>Student</dt><dd>${esc(project.student)}</dd></div><div><dt>Assigned developer</dt><dd>${esc(project.developer || 'Not assigned')}</dd></div><div><dt>Package</dt><dd>${esc(project.package)}</dd></div><div><dt>Project total</dt><dd>${money(project.total)}</dd></div><div><dt>Payment plan</dt><dd>${esc(project.paymentPlan === 'full' ? 'Full payment' : `${project.depositPercent || 50}% deposit`)}</dd></div><div><dt>Corrections</dt><dd>${Number(project.correctionsUsed || 0)} / ${Number(project.correctionRounds || 2)} used</dd></div></dl>
                    <div class="demo-inline-actions mt-4">${canAssign ? actionButton('assign-project', project.assignment ? 'Manage team' : 'Assign developer', String(project.id), 'primary') : ''}${isAdmin() && project.paid === 0 && project.status === 'pending_payment' ? '<span class="demo-muted">Assignment opens after a deposit is recorded.</span>' : ''}${role === 'student' && balance > 0 ? actionButton('pay-demo', 'Make a sample payment', String(project.id), 'primary') : ''}${role === 'student' && project.paid === 0 && project.status === 'pending_payment' ? ` ${actionButton('cancel-project', 'Cancel request', String(project.id), 'outline-danger')}` : ''}${role === 'student' && project.status === 'delivered' && balance === 0 ? actionButton('confirm-delivery', 'Confirm delivery', String(project.id), 'primary') : ''}${mayRequestCorrection ? actionButton('request-correction', 'Request correction', String(project.id)) : ''}${pendingAssignment ? actionButton('accept-assignment', 'Accept assignment', String(project.id), 'primary') + ' ' + actionButton('decline-assignment', 'Decline assignment', String(project.id), 'outline-danger') : ''}${role === 'developer' && myAssignment?.status === 'accepted' && project.milestones.every((item) => item.done) ? actionButton('send-for-review', 'Submit for review', String(project.id), 'primary') : ''}${isAdmin() && project.status === 'in_review' ? actionButton('mark-delivered', 'Approve delivery', String(project.id), 'primary') : ''}</div>
                    <p class="demo-muted mt-3">Browser preview only: workflow changes stay in this browser; no money, messages or real files are processed.</p>
                </section>
                <section class="panel-card"><div class="demo-heading-row"><div><h2>Milestones</h2><p>Package checkpoints from kickoff through handover.</p></div></div>
                    <div class="demo-timeline">${project.milestones.map((item, index) => `<div class="demo-timeline-row"><span class="demo-timeline-dot ${item.done ? 'done' : ''}">${item.done ? '<i class="fa-solid fa-check"></i>' : ''}</span><div><strong>${esc(item.title)}</strong><small>${item.done ? 'Completed' : 'Upcoming'}</small></div>${role === 'developer' && myAssignment?.status === 'accepted' ? actionButton('toggle-milestone', item.done ? 'Undo' : 'Complete', `${project.id}:${index}`, 'outline-secondary') : ''}</div>`).join('')}</div>
                    ${isAdmin() ? `<form class="d-flex gap-2 mt-2" data-demo-form="milestone" data-project-id="${project.id}"><input class="form-control form-control-sm" name="title" required placeholder="Add a milestone"><button class="btn btn-outline-primary btn-sm">Add</button></form>` : ''}
                </section>
            </div>
            <section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>Project team</h2><p>Assignment history and current lead/support roles.</p></div></div>${team.length ? `<div class="table-responsive"><table class="table app-table"><thead><tr><th>Developer</th><th>Assignment</th><th>Status</th><th>Assigned</th></tr></thead><tbody>${team.map((item) => `<tr><td>${esc(item.developer)}</td><td>${esc(item.role)}</td><td>${status(item.status)}</td><td>${esc(item.date || 'Recently')}</td></tr>`).join('')}</tbody></table></div>` : '<div class="demo-empty">No developer has been assigned yet.</div>'}</section>
            <section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>Project updates & discussion</h2><p>Student-visible updates and corrections. Internal notes are shown to the project team only.</p></div></div>
                ${timeline.length ? timeline.map((item) => `<article class="demo-notice"><i class="fa-solid ${item.visibility === 'internal' ? 'fa-lock' : 'fa-comment'}"></i><div><strong>${esc(item.actor)} · ${esc(item.visibility === 'internal' ? 'Internal note' : 'Project update')}</strong><p>${esc(item.text)}</p><small>${esc(item.date || 'Recently')}</small></div></article>`).join('') : '<div class="demo-empty">No updates have been posted yet.</div>'}
                <form class="vstack gap-2 mt-3" data-demo-form="project-note" data-project-id="${project.id}"><label class="form-label">Add a project update<textarea class="form-control" name="text" rows="3" required maxlength="1000" placeholder="Share a progress update or comment"></textarea></label>${role !== 'student' ? '<label class="form-label">Visibility<select class="form-select" name="visibility"><option value="public">Visible to student</option><option value="internal">Internal project team only</option></select></label>' : ''}<button class="btn btn-outline-primary btn-sm align-self-start">Post update</button></form>
            </section>
            <section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>Project files & delivery</h2><p>Allowed file types: PDF, DOCX and common images · maximum 20 MB per file.</p></div></div>
                ${project.files?.length ? `<div class="category-list">${project.files.map((file) => `<div class="category-row"><div><strong>${esc(file.name)}</strong><span>${esc(file.kind)} · ${esc(file.sizeLabel)} · added by ${esc(file.actor)}</span></div>${file.kind === 'Deliverable' && balance > 0 ? '<span class="status-badge status-warning">Pay balance to download</span>' : `<span class="status-badge status-info">${esc(file.kind)}</span>`}</div>`).join('')}</div>` : '<div class="demo-empty">No project files have been added.</div>'}
                ${role === 'student' || role === 'developer' || isAdmin() ? `<form class="row g-2 mt-3 align-items-end" data-demo-form="project-file" data-project-id="${project.id}"><div class="col-md-5"><label class="form-label">Choose file<input class="form-control" type="file" name="file" accept=".pdf,.docx,.png,.jpg,.jpeg,.webp" required></label></div><div class="col-md-4"><label class="form-label">File type<select class="form-select" name="kind"><option>Project brief</option><option>Work in progress</option><option>Deliverable</option></select></label></div><div class="col-md-3"><button class="btn btn-outline-primary w-100">Add file to preview</button></div><div class="col-12"><small class="demo-muted">Only the filename and size are saved in this browser preview; file content is not uploaded.</small></div></form>` : ''}
            </section>`;
    };

    const renderNewProjectLegacy = () => `<section class="panel-card demo-form-card"><div class="panel-heading"><div><p class="eyebrow text-gold">LET’S GET STARTED</p><h1>Tell us about your project</h1><p>Choose a package and share a few details. You can review your request before it begins.</p></div></div><form class="vstack gap-3" data-demo-form="new-project"><label class="form-label">Project title<input class="form-control" name="title" required maxlength="120" placeholder="e.g. Student attendance portal"></label><label class="form-label">Project package<select class="form-select" name="package" required data-demo-package>${data.packages.filter((item) => item.status === 'active').map((item) => `<option value="${item.id}" data-price="${item.price}">${esc(item.name)} · ${money(item.price)}</option>`).join('')}</select></label>${data.addons.some((item) => item.status === 'active') ? `<fieldset><legend class="form-label">Optional add-ons</legend><div class="demo-addon-list">${data.addons.filter((item) => item.status === 'active').map((item) => `<label class="demo-addon-option"><input class="form-check-input" type="checkbox" name="addons" value="${item.id}" data-demo-addon-price="${item.price}"><span>${esc(item.name)}<small>${esc(item.description)}</small></span><strong>${money(item.price)}</strong></label>`).join('')}</div></fieldset>` : ''}<label class="form-label">Discount code<select class="form-select" name="discount" data-demo-discount><option value="">No discount</option>${data.discounts.filter((item) => item.status === 'active').map((item) => `<option value="${item.id}">${esc(item.code)} · ${item.type === 'percentage' ? `${item.value}% off` : `${money(item.value)} off`}</option>`).join('')}</select></label><div class="demo-price-summary"><span>Estimated project total <strong data-demo-estimate>—</strong></span><span>Initial deposit <strong data-demo-deposit>—</strong></span></div><label class="form-label">Project brief<textarea class="form-control" name="description" rows="4" required placeholder="What are you looking to accomplish?"></textarea></label><div class="row g-3"><div class="col-md-6"><label class="form-label">Target deadline<input class="form-control" type="date" name="deadline" min="${new Date().toISOString().slice(0, 10)}"></label></div><div class="col-md-6"><label class="form-label">Referral code (optional)<input class="form-control" name="referral" placeholder="GRACE24"></label></div></div><div class="demo-hint"><i class="fa-solid fa-circle-info me-1"></i>This is a sample estimate. No payment is taken in front-end preview mode.</div><button class="btn btn-primary btn-lg align-self-start">Submit project request <i class="fa-solid fa-arrow-right ms-2"></i></button></form></section>`;
    const renderNewProject = () => `<section class="panel-card demo-form-card"><div class="panel-heading"><div><p class="eyebrow text-gold">LET’S GET STARTED</p><h1>Tell us about your project</h1><p>Choose a package and share a few details. You can review your request before it begins.</p></div></div><form class="vstack gap-3" data-demo-form="new-project"><label class="form-label">Project title<input class="form-control" name="title" required maxlength="120" placeholder="e.g. Student attendance portal"></label><label class="form-label">Project package<select class="form-select" name="package" required data-demo-package>${data.packages.filter((item) => item.status === 'active').map((item) => `<option value="${item.id}" data-price="${item.price}">${esc(item.name)} · ${money(item.price)}</option>`).join('')}</select></label>${data.addons.some((item) => item.status === 'active') ? `<fieldset><legend class="form-label">Optional add-ons</legend><div class="demo-addon-list">${data.addons.filter((item) => item.status === 'active').map((item) => `<label class="demo-addon-option"><input class="form-check-input" type="checkbox" name="addons" value="${item.id}" data-demo-addon-price="${item.price}"><span>${esc(item.name)}<small>${esc(item.description)}</small></span><strong>${money(item.price)}</strong></label>`).join('')}</div></fieldset>` : ''}<label class="form-label">Discount code<select class="form-select" name="discount" data-demo-discount><option value="">No discount</option>${data.discounts.filter((item) => item.status === 'active').map((item) => `<option value="${item.id}">${esc(item.code)} · ${item.type === 'percentage' ? `${item.value}% off` : `${money(item.value)} off`}</option>`).join('')}</select></label><div class="demo-price-summary"><span>Estimated project total <strong data-demo-estimate>—</strong></span><span>Initial deposit <strong data-demo-deposit>—</strong></span></div><label class="form-label">Project brief<textarea class="form-control" name="description" rows="4" required placeholder="What are you looking to accomplish?"></textarea></label><div class="row g-3"><div class="col-md-6"><label class="form-label">Target deadline<input class="form-control" type="date" name="deadline" min="${new Date().toISOString().slice(0, 10)}"></label></div><div class="col-md-6"><label class="form-label">Referral code (optional)<input class="form-control" name="referral" placeholder="GRACE24"></label></div></div><label class="form-label">Attach project brief (optional)<input class="form-control" type="file" name="brief" accept=".pdf,.docx,.png,.jpg,.jpeg,.webp"><span class="form-hint">PDF, DOCX or common image · maximum 20 MB. Preview saves only file details.</span></label><div class="demo-hint"><i class="fa-solid fa-circle-info me-1"></i>This is a sample estimate. No payment is taken in front-end preview mode.</div><button class="btn btn-primary btn-lg align-self-start">Submit project request <i class="fa-solid fa-arrow-right ms-2"></i></button></form></section>`;
    const renderPackages = () => `${heading('OFFERINGS', isAdmin() ? 'Packages & pricing' : 'Explore packages', 'Clear scope, pricing and timelines for every project type.', isAdmin() ? '<button class="btn btn-primary btn-sm" data-demo-action="add-package"><i class="fa-solid fa-plus me-1"></i>Add package</button>' : '')}${isAdmin() ? `<div class="demo-grid-two mb-4"><section class="panel-card"><div class="demo-heading-row"><div><h2>Project categories</h2><p>Organize your package catalogue.</p></div>${actionButton('add-category', 'Add category', '', 'primary')}</div>${data.categories.map((item) => `<div class="category-row"><div><strong>${esc(item.name)}</strong><span>${status(item.status)}</span></div><div class="demo-inline-actions">${actionButton('edit-category', 'Edit', String(item.id))}${actionButton('toggle-category', item.status === 'active' ? 'Hide' : 'Activate', String(item.id), 'outline-secondary')}</div></div>`).join('')}</section><section class="panel-card"><div class="demo-heading-row"><div><h2>Add-on services</h2><p>Optional services for project requests.</p></div>${actionButton('add-addon', 'Add service', '', 'primary')}</div>${data.addons.map((item) => `<div class="category-row"><div><strong>${esc(item.name)}</strong><span>${esc(item.description)}</span></div><div class="text-end"><b>${money(item.price)}</b><div class="demo-inline-actions mt-1">${actionButton('edit-addon', 'Edit', String(item.id))}${actionButton('toggle-addon', item.status === 'active' ? 'Hide' : 'Activate', String(item.id), 'outline-secondary')}</div></div></div>`).join('')}</section></div><section class="panel-card mb-4"><div class="demo-heading-row"><div><h2>Discount codes</h2><p>Manage time-limited offers and usage caps.</p></div>${actionButton('add-discount', 'Create discount', '', 'primary')}</div><div class="table-responsive"><table class="table app-table"><thead><tr><th>Code</th><th>Offer</th><th>Usage</th><th>Status</th><th></th></tr></thead><tbody>${data.discounts.map((item) => `<tr><td class="fw-semibold">${esc(item.code)}</td><td>${item.type === 'percentage' ? `${item.value}% off` : `${money(item.value)} off`}</td><td>${item.used}${item.limit ? ` / ${item.limit}` : ' / unlimited'}</td><td>${status(item.status)}</td><td>${actionButton('toggle-discount', item.status === 'active' ? 'Deactivate' : 'Activate', String(item.id), 'outline-secondary')}</td></tr>`).join('')}</tbody></table></div></section>` : ''}<div class="demo-package-cards">${data.packages.filter((item) => isAdmin() || item.status === 'active').map((item) => `<article class="demo-package-card"><div class="d-flex justify-content-between align-items-center"><span class="eyebrow">${esc(item.category)}</span>${status(item.status)}</div><h3>${esc(item.name)}</h3><p>${esc(item.description)}</p><div class="package-meta"><strong>${money(item.price)}</strong><span>${item.days} days · ${esc(item.plan)}</span></div>${isAdmin() ? `<div class="demo-inline-actions mt-3">${actionButton('edit-package', 'Edit', String(item.id))}${actionButton('toggle-package', item.status === 'active' ? 'Hide' : 'Activate', String(item.id), 'outline-secondary')}</div>` : link('new_project', 'Request this package', 'fa-arrow-right')}</article>`).join('')}</div>`;
    const renderUsers = () => `${heading('TEAM DIRECTORY', 'People & access', 'Manage the people who make every project move forward.', '<button class="btn btn-primary btn-sm" data-demo-action="invite-user"><i class="fa-solid fa-user-plus me-1"></i>Invite user</button>')}<section class="panel-card"><div class="demo-heading-row"><div><h2>Workspace accounts</h2><p>Sample records for the front-end preview.</p></div><input class="form-control form-control-sm demo-table-search" data-demo-filter placeholder="Search people"></div><div class="table-responsive"><table class="table app-table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>${data.users.map((person) => `<tr><td class="fw-semibold">${esc(person.name)}</td><td>${esc(person.email)}</td><td>${esc(person.phone)}</td><td>${esc(roleLabels[person.role] || 'Admin')}</td><td>${status(person.status)}</td><td>${actionButton('toggle-user', person.status === 'active' ? 'Suspend' : 'Activate', String(person.id), 'outline-secondary')}</td></tr>`).join('')}</tbody></table></div></section>`;
    const renderPayments = () => {
        if (role === 'developer' || role === 'referrer') return `${heading('PAYMENT HISTORY', 'Payments', 'Payment details are private to students and authorized administrators.')}<section class="panel-card empty-state"><div class="empty-icon"><i class="fa-solid fa-lock"></i></div><h3>Payment details are private</h3><p>Only students and authorized administrators can view payment records.</p></section>`;
        const payments = role === 'student' ? data.payments.filter((payment) => payment.student === currentPerson().name) : data.payments;
        return `${heading('PAYMENT HISTORY', 'Payments', 'A clear record of payments, receipts and refund requests.', isAdmin() ? actionButton('record-payment', 'Record manual payment', '', 'primary') : '')}<section class="panel-card"><div class="demo-heading-row"><div><h2>Payment records</h2><p>Demo transactions are not connected to a payment provider.</p></div>${role === 'student' ? link('projects', 'View project balances') : ''}</div><div class="table-responsive"><table class="table app-table"><thead><tr><th>Reference</th><th>Project</th>${role !== 'student' ? '<th>Student</th>' : ''}<th>Date</th><th>Method</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>${payments.map((payment) => `<tr><td>${esc(payment.id)}</td><td>${esc(payment.project)}</td>${role !== 'student' ? `<td>${esc(payment.student)}</td>` : ''}<td>${new Date(`${payment.date}T12:00:00`).toLocaleDateString('en-GB')}</td><td>${esc(payment.method)}</td><td>${money(payment.amount)}</td><td>${status(payment.status)}</td><td>${actionButton('receipt', 'Receipt', payment.id)}${role === 'student' && payment.status === 'successful' ? ` ${actionButton('request-refund', 'Request refund', payment.id, 'outline-danger')}` : ''}</td></tr>`).join('')}</tbody></table></div></section>${isAdmin() ? `<section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>Refund requests</h2><p>Preview refund status and reconciliation actions.</p></div></div><div class="table-responsive"><table class="table app-table"><thead><tr><th>Reference</th><th>Project / student</th><th>Reason</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>${data.refunds.map((refund) => `<tr><td>${esc(refund.id)}</td><td>${esc(refund.project)}<small class="demo-muted">${esc(refund.student)}</small></td><td>${esc(refund.reason)}</td><td>${money(refund.amount)}</td><td>${status(refund.status)}</td><td>${refund.status === 'pending' ? actionButton('resolve-refund', 'Mark failed', refund.id, 'outline-danger') : ''}</td></tr>`).join('')}</tbody></table></div></section>` : ''}`;
    };
    const renderReferrals = () => isAdmin() ? `${heading('PARTNER PROGRAM', 'Referrals & commissions', 'Review referral activity and sample commission balances.')}<div class="demo-card-grid">${metric('Active referrers', 8, 'Partner accounts', 'fa-user-group')}${metric('Referred projects', 12, 'Across all packages', 'fa-folder-open')}${metric('Pending commissions', money(data.commissions.filter((item) => item.status === 'pending').reduce((sum, item) => sum + item.amount, 0)), 'In the hold period', 'fa-hourglass-half')}${metric('Ready to approve', 1, 'Eligible referrals', 'fa-circle-check')}</div><section class="panel-card"><div class="demo-heading-row"><div><h2>Commission ledger</h2><p>Referral amounts remain subject to configured eligibility.</p></div></div><div class="table-responsive"><table class="table app-table"><thead><tr><th>Referrer</th><th>Student</th><th>Project</th><th>Commission</th><th>Status</th><th></th></tr></thead><tbody>${data.commissions.map((item) => `<tr><td>${esc(item.referrer)}</td><td>${esc(item.student)}</td><td>${esc(item.project)}</td><td>${money(item.amount)}</td><td>${status(item.status)}</td><td>${item.status === 'pending' ? actionButton('approve-commission', 'Approve', String(item.id)) : ''}</td></tr>`).join('')}</tbody></table></div></section>` : `${heading('PARTNER WORKSPACE', 'Your referrals', 'Follow the progress of your referrals without exposing private project files.')}<div class="demo-card-grid">${metric('Referral code', 'GRACE24', 'Your personal code', 'fa-link')}${metric('Referred students', 2, 'Registered with your code', 'fa-user-group')}${metric('Pending commission', money(data.commissions.reduce((sum, item) => sum + item.amount, 0)), 'Subject to review', 'fa-hourglass-half')}${metric('Paid commission', money(0), 'Ready for payout', 'fa-wallet')}</div><section class="panel-card"><div class="demo-heading-row"><div><h2>Referral activity</h2><p>Project-level progress only.</p></div></div>${projectTable(projectRows())}</section><section class="panel-card mt-4"><h2 class="h5">Payout details</h2><form class="row g-3 mt-1" data-demo-form="profile"><div class="col-md-4"><label class="form-label">Bank name<input class="form-control" name="bank_name" value="Demo Bank"></label></div><div class="col-md-4"><label class="form-label">Account number<input class="form-control" name="account_no" value="0123456789"></label></div><div class="col-md-4"><label class="form-label">Account name<input class="form-control" name="account_name" value="Grace Asante"></label></div><div><button class="btn btn-primary btn-sm">Save payout details</button></div></form></section>`;
    const renderReports = () => {
        const range = data.reportRange || { from: '', to: '' };
        const inRange = (date) => Boolean(date) && (!range.from || date >= range.from) && (!range.to || date <= range.to);
        const payments = data.payments.filter((item) => inRange(item.date));
        const projects = data.projects.filter((item) => !item.createdAt || inRange(item.createdAt));
        return `${heading('INSIGHTS', 'Reports & activity', 'A helpful snapshot of projects, payments and team activity.')}<div class="demo-card-grid">${metric('Projects created', projects.length, 'Matching creation date range', 'fa-folder-open')}${metric('Verified revenue', money(payments.filter((item) => item.status === 'successful').reduce((sum, item) => sum + item.amount, 0)), 'Successful demo payments in range', 'fa-chart-line')}${metric('Payments in range', payments.length, 'Sample transactions', 'fa-credit-card')}${metric('Active users', data.users.filter((person) => person.status === 'active').length, 'Across account roles', 'fa-users')}</div><section class="panel-card"><form class="filter-form mb-3" data-demo-form="report"><label class="small">From<input class="form-control form-control-sm" type="date" name="from" value="${esc(range.from)}"></label><label class="small">To<input class="form-control form-control-sm" type="date" name="to" value="${esc(range.to)}"></label><button class="btn btn-outline-secondary btn-sm">Apply range</button><button type="button" class="btn btn-outline-primary btn-sm ms-auto" data-demo-action="export"><i class="fa-solid fa-download me-1"></i>Export sample CSV</button></form><h2 class="h5">Projects</h2>${projectTable(projects)}<h2 class="h5 mt-4">Payments in range</h2>${payments.length ? `<div class="table-responsive"><table class="table app-table"><thead><tr><th>Reference</th><th>Project</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead><tbody>${payments.map((item) => `<tr><td>${esc(item.id)}</td><td>${esc(item.project)}</td><td>${esc(item.date)}</td><td>${money(item.amount)}</td><td>${status(item.status)}</td></tr>`).join('')}</tbody></table></div>` : '<div class="demo-empty">No payments match this date range.</div>'}</section><section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>Recent audit activity</h2><p>Administrative actions in this demo session.</p></div></div>${activityList()}</section>`;
    };
    const renderSettings = () => `${heading('CONFIGURATION', 'Workspace settings', 'Preview the integrations, messaging and team controls.')}<div class="integration-grid"><article class="integration-card"><div class="integration-icon"><i class="fa-solid fa-credit-card"></i></div><div><h3>Paystack payments</h3><p>Payment provider status and webhook readiness.</p><span class="status-badge status-warning">Not connected in preview</span><div class="integration-help">Real payment processing requires server-side credentials.</div></div></article><article class="integration-card"><div class="integration-icon"><i class="fa-solid fa-comment-sms"></i></div><div><h3>SMS notifications</h3><p>Provider-neutral messaging configuration.</p><span class="status-badge status-warning">Not connected in preview</span><div class="integration-help">No messages are sent from this browser demo.</div></div></article></div><div class="demo-grid-two mt-4"><section class="panel-card"><h2 class="h5">Message templates</h2><form class="vstack gap-2 mt-3" data-demo-form="template"><input class="form-control" name="key" required placeholder="Template key, e.g. milestone_update"><select class="form-select" name="channel"><option>SMS</option><option>Email</option><option>In-app</option></select><textarea class="form-control" name="body" rows="3" required placeholder="Write the message template"></textarea><button class="btn btn-outline-primary btn-sm align-self-start">Save template</button></form><div class="category-list mt-3">${data.templates.map((item, index) => `<div class="category-row"><div><strong>${esc(item.key)}</strong><span>${esc(item.channel)} · ${esc(item.body)}</span></div>${actionButton('delete-template', 'Remove', String(index), 'outline-secondary')}</div>`).join('')}</div></section><section class="panel-card"><h2 class="h5">Developer response window</h2><form class="vstack gap-3 mt-3" data-demo-form="settings"><label class="form-label">Assignment response window (hours)<input class="form-control" type="number" min="1" max="168" name="responseHours" value="${data.settings.responseHours}"></label><label class="form-label">Commission hold period (days)<input class="form-control" type="number" min="0" max="90" name="commissionHoldDays" value="${data.settings.commissionHoldDays}"></label><label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="admin2fa" ${data.settings.admin2fa ? 'checked' : ''}><span class="form-check-label">Require admin 2-step sign-in</span></label><button class="btn btn-primary btn-sm align-self-start">Save settings</button></form></section></div><section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>SMS announcement</h2><p>Preview recipient groups and content validation.</p></div></div><form class="vstack gap-2" data-demo-form="broadcast"><select class="form-select" name="audience"><option>Students</option><option>Developers</option><option>Referrers</option><option>All active users</option></select><textarea class="form-control" name="message" rows="3" maxlength="160" placeholder="Maximum 160 characters"></textarea><small class="text-muted">SMS provider is not connected; preview mode never sends messages. Preview log: ${data.broadcasts.length} message${data.broadcasts.length === 1 ? '' : 's'}.</small><button class="btn btn-outline-primary btn-sm align-self-start">Preview message</button></form></section>`;
    const renderNotifications = () => `${heading('STAY IN THE LOOP', 'Notifications', 'Project, payment and account updates collected in one place.', `<button class="btn btn-outline-primary btn-sm" data-demo-action="read-all">Mark all as read</button>`)}<section class="panel-card">${data.notifications.map((item, index) => `<article class="demo-notice ${item.read ? '' : 'is-unread'}"><i class="fa-regular fa-bell"></i><div class="flex-grow-1"><strong>${esc(item.title)}</strong><p>${esc(item.body)}</p><small>${esc(item.date)}</small></div>${item.read ? '<span class="status-badge status-secondary">Read</span>' : actionButton('read-notice', 'Mark read', String(index), 'outline-primary')}</article>`).join('')}</section>`;
    const renderPreferences = () => `${heading('YOUR PREFERENCES', 'Message preferences', 'Choose how you would like to receive project updates. Essential security and payment messages remain enabled.')}<section class="panel-card preference-card"><form class="vstack gap-4" data-demo-form="preferences"><label class="preference-option"><span class="preference-option-icon"><i class="fa-solid fa-comment-sms"></i></span><span class="preference-option-copy"><strong>Project update SMS</strong><small>Milestone and routine progress messages.</small></span><span class="form-check form-switch"><input class="form-check-input" type="checkbox" name="sms" ${data.preferences.sms ? 'checked' : ''}></span></label><label class="preference-option"><span class="preference-option-icon"><i class="fa-regular fa-envelope"></i></span><span class="preference-option-copy"><strong>Email updates</strong><small>Payment, account and project notifications by email.</small></span><span class="form-check form-switch"><input class="form-check-input" type="checkbox" name="email" ${data.preferences.email ? 'checked' : ''}></span></label><div class="preference-important"><i class="fa-solid fa-shield-halved"></i><span>Essential OTP and payment confirmation messages cannot be disabled.</span></div><button class="btn btn-primary align-self-start">Save preferences</button></form></section>`;
    const renderProfile = () => {
        const person = currentPerson();
        return `${heading('ACCOUNT', 'My profile', 'Your account identity and contact information.')}<section class="panel-card profile-card"><div class="profile-avatar">${esc(person.name[0])}</div><div><h2>${esc(person.name)}</h2><span class="status-badge status-info">${esc(roleLabels[role])}</span><form class="row g-3 mt-3" data-demo-form="profile"><div class="col-md-6"><label class="form-label">Full name<input class="form-control" name="name" value="${esc(person.name)}"></label></div><div class="col-md-6"><label class="form-label">Email<input class="form-control" type="email" name="email" value="${esc(person.email)}"></label></div><div class="col-md-6"><label class="form-label">Phone<input class="form-control" name="phone" value="${esc(person.phone)}"></label></div><div class="col-md-6"><label class="form-label">Role<input class="form-control" readonly value="${esc(roleLabels[role])}"></label></div><div class="col-12"><button class="btn btn-primary btn-sm">Save profile</button> <a class="btn btn-outline-primary btn-sm" href="index.php?page=forgot">Reset password</a></div></form></div></section>`;
    };
    const renderAuth = () => {
        const register = page === 'register';
        const forgot = page === 'forgot';
        if (page === 'home') {
            const packages = data.packages.filter((item) => item.status === 'active').slice(0, 3);
            return `<div class="demo-public-home"><header class="demo-public-header"><a href="index.php?page=home"><img src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System"></a><nav aria-label="Public navigation"><a href="#how-it-works">How it works</a><a href="#packages">Packages</a><a class="btn btn-outline-primary btn-sm" href="index.php?page=login">Sign in</a><a class="btn btn-primary btn-sm" href="index.php?page=register">Create account</a></nav></header><section class="demo-public-hero"><div><p class="eyebrow text-gold">STUDENT PROJECT TRACKING SYSTEM · GHANA</p><h1>Your student project, clearly on track.</h1><p>One clear workspace to submit a project, follow milestones, receive updates and review delivery.</p><div class="demo-inline-actions"><a class="btn btn-primary btn-lg" href="index.php?page=register">Start a project <i class="fa-solid fa-arrow-right ms-2"></i></a><a class="btn btn-outline-primary btn-lg" href="index.php?page=login">Explore your workspace</a></div><div class="demo-public-trust"><span><i class="fa-solid fa-shield-halved"></i> Clear project visibility</span><span><i class="fa-solid fa-route"></i> Milestone-based progress</span><span><i class="fa-solid fa-cedi-sign"></i> Ghanaian cedi pricing</span></div></div><div class="demo-public-illustration"><div class="demo-public-mark"><i class="fa-solid fa-chart-line"></i></div><span class="demo-public-float float-one"><i class="fa-solid fa-circle-check"></i> Milestone complete</span><span class="demo-public-float float-two"><i class="fa-solid fa-credit-card"></i> Payment recorded</span></div></section><section class="demo-public-section" id="how-it-works"><div class="demo-public-section-heading"><p class="eyebrow text-gold">A CLEARER WAY TO WORK</p><h2>Every project step, in one place.</h2><p>From your project request to final handover, know what happens next.</p></div><div class="demo-public-features"><article><span><i class="fa-solid fa-clipboard-list"></i></span><h3>Submit your project brief</h3><p>Choose a project package, outline your requirements and review the estimate.</p></article><article><span><i class="fa-solid fa-people-group"></i></span><h3>Follow your project team</h3><p>Follow assigned developers, project notes and milestone progress.</p></article><article><span><i class="fa-solid fa-flag-checkered"></i></span><h3>Track project progress</h3><p>Review project updates, request corrections and confirm completed work.</p></article></div></section><section class="demo-public-section demo-public-packages" id="packages"><div class="demo-public-section-heading"><p class="eyebrow text-gold">GET STARTED</p><h2>Packages with clear scope.</h2><p>Explore a few of the services available in the workspace.</p></div><div class="demo-public-package-grid">${packages.map((item) => `<article class="demo-public-package"><span class="eyebrow">${esc(item.category)}</span><h3>${esc(item.name)}</h3><p>${esc(item.description)}</p><strong>${money(item.price)}</strong><small>${item.days} day estimate · ${esc(item.plan === 'full' ? 'Full payment' : `${item.depositPercent || 50}% deposit`)}</small><a class="btn btn-outline-primary btn-sm" href="index.php?page=register">Choose this package <i class="fa-solid fa-arrow-right ms-1"></i></a></article>`).join('')}</div></section><footer class="demo-public-footer"><span>© ${new Date().getFullYear()} Crownpeak</span><span>Student Project Tracking System · Ghana</span></footer></div>`;
        }
        if (page === 'verify') {
            const person = currentPerson();
            return `<section class="panel-card demo-auth"><img class="brand-logo" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System"><p class="eyebrow text-gold text-center">PHONE VERIFICATION</p><h1 class="h3 text-center">Verify your phone number</h1><p class="text-muted text-center">Enter the one-time code shown here for this local front-end preview.</p><div class="demo-hint mb-3">Preview OTP: <strong>${esc(person.pendingOtp || 'No pending code')}</strong></div><form class="vstack gap-3 mt-4" data-demo-form="verify"><label class="form-label">6-digit code<input class="form-control" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label><button class="btn btn-primary">Verify and continue</button></form></section>`;
        }
        if (page === 'setup-account') {
            const token = new URLSearchParams(location.search).get('token');
            const setup = data.accountSetupTokens.find((item) => item.token === token && item.expiresAt > Date.now() && !item.used);
            const person = setup && data.users.find((item) => item.id === setup.userId && item.status === 'pending');
            if (!setup || !person) return `${heading('ACCOUNT SETUP', 'Setup link unavailable', 'This link may be invalid, expired or already used.')}<section class="panel-card">${link('login', 'Return to sign in')}</section>`;
            return `<section class="panel-card demo-auth"><img class="brand-logo" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System"><p class="eyebrow text-gold text-center">ACCOUNT SETUP</p><h1 class="h3 text-center">Welcome, ${esc(person.name)}</h1><p class="text-muted text-center">Complete your local preview profile to activate your ${esc(roleLabels[person.role] || 'workspace')} account.</p><form class="vstack gap-3 mt-4" data-demo-form="account-setup" data-setup-token="${esc(token)}"><label class="form-label">Ghana mobile number<input class="form-control" name="phone" required placeholder="+233 24 123 4567"></label><label class="form-label">Create password<input class="form-control" type="password" name="password" minlength="10" required autocomplete="new-password"></label><label class="form-label">Confirm password<input class="form-control" type="password" name="confirm" minlength="10" required autocomplete="new-password"></label><button class="btn btn-primary">Complete account setup</button></form><p class="demo-muted mt-3">This local preview does not store passwords or send SMS messages.</p></section>`;
        }
        if (forgot && data.resetPendingEmail) {
            return `<section class="panel-card demo-auth"><img class="brand-logo" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System"><p class="eyebrow text-gold text-center">ACCOUNT RECOVERY</p><h1 class="h3 text-center">Choose a new password</h1><p class="text-muted text-center">Local preview reset for ${esc(data.resetPendingEmail)}. No password is stored by this simulation.</p><form class="vstack gap-3 mt-4" data-demo-form="reset-password"><label class="form-label">New password<input class="form-control" type="password" name="password" minlength="10" required autocomplete="new-password"></label><label class="form-label">Confirm new password<input class="form-control" type="password" name="confirm" minlength="10" required autocomplete="new-password"></label><button class="btn btn-primary">Complete reset</button></form></section>`;
        }
        if (register) {
            return `<div class="auth-shell demo-register-shell"><section class="auth-brand-panel"><img class="brand-logo brand-logo-large" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System"><p class="eyebrow">STUDENT PROJECT TRACKING SYSTEM</p><h1>Your student project, clearly on track.</h1><p>One clear workspace to submit a project, follow milestones, receive updates and review delivery.</p><div class="brand-stat"><i class="fa-solid fa-shield-halved"></i><span>Secure access for students, teams and partners</span></div><div class="brand-stat"><i class="fa-solid fa-route"></i><span>Every milestone, clearly in view</span></div></section><section class="auth-form-panel demo-register-form"><div class="auth-form-wrap"><div class="eyebrow text-gold">GET STARTED</div><h2>Create your account</h2><p class="text-muted">Create your account to submit and track a student project from request through delivery.</p><form class="vstack gap-3" data-demo-form="register"><div class="row g-2"><div class="col-12"><label class="form-label">Full name<input class="form-control" name="name" required autocomplete="name" placeholder="Enter your full name"></label></div><div class="col-md-6"><label class="form-label">Email address<input class="form-control" type="email" name="email" required autocomplete="email" placeholder="Enter your email"></label></div><div class="col-md-6"><label class="form-label">Phone number<input class="form-control" name="phone" required autocomplete="tel" placeholder="+233 24 123 4567"></label></div><div class="col-md-6"><label class="form-label">Institution<input class="form-control" name="institution" required></label></div><div class="col-md-6"><label class="form-label">Department<input class="form-control" name="department" required></label></div><div class="col-md-6"><label class="form-label">Level<input class="form-control" name="level" required placeholder="e.g. 400 level"></label></div><div class="col-md-6"><label class="form-label">Student ID number <span class="text-muted">(optional)</span><input class="form-control" name="matric_no"></label></div><div class="col-12"><label class="form-label">Referral code <span class="text-muted">(optional)</span><input class="form-control" name="referral_code"></label></div><div class="col-12"><label class="form-label">Password<input class="form-control" type="password" name="password" minlength="10" required autocomplete="new-password"><span class="form-hint">At least 10 characters.</span></label></div></div><label class="form-check"><input class="form-check-input" type="checkbox" name="join_referrals" value="1"><span class="form-check-label">I’d also like to refer students and earn eligible commission.</span></label><label class="form-check"><input class="form-check-input" type="checkbox" name="consent" value="1" required><span class="form-check-label">I agree to the privacy notice and consent to processing of my account and project information.</span></label><button class="btn btn-primary btn-lg" type="submit">Create account <i class="fa-solid fa-arrow-right ms-2"></i></button></form><p class="text-muted mt-4 mb-0">Already registered? <a href="index.php?page=login">Sign in</a></p></div></section></div>`;
        }
        if (page === 'login') {
            return `<div class="auth-shell demo-register-shell"><section class="auth-brand-panel"><img class="brand-logo brand-logo-large" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System"><p class="eyebrow">STUDENT PROJECT TRACKING SYSTEM</p><h1>Your student project, clearly on track.</h1><p>One clear workspace to submit a project, follow milestones, receive updates and review delivery.</p><div class="brand-stat"><i class="fa-solid fa-shield-halved"></i><span>Secure access for students, teams and partners</span></div><div class="brand-stat"><i class="fa-solid fa-route"></i><span>Every milestone, clearly in view</span></div></section><section class="auth-form-panel demo-register-form"><div class="auth-form-wrap"><div class="eyebrow text-gold">WELCOME BACK</div><h2>Sign in to your workspace</h2><p class="text-muted">Sign in to track your student project, milestones and updates.</p><div class="demo-hint mb-3"><i class="fa-solid fa-circle-info me-1"></i>Preview only: any email and password will open the selected sample workspace.</div><form class="vstack gap-3" data-demo-form="login"><label class="form-label">Workspace<select class="form-select" name="role">${Object.entries(roleLabels).map(([key, label]) => `<option value="${key}" ${key === role ? 'selected' : ''}>${label}</option>`).join('')}</select></label><label class="form-label">Email address<input class="form-control" type="email" name="email" required autocomplete="username" placeholder="you@example.com"></label><label class="form-label">Password<input class="form-control" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password"></label><button class="btn btn-primary btn-lg" type="submit">Sign in <i class="fa-solid fa-arrow-right ms-2"></i></button></form><p class="text-muted mt-4 mb-0">New here? <a href="index.php?page=register">Create a student account</a><span class="mx-2">·</span><a href="index.php?page=forgot">Forgot password?</a></p></div></section></div>`;
        }
        return `<section class="panel-card demo-auth"><img class="brand-logo" src="assets/images/crownpeak-business-hub.jpeg" alt="Crownpeak logo for Student Project Tracking System"><p class="eyebrow text-gold text-center">${register ? 'GET STARTED' : forgot ? 'ACCOUNT RECOVERY' : 'WELCOME BACK'}</p><h1 class="h3 text-center">${register ? 'Create your account' : forgot ? 'Reset your password' : 'Sign in to your workspace'}</h1><p class="text-muted text-center">${register ? 'Create your account to submit and track a student project from request through delivery.' : forgot ? 'Enter your email and we will show the reset confirmation in this demo.' : 'Choose a sample role and explore the complete workspace.'}</p>${register ? `<form class="vstack gap-3 mt-4" data-demo-form="register"><input class="form-control" name="name" required placeholder="Full name"><input class="form-control" type="email" name="email" required placeholder="Email address"><input class="form-control" name="phone" required placeholder="Phone number"><input class="form-control" name="institution" placeholder="Institution"><input class="form-control" name="department" placeholder="Department"><button class="btn btn-primary">Create demo account</button></form><p class="text-center mt-3"><a href="index.php?page=login">Back to sign in</a></p>` : forgot ? `<form class="vstack gap-3 mt-4" data-demo-form="forgot"><input class="form-control" type="email" name="email" required placeholder="Email address"><button class="btn btn-primary">Continue</button></form><p class="text-center mt-3"><a href="index.php?page=login">Back to sign in</a></p>` : `<div class="demo-hint mt-4"><i class="fa-solid fa-circle-info me-1"></i>Demo only: any email and password will open the selected sample role.</div><form class="vstack gap-3 mt-3" data-demo-form="login"><label class="form-label">Preview role<select class="form-select" name="role">${Object.entries(roleLabels).map(([key, label]) => `<option value="${key}" ${key === role ? 'selected' : ''}>${label}</option>`).join('')}</select></label><label class="form-label">Email address<input class="form-control" type="email" required placeholder="you@example.com"></label><label class="form-label">Password<input class="form-control" type="password" required placeholder="Any demo password"></label><button class="btn btn-primary btn-lg">Enter demo workspace <i class="fa-solid fa-arrow-right ms-2"></i></button></form><p class="text-center mt-3 mb-0"><a href="index.php?page=register">Create demo account</a><span class="mx-2 text-muted">·</span><a href="index.php?page=forgot">Forgot password?</a></p>`}</section>`;
    };

    let homeRevealObserver;
    const setupHomePage = () => {
        const nav = content.querySelector('.demo-public-header nav');
        if (!nav) return;

        const isDark = localStorage.getItem(themeKey) === 'dark';
        document.body.classList.toggle('demo-theme-dark', isDark);

        const themeButton = document.createElement('button');
        themeButton.type = 'button';
        themeButton.className = 'demo-theme-toggle';
        themeButton.dataset.demoAction = 'toggle-theme';
        themeButton.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
        themeButton.title = isDark ? 'Switch to light mode' : 'Switch to dark mode';
        themeButton.setAttribute('aria-pressed', String(isDark));
        themeButton.innerHTML = '<i class="fa-solid fa-sun" aria-hidden="true"></i>';
        nav.append(themeButton);

        homeRevealObserver?.disconnect();
        const revealItems = content.querySelectorAll('.demo-public-section-heading,.demo-public-features article,.demo-public-package');
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            revealItems.forEach((item) => item.classList.add('is-visible'));
            return;
        }
        revealItems.forEach((item) => item.classList.add('demo-reveal'));
        homeRevealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -24px 0px' });
        revealItems.forEach((item) => homeRevealObserver.observe(item));
    };
    const render = () => {
        renderNav();
        const authPage = ['home', 'login', 'register', 'verify', 'setup-account', 'forgot'].includes(page);
        document.body.classList.toggle('demo-auth-page', authPage);
        document.body.classList.toggle('demo-register-page', page === 'register');
        document.body.classList.toggle('demo-home-page', page === 'home');
        document.body.classList.toggle('demo-theme-dark', page === 'home' && localStorage.getItem(themeKey) === 'dark');
        const adminPage = ['users', 'reports'].includes(page);
        const pageUnavailable = (adminPage && !isAdmin())
            || (page === 'settings' && !isSuperAdmin())
            || (page === 'new_project' && (role !== 'student' || currentPerson().verified === false))
            || (page === 'projects' && role === 'referrer')
            || (page === 'referrals' && role === 'developer')
            || (page === 'packages' && !['super_admin', 'admin', 'student'].includes(role));
        if (pageUnavailable) {
            const needsVerification = page === 'new_project' && role === 'student' && currentPerson().verified === false;
            content.innerHTML = needsVerification
                ? `${heading('ACCOUNT SETUP', 'Verify your phone first', 'Project requests become available after your local OTP check.')}<section class="panel-card empty-state">${link('verify', 'Verify phone number', 'fa-mobile-screen')}</section>`
                : `${heading('WORKSPACE ACCESS', 'This area is not in this role preview', 'Switch to an authorized sample role to explore this workspace.')}<section class="panel-card empty-state"><div class="empty-icon"><i class="fa-solid fa-lock"></i></div><h3>Choose another preview role</h3><p>This page is not part of the ${esc(roleLabels[role])} workspace.</p></section>`;
            return;
        }
        const views = { home: renderAuth, dashboard: dash, projects: renderProjects, project: renderProject, new_project: renderNewProject, packages: renderPackages, users: renderUsers, payments: renderPayments, referrals: renderReferrals, reports: renderReports, settings: renderSettings, notifications: renderNotifications, preferences: renderPreferences, profile: renderProfile, login: renderAuth, register: renderAuth, verify: renderAuth, 'setup-account': renderAuth, forgot: renderAuth };
        content.innerHTML = (views[page] || dash)();
        if (page === 'home') setupHomePage();
        if (page === 'dashboard') {
            const metrics = content.querySelectorAll('.demo-metric');
            const setMetric = (index, value, note) => {
                if (!metrics[index]) return;
                const strong = metrics[index].querySelector('strong');
                const small = metrics[index].querySelector('small');
                if (strong) strong.textContent = value;
                if (small) small.textContent = note;
            };
            const projects = projectRows();
            if (role === 'student') {
                const activeProject = projects.find((item) => !['completed', 'cancelled'].includes(item.status));
                const nextMilestone = activeProject?.milestones.find((item) => !item.done);
                setMetric(2, nextMilestone?.title || 'All caught up', activeProject?.title || 'No active projects');
            } else if (role === 'developer') {
                const week = Date.now() + 7 * 86400000;
                setMetric(2, projects.filter((item) => !['completed', 'cancelled'].includes(item.status) && new Date(`${item.deadline}T23:59:59`).getTime() <= week).length, 'Assigned projects due in the next 7 days');
                setMetric(3, projects.filter((item) => item.status === 'completed').length, `${currentPerson().name} · completed assignments`);
            } else if (role === 'referrer') {
                const commissions = data.commissions.filter((item) => item.referrer === currentPerson().name);
                setMetric(0, data.users.filter((item) => item.referredBy === currentPerson().name).length, 'Registered with your referral code');
                setMetric(1, money(commissions.filter((item) => item.status === 'paid').reduce((sum, item) => sum + item.amount, 0)), 'Paid to date');
                setMetric(2, money(commissions.filter((item) => item.status === 'pending').reduce((sum, item) => sum + item.amount, 0)), 'Subject to review');
                setMetric(3, currentPerson().referralCode || 'Not enabled', 'Your referral code');
            } else if (isAdmin()) {
                setMetric(1, projects.filter((item) => item.paid >= requiredPayment(item) && !hasActiveLead(item)).length, 'Paid projects awaiting lead assignment');
                setMetric(2, money(data.payments.reduce((sum, item) => sum + Math.max(0, item.amount - Number(item.refunded || 0)), 0)), 'Net sample payments received');
                setMetric(3, data.refunds.filter((item) => item.status === 'pending').length, 'Needs reconciliation');
            }
        }
        if (page === 'new_project') {
            const referralLabel = [...content.querySelectorAll('.form-label')].find((label) => label.querySelector('[name="referral"]'));
            referralLabel?.remove();
        }
        if (page === 'register') {
            const referralCode = new URLSearchParams(location.search).get('ref');
            if (referralCode && content.querySelector('[name="referral_code"]')) content.querySelector('[name="referral_code"]').value = referralCode;
        }
        if (page === 'login' || page === 'register') {
            content.querySelector('.auth-form-wrap')?.insertAdjacentHTML('beforeend', '<p class="text-center mt-3 mb-0"><a href="index.php?page=home">Visit the home page</a></p>');
        }
        if (page === 'project') {
            const project = data.projects.find((item) => item.id === Number(new URLSearchParams(location.search).get('id')));
            content.querySelectorAll('.category-list .category-row').forEach((row, index) => {
                const file = project?.files?.[index];
                if (!file) return;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-outline-secondary';
                button.dataset.demoAction = 'download-file';
                button.dataset.id = `${project.id}:${index}`;
                button.textContent = file.kind === 'Deliverable' && project.paid < project.total ? 'Locked' : 'File details';
                row.append(button);
            });
            if (isAdmin() && project) {
                const teamCard = [...content.querySelectorAll('.panel-card')].find((card) => card.querySelector('h2')?.textContent === 'Project team');
                teamCard?.querySelectorAll('tbody tr').forEach((row, index) => {
                    const assignment = project.assignments?.[index];
                    if (!assignment || !['pending', 'accepted'].includes(assignment.status)) return;
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn btn-sm btn-outline-danger';
                    button.dataset.demoAction = 'end-assignment';
                    button.dataset.id = `${project.id}:${index}`;
                    button.textContent = 'End assignment';
                    row.cells[row.cells.length - 1]?.append(button);
                });
            }
            const canCollaborate = isAdmin()
                || (role === 'student' && project?.student === currentPerson().name)
                || (role === 'developer' && project && isAssignedDeveloper(project));
            if (!canCollaborate) {
                content.querySelector('[data-demo-form="project-note"]')?.remove();
                content.querySelector('[data-demo-form="project-file"]')?.remove();
            }
            if (role === 'developer' && (!project || !isAssignedDeveloper(project))) {
                content.querySelectorAll('[data-demo-action="toggle-milestone"]').forEach((button) => button.remove());
            }
        }
        if (page === 'referrals' && isAdmin()) {
            data.commissions.forEach((item, index) => {
                const row = content.querySelectorAll('.app-table tbody tr')[index];
                if (!row) return;
                const actions = row.cells[row.cells.length - 1];
                if (item.status === 'pending' && !commissionEligible(item)) {
                    actions.querySelector('[data-demo-action="approve-commission"]')?.remove();
                    actions.append(document.createTextNode('On hold'));
                }
                if (item.status === 'approved') {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn btn-sm btn-outline-primary';
                    button.dataset.demoAction = 'mark-commission-paid';
                    button.dataset.id = item.id;
                    button.textContent = 'Record payout';
                    actions.append(button);
                }
            });
            content.insertAdjacentHTML('beforeend', `<section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>Commission rules</h2><p>No default is applied. New commissions are calculated only after a sample payment and an active rule exists.</p></div></div><form class="row g-2 align-items-end mb-3" data-demo-form="commission-rule"><div class="col-md-4"><label class="form-label">Rule type<select class="form-select" name="type"><option value="percentage">Percentage of received payment</option><option value="fixed">Fixed amount per payment (GH₵)</option></select></label></div><div class="col-md-3"><label class="form-label">Value<input class="form-control" type="number" name="value" min="1" step="0.01" required></label></div><div class="col-md-3"><button class="btn btn-primary">Add rule</button></div></form><div class="category-list">${data.commissionRules.length ? data.commissionRules.map((item) => `<div class="category-row"><div><strong>${item.type === 'percentage' ? `${esc(item.value)}% of each payment` : `${money(item.value)} per payment`}</strong><span>${status(item.status)}</span></div><button type="button" class="btn btn-sm btn-outline-secondary" data-demo-action="toggle-commission-rule" data-id="${item.id}">${item.status === 'active' ? 'Deactivate' : 'Activate'}</button></div>`).join('') : '<div class="demo-empty">No commission rules configured.</div>'}</div></section>`);
            const payoutRows = Object.entries(data.payoutProfiles || {}).filter(([, details]) => details.bankName || details.accountName);
            content.insertAdjacentHTML('beforeend', `<section class="panel-card mt-4"><h2 class="h5">Referrer payout details</h2><p class="demo-muted">Private sample details shown to administrators only.</p>${payoutRows.length ? `<div class="table-responsive"><table class="table app-table"><thead><tr><th>Referrer</th><th>Account name</th><th>Bank</th><th>Account number</th></tr></thead><tbody>${payoutRows.map(([name, details]) => `<tr><td>${esc(name)}</td><td>${esc(details.accountName)}</td><td>${esc(details.bankName)}</td><td>${esc(details.accountNumber)}</td></tr>`).join('')}</tbody></table></div>` : '<div class="demo-empty">No payout details have been saved.</div>'}</section>`);
        }
        if (page === 'referrals' && !isAdmin()) {
            const form = content.querySelector('[data-demo-form="profile"]');
            if (form) {
                const payout = data.payoutProfiles?.[currentPerson().name] || {};
                if (form.elements.bank_name) form.elements.bank_name.value = payout.bankName || '';
                if (form.elements.account_no) form.elements.account_no.value = payout.accountNumber || '';
                if (form.elements.account_name) form.elements.account_name.value = payout.accountName || '';
            }
            const person = currentPerson();
            const ownCommissions = data.commissions.filter((item) => item.referrer === person.name);
            const code = person.referralCode || 'Not enabled';
            const metrics = content.querySelectorAll('.demo-metric strong');
            if (metrics[0]) metrics[0].textContent = code;
            if (metrics[1]) metrics[1].textContent = data.users.filter((user) => user.referredBy === person.name).length;
            if (metrics[2]) metrics[2].textContent = money(ownCommissions.filter((item) => item.status === 'pending').reduce((sum, item) => sum + item.amount, 0));
            if (metrics[3]) metrics[3].textContent = money(ownCommissions.filter((item) => item.status === 'paid').reduce((sum, item) => sum + item.amount, 0));
            const referralUrl = person.referralCode ? `${location.origin}${location.pathname}?page=register&ref=${encodeURIComponent(person.referralCode)}` : '';
            const linkInput = content.querySelector('input[readonly]');
            if (linkInput) linkInput.value = referralUrl || 'Enable referral access to create a link';
            const copyButton = content.querySelector('[data-demo-action="copy"]');
            if (copyButton) {
                copyButton.dataset.value = referralUrl;
                copyButton.disabled = !referralUrl;
            }
            content.insertAdjacentHTML('beforeend', `<section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>My commission ledger</h2><p>Only payments attributed to your account are shown.</p></div></div>${ownCommissions.length ? `<div class="table-responsive"><table class="table app-table"><thead><tr><th>Project</th><th>Payment reference</th><th>Amount</th><th>Status</th></tr></thead><tbody>${ownCommissions.map((item) => `<tr><td>${esc(item.project)}</td><td>${esc(item.payment || 'Sample')}</td><td>${money(item.amount)}</td><td>${status(item.status)}</td></tr>`).join('')}</tbody></table></div>` : '<div class="demo-empty">No commissions recorded for this account yet.</div>'}</section>`);
        }
        if (page === 'payments' && isAdmin()) {
            content.querySelectorAll('[data-demo-action="resolve-refund"]').forEach((button) => {
                const processButton = document.createElement('button');
                processButton.type = 'button';
                processButton.className = 'btn btn-sm btn-outline-primary ms-1';
                processButton.dataset.demoAction = 'mark-refund-processed';
                processButton.dataset.id = button.dataset.id;
                processButton.textContent = 'Record refund';
                button.parentElement.append(processButton);
            });
        }
        if (page === 'payments' && role === 'student') {
            const ownRefunds = data.refunds.filter((refund) => refund.student === currentPerson().name);
            const ownPayments = data.payments.filter((payment) => payment.student === currentPerson().name);
            ownPayments.forEach((payment, index) => {
                if (payment.status !== 'partially_refunded') return;
                const row = content.querySelectorAll('.app-table tbody tr')[index];
                if (!row) return;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-outline-danger btn-sm ms-1';
                button.dataset.demoAction = 'request-refund';
                button.dataset.id = payment.id;
                button.textContent = 'Request remaining refund';
                row.cells[row.cells.length - 1]?.append(button);
            });
            content.insertAdjacentHTML('beforeend', `<section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>My refund requests</h2><p>Refund status is a sample preview and is not connected to a payment provider.</p></div></div>${ownRefunds.length ? `<div class="table-responsive"><table class="table app-table"><thead><tr><th>Reference</th><th>Project</th><th>Amount</th><th>Status</th><th>Reason</th></tr></thead><tbody>${ownRefunds.map((refund) => `<tr><td>${esc(refund.id)}</td><td>${esc(refund.project)}</td><td>${money(refund.amount)}</td><td>${status(refund.status)}</td><td>${esc(refund.reason)}</td></tr>`).join('')}</tbody></table></div>` : '<div class="demo-empty">No refund requests yet.</div>'}</section>`);
        }
        if (page === 'settings' && isSuperAdmin()) {
            content.insertAdjacentHTML('beforeend', `<section class="panel-card mt-4"><div class="demo-heading-row"><div><h2>SMS preview log</h2><p>Messages are not sent from this browser.</p></div></div>${data.broadcasts.length ? `<div class="category-list">${data.broadcasts.map((item) => `<div class="category-row"><div><strong>${esc(item.audience)} · ${esc(item.date)}</strong><span>${esc(item.message)}</span></div><span class="status-badge status-secondary">Preview only</span></div>`).join('')}</div>` : '<div class="demo-empty">No message previews yet.</div>'}</section>`);
        }
        if (page === 'users' && isAdmin()) {
            data.users.forEach((person, index) => {
                if (person.status !== 'pending') return;
                const row = content.querySelectorAll('.app-table tbody tr')[index];
                if (!row) return;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-outline-primary ms-1';
                button.dataset.demoAction = 'generate-setup-link';
                button.dataset.id = person.id;
                button.textContent = 'Generate setup link';
                row.cells[row.cells.length - 1]?.append(button);
            });
        }
        if (page === 'project' && !isAdmin()) {
            content.querySelector('[data-demo-form="milestone"]')?.remove();
        }
        if (page === 'project' && role !== 'developer') {
            content.querySelectorAll('[data-demo-action="toggle-milestone"]').forEach((button) => button.remove());
        }
        if (page === 'project' && role === 'student') {
            const unread = data.notifications.filter((item) => !item.read);
            if (unread.length) {
                unread.forEach((item) => { item.read = true; });
                save();
            }
        }
        document.title = `${document.querySelector('.topbar-heading strong')?.textContent || 'Workspace'} · Student Project Tracking System`;
        bindFilters();
    };
    const bindFilters = () => {
        document.querySelectorAll('[data-demo-filter]').forEach((input) => input.addEventListener('input', () => {
            const term = input.value.toLowerCase();
            document.querySelectorAll('[data-project-table] tr,[data-demo-filter] ~ .table-responsive tbody tr').forEach((row) => row.classList.toggle('d-none', !row.textContent.toLowerCase().includes(term)));
        }));
        const updateEstimate = () => {
            const form = document.querySelector('[data-demo-form="new-project"]');
            if (!form) return;
            const selectedPackage = data.packages.find((item) => item.id === Number(form.elements.package.value));
            const addonTotal = [...form.querySelectorAll('[data-demo-addon-price]:checked')].reduce((sum, input) => sum + Number(input.dataset.demoAddonPrice), 0);
            let total = (selectedPackage?.price || 0) + addonTotal;
            const discount = data.discounts.find((item) => item.id === Number(form.elements.discount?.value));
            if (discount?.status === 'active') total = Math.max(0, total - (discount.type === 'percentage' ? Math.round(total * discount.value / 100) : discount.value));
            const estimate = form.querySelector('[data-demo-estimate]');
            const deposit = form.querySelector('[data-demo-deposit]');
            if (estimate) estimate.textContent = money(total);
            const depositPercent = selectedPackage?.plan === 'full' ? 100 : Number(selectedPackage?.depositPercent || 50);
            if (deposit) deposit.textContent = money(Math.round(total * depositPercent / 100));
        };
        document.querySelectorAll('[data-demo-package],[data-demo-addon-price],[data-demo-discount]').forEach((input) => input.addEventListener('change', updateEstimate));
        updateEstimate();
    };
    const appendActivity = (title, detail) => {
        data.activity.unshift({ title, detail: `${detail} · just now`, icon: 'fa-bolt' });
        data.notifications.unshift({ title, body: detail, date: 'Just now', read: false });
        save();
    };
    const logProjectUpdate = (project, text, visibility = 'public') => {
        project.timeline ||= [];
        project.timeline.push({
            actor: currentPerson().name,
            visibility,
            text,
            date: new Date().toLocaleString(),
        });
        data.activity.unshift({ title: visibility === 'internal' ? 'Internal project note' : 'Project update', detail: `${project.title} · just now`, icon: visibility === 'internal' ? 'fa-lock' : 'fa-comment' });
        if (visibility !== 'internal') {
            data.notifications.unshift({ title: 'Project update', body: `${project.title}: ${text}`, date: 'Just now', read: false });
        }
        save();
    };
    const packageEditorFields = (item = {}) => [
        { name: 'name', label: 'Package name', value: item.name || '', required: true },
        { name: 'category', label: 'Category', type: 'select', value: item.category || data.categories.find((category) => category.status === 'active')?.name || '', required: true, options: data.categories.filter((category) => category.status === 'active').map((category) => ({ value: category.name, label: category.name })) },
        { name: 'price', label: 'Price (GH₵)', type: 'number', min: 1, value: String(item.price || ''), required: true },
        { name: 'days', label: 'Estimated delivery days', type: 'number', min: 1, value: String(item.days || 21), required: true },
        { name: 'description', label: 'Package scope and description', type: 'textarea', rows: 3, value: item.description || '', required: true },
        { name: 'plan', label: 'Payment plan', type: 'select', value: item.plan || 'deposit', required: true, options: [{ value: 'deposit', label: 'Deposit then balance' }, { value: 'full', label: 'Full payment before work starts' }] },
        { name: 'depositPercent', label: 'Deposit percentage', type: 'number', min: 1, max: 100, value: String(item.depositPercent || 50), required: true },
        { name: 'correctionRounds', label: 'Included correction rounds', type: 'number', min: 0, max: 20, value: String(item.correctionRounds ?? 2), required: true },
        { name: 'milestones', label: 'Milestones (one per line)', type: 'textarea', rows: 4, value: (item.milestones || []).join('\n'), required: true },
    ];
    const applyPackageForm = (item, values) => {
        const price = Number(values.price);
        const days = Number(values.days);
        const depositPercent = Number(values.depositPercent);
        const correctionRounds = Number(values.correctionRounds);
        const milestones = values.milestones.split(/\r?\n/).map((title) => title.trim()).filter(Boolean);
        if (!values.name.trim() || !values.description.trim() || price <= 0 || days <= 0 || depositPercent < 1 || depositPercent > 100 || correctionRounds < 0 || milestones.length === 0) {
            notify('Complete the package details and add at least one milestone.', true);
            return false;
        }
        Object.assign(item, {
            name: values.name.trim(),
            category: values.category,
            price: Math.round(price),
            days: Math.round(days),
            description: values.description.trim(),
            plan: values.plan,
            depositPercent: values.plan === 'full' ? 100 : Math.round(depositPercent),
            correctionRounds: Math.round(correctionRounds),
            milestones,
        });
        return true;
    };
    const makeFileRecord = (file, kind) => {
        if (!file || file.size === 0) return null;
        const extension = file.name.split('.').pop().toLowerCase();
        if (!['pdf', 'docx', 'png', 'jpg', 'jpeg', 'webp'].includes(extension)) {
            notify('Choose a PDF, DOCX or common image file.', true);
            return null;
        }
        if (file.size > 20 * 1024 * 1024) {
            notify('Files must be 20 MB or smaller.', true);
            return null;
        }
        const sizeLabel = file.size < 1024 * 1024 ? `${Math.max(1, Math.round(file.size / 1024))} KB` : `${(file.size / (1024 * 1024)).toFixed(1)} MB`;
        return { name: file.name, kind, size: file.size, sizeLabel, actor: currentPerson().name, date: new Date().toISOString().slice(0, 10) };
    };
    const recordCommission = (project, payment) => {
        if (!project.referrer || data.commissions.some((item) => item.payment === payment.id)) return;
        const rule = data.commissionRules.find((item) => item.status === 'active');
        if (!rule) return;
        const amount = rule.type === 'percentage' ? Math.round(payment.amount * Number(rule.value) / 100) : Math.round(Number(rule.value));
        if (amount <= 0) return;
        data.commissions.unshift({ id: Date.now(), referrer: project.referrer, student: project.student, project: project.title, payment: payment.id, amount, status: 'pending', ruleId: rule.id, createdAt: Date.now() });
    };
    const commissionEligible = (item) => !item.createdAt || Date.now() >= item.createdAt + Number(data.settings.commissionHoldDays || 0) * 86400000;

    document.addEventListener('change', (event) => {
        if (event.target.matches('[data-demo-role]')) {
            role = event.target.value;
            activeUserId = null;
            localStorage.removeItem(userKey);
            localStorage.setItem(roleKey, role);
            render();
            notify(`Previewing as ${roleLabels[role]}.`);
        }
    });
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-demo-action],[data-demo-reset]');
        if (!button) return;
        if (button.hasAttribute('data-demo-reset')) {
            localStorage.removeItem(storageKey);
            data = clone(initialData);
            render();
            notify('Demo data restored to its sample state.');
            return;
        }
        const id = button.dataset.id;
        const project = data.projects.find((item) => item.id === Number(id?.split(':')[0]));
        switch (button.dataset.demoAction) {
            case 'toggle-theme':
                localStorage.setItem(themeKey, localStorage.getItem(themeKey) === 'dark' ? 'light' : 'dark');
                render();
                break;
            case 'advance-project':
                if (project) {
                    const statuses = ['pending_payment', 'paid', 'assigned', 'in_progress', 'in_review', 'delivered'];
                    project.status = statuses[(statuses.indexOf(project.status) + 1) % statuses.length];
                    project.progress = Math.min(100, project.progress + 12);
                    project.milestones.find((item) => !item.done)?.done && (project.progress = Math.min(100, project.progress + 8));
                    appendActivity('Project progress updated', `${project.title} is now ${project.status.replaceAll('_', ' ')}.`);
                    render();
                    notify('Project progress updated in this browser.');
                }
                break;
            case 'add-update': {
                const values = await showFormDialog('Add a project update', [{ name: 'note', label: 'Update', type: 'textarea', placeholder: 'Share progress with the project team', required: true }], 'Add update');
                if (values?.note.trim()) {
                    appendActivity('Progress update added', values.note.trim());
                    notify('Update added to demo activity.');
                }
                break;
            }
            case 'demo-upload':
                notify('File upload is a visual preview; connect a backend to store files.');
                break;
            case 'toggle-package': {
                const item = data.packages.find((entry) => entry.id === Number(id));
                if (item) item.status = item.status === 'active' ? 'hidden' : 'active';
                save(); render(); notify('Package visibility updated.');
                break;
            }
            case 'add-category': {
                const values = await showFormDialog('Add project category', [{ name: 'name', label: 'Category name', required: true }], 'Add category');
                if (values?.name.trim()) { data.categories.push({ id: Date.now(), name: values.name.trim(), status: 'active' }); save(); render(); notify('Category added.'); }
                break;
            }
            case 'edit-category': {
                const item = data.categories.find((entry) => entry.id === Number(id));
                const values = item && await showFormDialog('Edit project category', [{ name: 'name', label: 'Category name', value: item.name, required: true }], 'Save changes');
                if (values?.name.trim()) { item.name = values.name.trim(); save(); render(); notify('Category updated.'); }
                break;
            }
            case 'toggle-category': {
                const item = data.categories.find((entry) => entry.id === Number(id));
                if (item) item.status = item.status === 'active' ? 'hidden' : 'active';
                save(); render(); notify('Category visibility updated.');
                break;
            }
            case 'add-addon': {
                const values = await showFormDialog('Add an optional service', [{ name: 'name', label: 'Service name', required: true }, { name: 'description', label: 'Description', type: 'textarea', required: true }, { name: 'price', label: 'Price (GH₵)', type: 'number', min: 1, value: '10000', required: true }], 'Add service');
                if (values?.name.trim() && values.description.trim() && Number(values.price) > 0) { data.addons.push({ id: Date.now(), name: values.name.trim(), description: values.description.trim(), price: Number(values.price), status: 'active' }); save(); render(); notify('Add-on service created.'); }
                break;
            }
            case 'edit-addon': {
                const item = data.addons.find((entry) => entry.id === Number(id));
                if (item) {
                    const values = await showFormDialog('Edit optional service', [{ name: 'name', label: 'Service name', value: item.name, required: true }, { name: 'description', label: 'Description', type: 'textarea', value: item.description, required: true }, { name: 'price', label: 'Price (GH₵)', type: 'number', min: 1, value: String(item.price), required: true }], 'Save changes');
                    if (values?.name.trim() && values.description.trim() && Number(values.price) > 0) { item.name = values.name.trim(); item.description = values.description.trim(); item.price = Number(values.price); save(); render(); notify('Add-on updated.'); }
                }
                break;
            }
            case 'toggle-addon': {
                const item = data.addons.find((entry) => entry.id === Number(id));
                if (item) item.status = item.status === 'active' ? 'hidden' : 'active';
                save(); render(); notify('Add-on visibility updated.');
                break;
            }
            case 'add-discount': {
                const values = await showFormDialog('Create discount code', [
                    { name: 'code', label: 'Discount code', required: true },
                    { name: 'type', label: 'Discount type', type: 'select', value: 'percentage', required: true, options: [{ value: 'percentage', label: 'Percentage' }, { value: 'fixed', label: 'Fixed amount (GH₵)' }] },
                    { name: 'value', label: 'Discount value', type: 'number', min: 0.01, value: '10', required: true },
                    { name: 'limit', label: 'Maximum uses (0 for unlimited)', type: 'number', min: 0, value: '25' },
                ], 'Create discount');
                const value = Number(values?.value);
                const limit = Number(values?.limit || 0);
                if (values?.code.trim() && value > 0 && (values.type !== 'percentage' || value <= 100) && limit >= 0) {
                    if (data.discounts.some((item) => item.code.toUpperCase() === values.code.trim().toUpperCase())) { notify('That discount code already exists.', true); break; }
                    data.discounts.push({ id: Date.now(), code: values.code.trim().toUpperCase(), type: values.type, value, limit, used: 0, status: 'active' });
                    save(); render(); notify('Discount code created.');
                }
                break;
            }
            case 'toggle-discount': {
                const item = data.discounts.find((entry) => entry.id === Number(id));
                if (item) item.status = item.status === 'active' ? 'inactive' : 'active';
                save(); render(); notify('Discount status updated.');
                break;
            }
            case 'end-assignment': {
                if (!isAdmin()) { notify('Only an administrator can end a project assignment.', true); break; }
                const [projectId, assignmentIndex] = id.split(':').map(Number);
                const targetProject = data.projects.find((item) => item.id === projectId);
                const assignment = targetProject?.assignments?.[assignmentIndex];
                if (!targetProject || !assignment || !['pending', 'accepted'].includes(assignment.status)) break;
                const values = await showFormDialog('End developer assignment', [{ name: 'reason', label: 'Reason for reassignment', type: 'textarea', required: true, placeholder: 'Briefly record why this assignment is ending.' }], 'End assignment');
                if (!values?.reason.trim()) break;
                assignment.status = 'ended';
                assignment.endedDate = new Date().toISOString().slice(0, 10);
                if (assignment.role === 'lead') {
                    if (targetProject.assignment) targetProject.assignment.status = 'ended';
                    targetProject.developer = 'Not assigned';
                    targetProject.status = targetProject.paid >= requiredPayment(targetProject) ? 'paid' : 'pending_payment';
                }
                logProjectUpdate(targetProject, `Assignment ended for ${assignment.developer}: ${values.reason.trim()}`, 'internal');
                appendActivity('Developer assignment ended', `${assignment.developer} · ${targetProject.title}`);
                save(); render(); notify('Assignment history updated. You can now assign a replacement.');
                break;
            }
            case 'toggle-commission-rule': {
                if (!isAdmin()) { notify('Only an administrator can manage commission rules.', true); break; }
                const item = data.commissionRules.find((rule) => rule.id === Number(id));
                if (item) {
                    if (item.status !== 'active') data.commissionRules.forEach((rule) => { rule.status = 'inactive'; });
                    item.status = item.status === 'active' ? 'inactive' : 'active';
                }
                save(); render(); notify('Commission rule status updated.');
                break;
            }
            case 'assign-project':
                if (project) {
                    const developers = data.users.filter((person) => person.role === 'developer' && person.status === 'active');
                    if (project.paid < requiredPayment(project)) { notify(`Record at least ${money(requiredPayment(project))} before assigning a developer.`, true); break; }
                    if (!developers.length) { notify('Add an active developer account before assigning this project.', true); break; }
                    const activeLead = project.assignments.find((assignment) => assignment.role === 'lead' && ['pending', 'accepted'].includes(assignment.status));
                    const assignmentRole = activeLead ? 'support' : 'lead';
                    const workload = (developer) => data.projects.filter((item) => item !== project && item.assignments?.some((assignment) => assignment.developer === developer.name && assignment.status === 'accepted')).length;
                    const values = await showFormDialog(`${activeLead ? 'Add support developer' : 'Assign lead developer'} · ${project.title}`, [
                        { name: 'developer', label: 'Developer', type: 'select', required: true, options: developers.map((person) => ({ value: person.name, label: `${person.name} · ${workload(person)} active project${workload(person) === 1 ? '' : 's'}` })) },
                    ], activeLead ? 'Assign support' : 'Assign lead', `Current assignment: ${activeLead?.developer || 'No lead developer'}. Only paid projects can be assigned.`);
                    if (values?.developer) {
                        const duplicate = project.assignments.some((assignment) => assignment.developer === values.developer && assignment.status !== 'ended');
                        if (duplicate) { notify('This developer is already assigned to the project.', true); break; }
                        const assignment = { role: assignmentRole, developer: values.developer, status: 'pending', date: new Date().toLocaleDateString('en-GB') };
                        project.assignments.push(assignment);
                        if (assignmentRole === 'lead') project.assignment = assignment;
                        if (!activeLead) project.developer = values.developer;
                        project.status = 'assigned';
                        logProjectUpdate(project, `${values.developer} was assigned as ${assignmentRole} developer.`, 'public');
                        render(); notify('Assignment request added to the developer queue.');
                    }
                }
                break;
            case 'pay-demo':
                if (project) {
                    const balance = Math.max(0, project.total - project.paid);
                    if (!balance) { notify('This project has no remaining balance.', true); break; }
                    const deposit = project.paymentPlan === 'full' ? balance : Math.min(balance, Math.max(1, Math.round(project.total * (project.depositPercent || 50) / 100) - project.paid));
                    const values = await showFormDialog(`Sample payment · ${project.title}`, [
                        { name: 'amount', label: 'Amount in GH₵', type: 'number', min: 1, max: balance, value: String(deposit), required: true },
                        { name: 'method', label: 'Sample payment method', type: 'select', value: 'Sample Paystack', required: true, options: [{ value: 'Sample Paystack', label: 'Paystack (preview only)' }, { value: 'Bank transfer', label: 'Bank transfer (mark as sample payment)' }] },
                    ], 'Record sample payment', 'This only updates the browser preview. No payment is processed.');
                    const amount = Math.round(Number(values?.amount));
                    if (values && amount > 0 && amount <= balance) {
                        const payment = { id: `DEMO-${Date.now()}`, project: project.title, student: project.student, projectId: project.id, amount, method: values.method, status: 'successful', date: new Date().toISOString().slice(0, 10) };
                        project.paid += amount;
                        if (project.status === 'pending_payment' && project.paid >= requiredPayment(project)) project.status = 'paid';
                        data.payments.unshift(payment);
                        recordCommission(project, payment);
                        logProjectUpdate(project, `A sample payment of ${money(amount)} was recorded. Remaining balance: ${money(project.total - project.paid)}.`, 'public');
                        render(); notify('Sample payment saved in this browser; no funds were processed.');
                    } else if (values) notify('Enter a valid amount within the project balance.', true);
                }
                break;
            case 'accept-assignment':
            case 'decline-assignment': {
                const assignment = project?.assignments?.find((item) => item.developer === currentPerson().name && item.status === 'pending');
                if (project && role === 'developer' && assignment) {
                    if (button.dataset.demoAction === 'decline-assignment') {
                        const values = await showFormDialog('Decline project assignment', [{ name: 'reason', label: 'Reason for declining', type: 'textarea', required: true, placeholder: 'Briefly explain why you cannot take this project.' }], 'Decline assignment');
                        if (!values?.reason.trim()) break;
                        assignment.status = 'declined';
                        if (assignment.role === 'lead') {
                            if (project.assignment) project.assignment.status = 'declined';
                            project.developer = 'Not assigned';
                            project.status = project.paid > 0 ? 'paid' : 'pending_payment';
                        }
                        logProjectUpdate(project, `Assignment declined: ${values.reason.trim()}`, 'internal');
                        notify('Assignment declined; the project is back in the admin queue.');
                    } else {
                        assignment.status = 'accepted';
                        if (assignment.role === 'lead') {
                            if (project.assignment) project.assignment.status = 'accepted';
                            project.developer = currentPerson().name;
                        }
                        project.status = 'in_progress';
                        logProjectUpdate(project, `${currentPerson().name} accepted the project assignment.`, 'public');
                        notify('Assignment accepted.');
                    }
                    render();
                }
                break;
            }
            case 'cancel-project':
                if (project && role === 'student' && project.student === currentPerson().name && project.paid === 0 && project.status === 'pending_payment') {
                    const confirmed = await showFormDialog('Cancel project request', [{ name: 'confirm', label: 'Type CANCEL to confirm', required: true, placeholder: 'CANCEL' }], 'Cancel request', 'This is available only before any payment is recorded.');
                    if (confirmed?.confirm.trim().toUpperCase() === 'CANCEL') {
                        project.status = 'cancelled';
                        logProjectUpdate(project, 'The student cancelled this request before payment.', 'public');
                        render(); notify('Project request cancelled.');
                    }
                }
                break;
            case 'confirm-delivery':
                if (project && role === 'student' && project.status === 'delivered' && project.paid >= project.total) {
                    project.status = 'completed';
                    logProjectUpdate(project, 'The student confirmed delivery.', 'public');
                    render(); notify('Delivery confirmed.');
                }
                break;
            case 'request-correction':
                if (project && role === 'student' && project.status === 'delivered' && project.correctionsUsed < project.correctionRounds) {
                    const values = await showFormDialog('Request project corrections', [{ name: 'details', label: 'What needs to be corrected?', type: 'textarea', required: true, placeholder: 'Describe the changes clearly.' }], 'Submit correction request');
                    if (values?.details.trim()) {
                        project.correctionsUsed += 1;
                        project.status = 'in_review';
                        logProjectUpdate(project, `Correction ${project.correctionsUsed} of ${project.correctionRounds} requested: ${values.details.trim()}`, 'public');
                        render(); notify('Correction request added to the project timeline.');
                    }
                }
                break;
            case 'send-for-review':
                if (project && role === 'developer' && project.assignment?.developer === currentPerson().name && isAssignedDeveloper(project) && project.milestones.every((item) => item.done)) {
                    project.status = 'in_review';
                    logProjectUpdate(project, 'The developer submitted completed work for student review.', 'public');
                    render(); notify('Project submitted for review.');
                }
                break;
            case 'mark-delivered':
                if (project && isAdmin() && project.status === 'in_review') {
                    project.status = 'delivered';
                    logProjectUpdate(project, 'The administrator approved project delivery.', 'public');
                    render(); notify('Project marked delivered.');
                }
                break;
            case 'download-file': {
                if (!project) break;
                const file = project.files?.[Number(id.split(':')[1])];
                if (!file) break;
                if (file.kind === 'Deliverable' && project.paid < project.total) {
                    notify('Pay the remaining project balance before accessing deliverables.', true);
                    break;
                }
                notify('This preview stores file details only, not the original file content.', true);
                break;
            }
            case 'mark-commission-paid': {
                const item = data.commissions.find((commission) => commission.id === Number(id));
                if (item && isAdmin() && item.status === 'approved') {
                    item.status = 'paid';
                    item.paidAt = new Date().toISOString().slice(0, 10);
                    appendActivity('Commission payout recorded', `${money(item.amount)} paid to ${item.referrer}.`);
                    render(); notify('Sample commission payout recorded.');
                }
                break;
            }
            case 'toggle-milestone': {
                const [projectId, index] = id.split(':').map(Number);
                const targetProject = data.projects.find((item) => item.id === projectId);
                if (role !== 'developer' || !targetProject || !isAssignedDeveloper(targetProject)) { notify('Only an assigned developer can update project milestones.', true); break; }
                const milestone = targetProject?.milestones[index];
                if (milestone) { milestone.done = !milestone.done; const doneCount = targetProject.milestones.filter((item) => item.done).length; targetProject.progress = Math.round(doneCount / targetProject.milestones.length * 100); appendActivity('Milestone updated', `${milestone.title} marked ${milestone.done ? 'complete' : 'upcoming'}.`); render(); notify('Milestone updated in this browser.'); }
                break;
            }
            case 'edit-package': {
                const item = data.packages.find((entry) => entry.id === Number(id));
                if (!item) break;
                const values = await showFormDialog('Edit project package', packageEditorFields(item), 'Save package');
                if (values && applyPackageForm(item, values)) { save(); render(); notify('Package scope, payment plan and milestones updated. Existing project prices remain unchanged.'); }
                break;
            }
            case 'add-package': {
                const draft = { id: Date.now(), status: 'active', milestones: [] };
                const values = await showFormDialog('Create a project package', packageEditorFields(draft), 'Create package');
                if (values && applyPackageForm(draft, values)) { data.packages.push(draft); save(); render(); notify('Project package created in this browser.'); }
                break;
            }
            case 'toggle-user': {
                const person = data.users.find((entry) => entry.id === Number(id));
                if (person) person.status = person.status === 'active' ? 'inactive' : 'active';
                save();
                render(); notify('Account status changed in this page preview.');
                break;
            }
            case 'invite-user':
                {
                    if (!isAdmin()) { notify('Only an administrator can invite a workspace member.', true); break; }
                    const roles = [{ value: 'student', label: 'Student' }, { value: 'developer', label: 'Developer' }, { value: 'referrer', label: 'Referrer' }];
                    if (isSuperAdmin()) roles.push({ value: 'admin', label: 'Administrator' });
                    const values = await showFormDialog('Invite a workspace member', [
                        { name: 'email', label: 'Email address', type: 'email', required: true },
                        { name: 'name', label: 'Full name', value: 'New team member', required: true },
                        { name: 'role', label: 'Workspace role', type: 'select', value: 'student', required: true, options: roles },
                    ], 'Add member');
                    if (values?.email.trim()) {
                        if (data.users.some((person) => person.email.toLowerCase() === values.email.trim().toLowerCase())) { notify('An account already uses that email address.', true); break; }
                        data.users.push({ id: Date.now(), name: values.name.trim(), email: values.email.trim(), phone: 'Not provided', role: values.role, status: 'pending' });
                        save(); render(); notify('Sample account added. No email was sent.');
                    }
                }
                break;
            case 'generate-setup-link': {
                if (!isAdmin()) { notify('Only an administrator can generate account setup links.', true); break; }
                const person = data.users.find((item) => item.id === Number(id) && item.status === 'pending');
                if (!person) break;
                const token = window.crypto?.randomUUID ? window.crypto.randomUUID() : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
                data.accountSetupTokens = (data.accountSetupTokens || []).filter((item) => item.userId !== person.id || item.used);
                data.accountSetupTokens.push({ token, userId: person.id, expiresAt: Date.now() + 24 * 60 * 60 * 1000, used: false });
                save();
                const setupLink = `${location.origin}${location.pathname}?page=setup-account&token=${encodeURIComponent(token)}`;
                await showFormDialog('Account setup link', [{ name: 'url', label: 'Copy this one-time link', type: 'url', value: setupLink }], 'Done', 'Valid for 24 hours in this browser preview. No SMS or email was sent.');
                break;
            }
            case 'delete-template':
                data.templates.splice(Number(id), 1);
                save(); render(); notify('Sample message template removed.');
                break;
            case 'edit-discount': {
                const item = data.discounts.find((entry) => entry.id === Number(id));
                const values = item && await showFormDialog('Edit discount value', [{ name: 'value', label: item.type === 'percentage' ? 'Percent discount' : 'Amount (GH₵)', type: 'number', min: 0.01, max: item.type === 'percentage' ? 100 : undefined, value: String(item.value), required: true }], 'Save changes');
                const value = Number(values?.value);
                if (item && value > 0) { item.value = value; save(); render(); notify('Discount value updated.'); }
                break;
            }
            case 'resolve-refund': {
                const refund = data.refunds.find((item) => item.id === id);
                const confirmed = refund && await showFormDialog('Resolve refund request', [{ name: 'note', label: 'Reconciliation note', type: 'textarea', placeholder: 'Confirm you checked the payment provider', required: true }], 'Mark failed', 'Only use this action after confirming the refund was not processed.');
                if (refund && confirmed?.note.trim()) { refund.status = 'failed'; refund.reason = `${refund.reason} · Reconciled: ${confirmed.note.trim()}`; save(); render(); notify('Demo refund marked failed.'); }
                break;
            }
            case 'mark-refund-processed': {
                if (!isAdmin()) { notify('Only an administrator can record a refund.', true); break; }
                const refund = data.refunds.find((item) => item.id === id && item.status === 'pending');
                const confirmed = refund && await showFormDialog('Record completed refund', [{ name: 'note', label: 'Provider reconciliation note', type: 'textarea', required: true, placeholder: 'Reference or note from the payment provider' }], 'Record refund', 'This changes sample totals only; it does not initiate a real refund.');
                const payment = refund && data.payments.find((item) => item.id === refund.payment);
                if (!refund || !payment || !confirmed?.note.trim()) break;
                const refundedBefore = Number(payment.refunded || 0);
                const remaining = Math.max(0, payment.amount - refundedBefore);
                if (refund.amount > remaining) { notify('The refund exceeds the payment amount still available.', true); break; }
                refund.status = 'refunded';
                refund.reason = `${refund.reason} · Recorded: ${confirmed.note.trim()}`;
                payment.refunded = refundedBefore + refund.amount;
                payment.status = payment.refunded >= payment.amount ? 'refunded' : 'partially_refunded';
                const targetProject = data.projects.find((item) => item.id === payment.projectId) || data.projects.find((item) => item.title === payment.project);
                if (targetProject) {
                    targetProject.paid = Math.max(0, targetProject.paid - refund.amount);
                    if (!hasActiveLead(targetProject) && targetProject.paid < requiredPayment(targetProject) && !['cancelled', 'delivered', 'completed'].includes(targetProject.status)) {
                        targetProject.status = 'pending_payment';
                    }
                }
                const commission = data.commissions.find((item) => item.payment === payment.id && item.amount > 0 && !item.reversalFor);
                if (commission) {
                    const targetReversal = Math.min(commission.amount, Math.round(commission.amount * payment.refunded / payment.amount));
                    const recordedReversal = data.commissions.filter((item) => item.reversalFor === commission.id).reduce((sum, item) => sum + Math.abs(item.amount), 0);
                    const reversal = targetReversal - recordedReversal;
                    if (reversal > 0) data.commissions.unshift({ id: Date.now(), referrer: commission.referrer, student: commission.student, project: commission.project, payment: payment.id, amount: -reversal, status: 'reversed', reversalFor: commission.id });
                    if (targetReversal >= commission.amount) commission.status = 'reversed';
                }
                appendActivity('Refund recorded', `${money(refund.amount)} refunded for ${payment.project}; associated commission reversal recorded where applicable.`);
                save(); render(); notify('Sample refund and related totals recorded.');
                break;
            }
            case 'request-refund': {
                const payment = data.payments.find((item) => item.id === id);
                if (payment) {
                    const available = payment.amount - Number(payment.refunded || 0);
                    const values = available > 0 && await showFormDialog('Request a refund', [{ name: 'amount', label: 'Refund amount (GH₵)', type: 'number', min: 1, max: available, value: String(available), required: true }, { name: 'reason', label: 'Reason', type: 'textarea', required: true }], 'Submit request');
                    const amount = Number(values?.amount);
                    if (amount > 0 && amount <= available) {
                        data.refunds.unshift({ id: `REF-DEMO-${Date.now()}`, payment: payment.id, project: payment.project, student: payment.student, amount: Math.round(amount), status: 'pending', reason: values.reason.trim() || 'Student refund request' });
                        appendActivity('Refund request submitted', `${money(amount)} refund requested for ${payment.project}.`);
                        render(); notify('Refund request added to the demo ledger.');
                    }
                }
                break;
            }
            case 'approve-commission': {
                const item = data.commissions.find((commission) => commission.id === Number(id));
                if (!isAdmin()) { notify('Only an administrator can approve commissions.', true); break; }
                if (item?.status !== 'pending' || !commissionEligible(item)) { notify('This commission is still in its configured hold period.', true); break; }
                item.status = 'approved';
                save(); render(); notify('Commission approved in the demo ledger.');
                break;
            }
            case 'read-all':
                data.notifications.forEach((item) => { item.read = true; });
                save(); render(); notify('Notifications marked as read.');
                break;
            case 'read-notice': {
                const item = data.notifications[Number(id)];
                if (item) item.read = true;
                save(); render(); notify('Notification marked as read.');
                break;
            }
            case 'copy':
                {
                    const value = button.dataset.value || '';
                    if (!value) { notify('This account does not have a referral link enabled.', true); break; }
                    if (!navigator.clipboard?.writeText) { notify('Clipboard access is unavailable; copy the referral link from the field.'); break; }
                    navigator.clipboard.writeText(value).then(() => notify('Referral link copied.')).catch(() => notify('Clipboard access is unavailable; copy the referral link from the field.'));
                }
                break;
            case 'receipt':
                {
                    const payment = data.payments.find((item) => item.id === id);
                    if (!payment) break;
                    const receipt = `<html><head><title>Payment receipt ${esc(payment.id)}</title><style>body{font:16px Arial,sans-serif;max-width:680px;margin:48px auto;color:#18243a}h1{color:#12264a}hr{border:0;border-top:1px solid #ddd;margin:24px 0}.row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #eee}.amount{font-size:24px;font-weight:bold;color:#12264a}</style></head><body><h1>Crownpeak</h1><p>Student Project Tracking System · Payment receipt</p><hr><div class="row"><span>Reference</span><strong>${esc(payment.id)}</strong></div><div class="row"><span>Project</span><strong>${esc(payment.project)}</strong></div><div class="row"><span>Student</span><strong>${esc(payment.student)}</strong></div><div class="row"><span>Payment method</span><strong>${esc(payment.method)}</strong></div><div class="row"><span>Date</span><strong>${esc(payment.date)}</strong></div><div class="row"><span>Status</span><strong>${esc(payment.status)}</strong></div><p class="amount">${money(payment.amount)}</p><p>This receipt is generated from a local front-end preview and is not proof of a processed payment.</p></body></html>`;
                    const url = URL.createObjectURL(new Blob([receipt], { type: 'text/html;charset=utf-8' }));
                    const anchor = document.createElement('a');
                    anchor.href = url;
                    anchor.download = `crownpeak-receipt-${String(payment.id).replace(/[^a-z0-9-]/gi, '-')}.html`;
                    anchor.click();
                    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
                    notify('Printable sample receipt downloaded.');
                }
                break;
            case 'record-payment': {
                if (!isAdmin()) { notify('Only an administrator can record a manual payment.', true); break; }
                const eligible = data.projects.filter((item) => item.total > item.paid && item.status !== 'cancelled');
                if (!eligible.length) { notify('There are no project balances to record.', true); break; }
                const item = eligible[0];
                const values = await showFormDialog('Record a manual payment', [
                    { name: 'project', label: 'Project', type: 'select', value: String(item.id), required: true, options: eligible.map((entry) => ({ value: String(entry.id), label: `${entry.title} · balance ${money(entry.total - entry.paid)}` })) },
                    { name: 'amount', label: `Amount (GH₵) · ${item.title}`, type: 'number', min: 1, max: item.total - item.paid, value: String(item.total - item.paid), required: true },
                    { name: 'method', label: 'Payment method', value: 'Bank transfer', required: true },
                    { name: 'reference', label: 'Payment reference', required: true },
                ], 'Record payment', 'For preview only. Confirm the provider record before entering a real manual payment in the backend.');
                const targetProject = data.projects.find((entry) => entry.id === Number(values?.project));
                const amount = Number(values?.amount);
                const reference = values?.reference.trim();
                if (targetProject && values && amount > 0 && amount <= targetProject.total - targetProject.paid && reference && !data.payments.some((payment) => payment.id === reference)) {
                    const payment = { id: reference, project: targetProject.title, student: targetProject.student, projectId: targetProject.id, amount: Math.round(amount), method: values.method.trim(), status: 'successful', date: new Date().toISOString().slice(0, 10) };
                    data.payments.unshift(payment);
                    targetProject.paid += payment.amount;
                    if (targetProject.status === 'pending_payment' && targetProject.paid >= requiredPayment(targetProject)) targetProject.status = 'paid';
                    recordCommission(targetProject, payment);
                    appendActivity('Manual payment recorded', `${money(payment.amount)} recorded for ${targetProject.title}.`);
                    render(); notify('Sample manual payment recorded. No funds were processed.');
                } else if (values) {
                    notify('Check the project balance, amount and unique payment reference.', true);
                }
                break;
            }
            case 'export':
                exportCsv();
                break;
        }
    });
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-demo-form]');
        if (!form) return;
        event.preventDefault();
        const fields = Object.fromEntries(new FormData(form).entries());
        switch (form.dataset.demoForm) {
            case 'new-project': {
                const selectedPackage = data.packages.find((item) => item.id === Number(fields.package));
                const selectedAddons = [...form.querySelectorAll('[data-demo-addon-price]:checked')];
                const addonIds = selectedAddons.map((input) => Number(input.value));
                const addonTotal = selectedAddons.reduce((sum, input) => sum + Number(input.dataset.demoAddonPrice), 0);
                let total = (selectedPackage?.price || 185000) + addonTotal;
                const discount = data.discounts.find((item) => item.id === Number(fields.discount));
                if (discount?.status === 'active') {
                    total = Math.max(0, total - (discount.type === 'percentage' ? Math.round(total * discount.value / 100) : discount.value));
                }
                const referral = data.users.find((person) => person.name === currentPerson().referredBy);
                const briefFile = makeFileRecord(form.elements.brief?.files?.[0], 'Project brief');
                if (form.elements.brief?.files?.[0] && !briefFile) break;
                if (discount?.status === 'active') {
                    discount.used += 1;
                    if (discount.limit && discount.used >= discount.limit) discount.status = 'inactive';
                }
                const created = {
                    id: Math.max(...data.projects.map((item) => item.id), 1000) + 1,
                    title: fields.title.trim(),
                    student: currentPerson().name,
                    package: selectedPackage?.name || 'Web Application',
                    category: selectedPackage?.category || 'Software',
                    status: 'pending_payment',
                    progress: 0,
                    total,
                    paid: 0,
                    addons: addonIds,
                    developer: 'Not assigned',
                    deadline: fields.deadline || new Date(Date.now() + Number(selectedPackage?.days || 30) * 86400000).toISOString().slice(0, 10),
                    createdAt: new Date().toISOString().slice(0, 10),
                    description: fields.description.trim(),
                    paymentPlan: selectedPackage?.plan || 'deposit',
                    depositPercent: selectedPackage?.depositPercent || 50,
                    correctionRounds: selectedPackage?.correctionRounds ?? 2,
                    correctionsUsed: 0,
                    referrer: referral?.name || '',
                    assignments: [],
                    updates: [],
                    files: briefFile ? [briefFile] : [],
                    milestones: (selectedPackage?.milestones || ['Request review', 'Project kickoff', 'Development', 'Testing and handover']).map((title) => ({ title, done: false }))
                };
                data.projects.unshift(created);
                appendActivity('New project request submitted', `${created.title} has been added to the demo workspace.`);
                save();
                notify('Project request submitted in this browser demo.');
                window.location.href = `index.php?page=project&id=${created.id}`;
                break;
            }
            case 'commission-rule': {
                if (!isAdmin()) { notify('Only an administrator can create commission rules.', true); break; }
                const value = Number(fields.value);
                const valid = fields.type === 'percentage' ? value > 0 && value <= 100 : value > 0;
                if (!valid) { notify('Enter a positive commission amount or a percentage up to 100%.', true); break; }
                data.commissionRules.forEach((rule) => { rule.status = 'inactive'; });
                data.commissionRules.unshift({ id: Date.now(), type: fields.type, value, status: 'active' });
                save(); render(); notify('Commission rule saved in this browser.');
                break;
            }
            case 'project-note': {
                const targetProject = data.projects.find((item) => item.id === Number(form.dataset.projectId));
                const canPost = isAdmin()
                    || (role === 'student' && targetProject?.student === currentPerson().name)
                    || (role === 'developer' && targetProject && isAssignedDeveloper(targetProject));
                if (!targetProject || !canPost || !fields.text?.trim()) {
                    notify('You do not have permission to post an update on this project.', true);
                    break;
                }
                const visibility = role === 'student' ? 'public' : (fields.visibility === 'internal' ? 'internal' : 'public');
                logProjectUpdate(targetProject, fields.text.trim(), visibility);
                appendActivity('Project update added', `${targetProject.title} · ${visibility === 'internal' ? 'Internal note' : 'Student-visible update'}`);
                save();
                render();
                notify('Project update saved in this browser.');
                break;
            }
            case 'project-file': {
                const targetProject = data.projects.find((item) => item.id === Number(form.dataset.projectId));
                const canUpload = isAdmin()
                    || (role === 'student' && targetProject?.student === currentPerson().name)
                    || (role === 'developer' && targetProject && isAssignedDeveloper(targetProject));
                if (!targetProject || !canUpload) {
                    notify('You do not have permission to add a file to this project.', true);
                    break;
                }
                let kind = fields.kind || 'Project brief';
                if (role === 'student') kind = 'Project brief';
                if (role === 'developer' && kind === 'Project brief') kind = 'Work in progress';
                const file = makeFileRecord(form.elements.file?.files?.[0], kind);
                if (!file) break;
                targetProject.files.push(file);
                appendActivity('Project file details added', `${file.name} · ${targetProject.title}`);
                save();
                render();
                notify('File details saved in this browser; the file itself was not uploaded.');
                break;
            }
            case 'settings':
                data.settings.responseHours = Number(fields.responseHours);
                data.settings.commissionHoldDays = Number(fields.commissionHoldDays);
                data.settings.admin2fa = form.elements.admin2fa.checked;
                save(); notify('Workspace settings saved in this browser.');
                break;
            case 'preferences':
                data.preferences.sms = form.elements.sms.checked;
                data.preferences.email = form.elements.email.checked;
                save(); notify('Message preferences saved.');
                break;
            case 'profile': {
                const person = currentPerson();
                if (fields.name) person.name = fields.name;
                if (fields.email) person.email = fields.email;
                if (fields.phone) person.phone = fields.phone;
                if (fields.bank_name !== undefined) {
                    if (!fields.bank_name.trim() || !fields.account_no.trim() || !fields.account_name.trim()) {
                        notify('Complete all payout details before saving.', true);
                        break;
                    }
                    data.payoutProfiles ||= {};
                    data.payoutProfiles[person.name] = { bankName: fields.bank_name.trim(), accountNumber: fields.account_no.trim(), accountName: fields.account_name.trim() };
                }
                save(); render(); notify('Profile saved in this browser.');
                break;
            }
            case 'broadcast':
                if (!fields.message?.trim()) { notify('Write an SMS message to preview it.', true); break; }
                data.broadcasts.unshift({ audience: fields.audience, message: fields.message.trim(), date: new Date().toLocaleString() });
                save(); render(); notify('Announcement preview added. No SMS was sent.');
                break;
            case 'template': {
                const template = { key: fields.key.trim(), channel: fields.channel, body: fields.body.trim() };
                const existing = data.templates.findIndex((item) => item.key === template.key && item.channel === template.channel);
                if (existing < 0) data.templates.unshift(template);
                else data.templates[existing] = template;
                save(); render(); notify(`Template "${template.key}" saved in this browser.`);
                break;
            }
            case 'report':
                if (fields.from && fields.to && fields.from > fields.to) { notify('The start date must be on or before the end date.', true); break; }
                data.reportRange = { from: fields.from || '', to: fields.to || '' };
                save();
                render();
                notify('Report date range applied.');
                break;
            case 'milestone': {
                if (!isAdmin()) { notify('Only an administrator can add project milestones.', true); break; }
                const projectId = Number(form.dataset.projectId);
                const targetProject = data.projects.find((item) => item.id === projectId);
                const title = fields.title.trim();
                if (targetProject && title) {
                    targetProject.milestones.push({ title, done: false });
                    targetProject.progress = Math.round(targetProject.milestones.filter((item) => item.done).length / targetProject.milestones.length * 100);
                    appendActivity('Milestone added', `${title} added to ${targetProject.title}.`);
                    render(); notify('Milestone added to the demo project.');
                }
                break;
            }
            case 'login':
                role = fields.role || role;
                activeUserId = null;
                localStorage.removeItem(userKey);
                localStorage.setItem(roleKey, role);
                window.location.href = 'index.php?page=dashboard';
                break;
            case 'register':
                {
                    const email = fields.email.trim().toLowerCase();
                    const digits = fields.phone.replace(/\D/g, '');
                    const localPhone = digits.startsWith('233') ? `0${digits.slice(3)}` : digits;
                    const referralCode = String(fields.referral_code || '').trim().toUpperCase();
                    const referrer = referralCode ? data.users.find((person) => person.referralCode?.toUpperCase() === referralCode && person.status === 'active') : null;
                    if (data.users.some((person) => person.email.toLowerCase() === email)) { notify('An account already uses that email address.', true); break; }
                    if (!/^0(?:2[0-9]|5[0-9])\d{7}$/.test(localPhone)) { notify('Enter a valid Ghanaian mobile number.', true); break; }
                    if (referralCode && !referrer) { notify('That referral code was not found.', true); break; }
                    if (referrer && (referrer.phone.replace(/\D/g, '').endsWith(localPhone.slice(1)) || referrer.email.toLowerCase() === email)) { notify('You cannot use your own referral code.', true); break; }
                    const user = {
                        id: Math.max(...data.users.map((person) => Number(person.id) || 0), 0) + 1,
                        name: fields.name.trim(),
                        email,
                        phone: `+233${localPhone.slice(1)}`,
                        role: 'student',
                        status: 'active',
                        institution: fields.institution.trim(),
                        department: fields.department.trim(),
                        level: fields.level.trim(),
                        studentId: fields.matric_no.trim(),
                        referredBy: referrer?.name || '',
                        referralCode: form.elements.join_referrals.checked ? `CP${Date.now().toString().slice(-6)}` : '',
                        referrerEnabled: form.elements.join_referrals.checked,
                        verified: false,
                        pendingOtp: String(Math.floor(100000 + Math.random() * 900000)),
                    };
                    data.users.push(user);
                    role = 'student';
                    activeUserId = user.id;
                    localStorage.setItem(roleKey, role);
                    localStorage.setItem(userKey, String(activeUserId));
                    save();
                    notify('Account created locally. Verify the phone number to continue.');
                    window.location.href = 'index.php?page=verify';
                }
                break;
            case 'account-setup': {
                const setup = data.accountSetupTokens.find((item) => item.token === form.dataset.setupToken && item.expiresAt > Date.now() && !item.used);
                const person = setup && data.users.find((item) => item.id === setup.userId && item.status === 'pending');
                const digits = fields.phone.replace(/\D/g, '');
                const localPhone = digits.startsWith('233') ? `0${digits.slice(3)}` : digits;
                if (!setup || !person) { notify('This setup link is invalid or expired.', true); break; }
                if (!/^0(?:2[0-9]|5[0-9])\d{7}$/.test(localPhone)) { notify('Enter a valid Ghanaian mobile number.', true); break; }
                if (fields.password.length < 10 || fields.password !== fields.confirm) { notify('Enter matching passwords with at least 10 characters.', true); break; }
                person.phone = `+233${localPhone.slice(1)}`;
                person.status = 'active';
                person.passwordSet = true;
                setup.used = true;
                role = person.role;
                activeUserId = person.id;
                localStorage.setItem(roleKey, role);
                localStorage.setItem(userKey, String(activeUserId));
                if (role === 'student') {
                    person.verified = false;
                    person.pendingOtp = String(Math.floor(100000 + Math.random() * 900000));
                    save();
                    notify('Account setup complete. Verify your phone number.');
                    window.location.href = 'index.php?page=verify';
                } else {
                    save();
                    notify('Account setup completed in this browser.');
                    window.location.href = 'index.php?page=dashboard';
                }
                break;
            }
            case 'verify': {
                const person = currentPerson();
                if (!person || person.verified !== false || fields.otp !== person.pendingOtp) {
                    notify('The verification code is incorrect or expired.', true);
                    break;
                }
                person.verified = true;
                delete person.pendingOtp;
                save();
                notify('Phone number verified in this browser.');
                window.location.href = 'index.php?page=dashboard';
                break;
            }
            case 'forgot':
                data.resetPendingEmail = fields.email.trim().toLowerCase();
                save(); render();
                notify('If an account matches, reset instructions would be sent. This preview does not send email.');
                break;
            case 'reset-password':
                if (fields.password.length < 10 || fields.password !== fields.confirm) { notify('Enter matching passwords with at least 10 characters.', true); break; }
                delete data.resetPendingEmail;
                save();
                notify('Password reset flow completed in the preview; authentication is not connected.');
                window.location.href = 'index.php?page=login';
                break;
        }
    });

    function exportCsv() {
        const rows = [['Project', 'Student', 'Package', 'Status', 'Paid']];
        const range = data.reportRange || { from: '', to: '' };
        data.projects.filter((project) => !project.createdAt || ((!range.from || project.createdAt >= range.from) && (!range.to || project.createdAt <= range.to)))
            .forEach((project) => rows.push([project.title, project.student, project.package, project.status, project.paid]));
        const csv = rows.map((row) => row.map((field) => `"${String(field).replaceAll('"', '""')}"`).join(',')).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = 'crownpeak-demo-projects.csv';
        anchor.click();
        URL.revokeObjectURL(url);
        notify('Sample CSV exported.');
    }

    render();
})();
