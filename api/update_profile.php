<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Profile • Tuts</title>
    <!-- Simple Reset & Styles -->
    <link rel="stylesheet" href="css/main.css"> 
    <script src="https://unpkg.com/feather-icons"></script>
    <style>
        :root { --primary: #6e56cf; --bg: #0f0f1e; --card: rgba(255,255,255,0.05); }
        body { background: var(--bg); color: white; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .container { max-width: 900px; margin: 2rem auto; padding: 0 1rem; }
        
        /* Inputs */
        .input-group { margin-bottom: 1.5rem; position: relative; }
        .input-group label { display: block; margin-bottom: 0.5rem; font-size: 0.9rem; color: #ccc; }
        input, select, textarea { 
            width: 100%; background: rgba(0,0,0,0.3); border: 1px solid #333; 
            color: white; padding: 1rem; border-radius: 8px; box-sizing: border-box;
            font-size: 1rem;
        }
        input:focus { border-color: var(--primary); outline: none; }
        
        /* Profile Sections */
        .profile-section { background: var(--card); border-radius: 20px; padding: 2rem; margin-bottom: 2rem; border: 1px solid rgba(255,255,255,0.05); }
        .section-title { font-size: 1.4rem; margin: 0 0 1.5rem; color: #a777ff; font-weight: bold; border-bottom: 1px solid #333; padding-bottom: 1rem; }
        
        /* Avatar */
        .avatar-upload { text-align: center; }
        .avatar { 
            width: 130px; height: 130px; border-radius: 50%; 
            background-color: #333; background-size: cover; background-position: center;
            display: flex; align-items: center; justify-content: center; 
            font-size: 3rem; font-weight: bold; margin: 0 auto 1rem; 
            border: 4px solid var(--primary);
            color: #ccc;
        }
        .upload-btn { background: #333; color: white; border: none; padding: 0.8rem 1.5rem; border-radius: 50px; cursor: pointer; transition: 0.2s; }
        .upload-btn:hover { background: #444; }

        /* Subjects */
        .subjects-container { display: flex; flex-wrap: wrap; gap: 0.5rem; padding: 10px; background: rgba(0,0,0,0.2); border-radius: 8px; border: 1px solid #333; }
        .subject-tag { background: var(--primary); padding: 0.4rem 1rem; border-radius: 50px; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; }
        .subject-tag span { cursor: pointer; font-weight: bold; }
        .subject-tag span:hover { color: #ffcccc; }
        .subject-input { background: transparent; border: none; color: white; min-width: 120px; outline: none; padding: 5px; }

        /* Buttons */
        .btn-primary { background: var(--primary); color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; transition: 0.2s; }
        .btn-primary:hover { opacity: 0.9; }
        .btn-icon { background: none; border: none; color: white; cursor: pointer; padding: 0; }

        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        @media(max-width:768px) { .grid-2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="container">
    <header style="display:flex; align-items:center; margin-bottom:2rem;">
        <button onclick="history.back()" class="btn-icon"><i data-feather="arrow-left"></i></button>
        <h2 style="margin-left: 1rem;">Edit Profile</h2>
    </header>

    <form id="profileForm" onsubmit="saveProfile(event)">
        
        <!-- Avatar Section -->
        <div class="profile-section avatar-upload">
            <div class="avatar" id="avatarPreview"></div>
            <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none">
            <button type="button" class="upload-btn" onclick="document.getElementById('avatarInput').click()">
                <i data-feather="camera" style="width:16px; margin-right:5px;"></i> Change Photo
            </button>
        </div>

        <!-- Personal Info -->
        <div class="profile-section">
            <h3 class="section-title">Personal Information</h3>
            <div class="input-group">
                <label>Full Name</label>
                <input type="text" id="fullName" name="full_name" required>
            </div>
            <div class="input-group">
                <label>Email (cannot be changed)</label>
                <input type="email" id="email" disabled style="opacity:0.6; cursor:not-allowed;">
            </div>
            <div class="input-group">
                <label>Phone Number</label>
                <input type="tel" id="phone" name="phone" placeholder="e.g. 082 123 4567">
            </div>
            <div class="input-group">
                <label>Bio / About Me</label>
                <textarea id="bio" name="bio" rows="4" placeholder="Tell us about yourself..."></textarea>
            </div>
        </div>

        <!-- Location -->
        <div class="profile-section">
            <h3 class="section-title">Location</h3>
            <div class="grid-2">
                <div class="input-group">
                    <label>Province</label>
                    <select id="province" name="province">
                        <option value="">Select Province</option>
                        <option>Western Cape</option><option>Gauteng</option><option>KwaZulu-Natal</option>
                        <option>Eastern Cape</option><option>Free State</option><option>Limpopo</option>
                        <option>Mpumalanga</option><option>Northern Cape</option><option>North West</option>
                    </select>
                </div>
                <div class="input-group">
                    <label>City / Town</label>
                    <input type="text" id="city" name="city">
                </div>
            </div>
            <div class="input-group">
                <label>Suburb (Optional)</label>
                <input type="text" id="suburb" name="suburb">
            </div>
        </div>

        <!-- Tutor Specific (Hidden for students) -->
        <div id="tutorSection" style="display:none;">
            <div class="profile-section">
                <h3 class="section-title">Tutoring Details</h3>
                
                <div class="input-group">
                    <label>Hourly Rate (ZAR)</label>
                    <input type="number" id="hourlyRate" name="hourly_rate" min="50" max="2000">
                </div>

                <div class="input-group">
                    <label>Subjects You Teach (Type & Press Enter)</label>
                    <div class="subjects-container" id="subjectsContainer">
                        <input type="text" class="subject-input" id="subjectTyper" placeholder="+ Add Subject">
                    </div>
                    <!-- Hidden input to store the actual comma separated string -->
                    <input type="hidden" id="subjectsHidden" name="subjects">
                </div>

                <div class="input-group">
                    <label>Grades You Teach (Hold Ctrl/Cmd to select multiple)</label>
                    <select id="grades" name="grades_select[]" multiple style="height:150px;">
                        <option value="1-3">Grade 1 - 3 (Foundation)</option>
                        <option value="4-6">Grade 4 - 6 (Intermediate)</option>
                        <option value="7-9">Grade 7 - 9 (Senior)</option>
                        <option value="10">Grade 10</option>
                        <option value="11">Grade 11</option>
                        <option value="12">Grade 12 (Matric)</option>
                        <option value="university">University / College</option>
                        <option value="adult">Adult Learners</option>
                    </select>
                    <small style="color:#777; margin-top:5px; display:block;">Hold Ctrl (Windows) or Cmd (Mac) to select multiple options.</small>
                </div>

                <div class="input-group">
                    <label>Teaching Mode</label>
                    <select id="teachingMode" name="teaching_mode">
                        <option value="both">Both (Online & In-Person)</option>
                        <option value="online">Online Only</option>
                        <option value="in-person">In-Person Only</option>
                    </select>
                </div>
            </div>
        </div>

        <button type="submit" class="btn-primary" style="width:100%; padding:1.5rem; font-size:1.2rem; margin-bottom:4rem;">
            Save Changes
        </button>

    </form>
</div>

<script>
    // --- 1. Global State & Config ---
    const API_BASE = 'api'; // Relative path to API folder
    let currentSubjects = [];

    // --- 2. Initial Load ---
    document.addEventListener('DOMContentLoaded', () => {
        feather.replace();
        loadProfileData();
    });

    async function loadProfileData() {
        try {
            const res = await fetch(`${API_BASE}/get_profile.php`);
            const data = await res.json();
            
            if (!data.success) {
                if(data.message === 'Unauthorized') {
                    window.location.href = 'login.html';
                }
                return;
            }

            const u = data.user;
            // Handle profile if it's an array (empty) or object
            const p = (Array.isArray(data.profile) && data.profile.length === 0) ? {} : data.profile;

            // Fill Basic Info
            document.getElementById('fullName').value = u.full_name || '';
            document.getElementById('email').value = u.email || '';
            document.getElementById('phone').value = p.phone || '';
            document.getElementById('bio').value = p.bio || '';

            // Avatar Logic
            const avatarEl = document.getElementById('avatarPreview');
            if (u.avatar) {
                // Remove relative ../ if it exists in DB path for CSS url
                const cleanPath = u.avatar.replace('../', '');
                avatarEl.style.backgroundImage = `url('${cleanPath}')`;
                avatarEl.textContent = '';
            } else {
                avatarEl.textContent = u.full_name ? u.full_name[0].toUpperCase() : 'U';
            }

            // Location
            document.getElementById('province').value = p.province || '';
            document.getElementById('city').value = p.city || '';
            document.getElementById('suburb').value = p.suburb || '';

            // Tutor Logic
            if (u.role === 'tutor') {
                document.getElementById('tutorSection').style.display = 'block';
                document.getElementById('hourlyRate').value = p.hourly_rate || '';
                document.getElementById('teachingMode').value = p.teaching_mode || 'both';

                // Subjects
                if (p.subjects) {
                    currentSubjects = p.subjects.split(',').filter(s => s.trim() !== '');
                    renderSubjects();
                }

                // Grades (Select Multiple)
                if (p.grades) {
                    const gradesArr = p.grades.split(',');
                    const select = document.getElementById('grades');
                    Array.from(select.options).forEach(opt => {
                        if (gradesArr.includes(opt.value)) opt.selected = true;
                    });
                }
            }

        } catch (err) {
            console.error(err);
        }
    }

    // --- 3. Subjects Logic ---
    const subjectContainer = document.getElementById('subjectsContainer');
    const subjectInput = document.getElementById('subjectTyper');

    function renderSubjects() {
        // Clear current tags (keep input)
        const tags = subjectContainer.querySelectorAll('.subject-tag');
        tags.forEach(t => t.remove());

        // Add tags before input
        currentSubjects.forEach((sub, index) => {
            const tag = document.createElement('div');
            tag.className = 'subject-tag';
            tag.innerHTML = `${sub} <span onclick="removeSubject(${index})">&times;</span>`;
            subjectContainer.insertBefore(tag, subjectInput);
        });

        // Update hidden input
        document.getElementById('subjectsHidden').value = currentSubjects.join(',');
    }

    subjectInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault(); // Prevent form submit
            const val = subjectInput.value.trim();
            if (val && !currentSubjects.includes(val)) {
                currentSubjects.push(val);
                renderSubjects();
                subjectInput.value = '';
            }
        }
    });

    window.removeSubject = (index) => {
        currentSubjects.splice(index, 1);
        renderSubjects();
    };

    // --- 4. Avatar Preview Logic ---
    document.getElementById('avatarInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                const el = document.getElementById('avatarPreview');
                el.style.backgroundImage = `url(${ev.target.result})`;
                el.textContent = '';
            }
            reader.readAsDataURL(file);
        }
    });

    // --- 5. Form Submission ---
    async function saveProfile(e) {
        e.preventDefault();
        const btn = e.target.querySelector('button[type="submit"]');
        const originalText = btn.textContent;
        btn.textContent = 'Saving...';
        btn.disabled = true;

        const formData = new FormData(e.target);

        // Convert selected grades from array to comma-separated string
        const gradesSelect = document.getElementById('grades');
        const selectedGrades = Array.from(gradesSelect.selectedOptions).map(o => o.value).join(',');
        
        // Ensure we send 'grades' as a string key to match PHP
        formData.set('grades', selectedGrades);
        // Remove the original array field to avoid confusion
        formData.delete('grades_select[]');

        try {
            const res = await fetch(`${API_BASE}/update_profile.php`, {
                method: 'POST',
                body: formData 
            });
            const result = await res.json();

            if (result.success) {
                alert('Profile saved successfully!');
                // Optional: Reload to refresh avatar if changed on server
                // location.reload(); 
            } else {
                alert('Error: ' + result.message);
            }
        } catch (err) {
            console.error(err);
            alert('Network error occurred.');
        } finally {
            btn.textContent = originalText;
            btn.disabled = false;
        }
    }
</script>

</body>
</html>