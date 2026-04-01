"""
Game Admin System - Python Desktop Admin GUI
A modern, hacker-style admin panel for managing multiple Roblox game servers
Uses customtkinter for enhanced UI and makes HTTP requests to PHP API

Prerequisites:
  pip install customtkinter requests

Configuration:
  Change API_URL below to match your server (XAMPP local or live hosting)
"""

import customtkinter as ctk
from tkinter import messagebox, scrolledtext, simpledialog
import requests
import threading
import json
from datetime import datetime
from typing import Optional, List, Dict
import time
import urllib3

# Suppress SSL warnings
urllib3.disable_warnings(urllib3.exceptions.InsecureRequestWarning)

# ===== CONFIGURATION =====
# Change this to your API URL
API_URL = "https://localhost.com/game-admin-system/php_api/api.php"  # Local XAMPP
# API_URL = "https://yourdomain.com/api.php"  # Production server

# For localhost testing (if API is on different port)
# API_URL = "http://127.0.0.1:8000/api.php"

REQUEST_TIMEOUT = 5  # seconds
AUTO_REFRESH_INTERVAL = 5  # seconds for server list
COMMAND_LOG_LIMIT = 100

# Color scheme
COLOR_BG_DARK = "#0B0E11"
COLOR_BG_SECONDARY = "#12171D"
COLOR_ACCENT = "#FF6B35"
COLOR_SUCCESS = "#2ECC71"
COLOR_ERROR = "#E74C3C"
COLOR_WARNING = "#F39C12"
COLOR_TEXT = "#ECF0F1"

# ===== MAIN APPLICATION =====
class GameAdminGUI:
    def __init__(self, root):
        self.root = root
        self.root.title("Game Admin System - External Admin Hub")
        self.root.geometry("1400x800")
        self.root.configure(fg_color=COLOR_BG_DARK)
        
        # Application state
        self.current_user: Optional[str] = None
        self.auth_token: Optional[str] = None
        self.active_servers: List[Dict] = []
        self.selected_server: Optional[str] = None
        self.command_history: List[str] = []
        self.is_running = True
        
        # UI state
        self.refresh_thread: Optional[threading.Thread] = None
        
        # Show login screen first
        self.show_login_screen()
    
    # ===== LOGIN SCREEN =====
    def show_login_screen(self):
        """Display login screen"""
        self.clear_root()
        
        frame = ctk.CTkFrame(self.root, fg_color=COLOR_BG_DARK)
        frame.pack(fill="both", expand=True, padx=20, pady=20)
        
        # Title
        title = ctk.CTkLabel(
            frame,
            text="GAME ADMIN SYSTEM",
            font=("Courier New", 36, "bold"),
            text_color=COLOR_ACCENT
        )
        title.pack(pady=30)
        
        subtitle = ctk.CTkLabel(
            frame,
            text="External Admin Hub",
            font=("Courier New", 14),
            text_color=COLOR_TEXT
        )
        subtitle.pack(pady=(0, 40))
        
        # Login form frame
        form_frame = ctk.CTkFrame(frame, fg_color=COLOR_BG_SECONDARY)
        form_frame.pack(padx=20, pady=20, fill="x", expand=False)
        
        # Username
        ctk.CTkLabel(
            form_frame,
            text="Username:",
            font=("Courier New", 12),
            text_color=COLOR_TEXT
        ).pack(pady=(15, 5), padx=15, anchor="w")
        
        username_entry = ctk.CTkEntry(
            form_frame,
            placeholder_text="Enter your username",
            width=300,
            height=35,
            font=("Courier New", 12)
        )
        username_entry.pack(padx=15, pady=(0, 15), fill="x")
        
        # Password
        ctk.CTkLabel(
            form_frame,
            text="Password:",
            font=("Courier New", 12),
            text_color=COLOR_TEXT
        ).pack(pady=(0, 5), padx=15, anchor="w")
        
        password_entry = ctk.CTkEntry(
            form_frame,
            placeholder_text="Enter your password",
            width=300,
            height=35,
            show="*",
            font=("Courier New", 12)
        )
        password_entry.pack(padx=15, pady=(0, 15), fill="x")
        
        # Login button
        def login_click():
            username = username_entry.get().strip()
            password = password_entry.get().strip()  # Strip password too!
            
            if not username or not password:
                messagebox.showerror("Error", "Please enter username and password")
                return
            
            # Disable button during login
            login_btn.configure(state="disabled")
            
            # Run login in background thread
            threading.Thread(
                target=self.attempt_login,
                args=(username, password, login_btn),
                daemon=True
            ).start()
        
        login_btn = ctk.CTkButton(
            form_frame,
            text="LOGIN",
            font=("Courier New", 14, "bold"),
            height=40,
            fg_color=COLOR_ACCENT,
            text_color=COLOR_BG_DARK,
            command=login_click
        )
        login_btn.pack(padx=15, pady=15, fill="x")
        
        # Status label
        status_label = ctk.CTkLabel(
            form_frame,
            text="",
            font=("Courier New", 10),
            text_color=COLOR_WARNING
        )
        status_label.pack(padx=15, pady=(0, 10))
        
        # API URL info
        info_frame = ctk.CTkFrame(self.root, fg_color=COLOR_BG_SECONDARY)
        info_frame.pack(side="bottom", fill="x", padx=20, pady=10)
        
        ctk.CTkLabel(
            info_frame,
            text=f"API: {API_URL}",
            font=("Courier New", 9),
            text_color=COLOR_TEXT
        ).pack(padx=10, pady=10, anchor="w")
    
    def attempt_login(self, username: str, password: str, login_btn):
        """Attempt to login via API"""
        try:
            # Strip whitespace from password (important!)
            password = password.strip()
            
            response = requests.post(
                f"{API_URL}?action=login",
                json={"username": username, "password": password},
                timeout=REQUEST_TIMEOUT,
                verify=False  # Disable SSL cert verification for self-signed certs
            )
            
            print(f"[DEBUG] Response status: {response.status_code}")
            print(f"[DEBUG] Response text: {response.text[:200]}")  # First 200 chars
            
            if response.status_code == 200:
                # Extract JSON from response (remove HTML warnings if present)
                response_text = response.text
                if '<' in response_text:
                    json_start = response_text.find('{')
                    if json_start != -1:
                        response_text = response_text[json_start:]
                
                data = json.loads(response_text)
                if data['success']:
                    self.current_user = username
                    self.auth_token = data['data']['token']
                    # Don't log here - console not created yet!
                    
                    # Show main interface
                    self.root.after(500, self.show_main_interface)
                else:
                    messagebox.showerror("Login Failed", data['error'])
                    login_btn.configure(state="normal")
            else:
                messagebox.showerror("Error", f"Server error: {response.status_code}")
                login_btn.configure(state="normal")
        except requests.exceptions.ConnectionError:
            messagebox.showerror("Connection Error", f"Cannot connect to API\n{API_URL}")
            login_btn.configure(state="normal")
        except Exception as e:
            messagebox.showerror("Error", f"Login failed: {str(e)}")
            login_btn.configure(state="normal")
    
    # ===== MAIN INTERFACE =====
    def show_main_interface(self):
        """Display the main admin interface"""
        self.clear_root()
        
        # Main container
        main_frame = ctk.CTkFrame(self.root, fg_color=COLOR_BG_DARK)
        main_frame.pack(fill="both", expand=True, padx=10, pady=10)
        
        # ===== LEFT PANEL: Server Selection =====
        left_panel = ctk.CTkFrame(main_frame, fg_color=COLOR_BG_SECONDARY, width=250)
        left_panel.pack(side="left", fill="both", padx=(0, 10), pady=0)
        left_panel.pack_propagate(False)
        
        # Header
        header_frame = ctk.CTkFrame(left_panel, fg_color=COLOR_BG_SECONDARY)
        header_frame.pack(fill="x", padx=10, pady=10)
        
        ctk.CTkLabel(
            header_frame,
            text="Active Games",
            font=("Courier New", 12, "bold"),
            text_color=COLOR_ACCENT
        ).pack()
        
        self.server_count_label = ctk.CTkLabel(
            header_frame,
            text="Count: 0",
            font=("Courier New", 10),
            text_color=COLOR_TEXT
        )
        self.server_count_label.pack()
        
        # Server listbox
        self.server_listbox = ctk.CTkTextbox(
            left_panel,
            width=230,
            height=300,
            font=("Courier New", 10),
            fg_color=COLOR_BG_DARK,
            text_color=COLOR_TEXT
        )
        self.server_listbox.pack(fill="both", expand=True, padx=10, pady=10)
        self.server_listbox.configure(state="disabled")
        
        # Refresh button
        refresh_btn = ctk.CTkButton(
            left_panel,
            text="🔄 Refresh Servers",
            font=("Courier New", 10),
            fg_color=COLOR_ACCENT,
            text_color=COLOR_BG_DARK,
            command=self.refresh_servers_now
        )
        refresh_btn.pack(fill="x", padx=10, pady=10)
        
        # Logout button
        logout_btn = ctk.CTkButton(
            left_panel,
            text="🚪 Logout",
            font=("Courier New", 10),
            fg_color=COLOR_ERROR,
            text_color="white",
            command=self.logout
        )
        logout_btn.pack(fill="x", padx=10, pady=(0, 10))
        
        # ===== CENTER PANEL: Console =====
        center_panel = ctk.CTkFrame(main_frame, fg_color=COLOR_BG_SECONDARY)
        center_panel.pack(side="left", fill="both", expand=True, padx=(0, 10), pady=0)
        
        console_label = ctk.CTkLabel(
            center_panel,
            text="Console Output",
            font=("Courier New", 12, "bold"),
            text_color=COLOR_ACCENT
        )
        console_label.pack(fill="x", padx=10, pady=10)
        
        self.console = ctk.CTkTextbox(
            center_panel,
            font=("Courier New", 9),
            fg_color=COLOR_BG_DARK,
            text_color=COLOR_TEXT
        )
        self.console.pack(fill="both", expand=True, padx=10, pady=(0, 10))
        
        clear_console_btn = ctk.CTkButton(
            center_panel,
            text="Clear Console",
            font=("Courier New", 9),
            fg_color=COLOR_BG_SECONDARY,
            command=self.clear_console
        )
        clear_console_btn.pack(fill="x", padx=10, pady=(0, 10))
        
        # ===== RIGHT PANEL: Actions =====
        right_panel = ctk.CTkFrame(main_frame, fg_color=COLOR_BG_SECONDARY, width=180)
        right_panel.pack(side="left", fill="both", padx=0, pady=0)
        right_panel.pack_propagate(False)
        
        actions_label = ctk.CTkLabel(
            right_panel,
            text="Actions",
            font=("Courier New", 11, "bold"),
            text_color=COLOR_ACCENT
        )
        actions_label.pack(fill="x", padx=10, pady=10)
        
        # Action buttons with commands
        buttons = [
            ("🛑 Shutdown Server", "shutdown_server"),
            ("🚫 Ban Player", "ban_player"),
            ("👢 Kick Player", "kick_player"),
            ("📦 Require Module", "require_module"),
            ("🎵 Play Song", "play_song"),
            ("📢 Announce Message", "announce_message"),
            ("❤️ Heal All Players", "heal_all"),
            ("⏰ Change Time of Day", "change_time"),
        ]
        
        for btn_text, cmd_name in buttons:
            btn = ctk.CTkButton(
                right_panel,
                text=btn_text,
                font=("Courier New", 9),
                fg_color=COLOR_ACCENT,
                text_color=COLOR_BG_DARK,
                height=35,
                command=lambda c=cmd_name: self.on_action_clicked(c)
            )
            btn.pack(fill="x", padx=10, pady=5)
        
        # ===== BOTTOM PANEL: Arguments & Execute =====
        bottom_frame = ctk.CTkFrame(self.root, fg_color=COLOR_BG_SECONDARY)
        bottom_frame.pack(fill="x", padx=10, pady=(0, 10))
        
        ctk.CTkLabel(
            bottom_frame,
            text="Arguments / Input:",
            font=("Courier New", 10, "bold"),
            text_color=COLOR_ACCENT
        ).pack(fill="x", padx=10, pady=(10, 5), anchor="w")
        
        input_frame = ctk.CTkFrame(bottom_frame, fg_color=COLOR_BG_SECONDARY)
        input_frame.pack(fill="x", padx=10, pady=(0, 10))
        
        self.argument_input = ctk.CTkEntry(
            input_frame,
            placeholder_text="Enter arguments (Player name, ID, etc.)",
            font=("Courier New", 10),
            height=35
        )
        self.argument_input.pack(side="left", fill="both", expand=True, padx=(0, 10))
        
        execute_btn = ctk.CTkButton(
            input_frame,
            text="▶ Execute",
            font=("Courier New", 11, "bold"),
            width=100,
            height=35,
            fg_color=COLOR_SUCCESS,
            text_color=COLOR_BG_DARK,
            command=self.execute_command
        )
        execute_btn.pack(side="left")
        
        # Start auto-refresh thread
        self.start_auto_refresh()
        
        # Log startup (do this AFTER console is created!)
        self.log_message(f"[CONNECTED] Admin Hub initialized for {self.current_user}", COLOR_SUCCESS)
        self.log_message(f"[API] {API_URL}", COLOR_TEXT)
        self.refresh_servers_now()
    
    # ===== SERVER MANAGEMENT =====
    def refresh_servers_now(self):
        """Manually refresh servers immediately"""
        threading.Thread(target=self.fetch_servers, daemon=True).start()
    
    def fetch_servers(self):
        """Fetch active servers from API"""
        try:
            response = requests.get(
                f"{API_URL}?action=get_servers",
                timeout=REQUEST_TIMEOUT,
                verify=False  # Disable SSL cert verification for self-signed certs
            )
            
            if response.status_code == 200:
                # Extract JSON from response (remove HTML warnings if present)
                response_text = response.text
                if '<' in response_text:
                    json_start = response_text.find('{')
                    if json_start != -1:
                        response_text = response_text[json_start:]
                
                data = json.loads(response_text)
                if data['success']:
                    self.active_servers = data['data']['servers']
                    self.update_server_display()
                    return
        except Exception as e:
            self.log_message(f"[ERROR] Failed to fetch servers: {str(e)}", COLOR_ERROR)
    
    def update_server_display(self):
        """Update server listbox display"""
        self.server_listbox.configure(state="normal")
        self.server_listbox.delete("1.0", "end")
        
        count = len(self.active_servers)
        self.server_count_label.configure(text=f"Count: {count}")
        
        if count == 0:
            self.server_listbox.insert("1.0", "[No active servers]\n")
        else:
            display_text = ""
            for server in self.active_servers:
                job_id = server['job_id'][:15]  # Truncate for display
                players = server['player_count']
                display_text += f"✓ {job_id}\n  Players: {players}\n\n"
            
            self.server_listbox.insert("1.0", display_text.strip())
        
        self.server_listbox.configure(state="disabled")
    
    def get_selected_server(self) -> Optional[str]:
        """Get selected server from listbox"""
        try:
            # Parse from first selected line
            text = self.server_listbox.get("1.0", "end")
            lines = text.strip().split("\n")
            
            if lines and lines[0].startswith("✓"):
                # Extract job_id from "✓ jobid..."
                job_id_snippet = lines[0].replace("✓", "").strip()
                
                # Find full job_id from active_servers
                for server in self.active_servers:
                    if server['job_id'].startswith(job_id_snippet):
                        return server['job_id']
        except:
            pass
        
        return None
    
    # ===== COMMAND EXECUTION =====
    def on_action_clicked(self, command_name: str):
        """Handle action button click"""
        selected = self.get_selected_server()
        
        if not selected:
            messagebox.showwarning("Notice", "Please select a server first or ensure servers are available")
            return
        
        # Store current command for execute button
        self.pending_command = {
            'command_name': command_name,
            'target': selected
        }
        
        self.log_message(f"[READY] {command_name} on {selected[:15]}...", COLOR_WARNING)
    
    def execute_command(self):
        """Execute the queued command with arguments"""
        if not hasattr(self, 'pending_command'):
            messagebox.showinfo("Notice", "Please click an action button first")
            return
        
        arguments = self.argument_input.get().strip()
        
        if not arguments:
            messagebox.showwarning("Input Required", "Please enter arguments in the input field")
            return
        
        command_name = self.pending_command['command_name']
        target = self.pending_command['target']
        
        # Send command to API
        threading.Thread(
            target=self.send_command,
            args=(command_name, arguments, target),
            daemon=True
        ).start()
        
        # Clear input
        self.argument_input.delete(0, "end")
        del self.pending_command
    
    def send_command(self, command_name: str, arguments: str, target: str):
        """Send command to API"""
        try:
            payload = {
                'command_name': command_name,
                'arguments': arguments,
                'target': target,
                'admin_username': self.current_user
            }
            
            response = requests.post(
                f"{API_URL}?action=queue_command",
                json=payload,
                timeout=REQUEST_TIMEOUT,
                verify=False  # Disable SSL cert verification for self-signed certs
            )
            
            if response.status_code == 200:
                # Extract JSON from response (remove HTML warnings if present)
                response_text = response.text
                if '<' in response_text:
                    json_start = response_text.find('{')
                    if json_start != -1:
                        response_text = response_text[json_start:]
                
                data = json.loads(response_text)
                if data['success']:
                    self.log_message(
                        f"[✓ QUEUED] {command_name}: {arguments[:30]}...",
                        COLOR_SUCCESS
                    )
                else:
                    self.log_message(f"[✗ ERROR] {data['error']}", COLOR_ERROR)
            else:
                self.log_message(f"[✗ ERROR] Status {response.status_code}", COLOR_ERROR)
                
        except Exception as e:
            self.log_message(f"[✗ ERROR] {str(e)}", COLOR_ERROR)
    
    # ===== LOGGING & UTILITIES =====
    def log_message(self, message: str, color: str = COLOR_TEXT):
        """Add message to console"""
        timestamp = datetime.now().strftime("%H:%M:%S")
        formatted = f"[{timestamp}] {message}\n"
        
        self.console.configure(state="normal")
        self.console.insert("end", formatted, "color")
        self.console.tag_config("color", foreground=color)
        self.console.see("end")
        
        # Limit console size
        lines = int(self.console.index("end").split(".")[0])
        if lines > COMMAND_LOG_LIMIT:
            self.console.delete("1.0", "2.0")
        
        self.console.configure(state="disabled")
    
    def clear_console(self):
        """Clear console output"""
        self.console.configure(state="normal")
        self.console.delete("1.0", "end")
        self.console.configure(state="disabled")
    
    def start_auto_refresh(self):
        """Start background thread for auto-refreshing servers"""
        def refresh_loop():
            while self.is_running:
                time.sleep(AUTO_REFRESH_INTERVAL)
                if self.is_running:
                    self.fetch_servers()
        
        self.refresh_thread = threading.Thread(target=refresh_loop, daemon=True)
        self.refresh_thread.start()
    
    def logout(self):
        """Logout and return to login screen"""
        self.is_running = False
        self.log_message("[LOGOUT] Exiting admin hub...", COLOR_WARNING)
        time.sleep(1)
        self.show_login_screen()
    
    def clear_root(self):
        """Clear all widgets from root"""
        for widget in self.root.winfo_children():
            widget.destroy()

# ===== MAIN ENTRY POINT =====
def main():
    ctk.set_appearance_mode("dark")
    ctk.set_default_color_theme("dark-blue")
    
    root = ctk.CTk()
    app = GameAdminGUI(root)
    root.mainloop()

if __name__ == "__main__":
    main()
