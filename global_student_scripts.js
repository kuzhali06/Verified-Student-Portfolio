let student = {}; // Will be populated dynamically
let activities = []; // Will be populated dynamically

async function init() {
    await fetchStudentData();
    await fetchActivities();
    updateStudentInfo();
    refreshDashboardStats();
}

async function fetchStudentData() {
    try {
        const response = await fetch('fetch_student_data.php');
        const data = await response.json();
        if (data.success) {
            student = data.student; 
        } else {
            console.error('Failed to fetch student data:', data.message);
        }
    } catch (error) {
        console.error('Error fetching student data:', error);
    }
}

async function fetchActivities() {
    try {
        const response = await fetch('fetch_activities.php');
        const data = await response.json();
        if (data.success) {
            activities = data.activities;
        } else {
            console.error('Failed to fetch activities:', data.message);
            activities = [];
        }
    } catch (error) {
        console.error('Error fetching activities:', error);
        activities = [];
    }
}

function updateStudentInfo() {
    const name = student.fullname || 'Student Name';
    const roll = student.rollno || 'N/A';
    const department = student.department || 'N/A';
    const section = student.section || 'N/A';
    const college = student.college || 'N/A';
    const photo = student.photo || "https://via.placeholder.com/88";

    const studentNameEl = document.getElementById('studentName');
    const topStudentNameEl = document.getElementById('topStudentName');
    const studentMetaEl = document.getElementById('studentMeta');
    const studentProfilePicEl = document.getElementById('studentProfilePic');
    const topProfilePicEl = document.getElementById('topProfilePic');

    if (studentNameEl) studentNameEl.innerText = name;
    if (topStudentNameEl) topStudentNameEl.innerText = name;
    if (studentMetaEl) studentMetaEl.innerText = `Roll: ${roll} • ${department} • Sec ${section}`;
    if (studentProfilePicEl) studentProfilePicEl.src = photo;
    if (topProfilePicEl) topProfilePicEl.src = photo;

    const settingName = document.getElementById('settingName');
    if (settingName) settingName.value = name;
    const settingContact = document.getElementById('settingContact');
    if (settingContact) settingContact.value = student.contact || '';
}

function refreshDashboardStats() {
    const pendingCount = activities.filter(a => a.status === 'pending').length;
    const notifBadge = document.getElementById('notifBadge');
    if (notifBadge) notifBadge.innerText = pendingCount;

    const totalEl = document.getElementById('totalActivities');
    const approvedEl = document.getElementById('approvedCount');
    const pendingEl = document.getElementById('pendingCount');
    const rejectedEl = document.getElementById('rejectedCount');

    if (totalEl) totalEl.innerText = activities.length;
    if (approvedEl) approvedEl.innerText = activities.filter(a => a.status === 'approved').length;
    if (pendingEl) pendingEl.innerText = activities.filter(a => a.status === 'pending').length;
    if (rejectedEl) rejectedEl.innerText = activities.filter(a => a.status === 'rejected').length;
}

function renderActivityList() {
    const list = document.getElementById('activityList');
    if (!list) return;

    list.innerHTML = '';
    if (activities.length === 0) {
        list.innerHTML = '<div class="small-muted p-3">No activities uploaded yet.</div>';
        return;
    }

    activities.slice().reverse().forEach(a => {
        const node = document.createElement('div');
        node.className = 'list-group-item d-flex gap-3 align-items-center';

        const imageUrl = a.file_path && a.file_path !== 'N/A' ? a.file_path : "https://via.placeholder.com/110x70?text=No+Proof";

        node.innerHTML = `
            <img src="${imageUrl}" class="activity-file-thumb shadow-sm" alt="">
            <div class="flex-grow-1">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="fw-semibold">${a.title}</div>
                        <div class="small-muted">${a.type} • ${a.activity_date}</div>
                    </div>
                    <div class="text-end">
                        ${statusBadge(a.status)}<br>
                        <button class="btn btn-sm btn-outline-primary mt-2" onclick="viewActivity(${a.activity_id})"><i class="bi bi-eye"></i> View</button>
                    </div>
                </div>
            </div>
        `;
        list.appendChild(node);
    });
}

function viewActivity(id) {
    const a = activities.find(x => x.activity_id === id);
    if (!a) return alert('Activity not found');

    alert(`${a.title}\n\nType: ${a.type}\nCategory: ${a.category}\nDate: ${a.activity_date}\nStatus: ${a.status}\n\nDescription:\n${a.description || ''}\n\nProof: ${a.file_path || 'N/A'}`);
}

function renderPortfolio() {
    const filterSelect = document.getElementById('portfolioFilter');
    const filter = filterSelect ? filterSelect.value : 'all';
    const grid = document.getElementById('portfolioGrid');
    if (!grid) return;

    grid.innerHTML = '';

    const items = activities.filter(a => a.status === 'approved' && (filter === 'all' ? true : a.category === filter));
    if (items.length === 0) {
        grid.innerHTML = `<div class="col-12"><div class="card card-rounded p-3 small-muted">No verified activities yet.</div></div>`;
        return;
    }

    items.forEach(a => {
        const col = document.createElement('div');
        col.className = 'col-md-4';

        const imageUrl = a.file_path && a.file_path !== 'N/A' ? a.file_path : "https://via.placeholder.com/640x420?text=No+Proof";

        col.innerHTML = `
            <div class="card card-rounded shadow-sm mb-3">
                <img src="${imageUrl}" class="card-img-top" style="height:180px; object-fit:cover;">
                <div class="card-body">
                    <h6 class="card-title">${a.title} <span class="badge bg-secondary ms-1">${a.type}</span></h6>
                    <p class="small-muted mb-1">${a.activity_date} • ${a.category}</p>
                    <p class="small-muted">${a.description || ''}</p>
                </div>
            </div>
        `;
        grid.appendChild(col);
    });
}

function renderNotifications() {
    const node = document.getElementById('notificationsList');
    if (!node) return;

    node.innerHTML = '';
    const notifs = activities.filter(a => a.status !== 'approved').sort((a, b) => new Date(b.activity_date) - new Date(a.activity_date));

    if (notifs.length === 0) {
        node.innerHTML = `<div class="small-muted p-3">No notifications</div>`;
        return;
    }

    notifs.forEach(a => {
        const statusText = a.status === 'pending' ? 'Pending approval' : 'Rejected by faculty';
        const item = document.createElement('div');
        item.className = 'list-group-item d-flex justify-content-between align-items-start';
        item.innerHTML = `
            <div>
                <div class="fw-semibold">${a.title}</div>
                <div class="small-muted">${statusText} • ${a.activity_date}</div>
            </div>
            <div>
                ${a.status === 'pending' ? `<button class="btn btn-sm btn-outline-secondary" onclick="remindFaculty(${a.activity_id})">Remind</button>` : ''}
                <button class="btn btn-sm btn-outline-dark ms-2" onclick="viewActivity(${a.activity_id})">View</button>
            </div>
        `;
        node.appendChild(item);
    });

    const notifBadge = document.getElementById('notifBadge');
    if (notifBadge) notifBadge.innerText = notifs.filter(x => x.status === 'pending').length;
}

// --- Status badge helper
function statusBadge(status) {
    if (status === 'approved') return `<span class="badge bg-success badge-status">Approved</span>`;
    if (status === 'pending') return `<span class="badge bg-warning text-dark badge-status">Pending</span>`;
    return `<span class="badge bg-danger badge-status">Rejected</span>`;
}

// --- Sidebar toggle
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.style.display = sidebar.style.display === 'none' || sidebar.style.display === '' ? 'flex' : 'none';
    }
}

// --- Remind faculty (demo)
function remindFaculty(activityId) {
    alert(`Reminder sent to faculty for activity ${activityId} (demo). Implement backend endpoint to notify faculty.`);
}

// --- Portfolio PDF download
async function downloadPortfolioPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    doc.setFontSize(14);
    doc.text(`${student.fullname || 'Student'} — Portfolio`, 14, 20);
    doc.setFontSize(11);
    doc.text(`College: ${student.college || 'N/A'} | Dept: ${student.department || 'N/A'} | Section: ${student.section || 'N/A'}`, 14, 28);

    const approvedItems = activities.filter(a => a.status === 'approved');
    if (approvedItems.length === 0) {
        doc.text('No verified activities yet.', 14, 40);
        doc.save('portfolio.pdf');
        return;
    }

    let y = 40;
    approvedItems.forEach((a, idx) => {
        if (y > 270) { doc.addPage(); y = 20; }
        doc.setFontSize(12);
        doc.text(`${idx + 1}. ${a.title} (${a.type})`, 14, y);
        y += 6;
        doc.setFontSize(10);
        doc.text(`${a.activity_date} • ${a.category} • ${a.description || ''}`, 16, y);
        y += 10;
    });

    doc.save('portfolio.pdf');
}
function renderPortfolio() {
    const grid = document.getElementById('portfolioGrid');
    if (!grid) return;

    const filter = document.getElementById('portfolioFilter')?.value || 'all';
    grid.innerHTML = '';

    const approved = activities.filter(a => a.status === 'approved');
    const filtered = filter === 'all' ? approved : approved.filter(a => a.category === filter);

    if (filtered.length === 0) {
        grid.innerHTML = '<div class="text-muted p-3">No approved activities yet.</div>';
        return;
    }

    filtered.forEach(a => {
        const card = document.createElement('div');
        card.className = 'col-md-4 mb-3';
        card.innerHTML = `
            <div class="card card-rounded p-3">
                <h6>${a.title}</h6>
                <div class="small-muted mb-1">${a.type} | ${a.category}</div>
                <div class="small-muted mb-2">${a.activity_date}</div>
                <p class="small">${a.description || ''}</p>
                <a href="${a.proof_url}" target="_blank" class="btn btn-sm btn-outline-primary">View Proof</a>
            </div>
        `;
        grid.appendChild(card);
    });
}

function renderNotifications() {
    const list = document.getElementById('notificationsList');
    if (!list) return;

    const pending = activities.filter(a => a.status === 'pending');
    const rejected = activities.filter(a => a.status === 'rejected');

    list.innerHTML = '';

    if (pending.length === 0 && rejected.length === 0) {
        list.innerHTML = '<div class="small-muted p-3">No notifications at the moment.</div>';
        return;
    }

    pending.forEach(a => {
        const div = document.createElement('div');
        div.className = 'list-group-item d-flex justify-content-between align-items-center';
        div.innerHTML = `
            <div>
                <strong>${a.title}</strong> - pending approval
                <div class="small-muted">${a.type} | ${a.activity_date}</div>
            </div>
            <button class="btn btn-sm btn-outline-primary" onclick="remindFaculty(${a.id})">Remind Faculty</button>
        `;
        list.appendChild(div);
    });

    rejected.forEach(a => {
        const div = document.createElement('div');
        div.className = 'list-group-item d-flex justify-content-between align-items-center';
        div.innerHTML = `
            <div>
                <strong>${a.title}</strong> - <span class="text-danger">Rejected</span>
                <div class="small-muted">${a.rejection_reason || 'No reason provided.'}</div>
            </div>
        `;
        list.appendChild(div);
    });
}

function renderActivityList() {
    const list = document.getElementById('activityList');
    if (!list) return;

    list.innerHTML = '';
    if (activities.length === 0) {
        list.innerHTML = '<div class="small-muted p-3">No activities uploaded yet.</div>';
        return;
    }

    activities.slice().reverse().forEach(a => {
        const statusColor =
            a.status === 'approved' ? 'success' :
            a.status === 'rejected' ? 'danger' : 'warning';

        const node = document.createElement('div');
        node.className = 'list-group-item d-flex justify-content-between align-items-center';
        node.innerHTML = `
            <div>
                <strong>${a.title}</strong>
                <div class="small-muted">${a.type} • ${a.activity_date}</div>
            </div>
            <span class="badge bg-${statusColor} text-uppercase">${a.status}</span>
        `;
        list.appendChild(node);
    });
}
