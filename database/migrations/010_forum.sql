-- Foro de la comunidad de Yaniel CMS. Solo afecta a la base propia del CMS.
CREATE TABLE IF NOT EXISTS web_forum_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(80) NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_web_forum_categories_slug (slug),
    KEY idx_web_forum_categories_order (is_active, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_forums (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    slug VARCHAR(80) NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    sort_order INT NOT NULL DEFAULT 0,
    min_gm_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
    topic_gm_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
    reply_gm_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_web_forums_slug (slug),
    KEY idx_web_forums_category (category_id, is_active, sort_order),
    CONSTRAINT fk_web_forums_category FOREIGN KEY (category_id)
        REFERENCES web_forum_categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_forum_topics (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    forum_id INT UNSIGNED NOT NULL,
    author_account_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    content MEDIUMTEXT NOT NULL,
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    is_locked TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_web_forum_topics_forum_activity (forum_id, is_pinned, updated_at, id),
    KEY idx_web_forum_topics_author (author_account_id, created_at),
    CONSTRAINT fk_web_forum_topics_forum FOREIGN KEY (forum_id)
        REFERENCES web_forums (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS web_forum_replies (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    topic_id BIGINT UNSIGNED NOT NULL,
    author_account_id INT UNSIGNED NOT NULL,
    content MEDIUMTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_web_forum_replies_topic_date (topic_id, created_at, id),
    KEY idx_web_forum_replies_author (author_account_id, created_at),
    CONSTRAINT fk_web_forum_replies_topic FOREIGN KEY (topic_id)
        REFERENCES web_forum_topics (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO web_forum_categories (slug, name, description, sort_order)
VALUES
    ('comunidad', 'Comunidad', 'Conoce a otros jugadores y participa en la comunidad.', 10),
    ('world-of-warcraft', 'World of Warcraft', 'Dudas, clases, contenido y aventuras de Azeroth.', 20),
    ('anuncios-del-reino', 'Anuncios del reino', 'Comunicados oficiales del equipo de Yaniel.', 30)
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), sort_order = VALUES(sort_order);

INSERT INTO web_forums (category_id, slug, name, description, sort_order, topic_gm_level, reply_gm_level)
SELECT id, 'presentaciones', 'Presentaciones', 'Preséntate y cuéntale a la comunidad quién eres.', 10, 0, 0
FROM web_forum_categories WHERE slug = 'comunidad'
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), sort_order = VALUES(sort_order);

INSERT INTO web_forums (category_id, slug, name, description, sort_order, topic_gm_level, reply_gm_level)
SELECT id, 'conversacion-general', 'Conversación general', 'Habla de temas relacionados con el reino y la comunidad.', 20, 0, 0
FROM web_forum_categories WHERE slug = 'comunidad'
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), sort_order = VALUES(sort_order);

INSERT INTO web_forums (category_id, slug, name, description, sort_order, topic_gm_level, reply_gm_level)
SELECT id, 'sugerencias', 'Sugerencias', 'Comparte ideas para mejorar Yaniel y el reino.', 30, 0, 0
FROM web_forum_categories WHERE slug = 'comunidad'
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), sort_order = VALUES(sort_order);

INSERT INTO web_forums (category_id, slug, name, description, sort_order, topic_gm_level, reply_gm_level)
SELECT id, 'ayuda-en-el-juego', 'Ayuda en el juego', 'Pregunta y ayuda a otros jugadores con sus dudas.', 10, 0, 0
FROM web_forum_categories WHERE slug = 'world-of-warcraft'
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), sort_order = VALUES(sort_order);

INSERT INTO web_forums (category_id, slug, name, description, sort_order, topic_gm_level, reply_gm_level)
SELECT id, 'clases-y-especializaciones', 'Clases y especializaciones', 'Comparte consejos, talentos, rotaciones y configuraciones.', 20, 0, 0
FROM web_forum_categories WHERE slug = 'world-of-warcraft'
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), sort_order = VALUES(sort_order);

INSERT INTO web_forums (category_id, slug, name, description, sort_order, topic_gm_level, reply_gm_level)
SELECT id, 'mazmorras-y-bandas', 'Mazmorras y bandas', 'Organiza grupos y conversa sobre el contenido PvE.', 30, 0, 0
FROM web_forum_categories WHERE slug = 'world-of-warcraft'
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), sort_order = VALUES(sort_order);

INSERT INTO web_forums (category_id, slug, name, description, sort_order, topic_gm_level, reply_gm_level)
SELECT id, 'anuncios-oficiales', 'Anuncios oficiales', 'Avisos publicados por el equipo del reino.', 10, 3, 0
FROM web_forum_categories WHERE slug = 'anuncios-del-reino'
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), sort_order = VALUES(sort_order), topic_gm_level = VALUES(topic_gm_level), reply_gm_level = VALUES(reply_gm_level);
