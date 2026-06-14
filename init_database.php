<?php
require_once __DIR__ . '/api/config.php';

try {
    $db = getDB();
    
    $db->exec("DROP TABLE IF EXISTS sightings");
    $db->exec("DROP TABLE IF EXISTS user_sessions");
    $db->exec("DROP TABLE IF EXISTS bird_species");
    $db->exec("DROP TABLE IF EXISTS users");
    
    $db->exec("
        CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            avatar_url TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            last_login DATETIME
        )
    ");
    
    $db->exec("
        CREATE TABLE bird_species (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name_ru TEXT NOT NULL,
            name_latin TEXT,
            description TEXT,
            icon_color TEXT DEFAULT '#FF5733',
            frequency TEXT,
            habitat TEXT
        )
    ");
    
    $db->exec("
        CREATE TABLE sightings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            bird_id INTEGER NOT NULL,
            latitude REAL NOT NULL,
            longitude REAL NOT NULL,
            photo_path TEXT,
            note TEXT,
            sighted_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (bird_id) REFERENCES bird_species(id)
        )
    ");
    
    $db->exec("
        CREATE TABLE user_sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            session_token TEXT UNIQUE NOT NULL,
            ip_address TEXT,
            user_agent TEXT,
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )
    ");
    
    $db->exec("CREATE INDEX idx_sightings_user_id ON sightings(user_id)");
    $db->exec("CREATE INDEX idx_sightings_bird_id ON sightings(bird_id)");
    $db->exec("CREATE INDEX idx_sightings_coords ON sightings(latitude, longitude)");
    $db->exec("CREATE INDEX idx_sightings_sighted_at ON sightings(sighted_at)");
    $db->exec("CREATE INDEX idx_users_username ON users(username)");
    $db->exec("CREATE INDEX idx_users_email ON users(email)");
    
    $db->exec("INSERT INTO bird_species (name_ru, name_latin, description, icon_color, frequency, habitat) VALUES
        ('Большая синица', 'Parus major', 'Желтогрудая птица с черной головой', '#FFD700', 'Очень часто', 'Парки, сады, кормушки'),
        ('Домовый воробей', 'Passer domesticus', 'Самый распространённый вид воробья', '#8B5A2B', 'Очень часто', 'Везде'),
        ('Полевой воробей', 'Passer montanus', 'Меньше домового, с коричневой шапочкой', '#A0522D', 'Часто', 'Парки, скверы'),
        ('Сизый голубь', 'Columba livia', 'Городской голубь', '#808080', 'Очень часто', 'Везде'),
        ('Серая ворона', 'Corvus cornix', 'Серая с черной головой', '#2F4F4F', 'Очень часто', 'Везде'),
        ('Галка', 'Corvus monedula', 'Чёрная с серым затылком', '#4B4B4B', 'Часто', 'Парки, старые здания'),
        ('Грач', 'Corvus frugilegus', 'Чёрный с белым клювом', '#1a1a1a', 'Часто', 'Парки, поля'),
        ('Сорока', 'Pica pica', 'Чёрно-белая с длинным хвостом', '#2F4F4F', 'Часто', 'Парки, лесопарки'),
        ('Скворец', 'Sturnus vulgaris', 'Чёрный с металлическим блеском', '#4A4A4A', 'Весной/летом', 'Парки, сады'),
        ('Зяблик', 'Fringilla coelebs', 'Яркая птица с рыжеватой грудкой', '#CD853F', 'Часто', 'Лесопарки'),
        ('Снегирь', 'Pyrrhula pyrrhula', 'Красногрудый зимний гость', '#DC143C', 'Зимой', 'Парки, кормушки'),
        ('Соловей', 'Luscinia luscinia', 'Знаменитый певец', '#D2691E', 'Весной/летом', 'Парки, кустарники'),
        ('Дятел', 'Dendrocopos major', 'Пёстрый, с красным подхвостьем', '#000000', 'Круглый год', 'Парки, лесопарки'),
        ('Свиристель', 'Bombycilla garrulus', 'Хохлатая птица', '#DAA520', 'Зимой', 'Парки, рябина'),
        ('Кряква', 'Anas platyrhynchos', 'Дикая утка', '#006400', 'Круглый год', 'Пруды, реки')
    ");
    
    echo json_encode(['success' => true, 'message' => 'База данных успешно пересоздана с 15 видами птиц']);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>