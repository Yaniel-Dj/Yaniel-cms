-- Yaniel CMS - Global chat viewer and owner announcement bridge
-- Install this file in the worldserver lua_scripts directory.
-- Requires the Eluna module to be enabled.
--
-- Captures only the custom in-game channel named Global.
-- Website announcements are delivered to all online players as server messages.

local CHAT_CHANNEL_NAME = "Global"
local CHAT_TABLE = "yaniel_global_chat_messages"
local QUEUE_TABLE = "yaniel_server_announcement_queue"
local SCHEDULE_TABLE = "yaniel_server_announcement_schedule"
local STATE_TABLE = "yaniel_global_bridge_state"

local SCRIPT_VERSION = "1.4.0"
local POLL_INTERVAL_MS = 1000
local HEARTBEAT_INTERVAL_SECONDS = 10
local CHAT_RETENTION_SECONDS = 24 * 60 * 60
local MAX_CHAT_LENGTH = 255

local initialized = false
local checkingSchema = false
local queueQueryRunning = false
local scheduleQueryRunning = false
local lastAnnouncementId = 0
local lastHeartbeat = 0
local lastChatCleanup = 0

local function sqlText(value)
    value = tostring(value or "")
    if value == "" then
        return "''"
    end

    local bytes = {}
    for index = 1, #value do
        bytes[#bytes + 1] = string.format("%02X", string.byte(value, index))
    end

    -- Hex encoding avoids SQL quote escaping issues and preserves UTF-8 bytes.
    return "CONVERT(0x" .. table.concat(bytes) .. " USING utf8mb4)"
end

local function createBridgeTables()
    CharDBExecute([[
        CREATE TABLE IF NOT EXISTS yaniel_global_chat_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            channel_id INT UNSIGNED NOT NULL,
            channel_name VARCHAR(64) NOT NULL,
            character_name VARCHAR(12) NOT NULL,
            message VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_yaniel_global_chat_created (created_at),
            KEY idx_yaniel_global_chat_channel (channel_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ]])

    CharDBExecute([[
        CREATE TABLE IF NOT EXISTS yaniel_server_announcement_queue (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            message VARCHAR(240) NOT NULL,
            created_by INT UNSIGNED NOT NULL,
            status TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 pending, 1 sent, 2 expired',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_yaniel_announcement_pending (status, id),
            KEY idx_yaniel_announcement_creator (created_by, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ]])

    CharDBExecute([[
        CREATE TABLE IF NOT EXISTS yaniel_global_bridge_state (
            id TINYINT UNSIGNED NOT NULL,
            heartbeat_at DATETIME NOT NULL,
            script_version VARCHAR(20) NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ]])

    CharDBExecute([[
        CREATE TABLE IF NOT EXISTS yaniel_server_announcement_schedule (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            batch_id CHAR(32) NOT NULL,
            sequence_no SMALLINT UNSIGNED NOT NULL,
            message VARCHAR(240) NOT NULL,
            created_by INT UNSIGNED NOT NULL,
            interval_seconds SMALLINT UNSIGNED NOT NULL,
            send_at DATETIME NOT NULL,
            status TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 active rotation, 1 legacy sent, 2 cancelled',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_yaniel_schedule_batch_sequence (batch_id, sequence_no),
            KEY idx_yaniel_schedule_due (status, send_at, id),
            KEY idx_yaniel_schedule_batch (batch_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ]])
end

-- This function accepts plain Lua strings/numbers only. Never pass a Player
-- userdata into an asynchronous database callback: the Player may be invalidated.
local function saveGlobalMessage(characterName, message, channelId)
    if not initialized
        or type(characterName) ~= "string"
        or characterName == ""
        or type(message) ~= "string"
        or message == "" then
        return
    end

    -- Do not cut a multi-byte UTF-8 character in the middle.
    if #message > MAX_CHAT_LENGTH then
        return
    end

    local query = string.format(
        "INSERT INTO %s (channel_id, channel_name, character_name, message, created_at) VALUES (%d, %s, %s, %s, NOW())",
        CHAT_TABLE,
        channelId,
        sqlText(CHAT_CHANNEL_NAME),
        sqlText(characterName),
        sqlText(message)
    )
    CharDBExecute(query)
end

local function onChannelChat(event, player, message, chatType, language, channelId)
    if not initialized then
        return
    end

    -- Read Player userdata while the event callback is still running.
    -- Async callbacks must only capture plain Lua values, never Player userdata.
    if not player then
        return
    end

    local ok, characterName = pcall(function()
        return player:GetName()
    end)
    if not ok or type(characterName) ~= "string" or characterName == "" then
        return
    end

    local messageText = tostring(message or "")
    if messageText == "" or #messageText > MAX_CHAT_LENGTH then
        return
    end

    local signedChannelId = tonumber(channelId) or 0

    -- Eluna reports player-created/custom channel IDs as negative values.
    -- Built-in system channels are intentionally excluded.
    if signedChannelId >= 0 then
        return
    end

    local databaseChannelId = math.abs(signedChannelId)
    if databaseChannelId < 1 then
        return
    end

    CharDBQueryAsync(
        "SELECT name FROM channels WHERE channelId = " .. databaseChannelId .. " LIMIT 1",
        function(query)
            if not query then
                return
            end

            local channelName = query:GetString(0)
            if type(channelName) == "string"
                and string.lower(channelName) == string.lower(CHAT_CHANNEL_NAME) then
                saveGlobalMessage(characterName, messageText, databaseChannelId)
            end
        end
    )
end

-- Send a red center-screen area-trigger message to every online player.
-- The Eluna API has no duration argument for SendAreaTriggerMessage. To keep
-- the announcement visible longer, refresh the same screen message every
-- 2 seconds, but never beyond the interval before the next announcement.
-- Player userdata is fetched fresh on every refresh and is never retained.
local function sendScreenTextToAllPlayers(screenText)
    local ok, players = pcall(function()
        return GetPlayersInWorld()
    end)

    if not ok or type(players) ~= "table" then
        print("[Yaniel CMS] ERROR: GetPlayersInWorld() no devolvio una lista valida.")
        return 0, 0
    end

    local sentCount = 0
    local failedCount = 0

    for _, player in pairs(players) do
        local sent = pcall(function()
            if not player then
                error("Player invalido")
            end
            player:SendAreaTriggerMessage(screenText)
        end)

        if sent then
            sentCount = sentCount + 1
        else
            failedCount = failedCount + 1
        end
    end

    return sentCount, failedCount
end

local function sendCenterScreenAnnouncement(message, intervalSeconds)
    local messageText = tostring(message or "")
    if messageText == "" then
        return false, 0
    end

    local screenText = "|cffff0000" .. messageText .. "|r"
    local sentCount, failedCount = sendScreenTextToAllPlayers(screenText)

    -- A screen-message packet does not accept a custom display duration.
    -- Refresh it every 2 seconds for most of the available interval.
    local interval = math.max(1, tonumber(intervalSeconds) or 10)
    local refreshCount = math.min(5, math.max(0, math.floor((interval - 1) / 2)))

    if sentCount > 0 and refreshCount > 0 then
        CreateLuaEvent(function(eventId, delay, repeats)
            sendScreenTextToAllPlayers(screenText)
        end, 2000, refreshCount)
    end

    if failedCount > 0 then
        print("[Yaniel CMS] Aviso en pantalla: " .. tostring(sentCount) ..
            " enviado(s), " .. tostring(failedCount) .. " fallido(s).")
    end

    return sentCount > 0, sentCount
end

local function sendNextAnnouncement()
    if not initialized or queueQueryRunning then
        return
    end

    queueQueryRunning = true
    local ok = pcall(function()
        CharDBQueryAsync(
            "SELECT id, message FROM " .. QUEUE_TABLE ..
            " WHERE status = 0 AND id > " .. tostring(lastAnnouncementId) ..
            " ORDER BY id ASC LIMIT 1",
            function(query)
                if query then
                    local id = query:GetUInt64(0)
                    local message = query:GetString(1)

                    if id > lastAnnouncementId then
                        local sent = sendCenterScreenAnnouncement(message)

                        if sent then
                            lastAnnouncementId = id
                            CharDBExecute(
                                "UPDATE " .. QUEUE_TABLE ..
                                " SET status = 1, sent_at = NOW() WHERE id = " ..
                                tostring(id) .. " AND status = 0"
                            )
                        else
                            print("[Yaniel CMS] No se pudo mostrar el aviso en pantalla: no hay jugadores válidos conectados.")
                        end
                    end
                end

                queueQueryRunning = false
            end
        )
    end)

    if not ok then
        queueQueryRunning = false
    end
end

local nextScheduledAnnouncementAt = 0

local function sendNextScheduledAnnouncement()
    if not initialized or scheduleQueryRunning or os.time() < nextScheduledAnnouncementAt then
        return
    end

    scheduleQueryRunning = true
    local ok = pcall(function()
        CharDBQueryAsync(
            "SELECT id, message, interval_seconds FROM " .. SCHEDULE_TABLE ..
            " WHERE status = 0 AND send_at <= NOW()" ..
            " ORDER BY send_at ASC, id ASC LIMIT 1",
            function(query)
                if not query then
                    scheduleQueryRunning = false
                    return
                end

                local id = query:GetUInt64(0)
                local message = query:GetString(1)
                local intervalSeconds = math.max(1, query:GetUInt32(2) or 1)

                local sent, recipientCount = sendCenterScreenAnnouncement(message, intervalSeconds)

                if not sent then
                    print("[Yaniel CMS] No se pudo mostrar el aviso programado; se volvera a intentar (ID " .. tostring(id) .. ").")
                    scheduleQueryRunning = false
                    return
                end

                -- Keep status=0: an active announcement rotates to the end of
                -- the queue instead of being marked as permanently completed.
                -- This makes one message repeat every interval, or multiple
                -- messages rotate in order until the admin cancels their batch.
                nextScheduledAnnouncementAt = os.time() + intervalSeconds

                CharDBQueryAsync(
                    "SELECT GREATEST(NOW(), COALESCE(MAX(send_at), NOW())) FROM " ..
                    SCHEDULE_TABLE .. " WHERE status = 0",
                    function(lastQuery)
                        if lastQuery then
                            local lastScheduledAt = lastQuery:GetString(0)
                            if type(lastScheduledAt) == "string" and lastScheduledAt ~= "" then
                                CharDBExecute(
                                    "UPDATE " .. SCHEDULE_TABLE ..
                                    " SET send_at = DATE_ADD(GREATEST(NOW(), " .. sqlText(lastScheduledAt) ..
                                    "), INTERVAL interval_seconds SECOND), sent_at = NOW()" ..
                                    " WHERE id = " .. tostring(id) .. " AND status = 0"
                                )
                                print("[Yaniel CMS] Aviso en pantalla enviado a " .. tostring(recipientCount) ..
                                    " jugador(es). Se repetira al final de la secuencia (ID " .. tostring(id) ..
                                    ", intervalo " .. tostring(intervalSeconds) .. " s).")
                            else
                                print("[Yaniel CMS] No se pudo calcular la siguiente repeticion del aviso ID " .. tostring(id) .. ".")
                            end
                        end

                        scheduleQueryRunning = false
                    end
                )
            end
        )
    end)

    if not ok then
        scheduleQueryRunning = false
    end
end

local function pulse()
    if not initialized then
        return
    end

    local now = os.time()

    -- Keep only the last 24 hours of Global chat history.
    -- Run once at startup and then every 24 hours; the created_at index
    -- keeps this cleanup efficient as the message table grows.
    if lastChatCleanup == 0 or now - lastChatCleanup >= CHAT_RETENTION_SECONDS then
        lastChatCleanup = now
        CharDBExecute(
            "DELETE FROM " .. CHAT_TABLE ..
            " WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
        )
        print("[Yaniel CMS] Limpieza automática del Chat Global: mensajes con más de 24 horas eliminados.")
    end

    if now - lastHeartbeat >= HEARTBEAT_INTERVAL_SECONDS then
        lastHeartbeat = now
        CharDBExecute(
            "INSERT INTO " .. STATE_TABLE ..
            " (id, heartbeat_at, script_version) VALUES (1, NOW(), " ..
            sqlText(SCRIPT_VERSION) ..
            ") ON DUPLICATE KEY UPDATE heartbeat_at = NOW(), script_version = " ..
            sqlText(SCRIPT_VERSION)
        )
    end

    sendNextAnnouncement()
    sendNextScheduledAnnouncement()
end

local function tryInitialize()
    if initialized or checkingSchema then
        return
    end

    checkingSchema = true
    local ok = pcall(function()
        CharDBQueryAsync(
            "SELECT COUNT(*) FROM information_schema.tables " ..
            "WHERE table_schema = DATABASE() AND table_name IN (" ..
            sqlText(QUEUE_TABLE) .. ", " .. sqlText(SCHEDULE_TABLE) .. ", " .. sqlText(STATE_TABLE) .. ")",
            function(query)
                if not query or query:GetUInt32(0) < 3 then
                    checkingSchema = false
                    return
                end

                CharDBQueryAsync(
                    "SELECT COALESCE(MAX(id), 0) FROM " .. QUEUE_TABLE,
                    function(maxQuery)
                        if maxQuery then
                            lastAnnouncementId = maxQuery:GetUInt64(0)
                        end

                        -- Do not replay messages that were queued while the
                        -- worldserver/bridge was stopped.
                        CharDBExecute(
                            "UPDATE " .. QUEUE_TABLE ..
                            " SET status = 2 WHERE status = 0 AND id <= " ..
                            tostring(lastAnnouncementId)
                        )

                        CharDBExecute(
                            "INSERT INTO " .. STATE_TABLE ..
                            " (id, heartbeat_at, script_version) VALUES (1, NOW(), " ..
                            sqlText(SCRIPT_VERSION) ..
                            ") ON DUPLICATE KEY UPDATE heartbeat_at = NOW(), script_version = " ..
                            sqlText(SCRIPT_VERSION)
                        )

                        initialized = true
                        checkingSchema = false
                        lastHeartbeat = os.time()
                        print("[Yaniel CMS] Puente Global iniciado. Canal configurado: " .. CHAT_CHANNEL_NAME)
                    end
                )
            end
        )
    end)

    if not ok then
        checkingSchema = false
    end
end

createBridgeTables()

-- The DDL above is queued asynchronously. Retry the schema check until the
-- tables are visible, then start the chat hook and announcement worker.
CreateLuaEvent(tryInitialize, 3000, 0)

-- Register immediately; messages are only saved once the tables exist.
RegisterPlayerEvent(22, onChannelChat)

CreateLuaEvent(pulse, POLL_INTERVAL_MS, 0)

print("[Yaniel CMS] Script de Chat Global cargado; preparando tablas de integración.")
