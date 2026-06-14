const API_BASE = 'http://localhost:8888/api/';
let currentUser = null;
let currentLocation = null;

document.getElementById('logoutBtn').addEventListener('click', async () => {
    const response = await fetch(`${API_BASE}logout.php`, {
        method: 'POST',
        credentials: 'include'
    });
    if (response.ok) {
        window.location.href = 'login.html';
    }
});

async function loadUserInfo() {
    const response = await fetch(`${API_BASE}check_auth.php`, {
        credentials: 'include'
    });
    const data = await response.json();
    
    if (data.success && data.data.authenticated) {
        currentUser = data.data.user;
        window.currentUser = currentUser;
        document.getElementById('usernameDisplay').textContent = `${currentUser.username}`;
        return true;
    } else {
        window.location.href = 'login.html';
        return false;
    }
}

async function loadBirds() {
    const response = await fetch(`${API_BASE}get_birds.php`, {
        credentials: 'include'
    });
    const data = await response.json();
    
    if (data.success) {
        const select = document.getElementById('birdSelect');
        select.innerHTML = '<option value="">Выберите птицу</option>';
        data.data.forEach(bird => {
            const option = document.createElement('option');
            option.value = bird.id;
            option.textContent = bird.name_ru;
            select.appendChild(option);
        });
    }
}

document.getElementById('sightingForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    if (!currentLocation) {
        alert('Кликните на карту, чтобы выбрать место');
        return;
    }
    
    const birdSelect = document.getElementById('birdSelect');
    if (!birdSelect.value) {
        alert('Выберите птицу');
        return;
    }
    
    const sightingDate = document.getElementById('sightingDate').value;
    if (!sightingDate) {
        alert('Выберите дату и время');
        return;
    }
    
    const formData = new FormData();
    formData.append('bird_id', birdSelect.value);
    formData.append('latitude', currentLocation.lat);
    formData.append('longitude', currentLocation.lng);
    formData.append('sighted_at', sightingDate);
    formData.append('note', document.getElementById('sightingNote').value);
    
    const photoFile = document.getElementById('sightingPhoto').files[0];
    if (photoFile) {
        formData.append('photo', photoFile);
    }
    
    const response = await fetch(`${API_BASE}add_sighting.php`, {
        method: 'POST',
        credentials: 'include',
        body: formData
    });
    
    const data = await response.json();
    
    if (data.success) {
        alert('Добавлено!');
        document.getElementById('sightingForm').reset();
        currentLocation = null;
        if (window.resetMapLocation) {
            window.resetMapLocation();
        }
        loadRecentSightings();
        if (window.loadAllSightings) {
            window.loadAllSightings();
        }
    } else {
        alert('Ошибка: ' + data.error);
    }
});

async function loadRecentSightings() {
    const response = await fetch(`${API_BASE}get_sightings.php`, {
        credentials: 'include'
    });
    const data = await response.json();
    
    if (data.success) {
        const listDiv = document.getElementById('recentList');
        listDiv.innerHTML = '';
        
        if (data.data.length === 0) {
            listDiv.innerHTML = '<div class="no-data">Нет наблюдений. Добавьте первое!</div>';
            return;
        }
        
        data.data.slice(0, 10).forEach(sighting => {
            const date = new Date(sighting.sighted_at);
            const formattedDate = date.toLocaleDateString('ru-RU');
            
            const item = document.createElement('div');
            item.className = 'recent-item';
            
            let deleteButton = '';
            if (currentUser && sighting.user_id === currentUser.id) {
                deleteButton = `
                    <div class="recent-actions">
                        <button class="delete-btn" onclick="deleteSighting(${sighting.id})">Удалить</button>
                    </div>
                `;
            }
            
            item.innerHTML = `
                <div class="recent-bird">${sighting.bird_name}</div>
                <div class="recent-location">${sighting.latitude.toFixed(4)}, ${sighting.longitude.toFixed(4)}</div>
                <div class="recent-date">${formattedDate}</div>
                <div class="recent-user">${sighting.username}</div>
                ${sighting.note ? `<div class="recent-note">${sighting.note}</div>` : ''}
                ${deleteButton}
            `;
            listDiv.appendChild(item);
        });
    }
}

async function deleteSighting(id) {
    if (!confirm('Удалить наблюдение?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    
    const response = await fetch(`${API_BASE}delete_sighting.php`, {
        method: 'POST',
        credentials: 'include',
        body: formData
    });
    
    const data = await response.json();
    
    if (data.success) {
        alert('Удалено!');
        loadRecentSightings();
        if (window.loadAllSightings) {
            window.loadAllSightings();
        }
    } else {
        alert('Ошибка: ' + data.error);
    }
}

function setCurrentLocation(lat, lng) {
    currentLocation = { lat, lng };
}

window.setCurrentLocation = setCurrentLocation;
window.deleteSighting = deleteSighting;

async function init() {
    const ok = await loadUserInfo();
    if (ok) {
        await loadBirds();
        await loadRecentSightings();
    }
}

init();