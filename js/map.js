let map;
let placemark;
let markers = [];

function initMap() {
    ymaps.ready(() => {
        map = new ymaps.Map('map', {
            center: [55.751574, 37.573856],
            zoom: 10,
            controls: ['zoomControl', 'fullscreenControl']
        });
        
        map.events.add('click', (e) => {
            const coords = e.get('coords');
            if (placemark) {
                map.geoObjects.remove(placemark);
            }
            placemark = new ymaps.Placemark(coords, {
                hintContent: 'Новое наблюдение'
            }, {
                preset: 'islands#redDotIcon'
            });
            map.geoObjects.add(placemark);
            map.setCenter(coords, 15);
            if (window.setCurrentLocation) {
                window.setCurrentLocation(coords[0], coords[1]);
            }
        });
        
        loadAllSightings();
    });
}

async function loadAllSightings() {
    const response = await fetch('http://localhost:8888/api/get_sightings.php', {
        credentials: 'include'
    });
    const data = await response.json();
    
    if (data.success && data.data) {
        markers.forEach(m => map.geoObjects.remove(m));
        markers = [];
        
        data.data.forEach(s => {
            const isOwner = window.currentUser && s.user_id === window.currentUser.id;
            
            let photoHtml = '';
            if (s.photo_path) {
                photoHtml = `<br><img src="http://localhost:8888/uploads/${s.photo_path}" style="max-width: 100%; max-height: 150px; margin-top: 5px; border-radius: 4px;" alt="bird">`;
            }
            
            const balloonContent = `
                <div style="min-width: 200px;">
                    <strong>🐦 ${s.bird_name}</strong><br>
                    ${s.username}<br>
                     ${new Date(s.sighted_at).toLocaleDateString()}<br>
                     ${s.latitude.toFixed(4)}, ${s.longitude.toFixed(4)}<br>
                    ${s.note ? `${s.note}<br>` : ''}
                    ${photoHtml}
                    ${isOwner ? '<hr><button onclick="deleteSighting(' + s.id + ')" style="margin-top:5px;padding:5px 10px;background:#f44336;color:white;border:none;border-radius:4px;cursor:pointer;">Удалить</button>' : ''}
                </div>
            `;
            
            const marker = new ymaps.Placemark(
                [s.latitude, s.longitude],
                {
                    hintContent: s.bird_name,
                    balloonContent: balloonContent
                },
                {
                    preset: 'islands#circleIcon',
                    iconColor: isOwner ? '#4CAF50' : '#FF5733'
                }
            );
            
            map.geoObjects.add(marker);
            markers.push(marker);
        });
    }
}

window.loadAllSightings = loadAllSightings;
window.deleteSighting = deleteSighting;

initMap();