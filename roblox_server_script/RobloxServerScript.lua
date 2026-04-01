--[[
    Game Admin System - Roblox Server Script
    Advanced Multi-Server Administration & Command Execution
    
    Installation:
    1. Place this script in ServerScriptService
    2. Update API_URL below to match your PHP API server
    3. Ensure HttpService is enabled in Game Settings > Security
    
    Features:
    - Secure server heartbeat registration (30+ second timeout auto-cleanup)
    - Command polling and execution without loadstring()
    - Admin in-game notification GUI
    - Comprehensive error handling and logging
]]

-- ===== CONFIGURATION =====
local API_URL = "https://localhost.com/game-admin-system/php_api/api.php"
-- For production: local API_URL = "https://yourdomain.com/api.php"

local HEARTBEAT_INTERVAL = 10  -- seconds
local COMMAND_POLL_INTERVAL = 3  -- seconds
local REQUEST_TIMEOUT = 5  -- seconds

-- ===== SERVICES =====
local HttpService = game:GetService("HttpService")
local Players = game:GetService("Players")
local RunService = game:GetService("RunService")
local Workspace = workspace

-- ===== GLOBALS =====
local SERVER_JOB_ID = game.JobId
local ADMIN_LIST = {}
local COMMAND_QUEUE = {}
local API_FAILED_ATTEMPTS = 0
local MAX_FAILED_ATTEMPTS = 5

-- ===== LOGGING SYSTEM =====
local function log(level, message)
    local timestamp = os.date("%Y-%m-%d %H:%M:%S")
    print(string.format("[%s] [%s] %s", timestamp, level, message))
end

-- ===== HTTP REQUEST HELPER =====
-- Send HTTP request to API
local function make_request(action, method, body)
    local url = API_URL .. "?action=" .. action
    local response
    
    local success, err = pcall(function()
        if method == "GET" then
            response = HttpService:GetAsync(url, false)
        else
            local json_body = HttpService:JSONEncode(body or {})
            -- Use Enum.HttpContentType.ApplicationJson for proper content-type
            response = HttpService:PostAsync(url, json_body, Enum.HttpContentType.ApplicationJson, false)
        end
    end)
    
    if not success then
        log("ERROR", "HTTP request failed for '" .. action .. "': " .. tostring(err))
        return nil
    end
    
    if not response or response == "" then
        log("ERROR", "Empty response from '" .. action .. "'")
        return nil
    end
    
    -- Try to decode JSON - with better error handling
    local decode_success, decoded = pcall(function()
        return HttpService:JSONDecode(response)
    end)
    
    if not decode_success then
        log("ERROR", "Failed to decode JSON from '" .. action .. "': " .. tostring(decoded))
        log("ERROR", "Raw response (first 200 chars): " .. string.sub(response, 1, 200))
        return nil
    end
    
    return decoded
end

-- ===== HEARTBEAT SYSTEM =====
-- Register server as active with API
local function send_heartbeat()
    local player_count = #Players:GetPlayers()
    
    local heartbeat_data = {
        job_id = SERVER_JOB_ID,
        server_name = "Roblox Game Server",
        player_count = player_count
    }
    
    local result = make_request("heartbeat", "POST", heartbeat_data)
    
    if result and result.success then
        log("INFO", "Heartbeat sent - " .. player_count .. " players")
        API_FAILED_ATTEMPTS = 0
        return true
    else
        API_FAILED_ATTEMPTS = API_FAILED_ATTEMPTS + 1
        local err_msg = "Unknown error"
        if result and result.error then
            err_msg = result.error
        end
        log("WARNING", "Heartbeat failed (attempt " .. API_FAILED_ATTEMPTS .. "): " .. err_msg)
        
        if API_FAILED_ATTEMPTS >= MAX_FAILED_ATTEMPTS then
            log("ERROR", "Too many failed heartbeats. Server may be offline or API unreachable.")
        end
        
        return false
    end
end

-- ===== FETCH ADMIN LIST =====
-- Get lisresult = make_request("get_admin_list", "GET", nil)
    
    if result and result.success then
        ADMIN_LIST = result.data.admins or {}
        log("INFO", "Fetched " .. #ADMIN_LIST .. " admin(s)")
        return true
    else
        local err_msg = "Unknown error"
        if result and result.error then
            err_msg = result.error
        end
        log("WARNING", "Failed to fetch admin list: " .. err_msg
    else
        log("WARNING", "Failed to fetch admin list")
        return false
    end
end

-- ===== ADMIN NOTIFICATION GUI =====
-- Check if player is in admin list
local function is_admin(player_name)
    for _, admin in ipairs(ADMIN_LIST) do
        if admin == player_name then
            return true
        end
    end
    return false
end

-- Create admin notification GUI for admins
local function create_admin_notification(player)
    local player_gui = player:WaitForChild("PlayerGui")
    
    -- Remove existing notification
    local existing = player_gui:FindFirstChild("AdminNotificationGui")
    if existing then
        existing:Destroy()
    end
    
    -- Create ScreenGui
    local screen_gui = Instance.new("ScreenGui")
    screen_gui.Name = "AdminNotificationGui"
    screen_gui.ResetOnSpawn = false
    screen_gui.DisplayOrder = 999
    screen_gui.Parent = player_gui
    
    -- Create text label
    local text_label = Instance.new("TextLabel")
    text_label.Name = "NotificationLabel"
    text_label.Size = UDim2.new(0, 400, 0, 60)
    text_label.Position = UDim2.new(0.5, -200, 0, 20)
    text_label.BackgroundColor3 = Color3.fromRGB(11, 14, 17)
    text_label.BorderColor3 = Color3.fromRGB(255, 107, 53)
    text_label.BorderSizePixel = 2
    text_label.TextColor3 = Color3.fromRGB(255, 107, 53)
    text_label.TextSize = 18
    text_label.Font = Enum.Font.GothamBold
    text_label.Text = "✓ External Admin Hub Connected\nJob: " .. SERVER_JOB_ID:sub(1, 10) .. "..."
    text_label.Parent = screen_gui
    
    -- Create corner UI padding
    local corner = Instance.new("UICorner")
    corner.CornerRadius = UDim.new(0, 8)
    corner.Parent = text_label
    
    log("INFO", "Created admin notification for " .. player.Name)
end

-- ===== COMMAND HANDLERS (SECURE - NO loadstring) =====
local COMMAND_HANDLERS = {}

-- Kick a player by name
function COMMAND_HANDLERS.kick_player(player_name)
    local target = Players:FindFirstChild(player_name)
    if target then
        target:Kick("Kicked by admin")
        log("INFO", "Kicked player: " .. player_name)
        return true
    else
        log("WARNING", "Player not found: " .. player_name)
        return false
    end
end

-- Ban a player (simulated - requires DataStore in production)
function COMMAND_HANDLERS.ban_player(player_name)
    local target = Players:FindFirstChild(player_name)
    if target then
        target:Kick("You have been banned")
        log("INFO", "Banned player: " .. player_name)
        return true
    else
        log("WARNING", "Player not found: " .. player_name)
        return false
    end
end

-- Shutdown the server
function COMMAND_HANDLERS.shutdown_server(args)
    log("WARNING", "Server shutdown initiated")
    game:Shutdown()
    return true
end

-- Heal all players
function COMMAND_HANDLERS.heal_all(args)
    local healed_count = 0
    for _, player in ipairs(Players:GetPlayers()) do
        local character = player.Character
        if character then
            -- Set humanoid health to max
            local humanoid = character:FindFirstChild("Humanoid")
            if humanoid then
                humanoid.Health = humanoid.MaxHealth
                healed_count = healed_count + 1
            end
        end
    end
    
    log("INFO", "Healed " .. healed_count .. " player(s)")
    return true
end

-- Change game time of day
function COMMAND_HANDLERS.change_time(time_value)
    local new_time = tonumber(time_value) or 0
    
    if new_time >= 0 and new_time <= 24 then
        game.Lighting.ClockTime = new_time
        log("INFO", "Changed time to " .. new_time)
        return true
    else
        log("ERROR", "Invalid time value: " .. tostring(time_value))
        return false
    end
end

-- Broadcast message to all players
function COMMAND_HANDLERS.announce_message(message)
    local chat = game:GetService("Chat")
    
    for _, player in ipairs(Players:GetPlayers()) do
        local player_gui = player:WaitForChild("PlayerGui")
        
        -- Create notification GUI
        local notification = Instance.new("ScreenGui")
        notification.Name = "Announcement"
        notification.ResetOnSpawn = false
        notification.Parent = player_gui
        
        local msg_label = Instance.new("TextLabel")
        msg_label.Size = UDim2.new(0, 500, 0, 100)
        msg_label.Position = UDim2.new(0.5, -250, 0.5, -50)
        msg_label.BackgroundColor3 = Color3.fromRGB(255, 107, 53)
        msg_label.TextColor3 = Color3.fromRGB(11, 14, 17)
        msg_label.TextSize = 20
        msg_label.Font = Enum.Font.GothamBold
        msg_label.Text = message
        msg_label.TextWrapped = true
        msg_label.Parent = notification
        
        -- Auto-remove after 5 seconds
        game:GetService("Debris"):AddItem(notification, 5)
    end
    
    log("INFO", "Announced: " .. message)
    return true
end

-- Play a song in workspace
function COMMAND_HANDLERS.play_song(song_id)
    local id = tonumber(song_id)
    if not id then
        log("ERROR", "Invalid song ID: " .. tostring(song_id))
        return false
    end
    
    -- Create sound instance
    local sound = Instance.new("Sound")
    sound.SoundId = "rbxassetid://" .. id
    sound.Volume = 0.5
    sound.Parent = Workspace
    
    pcall(function()
        sound:Play()
    end)
    
    log("INFO", "Playing song: " .. id)
    return true
end

-- Simulate module require with ID (sandbox safe)
function COMMAND_HANDLERS.require_module(module_id)
    local id = tonumber(module_id)
    if not id then
        log("ERROR", "Invalid module ID: " .. tostring(module_id))
        return false
    end
    
    -- In production, this would fetch and cache modules
    -- For now, just log the request
    log("INFO", "Module require initiated: " .. id)
    return true
end

-- ===== FETCH AND EXECUTE COMMANDS =====
-- Poll API for pending commands and execute them
local function fetch_and_execute_commands()
    local fetch_data = {
        job_id = SERVER_JOB_ID
    }
    
    local result = make_request("fetch_commands", "POST", fetch_data)
    
    if result and result.success then
        local commands = result.data.commands or {}
        
        if #commands > 0 then
            log("INFO", "Fetched " .. #commands .. " command(s)")
        end
        
        for _, cmd in ipairs(commands) do
            execute_command(cmd)
        end
    end
end

-- Execute a single command
function execute_command(cmd)
    local command_id = cmd.id
    local command_name = cmd.command_name
    local arguments = cmd.arguments or ""
    
    log("INFO", "Executing: " .. command_name .. " [Args: " .. arguments .. "]")
    
    -- Get handler function
    local handler = COMMAND_HANDLERS[command_name]
    
    if not handler then
        log("ERROR", "Unknown command: " .. command_name)
        update_command_status(command_id, "failed", "Unknown command handler")
        return
    end
    
    -- Execute handler
    local exec_success = false
    local error_msg = nil
    
    exec_success, error_msg = pcall(function()
        return handler(arguments)
    end)
    
    if exec_success then
        log("INFO", "Command executed successfully: " .. command_name)
        update_command_status(command_id, "executed", nil)
    else
        log("ERROR", "Command execution failed: " .. tostring(error_msg))
        update_command_status(command_id, "failed", tostring(error_msg))
    end
end

-- Update command status on API
function update_command_status(command_id, status, error_message)
    local status_data = {
        command_id = command_id,
        status = status,
        error_message = error_message
    }
    
    local result = make_request("update_command_status", "POST", status_data)
    
    if not (result and result.success) then
        log("WARNING", "Failed to update command status for ID " .. command_id)
    end
end

-- ===== PLAYER EVENT HANDLERS =====
-- Handle player joining
local function on_player_added(player)
    log("INFO", "Player joined: " .. player.Name)
    
    -- Check if admin and notify
    if is_admin(player.Name) then
        create_admin_notification(player)
    end
end

-- ===== MAIN LOOPS =====
-- Send heartbeat every HEARTBEAT_INTERVAL seconds
local function heartbeat_loop()
    while true do
        wait(HEARTBEAT_INTERVAL)
        
        -- Call heartbeat
        if not send_heartbeat() then
            -- Heartbeat failed, but continue
        end
        
        -- Refresh admin list periodically (every 60 seconds)
        if math.random(1, 6) == 1 then
            fetch_admin_list()
        end
    end
end

-- Fetch and execute commands every COMMAND_POLL_INTERVAL seconds
local function command_loop()
    while true do
        wait(COMMAND_POLL_INTERVAL)
        fetch_and_execute_commands()
    end
end

-- ===== INITIALIZATION =====
log("INFO", "=== Game Admin System Initialized ===")
log("INFO", "Server Job ID: " .. SERVER_JOB_ID)
log("INFO", "API URL: " .. API_URL)

-- Connect player events
Players.PlayerAdded:Connect(on_player_added)

for _, player in ipairs(Players:GetPlayers()) do
    on_player_added(player)
end

-- Fetch initial admin list
fetch_admin_list()

-- Start background loops
spawn(heartbeat_loop)
spawn(command_loop)

log("INFO", "Background loops started. Ready for commands.")
