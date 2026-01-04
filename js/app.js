const API = 'http://localhost/tuts-app/api';
const user = getUser();

// 1. FIND TUTOR PAGE
if (document.getElementById('tutorResults')) {
    async function searchTutors() {
        const subject = document.getElementById('subject')?.value || '';
        const grade = document.getElementById('grade')?.value || '';
        const province = document.getElementById('province')?.value || '';
        
        const res = await fetch(`${API}/search_tutors.php?subject=${subject}&grade=${grade}&province=${province}`);
        const data = await res.json();
        
        const container = document.getElementById('tutorResults');
        container.innerHTML = data.tutors.map(t => `
            <div class="glass" style="padding:1.5rem; margin-bottom:1rem; border-radius:16px;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <h3>${t.full_name}</h3>
                        <p>${t.subjects.join(', ')} • Grade ${t.grades.join(', ')}</p>
                        <p><strong>R${t.hourly_rate}/hr</strong> • ${t.city}, ${t.province}</p>
                        <p>Rating: ${t.rating_avg} ★ (${t.total_reviews} reviews)</p>
                    </div>
                    <a href="profile-tutor.html?id=${t.id}" class="btn btn-primary">View Profile</a>
                </div>
            </div>
        `).join('');
    }
    searchTutors();
}

// 2. TUTOR PROFILE PAGE
if (window.location.pathname.includes('profile-tutor.html')) {
    const urlParams = new URLSearchParams(window.location.search);
    const tutorId = urlParams.get('id');
    
    fetch(`${API}/tutor.php?id=${tutorId}`)
        .then(r => r.json())
        .then(t => {
            document.getElementById('tutorName').textContent = t.full_name;
            document.getElementById('tutorRate').textContent = `R${t.hourly_rate}/hour`;
            document.getElementById('tutorBio').textContent = t.bio;
            document.getElementById('tutorSubjects').textContent = t.subjects.join(' • ');
        });
}

// 3. TUTOR REQUESTS PAGE
if (document.getElementById('requestsList')) {
    fetch(`${API}/bookings.php`)
        .then(r => r.json())
        .then(data => {
            document.getElementById('requestsList').innerHTML = data.bookings.map(b => `
                <div class="glass" style="padding:1rem; margin-bottom:1rem;">
                    <strong>${b.student_name}</strong> • ${b.subject} (Grade ${b.grade})
                    <br>${new Date(b.session_date).toLocaleDateString()} at ${b.start_time}
                    <br>R${b.total_price} • Status: <span style="color:gold">${b.status}</span>
                </div>
            `).join('');
        });
}

// 4. WALLET PAGE
if (document.getElementById('walletBalance')) {
    fetch(`${API}/wallet.php`)
        .then(r => r.json())
        .then(data => {
            document.getElementById('walletBalance').textContent = `R${data.balance}`;
            document.getElementById('totalEarned').textContent = `R${data.total_earned}`;
        });
}